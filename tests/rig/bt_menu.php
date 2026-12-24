<?php
// 🎨 on the rig: the search opens what it finds, ✏️ lists what was changed, 🔁
// asks first and clears one page only, every 🔙 is one step, and the settings
// that are the admin's own are out of it but still open where they moved to.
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
// what the admin's message shows after a tap or a text: [text, [callback => label]]
$say = function ($type, $what, $msg = '63', $kb = null) use ($log, $pdo) {
    $pdo->exec("UPDATE user SET message_count = '0'");
    $n = count(file($log));
    $a = ['1000', $type, $what];
    if ($type === 'cb') {
        $a[] = $msg;
    }
    if ($kb !== null) {
        putenv('RIG_KB=' . json_encode($kb));
    }
    shell_exec('php ' . escapeshellarg(__DIR__ . '/tap.php') . ' ' . implode(' ', array_map('escapeshellarg', $a)) . ' 2>&1');
    putenv('RIG_KB');
    $out = ['', [], []];
    foreach (array_slice(file($log), $n) as $l) {
        $p = json_decode($l, true)['p'];
        $rows = json_decode($p['reply_markup'] ?? '', true)['inline_keyboard'] ?? null;
        if ($rows !== null) {
            $out = [$p['text'] ?? '', array_column(array_merge(...$rows), 'text', 'callback_data'), $rows];
        }
    }
    return $out;
};
$cb = fn($d, $kb = null) => $say('cb', $d, '63', $kb);
$fa = require dirname(__DIR__, 2) . '/lang/fa.php';
$setting = fn($c) => $pdo->query("SELECT {$c} FROM setting LIMIT 1")->fetchColumn();
$keep = [$setting('text_edit'), $setting('button_edit')];
$pdo->exec("UPDATE setting SET text_edit = NULL, button_edit = NULL");
$back = fn($kb) => array_keys(array_filter($kb, fn($t) => strpos($t, '🔙') === 0));

// ---- the front page ----
[, $home] = $cb('btact|back|fa');
$ok(count($home) <= 20, 'the front page is short', count($home));
$adminOnly = '/^(admperm|bt_langswitch|paygsec|cvl|affrwrule|help_lang|gwgrptog)/';
$ok(!preg_grep($adminOnly, array_keys($home)), 'no admin setting on it');
$ok(isset($home['bt_group|en|x:auto']) === false && isset($home['bt_group|fa|x:auto']), 'its own tab in every button');

// ---- 🔎 ----
$cb('bt_find|fa');
[$t, $k] = $say('text', 'موجودی کافی نیست');
$ok(strpos($t, 'موجودی کافی نیست') !== false && preg_grep('/^bt_edit\|fa\|/', array_keys($k)), 'a phrase finds texts', $k);
$cb('bt_find|fa');
[$t, $k] = $say('text', '📌 سرویس تست در حال حاضر در دسترس نیست .');
$ok(isset($k['btact|text|fa|users.usertest.unavailable']), 'a whole message opens its editor', $k);
$ok($back($k) === ['bt_group|fa|find:1'], 'and its 🔙 is the search', $back($k));
$cb('bt_find|fa');
[, $k] = $say('text', 'کاربر عزیز مبلغ 50,000 تومان به موجودی کیف پول تان اضافه گردید');
$ok(isset($k['bt_edit|fa|users.Balance.addedNotice']), 'a message with a real amount in it is found', $k);
$cb('bt_find|fa');
[, $k] = $say('text', 'سوالات متداول');
$ok(isset($k['gbs|hub|fa|sm']), 'a button is found by its name', $k);
$rowsNow = [];
foreach ($k as $d => $l) {
    $rowsNow[] = [['text' => $l, 'callback_data' => $d]];
}
// (tapped on the message the search sent)
$state = json_decode((string) file_get_contents(getenv('RIG_DIR') . '/bot/storage/bt_origin_1000.json'), true)['s'] ?? [];
[, $k] = $say('cb', 'gbs|hub|fa|sm', (string) array_key_last(array_filter($state, fn($v) => $v === 'bt_group|fa|find:1')), $rowsNow);
$ok($back($k) === ['bt_group|fa|find:1'], 'opened from there, its 🔙 is the search too', $back($k));
$cb('bt_find|fa');
[$t, $k] = $say('text', $fa['users']['bcgift']['moreBtn']);
$ok($back($k) === ['bt_group|fa|find:1'], 'a single button found: the same', [$t, $k]);
$cb('bt_find|fa');
[, $k] = $say('text', 'سرويس هاي من');
$ok(isset($k['btnset_open:rename:fa']), 'so is a main-menu button, Arabic letters and all', $k);
$cb('bt_find|fa');
[$t, $k] = $say('text', 'qqzzxx');
$ok(isset($k['bt_find|fa']) && !preg_grep('/^bt_edit/', array_keys($k)), 'nothing found says so and offers another try', $k);
$cb('bt_find|en');
[, $k] = $say('text', 'Welcome');
unset($k['bt_edit|fa|bottext.langPickerCaption']); // one page for every language
$ok(isset($k['bt_edit|en|users.text_start']) && !preg_grep('/\|fa\|/', array_keys($k)), 'the English tab searches English', $k);
$cb('bt_find|fa');
$say('text', '/start');
$ok($pdo->query("SELECT step FROM user WHERE id = '1000'")->fetchColumn() === 'home', 'a command leaves the search');

