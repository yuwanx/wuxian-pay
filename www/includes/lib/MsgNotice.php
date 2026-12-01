<?php
declare(strict_types=1);
namespace lib;
if (defined('PAYMENT_OUTBOX_DELIVERY')) {
    require_once dirname(__DIR__) . '/legacy/MsgNotice.php';
} else {
    require_once dirname(__DIR__) . '/security/MessageRouter.php';
    class MsgNotice
    {
        public static function send($scene, $uid, $param) { return \lib\security\MessageRouter::send($scene, $uid, $param); }
        public static function send_voice($devid, $type, $money) { return \lib\security\MessageRouter::call('send_voice', [$devid, $type, $money]); }
        public static function send_wechat_tplmsg($scene, $openid, $param) { return \lib\security\MessageRouter::call('send_wechat_tplmsg', [$scene, $openid, $param]); }
        public static function robot_webhook($url, $title, $content, $admin = false) { return \lib\security\MessageRouter::call('robot_webhook', [$url, $title, $content, $admin]); }
    }
}
