<?php
// The TetraPay gateway end to end on the rig: invoices, the customer's return
// (into the bot and on the page), the signed webhook, the cron - and above all
// that a payment is credited once, in full, or not at all.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$dir = getenv('RIG_DIR');
$log = getenv('RIG_LOG');
$bot = "$dir/bot";
$base = 'http://127.0.0.1:' . getenv('BOT_PORT');
$pdo = new PDO('mysql:host=' . getenv('DB_HOST') . ';dbname=' . getenv('DB_NAME') . ';charset=utf8mb4', getenv('DB_USER'), getenv('DB_PASS'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$failed = 0;
$ok = function ($cond, $what) use (&$failed) {
    echo ($cond ? '  ✓ ' : '  ✗ ') . $what . "\n";
    $failed += $cond ? 0 : 1;
};
$one = function ($sql, ...$a) use ($pdo) {
    $q = $pdo->prepare($sql);
    $q->execute($a);
    return $q->fetchColumn();
};
$set = function ($k, $v) use ($pdo) {
    $pdo->prepare("INSERT INTO PaySetting (NamePay, ValuePay) VALUES (?, ?) ON DUPLICATE KEY UPDATE ValuePay = VALUES(ValuePay)")->execute([$k, $v]);
};
$tetra = function (?callable $f = null) use ($dir) {
    $s = json_decode((string) @file_get_contents("$dir/tetra.json"), true) ?: [];
    if ($f) {
        $f($s);
        file_put_contents("$dir/tetra.json", json_encode($s));
    }
    return $s;
};
// what the bot said to Telegram while $f ran
$said = function (callable $f) use ($log) {
    $n = is_file($log) ? count(file($log)) : 0;
    $f();
    return implode("\n", array_slice(is_file($log) ? file($log) : [], $n));
};
$tap = fn(...$a) => $said(fn() => shell_exec('php ' . escapeshellarg(__DIR__ . '/tap.php') . ' ' . implode(' ', array_map('escapeshellarg', $a)) . ' 2>&1'));
$http = function ($path, $body = null, array $headers = []) use ($base) {
    $c = curl_init($base . $path);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_PROXY => '', CURLOPT_TIMEOUT => 60, CURLOPT_HTTPHEADER => $headers] + ($body === null ? [] : [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body]));
    $r = curl_exec($c);
    return [curl_getinfo($c, CURLINFO_HTTP_CODE), (string) $r];
};
$balance = fn() => (float) $one("SELECT Balance FROM user WHERE id = '2000'");
$status = fn($o) => $one("SELECT payment_Status FROM Payment_report WHERE id_order = ?", $o);
$cron = fn($times = 1) => shell_exec('cd ' . escapeshellarg("$bot/cronbot") . ' && for i in $(seq ' . $times . '); do php tetrapay.php & done; wait');
$invoice = function ($amount) use ($pdo, $tap, $one) {
    $before = (int) $one("SELECT COALESCE(MAX(id), 0) FROM Payment_report");
    $pdo->prepare("UPDATE user SET step = 'get_step_payment', Processing_value = ?, Processing_value_one = '0', Processing_value_tow = '0', message_count = '0' WHERE id = '2000'")->execute([$amount]);
    $GLOBALS['heard'] = $tap('2000', 'cb', 'tetrapay', '70');
    return (string) $one("SELECT id_order FROM Payment_report WHERE id > ? AND Payment_Method = 'tetrapay' ORDER BY id DESC LIMIT 1", $before);
};
$pay = fn($order, array $with = []) => $tetra(function (&$s) use ($order, $with) {
    $p = &$s['pay']["tok_$order"];
    $p = array_merge($p, ['status' => 'paid', 'received_amount' => $p['payable_amount'], 'method' => 'card', 'masked_card' => '603799******7893'], $with);
});
$hook = function ($order, $secret = 'whsec_rig', $t = null) use ($http, $tetra) {
    $p = $tetra()['pay']["tok_$order"] + ['event' => 'payment.paid', 'event_id' => 'ev1'];
    $raw = json_encode($p);
    $t = $t ?? time();
    return $http('/payment/tetrapay_webhook.php', $raw, ['Content-Type: application/json', "X-TetraPay-Signature: t=$t,v1=" . hash_hmac('sha256', "$t.$raw", $secret)]);
};