// ---- ✏️ and 🟢 ----
[, $k] = $cb('bt_group|fa|changed:1');
$ok(!preg_grep('/^bt_edit/', array_keys($k)), 'nothing changed yet', $k);
$pdo->prepare('UPDATE setting SET text_edit = ?')->execute([json_encode(['fa' => ['users' => ['extend' => ['success' => 'تمدید شد ✌️', 'errorSupport' => 'خطا شد'], 'text_start' => 'سلام!']]], JSON_UNESCAPED_UNICODE)]);
[$t, $k] = $cb('bt_group|fa|changed:1');
$ok(count(preg_grep('/^bt_edit/', array_keys($k))) === 3, 'the three changed texts are listed', $k);
$ok(strpos($t, '♻️ تمدید سرویس') !== false, 'with where each one is');
$style = function ($rows, $data) {
    foreach (array_merge(...$rows) as $b) {
        if (($b['callback_data'] ?? '') === $data) {
            return $b['style'] ?? '';
        }
    }
    return null;
};
[, , $rows] = $cb('btact|back|fa');
$ok($style($rows, 'bt_group|fa|x:svc') === 'success' && $style($rows, 'bt_group|fa|x:topup') === 'primary', 'its section is green on the front page, an untouched one is not');
[, , $rows] = $cb('btact|back|en');
$ok($style($rows, 'bt_group|en|x:svc') === 'primary', 'and not on the other tab');

// a service button's own look (📊 صفحه‌ی سرویس)
$pdo->prepare('UPDATE setting SET button_edit = ?')->execute([json_encode(['fa' => ['users.status.infoFull' => ['extend' => ['style' => 'danger']]]])]);
[, $k, $rows] = $cb('bt_group|fa|x:svc:screen');
$ok($style($rows, 'statusbtn|list|fa') === 'success', 'a changed service button turns its row green', $style($rows, 'statusbtn|list|fa'));
// the same buttons under «پیام خرید» are a store of their own
$pdo->prepare('UPDATE setting SET button_edit = ?')->execute([json_encode(['fa' => ['textbot.afterPay.svcbtn' => ['extend' => ['style' => 'danger']]], 'en' => ['textbot.afterPay.svcbtn' => ['extend' => ['style' => 'danger']]]])]);
[, $k] = $cb('bt_group|fa|changed:1');
$ok(isset($k['bt_edit|fa|textbot.afterPay']), 'and changed under the purchase message, that is listed', $k);
$cb('bt_group_resetall|fa|x:buy:done');
$be = json_decode((string) $setting('button_edit'), true);
$ok(empty($be['fa']) && !empty($be['en']['textbot.afterPay.svcbtn']), 'and 🔁 of its page clears it, in this tab only', $be);
// a page green only for what has an editor (and a reset) of its own
$pdo->prepare('UPDATE setting SET button_edit = NULL, text_edit = ?')->execute([json_encode(['fa' => ['users' => ['text_start' => 'سلام!', 'extend' => ['success' => 'تمدید شد ✌️', 'errorSupport' => 'خطا شد']]]], JSON_UNESCAPED_UNICODE)]);

// ---- 🔁 one page ----
[$t, $k, $rows] = $cb('bt_group|fa|x:svc:renew');
$ok(strpos($t, 'تمدید شد ✌️') !== false, 'a page shows the words the customer gets now');
$ok(isset($k['bt_rstask|fa|x:svc:renew']) && $style($rows, 'bt_group|fa|x:svc:renew:err') === 'success', '🔁 is there, and ⚠️ is green', $k);
[$t, $k] = $cb('bt_rstask|fa|x:svc:renew');
$ok(isset($k['bt_group_resetall|fa|x:svc:renew']) && strpos((string) $setting('text_edit'), 'تمدید شد') !== false, 'it asks before it clears', $k);
$cb('bt_group_resetall|fa|x:svc:renew');
$left = json_decode((string) $setting('text_edit'), true)['fa'] ?? [];
$ok(empty($left['users']['extend']) && ($left['users']['text_start'] ?? '') === 'سلام!', 'the page is cleared, the rest is kept', $left);
[, $k] = $cb('bt_group|fa|x:svc:renew');
$ok(!isset($k['bt_rstask|fa|x:svc:renew']), 'nothing to reset, no 🔁');

