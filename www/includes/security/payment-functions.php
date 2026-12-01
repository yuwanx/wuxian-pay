<?php
declare(strict_types=1);
namespace {
    require_once __DIR__ . '/PaymentCompletion.php';
    require_once __DIR__ . '/PaymentOutbox.php';
    require_once __DIR__ . '/LegacyHttp.php';

    // SourceGuardian retains existing user-defined symbols. Preserve every unrelated
    // original helper while routing payment admission through an explicit transaction.
    function processNotify($order, $api_trade_no, $buyer = null, $bill_trade_no = null, $bill_mch_trade_no = null, $end_time = null) {
        return \lib\security\PaymentCompletion::complete(true, $order, $api_trade_no, $buyer, $bill_trade_no, $bill_mch_trade_no, $end_time);
    }
    function processReturn($order, $api_trade_no = null, $buyer = null, $bill_trade_no = null, $bill_mch_trade_no = null, $end_time = null) {
        return \lib\security\PaymentCompletion::complete(false, $order, $api_trade_no, $buyer, $bill_trade_no, $bill_mch_trade_no, $end_time);
    }
    if (!defined('PAYMENT_OUTBOX_DELIVERY')) {
        function do_notify($url) { return \lib\security\PaymentOutbox::merchant((string) $url); }
        function send_mail($to, $sub, $msg) {
            \lib\security\PaymentOutbox::enqueue('mail', ['to' => $to, 'subject' => $sub, 'body' => $msg]);
            return true;
        }
    }
    function get_curl($url, $post = 0, $referer = 0, $cookie = 0, $header = 0, $ua = 0, $nobaody = 0, $addheader = 0, $location = 0) {
        return \lib\security\LegacyHttp::request($url, $post, $referer, $cookie, $header, $ua, $nobaody, $addheader, $location);
    }
}
namespace lib {
    // Fail before the old status commit if a hidden/third-party caller still invokes
    // the legacy static method directly. All supported entry points use the facade.
    function function_exists($function): bool {
        if ($function === 'log_payment_action') { \lib\security\PaymentContext::guardLegacyEntry(); }
        return \function_exists($function);
    }
    function processOrder($order, $notify = true) {
        if (!\lib\security\PaymentContext::active()) { throw new \RuntimeException('atomic_payment_entry_required'); }
        return \processOrder($order, $notify);
    }
}
