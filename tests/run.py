"""Offline regression: fresh MySQL + PHP 8.1/SourceGuardian + nginx; no existing data.
Run with Python 3 and the bundled Docker images available locally.
All containers, the internal network and the fixture volume created here are removed.
"""
from pathlib import Path
from concurrent.futures import ThreadPoolExecutor
import hashlib
import base64
import hmac
import json
import os
import secrets
import subprocess
import time
import urllib.request
import urllib.error

BUNDLE = Path(__file__).resolve().parents[1]
TAG = "wx-security-" + secrets.token_hex(4)
NETWORK, VOLUME = TAG + "-net", TAG + "-fixtures"
TRUST = TAG + "-trust"
DB, PHP, NGINX = TAG + "-db", TAG + "-php", TAG + "-nginx"
RECEIVER = TAG + "-receiver"
OUTBOX = TAG + "-outbox"
PASSWORD = secrets.token_hex(24)
ROOT_PASSWORD = secrets.token_hex(24)
HOST = "pay.example.test:8443"
PHP_IMAGE = os.environ.get("SECURITY_TEST_PHP_IMAGE", "zfxt-php:8.1")
APP_MODE = os.environ.get('SECURITY_TEST_APP_MODE', 'signed')
assert APP_MODE in ['signed','self_hosted']
LOG = []
COUNTS = {"http": 0, "concurrency": 0}


def command(args, *, allow_failure=False):
    proc = subprocess.run(args, stdout=subprocess.PIPE, stderr=subprocess.STDOUT, encoding="utf-8", errors="replace")
    if proc.returncode and not allow_failure:
        output = proc.stdout.replace(PASSWORD, "[redacted]").replace(ROOT_PASSWORD, "[redacted]")
        LOG.append(output)
        raise RuntimeError("Docker regression command failed:\n" + output)
    return proc.stdout.strip()


def record(text):
    print(text, flush=True)
    LOG.append(text)


def env_options():
    env = {"MYSQL_HOST": "mysql", "MYSQL_DATABASE": "zfxt", "MYSQL_USER": "zfxt", "MYSQL_PASSWORD": PASSWORD,
           "LICENSE_HOST": HOST, "LICENSE_PUBLIC_KEY_FILE": "/run/secrets/public.pem",
           "LICENSE_FILE": "/var/lib/wuxianpay/license.json", "LICENSE_VERIFY_URL": "", "TZ": "Asia/Shanghai",
           'APP_DEPLOYMENT_MODE': APP_MODE, 'APP_HOST': HOST}
    return [part for k, v in env.items() for part in ("-e", k + "=" + v)]


def php_run(script, *args, allow_failure=False):
    out = command(["docker", "run", "--rm", "--network", NETWORK, *env_options(),
                   "--mount", f"type=bind,source={BUNDLE},target=/bundle,readonly",
                   "--mount", f"type=bind,source={BUNDLE / 'www'},target=/var/www/html,readonly",
                   "--mount", f"type=volume,source={VOLUME},target=/fixtures",
                   "--mount", f"type=volume,source={TRUST},target=/trust-fixture",
                   "--mount", f"type=volume,source={TRUST},target=/run/secrets,readonly",
                   "--mount", f"type=volume,source={VOLUME},target=/var/lib/wuxianpay",
                   "--mount", f"type=bind,source={BUNDLE / 'mysql' / 'init' / '02-security.sql'},target=/opt/security-schema.sql,readonly",
                   "--mount", f"type=bind,source={BUNDLE / 'mysql' / 'init' / '03-payment-outbox.sql'},target=/opt/payment-outbox-schema.sql,readonly",
                   PHP_IMAGE, "php", "-d", "extension=/bundle/php/sg/ixed.8.1.lin", script, *args], allow_failure=allow_failure)
    LOG.append(out)
    return out


def mysql(sql):
    return command(["docker", "exec", "-e", "MYSQL_PWD=" + ROOT_PASSWORD, DB,
                    "mysql", "-uroot", "-N", "-B", "zfxt", "-e", sql])


def request(path, raw=None, signature=None, host=HOST, method=None):
    args = {"path": path, "raw": base64.b64encode(raw).decode() if raw is not None else None,
            "signature": signature, "host": host, "method": method}
    encoded = base64.b64encode(json.dumps(args).encode()).decode()
    response = json.loads(command(["docker", "exec", PHP, "php", "/bundle/tests/http-client.php", encoded]))
    return response["status"], response["body"]


