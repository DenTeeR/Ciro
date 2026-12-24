<?php
// The page of a service whose volume or time is over, a manual sale's page, and
// /tron and /usd on the rig: each looks as it always did until something is
// changed in 🎨, and a change reaches the customer in that language only.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$log = getenv('RIG_LOG');
$dir = getenv('RIG_DIR');
$pdo = new PDO('mysql:host=' . getenv('DB_HOST') . ';dbname=' . getenv('DB_NAME') . ';charset=utf8mb4', getenv('DB_USER'), getenv('DB_PASS'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$failed = 0;
$ok = function ($cond, $what, $got = null) use (&$failed) {
    echo ($cond ? '  ✓ ' : '  ✗ ') . $what . ($cond || $got === null ? '' : ' - got ' . json_encode($got, JSON_UNESCAPED_UNICODE)) . "\n";
    $failed += $cond ? 0 : 1;
};
// the Telegram calls one tap made: [method, text or caption, keyboard]
$tap = function (...$a) use ($log, $pdo) {
    $pdo->exec("UPDATE user SET message_count = '0'");
    $n = count(file($log));
    shell_exec('php ' . escapeshellarg(__DIR__ . '/tap.php') . ' ' . implode(' ', array_map('escapeshellarg', $a)) . ' 2>&1');
    return array_map(function ($l) {
        $c = json_decode($l, true);
        return [$c['m'], (string) ($c['p']['text'] ?? $c['p']['caption'] ?? ''), json_decode((string) ($c['p']['reply_markup'] ?? ''), true)['inline_keyboard'] ?? []];
    }, array_slice(file($log), $n));
};
$ask = function ($lang, $kind, $data) use ($tap, $pdo) {
    $pdo->prepare("UPDATE user SET lang = ? WHERE id = '2000'")->execute([$lang]);
    $calls = array_values(array_filter($tap('2000', $kind, $data, '90'), fn($c) => $c[1] !== ''));
    $pdo->exec("UPDATE user SET lang = 'fa' WHERE id = '2000'");
    return end($calls) ?: ['', '', []];
};
$ended = fn($lang = 'fa') => $ask($lang, 'cb', 'product_rigend1');
$admin = fn($data) => $tap('1000', 'cb', $data, '63');
$has = fn($calls, $s) => str_contains(json_encode($calls, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), $s);
$acts = fn($kb) => array_map(fn($r) => array_map(fn($b) => $b['callback_data'], $r), $kb);

$before = $pdo->query('SELECT text_edit, button_edit FROM setting LIMIT 1')->fetch(PDO::FETCH_ASSOC);
$shopBefore = $pdo->query("SELECT Namevalue, value FROM shopSetting WHERE Namevalue IN ('statusextra', 'statustimeextra')")->fetchAll(PDO::FETCH_KEY_PAIR);
$shop = function ($name, $value) use ($pdo) {
    $pdo->prepare('UPDATE shopSetting SET value = ? WHERE Namevalue = ?')->execute([$value, $name]);
};
$pdo->exec('UPDATE setting SET button_edit = NULL');
$pdo->exec("INSERT INTO marzban_panel (code_panel, name_panel, status, url_panel, username_panel, password_panel, agent, type, on_hold_test, version_panel)
    VALUES ('rigp1', 'rig ended', 'active', 'http://127.0.0.1:" . (getenv('TETRA_PORT') ?: '18082') . "/mz', 'a', 'b', 'all', 'marzban', '0', '0'), ('rigp2', 'rig manual', 'active', 'x', 'a', 'b', 'all', 'Manualsale', '0', '0')");
$inv = $pdo->prepare("INSERT INTO invoice (id_invoice, id_user, username, Service_location, time_sell, name_product, price_product, Volume, Service_time, note, notifctions, Status)
    VALUES (?, '2000', ?, ?, '1750000000', 'یک ماهه', '1000', '10', '30', ?, '{}', ?)");
$inv->execute(['rigend1', 'rigended', 'rig ended', 'خونه 50%', 'end_of_volume']);
$inv->execute(['rigman1', 'rigman', 'rig manual', null, 'active']);
$pdo->exec("INSERT INTO manualsell (codepanel, codeproduct, namerecord, username, contentrecord, status) VALUES ('rigp2', 'p', 'r', 'rigman', 'CONF-1', 'selled')");

// ---- untouched: the old pages ----
$old = $ended();
$ok($old[1] === "وضعیت سرویس : <b>🚫 پایان حجم</b>\n👤 نام کاربری سرویس : <code>rigended</code>\n🌍 موقعیت سرویس :rig ended\nنام محصول :یک ماهه\n\n📶 اخرین زمان اتصال شما : متصل نشده\n\n🔋 ترافیک : 10 گیگابایت\n📥 حجم مصرفی : 8 گیگابایت\n💢 حجم باقی مانده : 2 گیگابایت (20%)\n\n📅 تاریخ اتمام :  ۱۴۰۴/۰۷/۱۷ (0)\n\n✍️ یادداشت کانفیگ : خونه 50%",
    'untouched, the ended service has its old text', $old[1]);
$oldEn = $ended('en');
$ok(str_starts_with($oldEn[1], "Service status : <b>🚫 Volume exhausted</b>\n👤 Service username : <code>rigended</code>") && !preg_match('/\{\w+\}|%s/', $oldEn[1]), 'and in English', $oldEn[1]);
$shop('statusextra', 'offextra');
$shop('statustimeextra', 'offtimeextraa');
$ok($ended()[2] === [
    [['text' => '💊 تمدید سرویس', 'callback_data' => 'extend_rigend1']],
    [['text' => '❌ حذف سرویس', 'callback_data' => 'removeauto-rigend1']],
    [['text' => '🏠 بازگشت به لیست سرویس ها', 'callback_data' => 'backorder']],
], 'without extra volume and time, the old three rows', $ended()[2]);
$shop('statusextra', 'onextra');
$shop('statustimeextra', 'ontimeextraa');
$full = [['extend_rigend1', 'Extra_volume_rigend1'], ['removeauto-rigend1', 'Extra_time_rigend1'], ['backorder']];
$oldKb = $ended()[2];
$ok($acts($oldKb) === $full, 'with them, the old two by two', $acts($oldKb));
$man = $ask('fa', 'cb', 'product_rigman1');
$ok($man[1] === "وضعیت سرویس : <b>✅ فعال</b>\nنام کاربری سرویس : rigman\n📎 کد پیگیری سرویس : rigman1\n\n📌 اطلاعات سرویس : \nCONF-1", 'the manual sale has its old text', $man[1]);
$ok($ask('fa', 'text', '/tron')[1] === 'قیمت ترون درحال حاضر :  30000 تومان' && $ask('en', 'text', '/usd')[1] === 'The current Tether price is: 100000 Toman', '/tron and /usd answer as before');

// ---- the admin's way in ----
$page = $admin('bt_group|fa|x:svc:ended');
$ok($has($page, 'bt_edit|fa|users.status.infoDetailed') && $has($page, 'bt_edit|fa|users.status.infoBasic') && $has($page, 'bt_edit|fa|users.status.configNote'), 'the texts are on their page of 🎨');
$ok($has($admin('bt_group|fa|x:topup:rate'), 'bt_edit|fa|users.priceArze.tronPrice'), 'and the prices on theirs');
$item = $admin('bt_edit|fa|users.status.infoDetailed');
$ok($has($item, 'gbs|hub|fa|ed') && !$has($item, '🖼'), 'the text opens its buttons, and offers no sticker (it goes out under a photo)');
$hub = $admin('gbs|hub|fa|ed');
$ok($has($hub, 'bt_edit|fa|users.status.infoDetailed') && $has($hub, 'gbs|lay|fa|ed') && $has($hub, 'gbs|col|fa|ed') && $has($hub, 'gbs|emo|fa|ed') && $has($hub, 'gbs|ren|fa|ed'), 'with the four tools and the way back');

// ---- texts, as the admin sends them ----
$write = function ($key, $text, $lang = 'fa') use ($admin, $tap) {
    $prompt = $admin("btact|text|{$lang}|{$key}");
    $tap('1000', 'text', $text);
    return $prompt;
};
$ok($has($write('users.status.infoDetailed', '⌛️ {username} تموم شد، 50% تخفیف تمدید! ({used} از {traffic})'), '{last_online}'), 'the prompt names what the text can show');
$got = $ended()[1];
$ok($got === '⌛️ rigended تموم شد، 50% تخفیف تمدید! (8 گیگابایت از 10 گیگابایت)', 'the new text reaches the customer, a % of the admin\'s own included', $got);
$ok($ended('en')[1] === $oldEn[1], 'and English keeps its own');
$write('users.status.infoBasic', '🛒 {username}: {info}');
$ok($ask('fa', 'cb', 'product_rigman1')[1] === '🛒 rigman: CONF-1', 'so does the manual sale\'s');
$write('users.priceArze.tronPrice', '💱 ترون {price} تومن');
$ok($ask('fa', 'text', '/tron')[1] === '💱 ترون 30000 تومن', 'and /tron\'s');
touch($dir . '/rates_down');
$write('users.priceArze.fetchError', '😴 قیمت نداریم');
// the prices behind Nobitex's are real sites: nothing answers them on the rig
$down = $ask('fa', 'text', '/tron')[1];
$ok($down === '😴 قیمت نداریم', 'without a price, the message for that', $down);
unlink($dir . '/rates_down');
$write('users.status.infoDetailed', str_repeat('سلام ', 230));
$long = $ended();
$ok($long[0] === 'sendmessage' && $old[0] === 'sendphoto', 'a text too long for a photo\'s caption goes out as a message', [$long[0], $old[0]]);

// ---- buttons ----
$admin('gbs|renp|fa|ed|0');
$tap('1000', 'text', '🔥 تمدید فوری');
$admin('gbs|colp|fa|ed|0');
$kb = $ended()[2];
$ok(str_contains($kb[0][0]['text'], 'تمدید فوری') && !empty($kb[0][0]['style']) && $acts($kb) === $full, 'a new name and colour, the same places', $kb[0][0]);
$ok($ended('en')[2][0][0]['text'] === '💊 Renew service', 'English keeps its button');
$pdo->prepare('UPDATE setting SET button_edit = ?')->execute([json_encode(['fa' => ['users.status.infoDetailed' => ['0' => ['hidden' => true], '1' => ['hidden' => true], '4' => ['hidden' => true]]]])]);
$kb = $acts($ended()[2]);
$ok($kb === [['extend_rigend1'], ['removeauto-rigend1', 'Extra_time_rigend1'], ['backorder']], 'a hidden one goes and moves nothing else; renew and back always stay', $kb);
$admin('gbs|rstall|fa|ed');
$ok($ended()[2] === $oldKb, '🔁 gives the old buttons back');

// ---- as it was ----
$pdo->exec("DELETE FROM marzban_panel WHERE code_panel IN ('rigp1', 'rigp2')");
$pdo->exec("DELETE FROM invoice WHERE id_invoice IN ('rigend1', 'rigman1')");
$pdo->exec("DELETE FROM manualsell WHERE username = 'rigman'");
$pdo->prepare('UPDATE setting SET text_edit = ?, button_edit = ?')->execute([$before['text_edit'], $before['button_edit']]);
foreach ($shopBefore as $k => $v) {
    $shop($k, $v);
}
exit($failed ? 1 : 0);
