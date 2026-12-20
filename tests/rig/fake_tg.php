<?php
// A stand-in for the Telegram Bot API (tests/rig/run.sh points the bot at it):
// logs every call as one JSON line to $RIG_LOG and answers the way Telegram would.
// Only on the rig: run.sh starts it with RIG_LOG set; on a bot's server (the
// updater copies tests/ too) it answers nothing.
$log = getenv('RIG_LOG');
if (!$log) {
    http_response_code(404);
    exit;
}
preg_match('#/bot[^/]+/([A-Za-z]+)#', $_SERVER['REQUEST_URI'], $m);
$method = $m[1] ?? 'unknown';
$params = $_POST ?: [];
if (!$params) {
    $j = json_decode((string) file_get_contents('php://input'), true);
    $params = is_array($j) ? $j : [];
}
$ctr = dirname($log) . '/tg_msgid.txt';
$id = (int) @file_get_contents($ctr) + 1;
file_put_contents($ctr, $id);
file_put_contents($log, json_encode(['m' => $method, 'p' => $params], JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
header('Content-Type: application/json');

// Telegram's own limits, so a screen Telegram would refuse is refused here
// too (and listed in tg_refused.log, which run.sh reports) instead of
// passing on the rig and failing on a real bot
function rig_refusal(array $p)
{
    $rm = $p['reply_markup'] ?? null;
    if (is_string($rm)) {
        $rm = json_decode($rm, true);
    }
    $rows = is_array($rm) ? ($rm['inline_keyboard'] ?? $rm['keyboard'] ?? null) : null;
    if (is_array($rows)) {
        $n = 0;
        foreach ($rows as $row) {
            foreach ((array) $row as $b) {
                $n++;
                if (trim((string) ($b['text'] ?? '')) === '') {
                    return 'button text is empty';
                }
                if (isset($b['callback_data']) && (strlen((string) $b['callback_data']) < 1 || strlen((string) $b['callback_data']) > 64)) {
                    return 'BUTTON_DATA_INVALID (callback_data is ' . strlen((string) $b['callback_data']) . ' bytes, 64 at most): ' . $b['callback_data'];
                }
            }
        }
        if ($n > 100) {
            return "reply markup is too long ($n buttons, 100 at most)";
        }
    }
    // ordinary HTML has Telegram's few tags only: a <table> or <h3> that
    // leaked into a sendMessage (an article's HTML) is refused by Telegram
    foreach (['text', 'caption'] as $field) {
        if (isset($p[$field]) && is_string($p[$field]) && strtolower((string) ($p['parse_mode'] ?? '')) === 'html'
            && preg_match_all('~<(/?)([a-zA-Z][a-zA-Z0-9-]*)~', $p[$field], $tm)) {
            foreach ($tm[2] as $tag) {
                if (!in_array(strtolower($tag), ['b', 'strong', 'i', 'em', 'u', 'ins', 's', 'strike', 'del', 'span', 'tg-spoiler', 'a', 'tg-emoji', 'code', 'pre', 'blockquote', 'tg-time', 'br'], true)) {
                    return "can't parse entities: Unsupported start tag \"" . strtolower($tag) . "\"";
                }
            }
        }
    }
    foreach (['text' => 4096, 'caption' => 1024] as $field => $max) {
        if (!isset($p[$field]) || !is_string($p[$field])) {
            continue;
        }
        $plain = (string) $p[$field];
        if (strtolower((string) ($p['parse_mode'] ?? '')) === 'html') {
            $plain = html_entity_decode(strip_tags($plain), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        $len = intdiv(strlen((string) mb_convert_encoding($plain, 'UTF-16LE', 'UTF-8')), 2);
        if ($len > $max) {
            return ($field === 'text' ? 'message is too long' : 'message caption is too long') . " ($len of $max)";
        }
    }
    return null;
}
if (in_array(strtolower($method), ['sendmessage', 'editmessagetext', 'sendphoto', 'senddocument', 'sendvideo', 'editmessagecaption', 'editmessagereplymarkup'], true)
    && ($why = rig_refusal($params)) !== null) {
    file_put_contents(dirname($log) . '/tg_refused.log', json_encode(['m' => $method, 'why' => $why, 'text' => mb_substr((string) ($params['text'] ?? $params['caption'] ?? ''), 0, 80)], JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
    echo json_encode(['ok' => false, 'error_code' => 400, 'description' => 'Bad Request: ' . $why]);
    exit;
}
$chat = $params['chat_id'] ?? 0;
// 📰 rich messages (Bot API 10.1). The ids sent as articles are kept, and with
// rich_strict (a file next to the log) Telegram's least forgiving reading is
// played: an article is never edited into a plain message, nor a plain one
// into an article - so the bot's way around both gets tested.
$richIds = dirname($log) . '/tg_rich_ids.txt';
$richStrict = is_file(dirname($log) . '/rich_strict');
$isRich = function ($mid) use ($richIds) {
    return in_array((string) (int) $mid, array_filter(explode("\n", (string) @file_get_contents($richIds))), true);
};
$richRefuse = function ($why) use ($log, $method, $params) {
    file_put_contents(dirname($log) . '/tg_refused.log', json_encode(['m' => $method, 'why' => $why, 'text' => mb_substr((string) ($params['rich_message'] ?? $params['text'] ?? ''), 0, 80)], JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
    echo json_encode(['ok' => false, 'error_code' => 400, 'description' => 'Bad Request: ' . $why]);
    exit;
};
if (in_array(strtolower($method), ['sendrichmessage', 'editmessagetext'], true) && isset($params['rich_message'])) {
    $rm = json_decode((string) $params['rich_message'], true);
    $parts = is_array($rm) ? count(array_intersect(array_keys($rm), ['html', 'markdown', 'blocks'])) : 0;
    if ($parts !== 1) {
        $richRefuse('RICH_MESSAGE_INVALID (exactly one of html, markdown, blocks)');
    }
    if (isset($rm['html']) && (trim((string) $rm['html']) === '' || strpos((string) $rm['html'], 'RIG_REFUSE') !== false)) {
        $richRefuse('RICH_MESSAGE_HTML_INVALID');
    }
    if (strtolower($method) === 'editmessagetext' && $richStrict && !$isRich($params['message_id'] ?? 0)) {
        $richRefuse("message can't be edited to a rich message");
    }
}
if (strtolower($method) === 'editmessagetext' && !isset($params['rich_message']) && $richStrict && $isRich($params['message_id'] ?? 0)) {
    $richRefuse("rich message can't be edited to a plain message");
}
if (strtolower($method) === 'sendrichmessage') {
    file_put_contents($richIds, $id . "\n", FILE_APPEND | LOCK_EX);
}
if (strtolower($method) === 'editmessagetext' && isset($params['rich_message'])) {
    file_put_contents($richIds, (int) ($params['message_id'] ?? 0) . "\n", FILE_APPEND | LOCK_EX);
}
switch (strtolower($method)) {
    case 'getme': $r = ['id' => 999, 'is_bot' => true, 'first_name' => 'RigBot', 'username' => 'rigbot']; break;
    case 'getchatmember': $r = ['status' => 'member', 'user' => ['id' => (int) ($params['user_id'] ?? 0)]]; break;
    case 'getchat': $r = ['id' => (int) $chat, 'type' => 'private', 'first_name' => 'User']; break;
    case 'getfile': $r = ['file_id' => $params['file_id'] ?? '', 'file_path' => 'photos/x.jpg']; break;
    case 'answercallbackquery': case 'setwebhook': case 'deletemessage': case 'setmessagereaction':
    case 'setmycommands': case 'sendchataction': case 'editmessagereplymarkup': $r = true; break;
    case 'getwebhookinfo': $r = ['url' => '', 'pending_update_count' => 0]; break;
    case 'createforumtopic': $r = ['message_thread_id' => $id, 'name' => $params['name'] ?? '']; break;
    default: $r = ['message_id' => $id, 'date' => time(), 'chat' => ['id' => (int) $chat, 'type' => 'private'], 'text' => $params['text'] ?? ''];
}
echo json_encode(['ok' => true, 'result' => $r]);