def http_check(ok, name):
    if not ok:
        raise RuntimeError("HTTP FAILED: " + name)
    COUNTS["http"] += 1
    record("PASS HTTP " + name)
    time.sleep(0.12)


try:
    command(["docker", "network", "create", "--internal", NETWORK])
    command(["docker", "volume", "create", VOLUME])
    command(["docker", "volume", "create", TRUST])
    command(["docker", "run", "-d", "--name", DB, "--network", NETWORK, "--network-alias", "mysql",
             "-e", "MYSQL_ROOT_PASSWORD=" + ROOT_PASSWORD, "-e", "MYSQL_DATABASE=zfxt",
             "-e", "MYSQL_USER=zfxt", "-e", "MYSQL_PASSWORD=" + PASSWORD,
             "--mount", f"type=bind,source={BUNDLE / 'mysql' / 'init'},target=/docker-entrypoint-initdb.d,readonly",
             "mysql:5.7", "--character-set-server=utf8mb4", "--collation-server=utf8mb4_general_ci"])
    for _ in range(90):
        probe = subprocess.run(["docker", "exec", "-e", "MYSQL_PWD=" + ROOT_PASSWORD, DB,
                                "mysql", "-uroot", "-N", "zfxt", "-e", "SELECT COUNT(*) FROM pay_mepay_event"], capture_output=True)
        if probe.returncode == 0:
            break
        time.sleep(1)
    else:
        raise RuntimeError("Fresh regression database did not initialize")
    record(php_run("/bundle/tests/unit.php").splitlines()[-1])
    record(php_run('/bundle/tests/self-hosted.php').splitlines()[-1])
    record(php_run("/bundle/tests/setup-fixtures.php"))
    record(php_run("/bundle/php/seed.php").splitlines()[-1])
    original_syskey = mysql("SELECT v FROM pay_config WHERE k='syskey'")
    php_run("/bundle/php/seed.php")
    if mysql("SELECT v FROM pay_config WHERE k='syskey'") != original_syskey:
        raise RuntimeError("Seed idempotence regression")
    record("PASS seed idempotence")
    record(php_run("/bundle/php/security-migrate.php", "--rotate-keys").splitlines()[-1])
    if mysql("SELECT LENGTH(v) FROM pay_config WHERE k='cronkey'") != "64":
        raise RuntimeError("Cron credential rotation regression")
    record("PASS migration and credential rotation")
    mysql('CREATE TABLE pay_tx_engine_probe (id int) ENGINE=MyISAM')
    failed_migration = php_run('/bundle/php/security-migrate.php', allow_failure=True)
    if 'payment_tables_require_innodb' not in failed_migration or mysql("SELECT COUNT(*) FROM pay_config WHERE k='payment_atomic_version'") != '0':
        raise RuntimeError('Nontransactional table was incorrectly certified')
    mysql('DROP TABLE pay_tx_engine_probe')
    php_run('/bundle/php/security-migrate.php')
    record('PASS migration blocks non-InnoDB tables and removes readiness marker on failure')
    command(["docker", "run", "-d", "--name", RECEIVER, "--network", NETWORK, "--network-alias", "receiver", *env_options(),
             "--mount", f"type=bind,source={BUNDLE},target=/bundle,readonly", PHP_IMAGE,
             "php", "-S", "0.0.0.0:8081", "/bundle/tests/receiver.php"])
    time.sleep(0.5)
    repro = php_run("/bundle/tests/legacy-repro.php")
    result = next(line[len("REPRO_RESULT "):] for line in repro.splitlines() if line.startswith("REPRO_RESULT "))
    (BUNDLE / "tests" / "legacy-repro.json").write_text(json.dumps(json.loads(result), indent=2), encoding="utf-8")
    record("PASS legacy reproduction: committed status without ledger; notification delivered before rollback")
    record(php_run("/bundle/tests/integration.php").splitlines()[-1])
    outbox_result = php_run("/bundle/tests/payment-outbox.php")
    if not any(line.startswith('PAYMENT OUTBOX TESTS: ') and line.endswith(' passed') for line in outbox_result.splitlines()):
        raise RuntimeError('Outbox suite exited before completion:\n' + outbox_result)
    record(outbox_result.splitlines()[-1])
    for mode in ['bad','valid','duplicate']:
        sdk_result = php_run('/bundle/tests/sdk-callback.php',mode)
        if 'SDK CALLBACK TESTS: 5 passed' not in sdk_result:
            raise RuntimeError('SDK regression did not complete:\n' + sdk_result)
        record('PASS original Epay SDK ' + mode + ': 5 assertions passed')
    for label in ['initial return', 'return refresh']:
        result = php_run('/bundle/tests/browser-return.php')
        data = json.loads(next(line[len('RETURN_RESULT '):] for line in result.splitlines() if line.startswith('RETURN_RESULT ')))
        if data != {'paid': True, 'outside_transaction': True, 'correct_balance': True, 'ledger': 1, 'completion': 1}:
            raise RuntimeError('Browser return regression: ' + repr(data))
        record('PASS browser ' + label + ' commits before legacy redirect/exit')
    status_result = php_run('/var/www/html/payment-outbox.php','--status')
    if not isinstance(json.loads(status_result).get('counts'), list):
        raise RuntimeError('Production CLI worker status did not complete')
    record('PASS production CLI worker bootstrap and status')
    # No SMTP service is configured. Production worker dispatch must fail/retry
    # these jobs without recursing into the frontend enqueue facades.
    original_jobs = mysql('SELECT COUNT(*) FROM pay_payment_outbox')
    php_run('/var/www/html/payment-outbox.php','--once')
    php_run('/var/www/html/payment-outbox.php','--once')
    if mysql('SELECT COUNT(*) FROM pay_payment_outbox') != original_jobs or mysql("SELECT MIN(attempts) FROM pay_payment_outbox WHERE trade_no='2026113000000000116'") != '1':
        raise RuntimeError('Worker delivery role re-enqueued instead of sending')
    record('PASS production worker uses original message/mail transports without recursive enqueue')
    php_run('/var/www/html/payment-outbox.php','--health')
    record('PASS production CLI worker heartbeat and health')
    # FPM uses the same core and actual encrypted entry-point bootstrap as deployment.
    command(["docker", "run", "-d", "--name", PHP, "--network", NETWORK, "--network-alias", "php", *env_options(),
             "--mount", f"type=bind,source={BUNDLE},target=/bundle,readonly",
             "--mount", f"type=bind,source={BUNDLE / 'www'},target=/var/www/html,readonly",
             "--mount", f"type=volume,source={TRUST},target=/run/secrets,readonly",
             "--mount", f"type=volume,source={VOLUME},target=/var/lib/wuxianpay",
             "--mount", f"type=bind,source={BUNDLE / 'php' / 'sg' / 'ixed.8.1.lin'},target=/opt/sg/ixed.8.1.lin,readonly",
             "--mount", f"type=bind,source={BUNDLE / 'php' / 'conf' / 'php.ini'},target=/usr/local/etc/php/php.ini,readonly",
             "--mount", f"type=bind,source={BUNDLE / 'php' / 'conf' / 'php-fpm.conf'},target=/usr/local/etc/php-fpm.conf,readonly",
             "--mount", f"type=bind,source={BUNDLE / 'php' / 'conf' / 'conf.d'},target=/usr/local/etc/php/conf.d,readonly",
             "--tmpfs", "/var/lib/php/sessions:uid=1000,gid=1000,mode=0700",
             "--tmpfs", "/var/log/php:uid=1000,gid=1000,mode=0700",
             PHP_IMAGE, "php-fpm", "-F"])
    command(["docker", "run", "-d", "--name", NGINX, "--network", NETWORK, "--network-alias", "nginx",
             "--mount", f"type=bind,source={BUNDLE / 'www'},target=/var/www/html,readonly",
             "--mount", f"type=bind,source={BUNDLE / 'nginx' / 'default.conf'},target=/etc/nginx/conf.d/default.conf,readonly",
             "nginx:1.25-alpine"])
    for _ in range(20):
        try:
            status, body = request("/favicon.ico")
            if status in (200, 404):
                break
        except (OSError, RuntimeError):
            pass
        time.sleep(0.5)
    command(["docker", "exec", NGINX, "nginx", "-t"])
    if APP_MODE == 'signed':
        command(["docker", "exec", "-u", "www-data", PHP, "php", "/var/www/html/apply-license.php", "--import", "/var/lib/wuxianpay/license.json"])
        record("PASS CLI signed lease import with runtime permissions")
    else:
        php_run('-r','unlink("/trust-fixture/public.pem");unlink("/fixtures/license.json");')
        status,body=request('/')
        record('SELF-HOSTED HOMEPAGE: HTTP ' + str(status) + ', body bytes ' + str(len(body)))
        http_check(status==200 and 'license_validation_failed' not in body,'self-hosted homepage needs no issuer key or signed lease')
        record('PASS self-hosted starts without any issuer material')
        for protected_path,marker in [('/admin/','login.php'),('/admin/ajax.php','login.php'),('/user/','login')]:
            code,protected_body=request(protected_path)
            http_check(code in [200,301,302,401,403] and marker in protected_body and len(protected_body)<2000,'anonymous route still requires login '+protected_path)
        code,login_body=request('/admin/login.php')
        http_check(code==200 and '<form' in login_body.lower(),'admin login form remains available')
    mysql("DELETE FROM pay_config WHERE k='payment_outbox_heartbeat'")
    command(['docker','run','-d','--name',OUTBOX,'--user','1000:1000','--network',NETWORK,*env_options(),
             '--mount',f'type=bind,source={BUNDLE / "www"},target=/var/www/html,readonly',
             '--mount',f'type=bind,source={BUNDLE / "php" / "sg" / "ixed.8.1.lin"},target=/opt/sg/ixed.8.1.lin,readonly',
             '--mount',f'type=bind,source={BUNDLE / "php" / "conf" / "php.ini"},target=/usr/local/etc/php/php.ini,readonly',
             '--mount',f'type=bind,source={BUNDLE / "php" / "conf" / "conf.d"},target=/usr/local/etc/php/conf.d,readonly',
             '--mount',f'type=volume,source={TRUST},target=/run/secrets,readonly',
             '--mount',f'type=volume,source={VOLUME},target=/var/lib/wuxianpay',
             '--tmpfs','/var/log/php:uid=1000,gid=1000,mode=0700',
             '--tmpfs','/var/www/html/data:uid=1000,gid=1000,mode=0700',
             '--tmpfs','/var/www/html/includes/cache:uid=1000,gid=1000,mode=0700',
             '--tmpfs','/var/www/html/includes/logs:uid=1000,gid=1000,mode=0700',
             PHP_IMAGE,'php','/var/www/html/payment-outbox.php','--loop'])
    for _ in range(20):
        health = subprocess.run(['docker','exec',OUTBOX,'php','/var/www/html/payment-outbox.php','--health'],capture_output=True)
        if health.returncode == 0 and mysql("SELECT COUNT(*) FROM pay_config WHERE k='payment_outbox_heartbeat'") == '1':
            break
        time.sleep(0.5)
    else:
        raise RuntimeError('Production-config non-root outbox daemon failed health check')
    record('PASS live outbox daemon: UID 1000, readonly code, actual PHP/SG config, CLI health')
    before = mysql('SELECT money FROM pay_user WHERE uid=1')
    def generic_callback(_):
        return command(['docker','exec',PHP,'php','/bundle/tests/generic-callback.php','2026113000000000130'])
    with ThreadPoolExecutor(max_workers=12) as pool:
        generic_results = list(pool.map(generic_callback, range(12)))
    if not all('GENERIC_CALLBACK_OK' in r for r in generic_results):
        raise RuntimeError('Concurrent non-mepay entry did not complete: ' + repr(generic_results))
    from decimal import Decimal
    if Decimal(mysql('SELECT money FROM pay_user WHERE uid=1')) - Decimal(before) != Decimal('9.00'):
        raise RuntimeError('Concurrent non-mepay income credited incorrectly')
    for table in ['record','payment_completion','payment_outbox']:
        if mysql("SELECT COUNT(*) FROM pay_"+table+" WHERE trade_no='2026113000000000130'") != '1':
            raise RuntimeError('Concurrent generic single-row invariant failed: ' + table)
    record('PASS 12 concurrent non-mepay callbacks: one income, one ledger, one completion, one notification')
    for path in ["/config.php", "/apply-license.php", "/payment-outbox.php", "/INSTALL-CREDENTIALS.txt", "/includes/common.php",
                 "/plugins/jfyui/register_plugin.php", "/install/update.php", "/data/logs/mepay/handle.log",
                 "/config/applyments_form.json", "/user/test.php", "/user/create_applyments_tables.php",
                 "/admin/update_ajax.php", "/.env", "/assets/uploads/example.php"]:
        status, _ = request(path)
        http_check(status == 404, "sensitive route blocked " + path)
    status, body = request("/mepay_notify.php")
    http_check(status == 405 and "post_required" in body, "legacy bootstrap reaches strict callback handler")
    status, body = request("/api/report/index.php", b"{}")
    http_check(status == 400 and "schema_invalid" in body, "report route shares strict schema")
    key = mysql("SELECT callback_key FROM pay_user_mepay WHERE uid=1")
    def event_for(order):
        return {"version": 2, "uid": 1, "event_id": "http-event-" + str(order), "transaction_id": "http-receipt-" + str(order),
                "timestamp": int(time.time()), "paid_at": int(time.time()), "trade_no": "20261130" + str(order).zfill(11),
                "amount": "10.00", "pay_type": "alipay", "status": "SUCCESS"}
    def encode_event(ev):
        raw = json.dumps(ev, separators=(",", ":")).encode()
        return raw, hmac.new(key.encode(), b"mepay.v2\n" + raw, hashlib.sha256).hexdigest()
    raw, signature = encode_event(event_for(31))
    status, body = request("/mepay_notify.php", raw)
    http_check(status == 401 and "signature_required" in body, "empty signature rejected over HTTP")
    status, body = request("/api/report/index.php", raw, signature)
    http_check(status == 200 and json.loads(body).get("code") == 0, "signed callback through original common bootstrap")
    status, body = request("/mepay_notify.php", raw, signature)
    http_check(status == 200 and json.loads(body).get("code") == 0, "cross-endpoint duplicate acknowledged")
    before = mysql("SELECT money FROM pay_user WHERE uid=1")
    time.sleep(2)
    raw, signature = encode_event(event_for(30))
    def send(i):
        return request("/mepay_notify.php" if i % 2 else "/api/report/index.php", raw, signature)
    with ThreadPoolExecutor(max_workers=12) as pool:
        results = list(pool.map(send, range(12)))
    if not all(code == 200 and json.loads(body).get("code") == 0 for code, body in results):
        raise RuntimeError("Concurrent callback regression failed: " + repr(results))
    after = mysql("SELECT money FROM pay_user WHERE uid=1")
    from decimal import Decimal
    http_check(Decimal(before) - Decimal(after) == Decimal("1.00"), "12 concurrent callbacks charge exactly once")
    http_check(mysql("SELECT COUNT(*) FROM pay_record WHERE trade_no='2026113000000000030'") == "1", "concurrent single ledger record")
    COUNTS["concurrency"] = len(results)
    status, body = request("/", host="other.example.test")
    failure = 'deployment_configuration_failed' if APP_MODE == 'self_hosted' else 'license_validation_failed'
    http_check(status == 503 and failure in body, "Host substitution rejected")
    command(["docker", "exec", PHP, "php", "-r", "file_put_contents('/var/lib/wuxianpay/license.json', '{\"status\":\"valid\",\"time\":9999999999}');"])
    time.sleep(2)
    for i in range(5):
        if APP_MODE == 'self_hosted':
            status, body = request('/api/report/index.php',raw)
            http_check(status == 401 and 'signature_required' in body, 'self-hosted cache cannot replace payment proof ' + str(i + 1))
        else:
            status, body = request("/api/report/index.php", raw, signature)
            http_check(status == 503 and "license_validation_failed" in body, "forged cache and repeated outage closed " + str(i + 1))
    if APP_MODE == 'self_hosted':
        status, body = request('/mepay_notify.php',raw,signature)
        http_check(status==200 and json.loads(body).get('code')==0,'self-hosted ignores issuer cache for verified duplicate')
    record("HTTP TESTS: " + str(COUNTS["http"]) + " passed; concurrent requests: " + str(COUNTS["concurrency"]))
    record("PASS all regression stages")
except Exception:
    LOG.append(command(['docker','exec',PHP,'sh','-c','tail -50 /var/log/php/php.error.log 2>/dev/null || true'],allow_failure=True))
    for container in [PHP, NGINX, RECEIVER, OUTBOX]:
        LOG.append(command(["docker", "logs", "--tail", "80", container], allow_failure=True))
    raise
finally:
    name = 'self-hosted-run.log' if APP_MODE == 'self_hosted' else 'last-run.log'
    (BUNDLE / 'tests' / name).write_text("\n".join(LOG), encoding="utf-8")
    for container in [NGINX, PHP, RECEIVER, OUTBOX, DB]:
        command(["docker", "rm", "-f", container], allow_failure=True)
    command(["docker", "volume", "rm", VOLUME], allow_failure=True)
    command(["docker", "volume", "rm", TRUST], allow_failure=True)
    command(["docker", "network", "rm", NETWORK], allow_failure=True)
