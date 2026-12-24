<?php
// 📚 on the rig, made the way an admin makes it: a category, a video in it,
// then what the customer gets. A long category name once put more than 64 bytes
// in its button and Telegram refused the whole menu.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$log = getenv('RIG_LOG');
$refused = getenv('RIG_DIR') . '/tg_refused.log';
$pdo = new PDO('mysql:host=' . getenv('DB_HOST') . ';dbname=' . getenv('DB_NAME') . ';charset=utf8mb4', getenv('DB_USER'), getenv('DB_PASS'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$failed = 0;
$ok = function ($cond, $what, $got = null) use (&$failed) {
    echo ($cond ? '  ✓ ' : '  ✗ ') . $what . ($cond || $got === null ? '' : ' - got ' . json_encode($got, JSON_UNESCAPED_UNICODE)) . "\n";
    $failed += $cond ? 0 : 1;
};
$tap = function (...$a) use ($log, $pdo) {
    $pdo->exec("UPDATE user SET message_count = '0'");
    $n = count(file($log));
    shell_exec('php ' . escapeshellarg(__DIR__ . '/tap.php') . ' ' . implode(' ', array_map('escapeshellarg', $a)) . ' 2>&1');
    return array_map(fn($l) => json_decode($l, true), array_slice(file($log), $n));
};
$buttons = function (array $calls) {
    foreach (array_reverse($calls) as $c) {
        $kb = json_decode($c['p']['reply_markup'] ?? '', true)['inline_keyboard'] ?? null;
        if ($kb) {
            return array_merge(...$kb);
        }
    }
    return [];
};
$find = fn(array $btns, $text) => array_values(array_filter($btns, fn($b) => $b['text'] === $text))[0] ?? [];
$refusals = fn() => is_file($refused) ? count(file($refused)) : 0;

$pdo->exec("DELETE FROM help");
$pdo->exec("UPDATE setting SET help_categories = NULL, help_layout = NULL");
$add = function ($category, $name) use ($tap) {
    $tap('1000', 'cb', 'help_newcat:fa:add', '63');
    $tap('1000', 'text', $category);
    foreach ($GLOBALS['buttons']($tap('1000', 'cb', 'help_add', '63')) as $b) {
        if (strpos($b['text'], $category) !== false) {
            $tap('1000', 'cb', $b['callback_data'], '63');
        }
    }
    $tap('1000', 'text', $name);
    $tap('1000', 'video', 'ویدیو رو ببین');
};
$long = 'آموزش کامل اتصال به سرویس در گوشی‌های آیفون و آیپد 📱';
$add('اندروید', 'کلیپ اندروید');
$add($long, 'کلیپ آیفون');
$ok((int) $pdo->query("SELECT COUNT(*) FROM help WHERE type_Media_os = 'video'")->fetchColumn() === 2, 'two videos in two categories are saved');

$was = $refusals();
$menu = $buttons($tap('2000', 'text', '/help'));
$ok($refusals() === $was && $find($menu, $long) && $find($menu, 'اندروید'), 'the menu comes, with a long category name too', $menu);
$list = $buttons($tap('2000', 'cb', $find($menu, $long)['callback_data'] ?? '', '70'));
$ok($find($list, 'کلیپ آیفون') && !$find($list, 'کلیپ اندروید'), 'the category opens its own tutorials', $list);
$sent = $tap('2000', 'cb', $find($list, 'کلیپ آیفون')['callback_data'] ?? '', '70');
$video = array_values(array_filter($sent, fn($c) => strcasecmp($c['m'], 'sendvideo') === 0))[0]['p'] ?? [];
$ok(($video['video'] ?? '') !== '' && ($video['caption'] ?? '') === 'ویدیو رو ببین', 'and the video is sent', $sent);
$ok($find($buttons($tap('2000', 'cb', 'helpctgoryـاندروید', '70')), 'کلیپ اندروید') !== [], 'a menu sent before the update still opens');

// ---- the look set in 🎨 reaches the customer ----
$ids = $pdo->query("SELECT name_os, id FROM help")->fetchAll(PDO::FETCH_KEY_PAIR);
$pdo->prepare("UPDATE help SET category = '0' WHERE id = ?")->execute([$ids['کلیپ اندروید']]);
$pdo->prepare("UPDATE setting SET help_layout = ?")->execute([json_encode(['fa' => [
    'categories' => ['emojiIcon' => [$long => '5368324170671202286']],
    'tutorials' => ['emojiIcon' => [$ids['کلیپ آیفون'] => '5368324170671202287', $ids['کلیپ اندروید'] => '5368324170671202288'], 'color' => [$ids['کلیپ آیفون'] => 'danger']],
]], JSON_UNESCAPED_UNICODE)]);
$menu = $buttons($tap('2000', 'text', '/help'));
$cat = $find($menu, $long);
$ok(($cat['icon_custom_emoji_id'] ?? '') === '5368324170671202286' && ($cat['style'] ?? '') === 'primary', "a category's premium emoji is shown", $cat);
$ok(($find($menu, 'کلیپ اندروید')['icon_custom_emoji_id'] ?? '') === '5368324170671202288', "and that of a tutorial without a category", $menu);
$tut = $find($buttons($tap('2000', 'cb', $cat['callback_data'] ?? '', '70')), 'کلیپ آیفون');
$ok(($tut['icon_custom_emoji_id'] ?? '') === '5368324170671202287' && ($tut['style'] ?? '') === 'danger', "a tutorial's premium emoji and colour are shown", $tut);
$pdo->exec("UPDATE help SET category = '0'");
$tut = $find($buttons($tap('2000', 'text', '/help')), 'کلیپ آیفون');
$ok(($tut['icon_custom_emoji_id'] ?? '') === '5368324170671202287', 'also in the list without categories', $tut);

$pdo->exec("DELETE FROM help");
$pdo->exec("UPDATE setting SET help_categories = NULL, help_layout = NULL");
exit($failed ? 1 : 0);
