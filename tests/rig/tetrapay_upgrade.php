<?php
// An update of a bot that used TetraPay's old API (gateway key iranpay1): puts
// its settings back the way such a bot has them, runs table.php, and checks
// that they moved to the new gateway - and that an invoice still open keeps
// what its callback needs until it is closed.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$bot = getenv('RIG_DIR') . '/bot';
$pdo = new PDO('mysql:host=' . getenv('DB_HOST') . ';dbname=' . getenv('DB_NAME') . ';charset=utf8mb4', getenv('DB_USER'), getenv('DB_PASS'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$failed = 0;
$ok = function ($cond, $what) use (&$failed) {
    echo ($cond ? '  ✓ ' : '  ✗ ') . $what . "\n";
    $failed += $cond ? 0 : 1;
};
$get = function ($k) use ($pdo) {
    $q = $pdo->prepare("SELECT ValuePay FROM PaySetting WHERE NamePay = ?");
    $q->execute([$k]);
    return $q->fetchColumn();
};
$old = function (array $rows) use ($pdo) {
    $pdo->exec("DELETE FROM PaySetting WHERE NamePay LIKE '%tetrapay%'");
    foreach ($rows as $k => $v) {
        $pdo->prepare("INSERT INTO PaySetting (NamePay, ValuePay) VALUES (?, ?) ON DUPLICATE KEY UPDATE ValuePay = VALUES(ValuePay)")->execute([$k, $v]);
    }
};
$update = fn() => shell_exec('cd ' . escapeshellarg($bot) . ' && php table.php 2>&1');
$file = "$bot/payment/iranpay1.php";
$set = $pdo->query("SELECT text_edit, lang_gateways, topup_minmax FROM setting LIMIT 1")->fetch(PDO::FETCH_ASSOC);

$old(['statusSwapWallet' => 'onSwapinoBot', 'marchent_floypay' => 'tp_live_old', 'chashbackiranpay1' => '5', 'minbalanceiranpay1' => '7000', 'maxbalanceiranpay1' => '800000', 'helpiranpay1' => '2']);
$pdo->prepare("UPDATE setting SET text_edit = ?, lang_gateways = ?, topup_minmax = ?")->execute([
    json_encode(['fa' => ['textbot' => ['iranPay2' => 'اسم خودم']]], JSON_UNESCAPED_UNICODE),
    '{"fa":["card","iranpay1","iranpay3"]}',
    '{"fa":{"iranpay1":{"min":"9000"}}}',
]);
$pdo->exec("INSERT INTO Payment_report (id_user, id_order, time, price, payment_Status, Payment_Method, id_invoice) VALUES ('2000', 'aaaaaaaaaa', '2026/01/01 00:00:00', '1000', 'Unpaid', 'Currency Rial 1', '0|0')");
file_put_contents($file, "<?php // marchent_floypay\n");
$update();
$now = $pdo->query("SELECT text_edit, lang_gateways, topup_minmax FROM setting LIMIT 1")->fetch(PDO::FETCH_ASSOC);
$ok($get('tetrapay_api_key') === 'tp_live_old' && $get('statustetrapay') === 'ontetrapay', 'a v1 key moves over, still on');
$ok($get('chashbacktetrapay') === '5' && $get('minbalancetetrapay') === '7000' && $get('maxbalancetetrapay') === '800000', 'cashback and range move over');
$ok(json_decode($now['lang_gateways'], true) === ['fa' => ['card', 'tetrapay', 'iranpay3']] && $now['topup_minmax'] === '{"fa":{"tetrapay":{"min":"9000"}}}', "its place in each language's list and its own limits too");
$ok((json_decode($now['text_edit'], true)['fa']['textbot'] ?? []) === ['tetraPay' => 'اسم خودم'], "the admin's name for it too");
$ok($get('statusSwapWallet') === false && is_file($file) && $get('marchent_floypay') === 'tp_live_old', 'the old switch is gone; its callback and key wait for the open invoice');
$pdo->exec("UPDATE Payment_report SET payment_Status = 'expire' WHERE id_order = 'aaaaaaaaaa'");
$pdo->exec("UPDATE PaySetting SET ValuePay = '3' WHERE NamePay = 'chashbacktetrapay'");
$update();
clearstatcache(); // this process has asked about the file before
$ok(!is_file($file) && $get('marchent_floypay') === false && $get('chashbackiranpay1') === false, 'no open invoice left: the callback, key and cashback are gone');
$ok($get('chashbacktetrapay') === '3', "a later update leaves the admin's settings alone");

$old(['statusSwapWallet' => 'onSwapinoBot', 'marchent_floypay' => 'OLDKEY123']);
$update();
$ok($get('statustetrapay') === 'offtetrapay' && $get('tetrapay_api_key') === '0', 'an old-API key does not move: the new gateway is off until a v1 key is set');

$pdo->prepare("UPDATE setting SET text_edit = ?, lang_gateways = ?, topup_minmax = ?")->execute([$set['text_edit'], $set['lang_gateways'], $set['topup_minmax']]);
$pdo->exec("DELETE FROM Payment_report WHERE id_order = 'aaaaaaaaaa'");
exit($failed ? 1 : 0);
