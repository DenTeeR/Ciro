<?php
// Where a customer's browser lands after TetraPay (درگاه ارزی ریالی تتراپی),
// for an account registered with a website instead of the bot. The token and
// status TetraPay adds to the address are never read: the order's own token is
// asked about, and only TetraPay's answer settles it - see tetrapay_settle().
ini_set('error_log', 'error_log');
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../jdf.php';
require_once __DIR__ . '/../botapi.php';
require_once __DIR__ . '/../Marzban.php';
require_once __DIR__ . '/../function.php';
require_once __DIR__ . '/../keyboard.php';
require_once __DIR__ . '/../panels.php';
require __DIR__ . '/../vendor/autoload.php';

// closing the page must not stop a payment half way through its delivery
ignore_user_abort(true);
$ManagePanel = new ManagePanel();
$setting = select("setting", "*");
$textbotlang = languagechange(null, 'fa');

// only the id itself, whatever TetraPay appended to the address after it
$order_id = preg_match('/^[a-f0-9]{10}/', (string) ($_GET['order'] ?? ''), $m) ? $m[0] : '';
$row = $order_id !== '' ? select("Payment_report", "*", "id_order", $order_id, "select") : false;
if (!is_array($row) || ($row['Payment_Method'] ?? '') !== 'tetrapay') {
    payment_result_page('notfound', lang_tab_texts('fa'), $order_id);
    return;
}
$lang = (string) (select("user", "lang", "id", $row['id_user'], "select")['lang'] ?? 'fa') ?: 'fa';
payment_result_page(tetrapay_return_state($row), payer_texts($row['id_user']), $order_id, $row['price'], $lang);
