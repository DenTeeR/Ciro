<?php
// TetraPay's payment.paid webhook (درگاه ارزی ریالی تتراپی): a server-to-server
// POST signed with X-TetraPay-Signature (see tetrapay_signature_ok()). Its
// address travels with every invoice, so nothing is registered by hand.
//
// The body only names the order; TetraPay's own verify is asked before
// anything is credited, through tetrapay_settle() - the same function the
// customer's return and cronbot/tetrapay.php use, which claims the row first.
//
// Anything but 2xx is sent again for four hours, which is what a moment its
// API could not be asked needs (503); what is settled or ignored gets 200.
ini_set('error_log', 'error_log');
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../jdf.php';
require_once __DIR__ . '/../botapi.php';
require_once __DIR__ . '/../Marzban.php';
require_once __DIR__ . '/../function.php';
require_once __DIR__ . '/../keyboard.php';
require_once __DIR__ . '/../panels.php';
require __DIR__ . '/../vendor/autoload.php';

// TetraPay hangs up after ten seconds; building a service on a slow panel can
// take longer, and has to finish
ignore_user_abort(true);
$ManagePanel = new ManagePanel();
$setting = select("setting", "*");
$textbotlang = languagechange(null, 'fa');

$respond = function ($code, $msg) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => $msg]);
};
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    $respond(405, 'POST only');
    return;
}
$raw = (string) file_get_contents('php://input');
if (!tetrapay_signature_ok($raw, $_SERVER['HTTP_X_TETRAPAY_SIGNATURE'] ?? '', tetrapay_setting('tetrapay_webhook_secret'))) {
    error_log('tetrapay webhook: rejected - ' . (tetrapay_setting('tetrapay_webhook_secret') === '' ? 'the webhook key is not set in the bot' : 'the signature does not match the webhook key'));
    $respond(401, 'invalid signature');
    return;
}
$data = json_decode($raw, true);
if (!is_array($data)) {
    $respond(400, 'invalid json');
    return;
}
// a sandbox payment has no money behind it: only a bot pointed at the sandbox
// (TETRAPAY_API_BASE) may act on one
if (($data['event'] ?? '') !== 'payment.paid' || (!empty($data['sandbox']) && !defined('TETRAPAY_API_BASE'))) {
    $respond(200, 'ignored');
    return;
}
$order_id = (string) ($data['order_id'] ?? '');
$row = $order_id !== '' ? select("Payment_report", "*", "id_order", $order_id, "select") : false;
if (!is_array($row) || ($row['Payment_Method'] ?? '') !== 'tetrapay' || tetrapay_row_token($row) !== (string) ($data['token'] ?? '')) {
    // not an invoice of this bot - acknowledged, so it is not sent again
    error_log("tetrapay webhook: no order {$order_id} with this token here");
    $respond(200, 'unknown order');
    return;
}
if ($row['payment_Status'] === 'paid') {
    $respond(200, 'already paid');
    return;
}
$v = tetrapay_verify(tetrapay_row_token($row));
if (!is_array($v)) {
    error_log("tetrapay webhook: could not verify order {$order_id} - asking for a retry");
    $respond(503, 'retry later');
    return;
}
$respond(200, tetrapay_settle($row, $v));
