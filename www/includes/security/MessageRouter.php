<?php
declare(strict_types=1);
namespace lib\security;
require_once __DIR__ . '/PaymentOutbox.php';

/** Decide recipients using local state only; transport/templates execute in the worker. */
final class MessageRouter
{
    public static function call(string $method, array $args): bool
    {
        PaymentOutbox::enqueue('message_call', ['method' => $method, 'args' => $args]);
        return true;
    }
    public static function send($scene, $uid, $param): bool
    {
        global $DB, $conf;
        if (!is_string($scene) || !is_array($param)) { throw new \InvalidArgumentException('message_arguments_invalid'); }
        $all = in_array($scene, ['complain', 'mchrisk'], true);
        $switch = static fn(string $s) => (int) ($conf['msgconfig_' . $s] ?? 0);
        $global = static function (string $s) use ($conf, $param, $switch): void {
            $v = $switch($s);
            $receiver = ($conf['mail_recv'] ?? '') ?: ($conf['mail_name'] ?? '');
            if ($v === 1 && $receiver !== '') {
                self::call('send_mail_msg', [preg_replace('/_all$/', '', $s), $receiver, $param]);
            } elseif ($v === 2 && !empty($conf['msgrobot_url'])) {
                self::call('send_robot_msg', [preg_replace('/_all$/', '', $s), $conf['msgrobot_url'], $param, true]);
            } elseif ($v === 3 && !empty($conf['msgrobot_phone']) && !empty($conf['sms_tpl_complain'])) {
                PaymentOutbox::enqueue('sms', ['phone' => $conf['msgrobot_phone'], 'template' => $conf['sms_tpl_complain'], 'params' => ['code' => $param['trade_no'] ?? '']]);
            }
        };
        if ((int) $uid === 0) { $global($all ? $scene . '_all' : $scene); return true; }
        $row = $DB->find('user', 'phone,email,wx_uid,msgconfig,voice_order,voice_devid', ['uid' => (int) $uid]);
        if (!$row) { return false; }
        $cfg = @unserialize((string) ($row['msgconfig'] ?? ''), ['allowed_classes' => false]);
        if (!is_array($cfg)) { $cfg = []; }
        // Consume scalar routing fields only; never re-serialize untrusted objects.
        foreach ($cfg as $k => $v) { if (!is_scalar($v) && $v !== null) { unset($cfg[$k]); } }
        if ($scene === 'order' && (float) ($cfg['order_money'] ?? 0) > 0 && (float) ($param['money'] ?? 0) < (float) $cfg['order_money']) { return false; }
        if ($scene === 'balance') { $param['msgmoney'] = $cfg['balance_money'] ?? 0; }
        if ((int) ($conf['voicenotice'] ?? 0) === 1 && $scene === 'order' && (int) $row['voice_order'] === 1 &&
            ($param['name'] ?? '') !== '付款码收款' && !empty($row['voice_devid'])) {
            self::call('send_voice', [$row['voice_devid'], $param['type'] ?? '', $param['money'] ?? '0.00']);
        }
        $route = (int) ($cfg[$scene] ?? 0);
        if ($route === 1 && !empty($row['wx_uid'])) { self::call('send_wechat_tplmsg', [$scene, $row['wx_uid'], $param]); }
        if ($route === 2 && !empty($row['email']) && $switch($scene) === 1) { self::call('send_mail_msg', [$scene, $row['email'], $param]); }
        if ($route === 3 && !empty($row['phone'])) {
            $tpl = $scene === 'balance' ? ($conf['sms_tpl_balance'] ?? '') : ($scene === 'complain' ? ($conf['sms_tpl_complain'] ?? '') : '');
            if ($tpl !== '') { PaymentOutbox::enqueue('sms', ['phone' => $row['phone'], 'template' => $tpl,
                'params' => ['code' => $scene === 'balance' ? $param['msgmoney'] : ($param['trade_no'] ?? '')]]); }
        }
        if ($route === 4 && !empty($cfg['msgrobot_url']) && $switch($scene) === 1) { self::call('send_robot_msg', [$scene, $cfg['msgrobot_url'], $param]); }
        if ($scene === 'group') {
            if ($switch('group') === 1 && !empty($row['email'])) { self::call('send_mail_msg', [$scene, $row['email'], $param]); }
            if (!empty($conf['sms_tpl_group']) && !empty($row['phone'])) { PaymentOutbox::enqueue('sms', ['phone' => $row['phone'], 'template' => $conf['sms_tpl_group'], 'params' => ['code' => $param['group'] ?? '']]); }
        }
        if ($all) { $global($scene . '_all'); }
        return true;
    }
}
