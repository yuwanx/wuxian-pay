"""Offline checks for downloadable SDK packages. Python standard library only."""
from pathlib import Path
import argparse
import base64
import io
import re
import subprocess
import sys
import zipfile


def der_items(raw):
    def item(data, offset):
        if offset + 2 > len(data):
            raise ValueError("DER length")
        tag, size = data[offset], data[offset + 1]
        start = offset + 2
        if size & 0x80:
            count = size & 0x7f
            if not 1 <= count <= 4 or start + count > len(data):
                raise ValueError("DER length")
            size = int.from_bytes(data[start:start + count], "big")
            start += count
        end = start + size
        if end > len(data):
            raise ValueError("DER size")
        return tag, data[start:end], end
    tag, content, end = item(raw, 0)
    if tag != 0x30 or end != len(raw):
        raise ValueError("DER sequence")
    result, position = [], 0
    while position < len(content):
        kind, value, position = item(content, position)
        result.append((kind, value))
    return result


def private_der(raw):
    try:
        items = der_items(raw)
    except (ValueError, IndexError):
        return False
    # PKCS#1 RSA private key: version plus eight RSA integers.
    if len(items) >= 9 and all(tag == 0x02 for tag, _ in items[:9]):
        return items[0][1] in (b"\0", b"\1") and len(items[1][1]) >= 64 and len(items[3][1]) >= 32
    # SEC1 EC private key: version, scalar, optional parameters/public key.
    if len(items) >= 2 and items[0] == (0x02, b"\1") and items[1][0] == 0x04:
        return 16 <= len(items[1][1]) <= 132
    # PKCS#8 wraps a private key in an algorithm identifier and OCTET STRING.
    if len(items) >= 3 and items[0][0] == 0x02 and items[1][0] == 0x30 and items[2][0] == 0x04:
        return private_der(items[2][1])
    return False


def configuration(text):
    result = {}
    patterns = (
        r"\[\s*['\"](?P<field>[A-Za-z_][A-Za-z0-9_]*)['\"]\s*\]\s*=\s*(?P<q>['\"])(?P<value>.*?)(?P=q)",
        r"['\"](?P<field>[A-Za-z_][A-Za-z0-9_]*)['\"]\s*=>\s*(?P<q>['\"])(?P<value>.*?)(?P=q)",
    )
    for pattern in patterns:
        for match in re.finditer(pattern, text, re.S):
            if match["field"] in result:
                raise ValueError("Duplicate configuration field")
            result[match["field"]] = match["value"]
    return result


def check(root, git_ref=None):
    failures = []
    packages = (
        ("SDK.zip", "lib/epay.config.php", {"apiurl", "pid", "key"}),
        ("SDK_2.0.zip", "SDK/lib/epay.config.php", {"apiurl", "pid", "platform_public_key", "merchant_private_key"}),
    )

    def inspect(name, data, depth=0):
        for match in re.finditer(rb"(?<![A-Za-z0-9+/])[A-Za-z0-9+/]{64,}={0,2}(?![A-Za-z0-9+/=])", data):
            if len(match.group()) > 30000:
                continue
            try:
                raw = base64.b64decode(match.group(), validate=True)
            except ValueError:
                continue
            if private_der(raw):
                failures.append(name + ": private key material")
        if private_der(data):
            failures.append(name + ": DER private key")
        stream = io.BytesIO(data)
        if zipfile.is_zipfile(stream):
            if depth >= 5:
                failures.append(name + ": archive depth requires review")
                return
            with zipfile.ZipFile(stream) as archive:
                for member in archive.infolist():
                    if member.is_dir():
                        continue
                    if member.file_size > 50 * 1024 * 1024:
                        failures.append(name + ": oversized member requires review")
                        continue
                    inspect(name + "!" + member.filename, archive.read(member), depth + 1)

    for filename, entry, expected in packages:
        path = root / "www/assets/files" / filename
        if git_ref:
            raw_package = subprocess.check_output(["git", "show", git_ref + ":www/assets/files/" + filename], cwd=root)
        else:
            raw_package = path.read_bytes()
        with zipfile.ZipFile(io.BytesIO(raw_package)) as archive:
            if archive.testzip() is not None:
                failures.append(filename + ": invalid archive checksum")
            values = configuration(archive.read(entry).decode("utf-8-sig"))
            if set(values) != expected:
                failures.append(filename + ": configuration fields require review")
            for field, value in values.items():
                allowed = {"", "https://pay.example.invalid/"} if field == "apiurl" else {""}
                if value not in allowed:
                    failures.append(filename + ": " + field + " must use an empty/template value")
        inspect(filename, raw_package)
    for message in failures:
        print("FAIL " + message)
    if not failures:
        print("PACKAGE CHECKS: 2 packages passed")
    return 1 if failures else 0


if __name__ == "__main__":
    parser = argparse.ArgumentParser()
    parser.add_argument("--root", type=Path, default=Path(__file__).resolve().parents[1])
    parser.add_argument("--git-ref", help="Inspect package bytes from a Git revision")
    parser.add_argument("--all-history", action="store_true", help="Check all ancestors of the supplied revision")
    options = parser.parse_args()
    if options.all_history:
        if not options.git_ref:
            parser.error("--all-history requires --git-ref")
        revisions = subprocess.check_output(["git", "rev-list", options.git_ref], cwd=options.root, text=True).splitlines()
        for revision in revisions:
            if check(options.root, revision):
                sys.exit(1)
        print("PACKAGE HISTORY CHECKS: " + str(len(revisions)) + " commits passed")
        sys.exit(0)
    sys.exit(check(options.root, options.git_ref))
