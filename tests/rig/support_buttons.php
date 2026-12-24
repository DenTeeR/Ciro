<?php
// The support page's three buttons (genbtn 'sm') on the rig: the page looks as
// it always did until something is changed, and then every tool of 🎨 - name,
// colour, emoji, hide, layout, reset - reaches the customer in that language only.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$log = getenv('RIG_LOG');
$pdo = new PDO('mysql:host=' . getenv('DB_HOST') . ';dbname=' . getenv('DB_NAME') . ';charset=utf8mb4', getenv('DB_USER'), getenv('DB_PASS'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$failed = 0;
$ok = function ($cond, $what, $got = null) use (&$failed) {
    echo ($cond ? '  ✓ ' : '  ✗ ') . $what . ($cond || $got === null ? '' : ' - got ' . json_encode($got, JSON_UNESCAPED_UNICODE)) . "\n";
    $failed += $cond ? 0 : 1;
};
// the Telegram calls one tap made
$tap = function (...$a) use ($log, $pdo) {
    $pdo->exec("UPDATE user SET message_count = '0'");
    $n = count(file($log));
    shell_exec('php ' . escapeshellarg(__DIR__ . '/tap.php') . ' ' . implode(' ', array_map('escapeshellarg', $a)) . ' 2>&1');
    return array_map(fn($l) => json_decode($l, true)['p'], array_slice(file($log), $n));
};
// the keyboard the customer gets on /support
$page = function ($lang = 'fa') use ($tap, $pdo) {
    $pdo->prepare("UPDATE user SET lang = ? WHERE id = '2000'")->execute([$lang]);
    $kb = [];
    foreach ($tap('2000', 'text', '/support') as $p) {
        $kb = json_decode($p['reply_markup'] ?? '', true)['inline_keyboard'] ?? $kb;
    }
    $pdo->exec("UPDATE user SET lang = 'fa' WHERE id = '2000'");
    return $kb;
};
$acts = fn($kb) => array_map(fn($r) => array_map(fn($b) => $b['callback_data'] ?? $b['url'], $r), $kb);
$admin = fn($data) => $tap('1000', 'cb', $data, '63');
$pdo->exec("UPDATE setting SET button_edit = NULL");

// ---- untouched: exactly the old page ----
$old = $page();
$plain = array_values(array_filter($old, fn($r) => ($r[0]['callback_data'] ?? '') !== 'tk|l|0'));
$ok($plain === [
    [['text' => '❓ سوالات متداول', 'callback_data' => 'fqQuestions'], ['text' => '🎟 ارسال پیام به پشتیبانی', 'callback_data' => 'support']],
    [['text' => '🔙 بازگشت به منوی اصلی', 'callback_data' => 'backuser']],
], 'untouched, the page is the old one', $plain);
$oldEn = $page('en');
$ok(count($plain) < count($old), 'with tickets on, their row is on the page', $acts($old));
$ok($acts($old)[count($old) - 1] === ['backuser'] && $acts($old)[count($old) - 2] === ['tk|l|0'], 'the tickets row is right above 🔙', $acts($old));

// ---- the admin's way in ----
$has = fn($calls, $cb) => strpos(json_encode($calls, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), $cb) !== false;
$ok($has($admin('bt_edit|fa|users.support.btnsupport'), 'gbs|hub|fa|sm'), 'the page\'s 🎨 item opens its buttons');
$hub = $admin('gbs|hub|fa|sm');
$ok($has($hub, 'bt_edit|fa|users.support.btnsupport'), 'and they go back to the item');
$ok($has($hub, 'gbs|lay|fa|sm') && $has($hub, 'gbs|col|fa|sm') && $has($hub, 'gbs|emo|fa|sm') && $has($hub, 'gbs|ren|fa|sm'), 'the four tools are there');

// ---- name and colour ----
$admin('gbs|renp|fa|sm|1');
$tap('1000', 'text', '💬 پیام به ما');
$admin('gbs|colp|fa|sm|1');
$kb = $page();
$b = $kb[0][1] ?? [];
$ok(($b['text'] ?? '') === '💬 پیام به ما' && ($b['style'] ?? '') !== '' && ($b['callback_data'] ?? '') === 'support', 'name and colour reach the customer', $b);
$ok($page('en') === $oldEn, 'the English page did not change', $page('en'));
$ok($has($admin('bt_edit|fa|users.support.btnsupport'), 'سفارشی ✅'), 'the item shows its buttons are customized');

// ---- the support account instead of the form ----
$idWas = $pdo->query("SELECT id_support FROM setting LIMIT 1")->fetchColumn();
$pdo->exec("UPDATE setting SET id_support = 'rig_help'");
$admin('fls_tog:fa:statussupportpv:offpvsupport');
$b = $page()[0][1] ?? [];
$ok(($b['url'] ?? '') === 'https://t.me/rig_help' && !isset($b['callback_data']) && ($b['text'] ?? '') === '💬 پیام به ما' && ($b['style'] ?? '') !== '', 'with support in PV it is a link, with the same look', $b);
$admin('fls_tog:fa:statussupportpv:onpvsupport');
$pdo->prepare("UPDATE setting SET id_support = ?")->execute([$idWas]);

// ---- hide: ❓ only ----
$admin('gbs|hide|fa|sm|0');
$admin('gbs|hide|fa|sm|1');
$admin('gbs|hide|fa|sm|2');
$ok($acts($page()) === [['support'], ['tk|l|0'], ['backuser']], '❓ can be hidden, the way to support and 🔙 can not', $acts($page()));
$admin('gbs|hide|fa|sm|0');

// ---- layout ----
$admin('gbs|layw|fa|sm|0');
$ok($acts($page()) === [['fqQuestions'], ['support'], ['tk|l|0'], ['backuser']], 'one button per row', $acts($page()));
$admin('gbs|lays|fa|sm|0|2');
$ok($acts($page()) === [['tk|l|0'], ['backuser'], ['support'], ['fqQuestions']], 'moved: 🔙 first, the tickets row stays above it', $acts($page()));

// ---- back to the old page ----
$admin('gbs|rstall|fa|sm');
$ok($page() === $old, '🔁 gives the old page back', $page());
$ok((string) $pdo->query("SELECT button_edit FROM setting LIMIT 1")->fetchColumn() === '', 'nothing is left stored');

exit($failed ? 1 : 0);
