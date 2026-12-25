<?php
// 💳 What a gateway shows its customer can be reworded in 🎨: its name, its
// invoice and the button under it - tried on FrenzyEx, tap by tap, then every
// other gateway is checked for having a place for its invoice at all.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$log = getenv('RIG_LOG');
$pdo = new PDO('mysql:host=' . getenv('DB_HOST') . ';dbname=' . getenv('DB_NAME') . ';charset=utf8mb4', getenv('DB_USER'), getenv('DB_PASS'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$failed = 0;
$ok = function ($cond, $what) use (&$failed) {
    echo ($cond ? '  ✓ ' : '  ✗ ') . $what . "\n";
    $failed += $cond ? 0 : 1;
};
// every message the bot sent for one tap or text: [text, buttons]
$do = function (...$a) use ($log, $pdo) {
    $pdo->exec("UPDATE user SET message_count = '0'");
    $n = is_file($log) ? count(file($log)) : 0;
    shell_exec('php ' . escapeshellarg(__DIR__ . '/tap.php') . ' ' . implode(' ', array_map('escapeshellarg', $a)) . ' 2>&1');
    $out = [];
    foreach (array_slice(is_file($log) ? file($log) : [], $n) as $l) {
        $p = json_decode($l, true)['p'] ?? [];
        $kb = json_decode((string) ($p['reply_markup'] ?? ''), true)['inline_keyboard'] ?? [];
        $out[] = [(string) ($p['text'] ?? $p['caption'] ?? ''), array_merge([], ...array_map('array_values', $kb))];
    }
    return $out;
};
$find = function (array $msgs, callable $f) {
    foreach ($msgs as [$t, $btns]) {
        foreach ($btns as $b) {
            if ($f($b, $t)) {
                return [$t, $b];
            }
        }
    }
    return null;
};
$pdo->prepare("INSERT INTO PaySetting (NamePay, ValuePay) VALUES (?, ?) ON DUPLICATE KEY UPDATE ValuePay = VALUES(ValuePay)")->execute(['frenzyex_api_key', 'fx_rig']);
$pdo->prepare("INSERT INTO PaySetting (NamePay, ValuePay) VALUES (?, ?) ON DUPLICATE KEY UPDATE ValuePay = VALUES(ValuePay)")->execute(['frenzyexstatus', 'onfrenzyex']);
// off: nothing of it to change, and the way to turn it on
$has = fn(array $msgs, $cb) => $find($msgs, fn($b) => ($b['callback_data'] ?? '') === $cb) !== null;
$says = fn(array $msgs, $w) => str_contains(implode("\n", array_column($msgs, 0)), $w);
$fxText = 'bt_edit|fa|users.Balance.frenzyexInvoiceCreated';
$pdo->exec("UPDATE PaySetting SET ValuePay = 'offfrenzyex' WHERE NamePay = 'frenzyexstatus'");
$page = $do('1000', 'cb', 'bt_group|fa|x:topup:invoice', '63');
$ok(!$has($page, $fxText) && $has($page, 'bt_edit|fa|users.Balance.tetrapayInvoiceCreated'), 'the invoices page has the gateway that is on, not the one that is off');
$ok($says($page, '💳 درگاه‌های پرداخت') && $says($page, 'FrenzyEx'), '... and says which are off and where to turn them on');
$page = $do('1000', 'cb', 'topupgwgrp:fa:rialforex', '63');
$ok(!$has($page, 'topupgw:fa:frenzyex') && $has($page, 'topupgw:fa:tetrapay') && $says($page, 'FrenzyEx'), '... the same in the list of gateways');
$ok(!$has($do('1000', 'cb', 'topupgwlist:fa', '63'), 'topupgw:fa:card'), '... card-to-card too');
foreach ([$fxText, 'topupgw:fa:frenzyex'] as $cb) {
    $page = $do('1000', 'cb', $cb, '63');
    $ok(count($page) === 1 && $says($page, 'خاموشه') && mb_strlen($page[0][0]) <= 200, "an old button to it ($cb) answers with a pop-up");
}
$pdo->exec("UPDATE PaySetting SET ValuePay = 'onfrenzyex' WHERE NamePay = 'frenzyexstatus'");
$before = $pdo->query("SELECT text_edit, topup_invoice_btnstyle, lang_gateways FROM setting LIMIT 1")->fetch(PDO::FETCH_ASSOC);
$pdo->exec("UPDATE setting SET lang_gateways = '{\"fa\":[\"frenzyex\"]}'");
$pdo->exec("UPDATE user SET lang = 'fa', roll_Status = 1, verify = 1 WHERE id = '2000'");
$invoice = function () use ($pdo, $do, $find) {
    $pdo->exec("UPDATE user SET step = 'get_step_payment', Processing_value = '50000', Processing_value_one = '0', Processing_value_tow = '0' WHERE id = '2000'");
    return $find($do('2000', 'cb', 'frenzyex', '70'), fn($b) => ($b['url'] ?? '') === 'https://fx.rig/checkout');
};

$inv = $invoice();
$ok($inv && str_contains($inv[0], '50,000') && !preg_match('/\{(invoice|price|minutes)\}/', $inv[0]), 'the invoice comes, with its numbers filled in');

// its own page leads to the text and to the button
$page = $do('1000', 'cb', 'topupgw:fa:frenzyex', '63');
$ok($has($do('1000', 'cb', 'bt_group|fa|x:topup:invoice', '63'), $fxText) && $has($page, $fxText), 'on: the invoice text is on both pages');
$ok($has($page, 'gwinvbtn:fa:frenzyex'), '... and the look of its buttons');

$do('1000', 'cb', 'btact|text|fa|users.Balance.frenzyexInvoiceCreated', '63');
$do('1000', 'text', 'فاکتور من {invoice} به مبلغ {price} تا {minutes} دقیقه، 50% هدیه');
$do('1000', 'cb', 'gwinvbtnrenpick:fa:frenzyex:pay', '63');
$do('1000', 'text', 'بزن بریم');
$inv = $invoice();
$ok($inv && preg_match('/^فاکتور من [0-9a-f]{10} به مبلغ 50,000 تا \d+ دقیقه، 50% هدیه/u', $inv[0]), 'the customer gets the admin\'s invoice text');
$ok($inv && $inv[1]['text'] === 'بزن بریم', '... and the admin\'s pay button');

// the gateway's name
$pick = $find($do('1000', 'cb', 'help_ren:gateway:fa', '63'), fn($b) => str_contains($b['text'], 'FrenzyEx'));
$do('1000', 'cb', (string) ($pick[1]['callback_data'] ?? ''), '63');
$do('1000', 'text', 'پرداخت ریالی سریع');
$list = $do('2000', 'cb', 'Add_Balance', '70');
$ok($find($list, fn($b) => str_contains($b['text'], 'پرداخت ریالی سریع')) !== null, 'the customer sees the new name of the gateway');
$ok($find($list, fn($b) => str_contains($b['text'], 'FrenzyEx')) === null, '... and not the old one');

// no gateway without a place for its invoice
chdir(getenv('RIG_DIR') . '/bot');
$_SERVER['SCRIPT_NAME'] = 'rig';
require_once 'config.php';
require_once 'function.php';
$fa = lang_tab_texts('fa');
$keys = array_column($fa['bottext']['items'], 'key');
$bad = [];
foreach (gateway_all_keys() as $g) {
    if ($g === 'paymentnotverify' || in_array('invoice', topup_gw_customizables($g), true)) {
        continue;
    }
    $k = topup_gw_invoice_text_key($g);
    if ($k === null || !in_array($k, $keys, true) || !isset(topup_invoice_btnstyle_items($g, $fa)['pay'])) {
        $bad[] = $g;
    }
}
$ok(!$bad, 'every gateway\'s invoice and pay button can be edited' . ($bad ? ': not ' . implode(', ', $bad) : ''));

// FrenzyEx's own range, 0.3 to 200 TRX - at the rig's 30,000 toman a TRX, with
// a tenth kept clear: 10,000 to 5,400,000
$set = fn($k, $v) => $pdo->prepare("INSERT INTO PaySetting (NamePay, ValuePay) VALUES (?, ?) ON DUPLICATE KEY UPDATE ValuePay = VALUES(ValuePay)")->execute([$k, $v]);
$limits = $pdo->query("SELECT NamePay, ValuePay FROM PaySetting WHERE NamePay IN ('minbalancefrenzyex', 'maxbalancefrenzyex')")->fetchAll(PDO::FETCH_KEY_PAIR);
$set('minbalancefrenzyex', '1000');
$set('maxbalancefrenzyex', '90000000');
$pays = function ($amount) use ($pdo, $do, $find) {
    $pdo->prepare("UPDATE user SET step = 'get_step_payment', Processing_value = ?, Processing_value_one = '0', Processing_value_tow = '0', short_ctx = NULL WHERE id = '2000'")->execute([$amount]);
    $GLOBALS['heard'] = $do('2000', 'cb', 'frenzyex', '70');
    return $find($GLOBALS['heard'], fn($b) => ($b['url'] ?? '') === 'https://fx.rig/checkout') !== null;
};
$told = fn() => $says($GLOBALS['heard'], '10,000') && $says($GLOBALS['heard'], '5,400,000');
$ok(!$pays('7000') && $told(), "less than FrenzyEx's payment page takes: no invoice, the customer is told the range");
$ok(!$pays('6000000') && $told(), '... and more than it takes');
$ok($pays('10000') && $pays('5400000'), '... its two ends are inside');
$ok($says($do('1000', 'cb', 'topupminmax:fa:frenzyex', '63'), 'کف خود FrenzyEx: 10,000'), "... and the admin's min/max screen shows it");
$set('frenzyex_min_trx', '۰٫۵');
$ok(!$pays('16000') && $pays('17000'), '... a minimum the admin changed, in Persian digits, is the one used');
$set('frenzyex_min_trx', '0');
$ok($pays('2000'), '... and 0 is none');
$set('frenzyex_min_trx', '0.3');
$down = getenv('RIG_DIR') . '/rates_down';
touch($down);
$ok($pays('7000'), 'no TRX price: only the admin\'s own range, as before');
unlink($down);
foreach ($limits as $k => $v) {
    $set($k, $v);
}

// Tronado takes 150,000 toman or more, for an order placed in TRX: worked out
// again at the price of the moment the customer opens its page
foreach (['statustronado' => 'ontronado', 'tronado_api_key' => 'tr_rig', 'tronado_wallet' => 'TRigWallet', 'tronado_min_amount' => '150000', 'minbalancetronado' => '1000', 'maxbalancetronado' => '5000000'] as $k => $v) {
    $was[$k] = $pdo->query("SELECT ValuePay FROM PaySetting WHERE NamePay = " . $pdo->quote($k))->fetchColumn();
    $set($k, $v);
}
$pdo->exec("UPDATE setting SET lang_gateways = '{\"fa\":[\"tronado\"]}'");
$order = getenv('RIG_DIR') . '/tronado_order.json';
$tron = function ($amount) use ($pdo, $do, $find, $order) {
    @unlink($order);
    $pdo->prepare("UPDATE user SET step = 'get_step_payment', Processing_value = ?, Processing_value_one = '0', Processing_value_tow = '0', short_ctx = NULL WHERE id = '2000'")->execute([$amount]);
    $GLOBALS['heard'] = $do('2000', 'cb', 'tronado', '70');
    return $find($GLOBALS['heard'], fn($b) => str_contains($b['url'] ?? '', 'startapp=rigtoken')) !== null;
};
$ok(!$tron('150000') && !is_file($order) && $says($GLOBALS['heard'], '155,000'), "Tronado's exact minimum: no order, the customer is told 155,000");
$ok($tron('155000') && json_decode(file_get_contents($order), true)['TronAmount'] * 83517 * 0.97 >= 150000, '... and that one is still over 150,000 with TRX 3% cheaper');
$ok($says($do('1000', 'cb', 'topupminmax:fa:tronado', '63'), '155,000'), "... and the admin's min/max screen says so");
$page = $do('1000', 'cb', 'gwset:fa:tronado', '63');
$ok($says($page, '150,000') && $says($page, '155,000'), '... with both figures on the settings of the gateway');
$list = json_encode(['inline_keyboard' => [[['text' => 't', 'callback_data' => 'tronado']], [['text' => 'c', 'callback_data' => 'cart_to_offline']]]]);
$ok(!str_contains(step_payment_for_amount($list, 150000, 'fa'), 'tronado') && str_contains(step_payment_for_amount($list, 155000, 'fa'), 'tronado'), '... and a renewal or direct payment under it is not offered Tronado');
$set('tronado_min_amount', '0');
$ok($tron('50000'), '... with no minimum set, any amount');
foreach ($was as $k => $v) {
    $set($k, $v === false ? '0' : $v);
}

$do('1000', 'cb', 'help_ren_reset:gateway:fa', '63');
$pdo->exec("UPDATE PaySetting SET ValuePay = 'offfrenzyex' WHERE NamePay = 'frenzyexstatus'");
$pdo->prepare("UPDATE setting SET text_edit = ?, topup_invoice_btnstyle = ?, lang_gateways = ?")->execute(array_values($before));
exit($failed ? 1 : 0);