// ---- 🔙 one step, from wherever it was opened ----
$cb('btact|back|fa');
$step = function ($to) use ($cb, &$shown) {
    [$t, $k, $rows] = $cb($to, $shown);
    $shown = $rows;
    return $k;
};
$shown = null;
$step('btact|back|fa');
$step('bt_group|fa|x:svc');
$step('bt_group|fa|x:svc:renew');
$k = $step('bt_group|fa|x:svc:renew:err');
$ok($back($k) === ['bt_group|fa|x:svc:renew'], '⚠️ goes back to its page', $back($k));
$k = $step('bt_edit|fa|users.extend.error');
$ok($back($k) === ['bt_group|fa|x:svc:renew:err'], 'a text to its page', $back($k));
$step('bt_group|fa|x:svc:renew:err');
$k = $step('bt_group|fa|x:svc:renew');
$ok($back($k) === ['bt_group|fa|x:svc'], 'a page to its section', $back($k));
$k = $step('bt_group|fa|x:svc');
$ok($back($k) === ['btact|back|fa'], 'a section to the front page', $back($k));
// from a feature's own settings: back to those, not into 🎨
foreach (['help_lang:fa' => 'x:help', 'arh|hub|fa' => 'x:svc:auto', 'wbh|hub|fa' => 'x:auto:back', 'wth|hub|fa' => 'x:account:wt', 'paygsec:fa' => 'x:payg'] as $hub => $page) {
    $shown = null;
    $k = $step($hub);
    $ok(isset($k["bt_group|fa|{$page}"]), "{$hub} opens its texts", $k);
    $k = $step("bt_group|fa|{$page}");
    $ok($back($k) === [$hub] && !isset($k['btact|back|fa']), 'and they go back to it', $k);
}
$step('bt_group|fa|x:payg:buy');
$k = $step('bt_group|fa|x:payg');
$ok($back($k) === ['paygsec:fa'], 'still so after a page further in', $k);
$shown = null;
$step('btact|back|fa');
$k = $step('bt_group|fa|x:payg');
$ok($back($k) === ['btact|back|fa'], 'opened from 🎨 again, back to 🎨', $k);
// a button of a message sent before this layout
[, $k] = $cb('bt_group|fa|buyflow');
$ok(isset($k['bt_group|fa|x:buy:pick']), 'an old 🎨 message still opens its section', $k);

// ---- the admin's own settings, where they are now ----
foreach (['🛡 دسترسی ادمین‌ها' => 'admperm|buy|fa', '🌐 تنظیمات تغییر زبان' => 'lsw_toggle'] as $btn => $has) {
    [, $k] = $say('text', $btn);
    $ok(isset($k[$has]), "{$btn} in ⚙️ تنظیمات عمومی", $k);
}
$k = $step('flsec:fa:affr');
$ok(isset($k['affrwrule|fa|open']), 'the free config\'s rules are in its settings', $k);
$k = $step('affrwrule|fa|open');
$ok($back($k) === ['flsec:fa:affr'], 'and go back there', $k);
$shown = null;
$k = $step('gwlang:fa');
$ok(isset($k['gwgrp:fa']), 'the payment categories\' switch is in 💳 درگاه‌های پرداخت', $k);
$k = $step('gwgrp:fa');
$ok(isset($k['gwgrptog:fa']) && in_array('gwlang:fa', $back($k), true), 'with its switch, back to there', $k);

// and by a button, not only for who knows its name: each is on the admin's keyboards
$bottom = function ($what) use ($log, $say) {
    $n = count(file($log));
    $say('text', $what);
    $all = [];
    foreach (array_slice(file($log), $n) as $l) {
        foreach (json_decode(json_decode($l, true)['p']['reply_markup'] ?? '', true)['keyboard'] ?? [] as $row) {
            $all = array_merge($all, array_column($row, 'text'));
        }
    }
    return $all;
};
foreach (['/panel' => ['📚 بخش آموزش'], '⚙️ تنظیمات عمومی' => ['🛡 دسترسی ادمین‌ها', '🌐 تنظیمات تغییر زبان'], '🏬 تنظیمات فروشگاه' => ['⏱ اکانت ساعتی', '🧩 حجم دلخواه', '💎 مالی']] as $menu => $btns) {
    $has = $bottom($menu);
    $ok(!array_diff($btns, $has), "{$menu} has " . implode(', ', $btns), $has);
}
[, $k] = $say('text', '💎 مالی');
$ok(isset($k['gwgrp:fa']), '🗂 دسته‌بندی درگاه‌ها is in 💎 مالی', $k);
[, $k] = $say('text', '📚 بخش آموزش');
$ok(isset($k['help_add'], $k['help_view_list:fa'], $k['help_cats:fa']), 'tutorials are added and edited from 📚 بخش آموزش', $k);

$pdo->prepare('UPDATE setting SET text_edit = ?, button_edit = ?')->execute($keep);
echo $failed ? "  {$failed} failed\n" : '';
exit($failed ? 1 : 0);