$set('statustetrapay', 'ontetrapay');
$set('tetrapay_api_key', 'tp_live_rig');
$set('tetrapay_webhook_secret', '0');
$set('chashbacktetrapay', '0');
$set('minbalancetetrapay', '1000');
$set('maxbalancetetrapay', '5000000');
$pdo->exec("UPDATE setting SET Channel_Report = '-100500', lang_gateways = '{\"fa\":[\"tetrapay\"]}'");
$pdo->exec("UPDATE user SET lang = 'fa', Balance = 0, roll_Status = 1, verify = 1 WHERE id = '2000'");
$tetra(fn(&$s) => $s = []);

$o = $invoice('50000');
$asked = $tetra()['asked'] ?? [];
$ok($o !== '' && $status($o) === 'Unpaid', 'an invoice is made');
$ok(($asked[0]['amount'] ?? null) === '500000', '50,000 toman is asked for as "500000" rial');
$ok(($asked[0]['callback_url'] ?? '') === "https://t.me/rigbot?start=ttp-$o" && !isset($asked[0]['webhook_url']), 'the customer returns into the bot; no webhook without its key');
$ok(strpos(stripslashes(stripslashes($heard)), "https://t.me/Tetra98_Bot?start=pay_tok_$o") !== false, "the pay button opens TetraPay's bot");
$ok(strpos($heard, '50,250') !== false, 'the invoice shows what the customer pays with the fee (50,250)');
$ok(strpos($tap('2000', 'text', "/start ttp-$o"), 'هنوز تایید نشده') !== false && $balance() == 0, 'back without paying: told so, nothing credited');
$pay($o);
$tap('3000', 'text', "/start ttp-$o");
$ok($status($o) === 'Unpaid' && $balance() == 0, "another user's return does not touch it");
$tap('2000', 'text', "/start ttp-$o");
$ok($status($o) === 'paid' && $balance() == 50000, 'back after paying: credited 50,000');
$ok(strpos($tap('2000', 'text', "/start ttp-$o"), 'قبلاً تایید') !== false && $balance() == 50000, 'back again: told it is done, not credited twice');

$set('tetrapay_webhook_secret', 'whsec_rig');
$set('chashbacktetrapay', '10');
$o = $invoice('20000');
$ok(strpos(end($tetra()['asked'])['webhook_url'] ?? '', '/payment/tetrapay_webhook.php') !== false, 'with the key set, the webhook address goes with the invoice');
$ok($hook($o)[1] === '{"status":"unpaid"}' && $balance() == 50000, 'a signed webhook TetraPay does not back up credits nothing');
$pay($o);
$ok($hook($o, 'whsec_wrong')[0] === 401 && $hook($o, 'whsec_rig', time() - 400)[0] === 401 && $http('/payment/tetrapay_webhook.php', '{}')[0] === 401 && $status($o) === 'Unpaid', 'wrong key, old signature, no signature: refused');
$tetra(fn(&$s) => $s['down'] = true);
$ok($hook($o)[0] === 503 && $status($o) === 'Unpaid', 'TetraPay not answering: asks for the webhook again');
$tetra(fn(&$s) => $s['down'] = false);
$ok($hook($o)[0] === 200 && $status($o) === 'paid' && $balance() == 72000, 'the webhook credits it, with 10% cashback (22,000)');
$ok($hook($o)[0] === 200 && $balance() == 72000, 'the same webhook again: nothing more');
$set('chashbacktetrapay', '0');

$tetra(fn(&$s) => [$s['site_only'], $s['no_webhook_key']] = [true, true]);
$o = $invoice('10000');
$last = end($tetra()['asked']);
$ok($o !== '' && strpos($last['callback_url'], "/payment/tetrapay.php?order=$o") !== false && !isset($last['webhook_url']), 'account with a website only and no webhook key: still makes the invoice');
$pay($o);
$page = $http("/payment/tetrapay.php?order=$o&token=x&status=paid");
$ok($page[0] === 200 && strpos($page[1], $o) !== false && $status($o) === 'paid' && $balance() == 82000, 'the result page credits it');
$ok($http('/payment/tetrapay.php?order=ffffffffff&status=paid')[0] === 200 && $balance() == 82000, 'an unknown order on the page: nothing');
$tetra(fn(&$s) => [$s['site_only'], $s['no_webhook_key']] = [false, false]);

$o = $invoice('30000');
$pay($o);
$cron(5);
$ok($status($o) === 'paid' && $balance() == 112000, 'five crons at once: credited exactly once');
$o = $invoice('30000');
$pdo->prepare("UPDATE Payment_report SET payment_Status = 'expire' WHERE id_order = ?")->execute([$o]);
$pay($o);
$hook($o);
$ok($status($o) === 'paid' && $balance() == 142000, 'paid after the bot closed the invoice: still credited');

