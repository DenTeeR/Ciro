<?php
// Every 🎨 page, in every language, built the way the bot builds it: nothing a
// customer reads is missing from them or listed twice, and each stays short and
// within Telegram's limits for one message. Run from the bot's folder on the
// rig (tests/rig/run.sh). Exit 1 lists what is wrong.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$from_id = 0;
require 'config.php';
require 'function.php';
require 'keyboard.php';
$groups = [null, 'changed:1'];
$bad = [];
// the map (bt_map.php) against the registry: every text a customer can get is
// on one page, no page lists what is not there, no name an old message or
// another menu opens a page with is left without one
$items = bt_items_by_key();
$on = [];
foreach (bt_map() as $s => $sec) {
    $groups[] = "x:{$s}";
    foreach (['' => $sec] + $sec['pages'] as $p => $node) {
        $g = "x:{$s}" . ($p !== '' ? ":{$p}" : '');
        $groups[] = $g;
        if (!empty($node['err'])) {
            $groups[] = "{$g}:err";
        }
        foreach (array_merge($node['items'], $node['err'] ?? []) as $k) {
            $on[$k][] = $g;
            if ($k[0] === '@' ? (bt_map_link($k, 'fa') === null && $k !== '@gwgroups') : !isset($items[$k])) {
                $bad[] = "{$g}: nothing is called {$k}";
            }
        }
    }
}
foreach ($items as $k => $it) {
    if (!isset($on[$k]) && !bt_map_elsewhere($k, $it['label'])) {
        $bad[] = "{$k} ({$it['label']}) is on no 🎨 page - add it to bt_map()";
    }
}
foreach ($on as $k => $at) {
    if (count($at) > 1) {
        $bad[] = "{$k} is on " . implode(' and ', $at);
    }
}
foreach (array_merge(array_column($items, 'group'), array_map(fn($i) => ($i['group'] ?? '') === 'msmore' ? 'msmore:' . ($i['section'] ?? '') : '', $items)) as $g) {
    if ($g !== '' && bt_map_parse((string) bt_map_alias($g)) === null) {
        $bad[] = "the old page name {$g} opens nothing";
    }
}
$groups = array_values(array_unique($groups));
$biggest = ['', 0];
foreach (panel_langs() as $lang) {
    foreach ($groups as $g) {
        list($text, $kb) = keyboard_list_text($lang, $g);
        $rm = json_decode((string) $kb, true);
        $n = 0;
        foreach ((array) ($rm['inline_keyboard'] ?? []) as $row) {
            foreach ((array) $row as $b) {
                $n++;
                $cb = (string) ($b['callback_data'] ?? '');
                if (isset($b['callback_data']) && strlen($cb) > 64) {
                    $bad[] = "$lang " . ($g ?? '(home)') . ": callback_data " . strlen($cb) . " bytes: $cb";
                }
                if (trim((string) ($b['text'] ?? '')) === '') {
                    $bad[] = "$lang " . ($g ?? '(home)') . ": a button with no text";
                }
            }
        }
        // a page is for finding one thing in: Telegram takes 100, a reader does not
        if ($n > 22) {
            $bad[] = "$lang " . ($g ?? '(home)') . ": $n buttons - split it in bt_map()";
        }
        if ($n > $biggest[1]) {
            $biggest = [$lang . ' ' . ($g ?? '(home)'), $n];
        }
        $plain = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (mb_strlen($plain) > 4096) {
            $bad[] = "$lang " . ($g ?? '(home)') . ": caption " . mb_strlen($plain) . " characters";
        }
    }
}
if ($bad) {
    echo implode("\n", array_unique($bad)), "\n";
    exit(1);
}
echo "🎨 pages: " . count($groups) . " pages × " . count(panel_langs()) . " languages within Telegram's limits (largest: {$biggest[0]}, {$biggest[1]} buttons)\n";
