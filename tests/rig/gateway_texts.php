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
$ok($find($page, fn($b) => ($b['callback_data'] ?? '') === 'bt_edit|fa|users.Balance.frenzyexInvoiceCreated') !== null, '🎨 ← درگاه‌ها ← FrenzyEx has the invoice text');
$ok($find($page, fn($b) => ($b['callback_data'] ?? '') === 'gwinvbtn:fa:frenzyex') !== null, '... and the look of its buttons');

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

$do('1000', 'cb', 'help_ren_reset:gateway:fa', '63');
$pdo->exec("UPDATE PaySetting SET ValuePay = 'offfrenzyex' WHERE NamePay = 'frenzyexstatus'");
$pdo->prepare("UPDATE setting SET text_edit = ?, topup_invoice_btnstyle = ?, lang_gateways = ?")->execute(array_values($before));
exit($failed ? 1 : 0);
