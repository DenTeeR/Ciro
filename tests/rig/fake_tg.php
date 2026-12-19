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