foreach (['less than the invoice' => ['amount' => '10000'], 'another order' => ['order_id' => 'other'], 'a partial card to card' => ['partial' => true, 'received_amount' => '100000']] as $what => $with) {
    $o = $invoice('40000');
    $pay($o, $with);
    $told = $said(function () use ($cron) {
        $cron();
        $cron();
    });
    $ok($status($o) === 'Unpaid' && $balance() == 142000 && substr_count($told, "<code>$o<") === 1, "$what: not credited, the admin is told once");
}

// ---- the account's own range (AMOUNT_OUT_OF_RANGE) ----
$pdo->exec("DELETE FROM PaySetting WHERE NamePay = 'tetrapay_range'");
$tetra(function (&$s) {
    $s['range'] = [300000, 30000000];
});
$limits = [$one("SELECT ValuePay FROM PaySetting WHERE NamePay = 'minbalancetetrapay'"), $one("SELECT ValuePay FROM PaySetting WHERE NamePay = 'maxbalancetetrapay'")];
$set('minbalancetetrapay', '1000');
$set('maxbalancetetrapay', '5000000');
$asked = fn() => count($tetra()['asked'] ?? []);
// the texts one chat got in what was said
$to = fn($chat) => implode("\n", array_map(fn($p) => (string) ($p['text'] ?? ''), array_filter(array_map(fn($l) => json_decode($l, true)['p'] ?? [], explode("\n", $GLOBALS['heard'])), fn($p) => (string) ($p['chat_id'] ?? '') === $chat)));
$channel = (string) $one('SELECT Channel_Report FROM setting LIMIT 1');
$pdo->exec("UPDATE setting SET Channel_Report = '-100777'");
$range = '❌ حداقل مبلغ واریزی این روش پرداخت باید 30,000 و حداکثر 3,000,000 تومان باشد';
$o = $invoice('10000');
$ok($o === '' && str_contains($to('2000'), $range) && !str_contains($to('2000'), 'با پشتیبانی'), 'an amount TetraPay refuses: the customer is told its range, not «an error»');
$ok(str_contains($to('-100777'), '<b>30,000</b> تا <b>3,000,000</b>') && str_contains($to('-100777'), '<b>10,000</b>'), 'and the admin the range and the amount');
$n = $asked();
$o = $invoice('10000');
$ok($o === '' && str_contains($to('2000'), $range) && $asked() === $n && $to('-100777') === '', 'the next one is refused by the bot itself, and the admin is not told again');
$o = $invoice('4000000');
$ok($o === '' && str_contains($to('2000'), $range) && $asked() === $n, 'so is one above it, under the admin\'s own maximum');
$ok($invoice('30000') !== '' && $invoice('3000000') !== '', 'its two ends are inside');
$heard = $tap('1000', 'cb', 'topupminmax:fa:tetrapay', '70');
$ok(str_contains($to('1000'), 'کف خود تتراپی: 30,000') && str_contains($to('1000'), '3,000,000'), 'the admin\'s min/max screen shows it');
// what a purchase lacks (shortfall.php), with the range known and not
$lacks = function ($need) use ($pdo, $tap, $one) {
    $before = (int) $one('SELECT COALESCE(MAX(id), 0) FROM Payment_report');
    $pdo->prepare("UPDATE user SET step = 'get_step_payment', Processing_value = ?, Processing_value_one = 'rigbuy', Processing_value_tow = 'getconfigafterpay', message_count = '0', short_ctx = ? WHERE id = '2000'")
        ->execute([$need, json_encode(['t' => 'buy', 'inv' => 'rigbuy', 'need' => $need, 'price' => $need, 'at' => time()])]);
    $GLOBALS['heard'] = $tap('2000', 'cb', 'tetrapay', '70');
    return (string) $one("SELECT price FROM Payment_report WHERE id > ? AND Payment_Method = 'tetrapay' ORDER BY id DESC LIMIT 1", $before);
};
$ok($lacks(12000) === '30000', 'a purchase that lacks less gets an invoice of the minimum');
$pdo->exec("DELETE FROM PaySetting WHERE NamePay = 'tetrapay_range'");
$ok($lacks(12000) === '30000' && !str_contains($to('2000'), 'با پشتیبانی'), 'also when it is the one the range is learnt from');
$pdo->exec("UPDATE user SET short_ctx = NULL, step = 'home', Processing_value_tow = '0', Processing_value_one = '0' WHERE id = '2000'");
// a range changed at TetraPay, and another account's
$tetra(function (&$s) {
    $s['range'] = [100000, 30000000];
});
$known = json_decode((string) $one("SELECT ValuePay FROM PaySetting WHERE NamePay = 'tetrapay_range'"), true);
$set('tetrapay_range', json_encode(['at' => time() - 8 * 86400] + $known));
$ok($invoice('15000') !== '', 'a range not renewed for a week is dropped: a lower minimum is found');
$set('tetrapay_range', json_encode(['key' => 'another'] + $known));
$ok($invoice('15000') !== '', 'the range of another API key is not used');
// ... and found out with no customer: the bot's own 20,000 keeps every amount
// TetraPay would refuse from it, so the prompt used to stay at 20,000
$tetra(function (&$s) {
    $s['range'] = [300000, 30000000];
});
$pdo->exec("DELETE FROM PaySetting WHERE NamePay IN ('tetrapay_range', 'tetrapay_range_asked')");
$set('minbalancetetrapay', '20000');
$prompt = function () use ($pdo, $tap, $to) {
    $pdo->exec("UPDATE user SET step = 'topup_pkg:tetrapay', message_count = '0' WHERE id = '2000'");
    $GLOBALS['heard'] = $tap('2000', 'cb', 'topup_custom_start', '70');
    return $to('2000');
};
$fresh = function (callable $f) {
    $GLOBALS['heard'] = $GLOBALS['said']($f);
};
$ok(str_contains($prompt(), '20,000') && !str_contains($prompt(), '30,000'), 'not known: the prompt has the bot\'s own minimum');
$links = (int) $one("SELECT COUNT(*) FROM Payment_report");
$n = $asked();
$fresh($cron);
$ok($asked() === $n + 1 && str_contains($to('-100777'), '<b>30,000</b> تا <b>3,000,000</b>') && (int) $one("SELECT COUNT(*) FROM Payment_report") === $links, 'the cron asks TetraPay for the range, and tells the admin');
$ok(str_contains($prompt(), '30,000') && !str_contains($prompt(), '20,000'), 'and the prompt has 30,000 before any customer tried');
$o = $invoice('20000');
$ok($o === '' && str_contains($to('2000'), $range) && $asked() === $n + 1, 'the first one is already held to it');
$fresh($cron);
$ok($asked() === $n + 1 && $to('-100777') === '', 'the next run does not ask again');
$tetra(function (&$s) {
    $s['range'] = [250000, 30000000];
});
$known = json_decode((string) $one("SELECT ValuePay FROM PaySetting WHERE NamePay = 'tetrapay_range'"), true);
$set('tetrapay_range', json_encode(['at' => time() - 90000] + $known));
$set('tetrapay_range_asked', '');
$ok($invoice('25000') === '' && str_contains($to('2000'), $range), 'a day old: still what the customer is held to');
$fresh($cron);
$ok(str_contains($to('-100777'), '<b>25,000</b>') && $invoice('25000') !== '', '... until the cron asks again and finds the new one');
$pdo->exec("DELETE FROM PaySetting WHERE NamePay IN ('tetrapay_range', 'tetrapay_range_asked')");
$tetra(fn(&$s) => $s['down'] = true);
$cron();
$n = $asked();
$tetra(fn(&$s) => $s['down'] = false);
$cron();
$ok($asked() === $n && $one("SELECT ValuePay FROM PaySetting WHERE NamePay = 'tetrapay_range'") === false, 'TetraPay not answering: tried again later, not every run');
$set('tetrapay_range_asked', '');
$heard = $tap('1000', 'cb', 'topupminmax:fa:tetrapay', '70');
$ok(str_contains($to('1000'), 'کف خود تتراپی: 25,000'), 'opening the min/max screen asks for it too');
$pdo->exec("DELETE FROM PaySetting WHERE NamePay = 'tetrapay_range_asked'");
$pdo->exec("DELETE FROM PaySetting WHERE NamePay = 'tetrapay_range'");
$set('minbalancetetrapay', $limits[0]);
$set('maxbalancetetrapay', $limits[1]);
$pdo->prepare('UPDATE setting SET Channel_Report = ?')->execute([$channel]);
$tetra(function (&$s) {
    unset($s['range']);
});
$ok(strpos($tap('2000', 'cb', 'iranpay1', '71'), 'answerCallbackQuery') !== false, 'a button of the removed old gateway answers');
exit($failed ? 1 : 0);
