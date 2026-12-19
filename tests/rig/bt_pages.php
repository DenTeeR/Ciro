<?php
// Every 🎨 group page, in every language, built the way the bot builds it
// and held to Telegram's limits for one message: run from the bot's folder on
// the rig (tests/rig/run.sh). Telegram takes at most 100 buttons; a page is
// failed from 90 on, because a real bot adds rows of its own (its panels,
// gateways, button items) - ♻️ تمدید، حجم اضافه ... was 98 on the rig and
// refused on a bot. Exit 1 lists what is over.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$from_id = 0;
require 'config.php';
require 'function.php';
require 'keyboard.php';
$groups = [];
foreach ($textbotlang['bottext']['items'] as $it) {
    if (!empty($it['group'])) {
        $groups[$it['group']] = true;
        if ($it['group'] === 'msmore' && !empty($it['section'])) {
            $groups['msmore:' . $it['section']] = true;
        }
    }
}
$groups = array_merge([null], array_keys($groups + ['myservices' => true, 'buyflow' => true]));
$bad = [];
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
        if ($n >= 90) {
            $bad[] = "$lang " . ($g ?? '(home)') . ": $n buttons (Telegram takes 100 at most)";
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
