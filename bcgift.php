<?php
// 🎁 گیفت پیام همگانی - a button under a broadcast. Each user the message
// reached taps it, picks one of their services, and the gift lands on that
// service: 🔋 its used volume back to zero (its time untouched), ⏳ time added
// on top of what is left (its volume untouched), or both.
//
// The admin sets it up in the broadcast's own flow (👤 مدیریت کاربر ← 📨 بخش
// ارسال پیام ← ارسال همگانی ← ... ← دکمه‌ی زیر پیام ← 🎁 گیفت): what it gives; for time, a number of
// days or one full period of the service itself - always added to what is
// left, never in its place; on how many services one user may use it (1
// unless set); and how long the button holds (48 hours unless set, in hours
// or days, counted from when the message reached that user).
//
// Who may use it: only the users the broadcast reached (bc_gift_user, written
// by the cron as each message is delivered), only on their own live services
// (active, warned, not started yet - not ended ones, not a test, not an hourly
// one), each service once, at most per_user services. The claim is taken
// under a lock (one user, one gift) and written down before the panel is
// changed; if the panel refuses, it is taken back so the user can try again.
// A second tap never gives twice.

if (!function_exists('bcg_ensure_schema')) {
    function bcg_ensure_schema()
    {
        static $done = false;
        global $pdo;
        if ($done || !($pdo instanceof PDO)) {
            return;
        }
        $done = true;
        try {
            $pdo->query("CREATE TABLE IF NOT EXISTS bc_gift (
                id INT AUTO_INCREMENT PRIMARY KEY,
                kind VARCHAR(8) NOT NULL DEFAULT 'vol',
                tmode VARCHAR(8) NOT NULL DEFAULT 'days',
                days INT NOT NULL DEFAULT 0,
                per_user INT NOT NULL DEFAULT 1,
                dur INT NOT NULL DEFAULT 172800,
                dur_n INT NOT NULL DEFAULT 48,
                dur_u VARCHAR(2) NOT NULL DEFAULT 'h',
                lang VARCHAR(5) NOT NULL DEFAULT 'fa',
                created_by VARCHAR(50) NOT NULL DEFAULT '',
                created_at INT NOT NULL DEFAULT 0,
                ended INT NOT NULL DEFAULT 0)
                ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci");
            // one row per user the message reached: when (the button holds from
            // then), the message itself, and the gift's own screen in that chat
            $pdo->query("CREATE TABLE IF NOT EXISTS bc_gift_user (
                gift_id INT NOT NULL,
                user_id VARCHAR(50) NOT NULL,
                sent_at INT NOT NULL DEFAULT 0,
                msg_id BIGINT NOT NULL DEFAULT 0,
                pick_msg BIGINT NOT NULL DEFAULT 0,
                PRIMARY KEY (gift_id, user_id))
                ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci");
            // one row per service a gift went on - the unique key is what keeps
            // a double tap from giving it twice
            $pdo->query("CREATE TABLE IF NOT EXISTS bc_gift_claim (
                id INT AUTO_INCREMENT PRIMARY KEY,
                gift_id INT NOT NULL,
                user_id VARCHAR(50) NOT NULL,
                id_invoice VARCHAR(200) NOT NULL,
                username VARCHAR(300) NOT NULL DEFAULT '',
                panel VARCHAR(300) NOT NULL DEFAULT '',
                state VARCHAR(10) NOT NULL DEFAULT 'pending',
                detail TEXT NULL,
                at INT NOT NULL DEFAULT 0,
                UNIQUE KEY bc_gift_inv (gift_id, id_invoice),
                KEY bc_gift_uid (gift_id, user_id))
                ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci");
        } catch (\Throwable $e) {
            error_log('bcgift schema: ' . $e->getMessage());
        }
    }

    // ---- texts ----

    function bcg_lang_of($u)
    {
        return is_array($u) && in_array($u['lang'] ?? '', panel_langs(), true) ? $u['lang'] : 'fa';
    }
    function bcg_t($lang)
    {
        return lang_tab_texts($lang)['users']['bcgift'];
    }
    function bcg_at()
    {
        return panel_texts()['Admin']['BcGift'];
    }

    // ---- the admin's draft, kept in Processing_value while the broadcast is set up ----

    function bcg_draft($ud)
    {
        $ud = is_array($ud) ? $ud : [];
        $u = ($ud['bcg_u'] ?? 'h') === 'd' ? 'd' : 'h';
        $v = (int) ($ud['bcg_v'] ?? ($u === 'd' ? 2 : 48));
        return [
            'kind' => in_array($ud['bcg_k'] ?? '', ['vol', 'time', 'both'], true) ? $ud['bcg_k'] : 'vol',
            'tmode' => ($ud['bcg_m'] ?? '') === 'period' ? 'period' : 'days',
            'days' => max(1, min(365, (int) ($ud['bcg_d'] ?? 7))),
            'per_user' => max(1, min(50, (int) ($ud['bcg_p'] ?? 1))),
            'dur_u' => $u,
            'dur_n' => max(1, min($u === 'd' ? 60 : 720, $v)),
        ];
    }
    function bcg_has_time(array $g)
    {
        return in_array($g['kind'], ['time', 'both'], true);
    }
    function bcg_has_vol(array $g)
    {
        return in_array($g['kind'], ['vol', 'both'], true);
    }
    // «48 ساعت» / «2 days» - in the unit the admin chose (48 hours stay 48
    // hours, not «2 روز»)
    function bcg_dur_text($n, $u, $lang = 'fa')
    {
        $w = lang_tab_texts($lang)['common']['units'] ?? [];
        $n = (int) $n;
        if ($u === 'd') {
            return $n . ' ' . ($n === 1 ? ($w['dayOne'] ?? 'day') : ($w['dayMany'] ?? 'days'));
        }
        return $n . ' ' . ($n === 1 ? ($w['hourOne'] ?? 'hour') : ($w['hourMany'] ?? 'hours'));
    }
    function bcg_days_text($days, $lang = 'fa')
    {
        return bulkgift_hours_text((int) round((float) $days * 24), $lang);
    }

    // the admin's lines about a gift: what it gives, how much, to whom, how long
    function bcg_admin_lines(array $g)
    {
        $t = bcg_at();
        $out = strtr($t['lineKind'], ['{kind}' => $t['kind_' . $g['kind']]]);
        if (bcg_has_time($g)) {
            $out .= "\n" . strtr($t['lineTime'], ['{time}' => $g['tmode'] === 'period' ? $t['timePeriod'] : strtr($t['timeDays'], ['{days}' => bcg_days_text($g['days'])])]);
        }
        $out .= "\n" . strtr($t['linePer'], ['{n}' => (int) $g['per_user']]);
        $out .= "\n" . strtr($t['lineValid'], ['{valid}' => bcg_dur_text($g['dur_n'], $g['dur_u'])]);
        return $out;
    }

    // ⚙️ the settings screen, in place of the button list
    function bcg_settings_payload($ud)
    {
        $t = bcg_at();
        $g = bcg_draft($ud);
        $mark = fn($on, $label) => ($on ? '✅ ' : '') . $label;
        $rows = [];
        $rows[] = [
            ['text' => $mark($g['kind'] === 'vol', $t['kindBtn_vol']), 'callback_data' => 'bcgs|k|vol', 'style' => $g['kind'] === 'vol' ? 'success' : 'primary'],
            ['text' => $mark($g['kind'] === 'time', $t['kindBtn_time']), 'callback_data' => 'bcgs|k|time', 'style' => $g['kind'] === 'time' ? 'success' : 'primary'],
            ['text' => $mark($g['kind'] === 'both', $t['kindBtn_both']), 'callback_data' => 'bcgs|k|both', 'style' => $g['kind'] === 'both' ? 'success' : 'primary'],
        ];
        if (bcg_has_time($g)) {
            $rows[] = [
                ['text' => $mark($g['tmode'] === 'days', $t['modeBtn_days']), 'callback_data' => 'bcgs|m|days', 'style' => $g['tmode'] === 'days' ? 'success' : 'primary'],
                ['text' => $mark($g['tmode'] === 'period', $t['modeBtn_period']), 'callback_data' => 'bcgs|m|period', 'style' => $g['tmode'] === 'period' ? 'success' : 'primary'],
            ];
            if ($g['tmode'] === 'days') {
                $rows[] = [['text' => strtr($t['daysBtn'], ['{days}' => bcg_days_text($g['days'])]), 'callback_data' => 'bcgs|ask|d', 'style' => 'primary']];
            }
        }
        $rows[] = [
            ['text' => '➖', 'callback_data' => 'bcgs|p|-'],
            ['text' => strtr($t['perBtn'], ['{n}' => $g['per_user']]), 'callback_data' => 'bcgs|info|p'],
            ['text' => '➕', 'callback_data' => 'bcgs|p|+'],
        ];
        $rows[] = [
            ['text' => strtr($t['validBtn'], ['{valid}' => bcg_dur_text($g['dur_n'], $g['dur_u'])]), 'callback_data' => 'bcgs|ask|v', 'style' => 'primary'],
            ['text' => $mark($g['dur_u'] === 'h', $t['unitHour']), 'callback_data' => 'bcgs|u|h', 'style' => $g['dur_u'] === 'h' ? 'success' : null],
            ['text' => $mark($g['dur_u'] === 'd', $t['unitDay']), 'callback_data' => 'bcgs|u|d', 'style' => $g['dur_u'] === 'd' ? 'success' : null],
        ];
        $rows[] = [['text' => $t['continueBtn'], 'callback_data' => 'btntypemessage-gift', 'style' => 'success']];
        $rows[] = [['text' => $t['backBtn'], 'callback_data' => 'typepinmessage-' . (($ud['typepinmessage'] ?? 'no') === 'yes' ? 'yes' : 'no'), 'style' => 'danger']];
        foreach ($rows as &$r) {
            foreach ($r as &$b) {
                if (array_key_exists('style', $b) && $b['style'] === null) {
                    unset($b['style']);
                }
            }
        }
        unset($r, $b);
        $cap = strtr($t['settingsCaption'], ['{lines}' => bcg_admin_lines($g)]);
        return [$cap, json_encode(['inline_keyboard' => $rows])];
    }

    // the admin's taps on that screen and the numbers typed into it: true when handled
    function bcg_admin_dispatch()
    {
        global $from_id, $datain, $message_id, $user, $text, $callback_query_id;
        $t = bcg_at();
        $ud = json_decode((string) ($user['Processing_value'] ?? ''), true);
        $alert = fn($s) => telegram('answerCallbackQuery', ['callback_query_id' => $callback_query_id, 'text' => $s, 'show_alert' => true, 'cache_time' => 1]);
        // a number typed for ✏️ روز / ✏️ اعتبار
        if (is_array($user) && $datain === '' && preg_match('/^bcgs_in:(d|v):(\d+):(\d+)$/', (string) ($user['step'] ?? ''), $sm)) {
            $raw = bulkgift_digits(trim((string) $text));
            if (!preg_match('/\d/', $raw)) {
                // a menu button instead of a number: the admin left the question
                // and the tap goes where it was meant to
                step('home', $from_id);
                deletemessage($from_id, (int) $sm[3]);
                return false;
            }
            deletemessage($from_id, $message_id);
            $n = ctype_digit($raw) ? (int) $raw : 0;
            $g = bcg_draft($ud);
            $max = $sm[1] === 'd' ? 365 : ($g['dur_u'] === 'd' ? 60 : 720);
            if ($n < 1 || $n > $max) {
                Editmessagetext($from_id, (int) $sm[3], strtr($t['badNumber'], ['{max}' => $max]) . "\n\n" . ($sm[1] === 'd' ? $t['askDays'] : strtr($t['askValid'], ['{unit}' => $g['dur_u'] === 'd' ? $t['unitDay'] : $t['unitHour']])), json_encode(['inline_keyboard' => [[['text' => $t['cancelBtn'], 'callback_data' => 'bcgs|cx|' . $sm[3], 'style' => 'danger']]]]), 'HTML');
                return true;
            }
            savedata('save', $sm[1] === 'd' ? 'bcg_d' : 'bcg_v', $n);
            step('home', $from_id);
            deletemessage($from_id, (int) $sm[3]);
            $ud = json_decode((string) (select("user", "Processing_value", "id", $from_id, "select", ['cache' => false])['Processing_value'] ?? ''), true);
            [$cap, $kb] = bcg_settings_payload($ud);
            Editmessagetext($from_id, (int) $sm[2], $cap, $kb, 'HTML');
            return true;
        }
        if (!preg_match('/^bcgs\|(open|k|m|p|u|ask|cx|info)(?:\|([a-z0-9+\-]+))?$/', (string) $datain, $m)) {
            return false;
        }
        if (!is_array($ud) || !isset($ud['typeservice'])) {
            deletemessage($from_id, $message_id);
            sendmessage($from_id, panel_texts()['Admin']['messageBulk']['errorRestart'], null, 'HTML');
            return true;
        }
        $what = $m[1];
        $arg = $m[2] ?? '';
        if ($what === 'info') {
            $alert($t['perInfo']);
            return true;
        }
        if ($what === 'cx') {
            step('home', $from_id);
            deletemessage($from_id, $message_id);
            return true;
        }
        if ($what === 'ask' && in_array($arg, ['d', 'v'], true)) {
            telegram('answerCallbackQuery', ['callback_query_id' => $callback_query_id, 'cache_time' => 1]);
            $g = bcg_draft($ud);
            $q = $arg === 'd' ? $t['askDays'] : strtr($t['askValid'], ['{unit}' => $g['dur_u'] === 'd' ? $t['unitDay'] : $t['unitHour']]);
            $pr = sendmessage($from_id, $q, json_encode(['inline_keyboard' => [[['text' => $t['cancelBtn'], 'callback_data' => 'bcgs|cx', 'style' => 'danger']]]]), 'HTML');
            $prId = (int) ($pr['result']['message_id'] ?? 0);
            step("bcgs_in:{$arg}:{$message_id}:{$prId}", $from_id);
            return true;
        }
        $g = bcg_draft($ud);
        if ($what === 'k' && in_array($arg, ['vol', 'time', 'both'], true)) {
            savedata('save', 'bcg_k', $arg);
        } elseif ($what === 'm' && in_array($arg, ['days', 'period'], true)) {
            savedata('save', 'bcg_m', $arg);
        } elseif ($what === 'p' && in_array($arg, ['-', '+'], true)) {
            $n = $g['per_user'] + ($arg === '+' ? 1 : -1);
            if ($n < 1 || $n > 50) {
                $alert($n < 1 ? $t['perMin'] : $t['perMax']);
                return true;
            }
            savedata('save', 'bcg_p', $n);
        } elseif ($what === 'u' && in_array($arg, ['h', 'd'], true)) {
            if ($arg !== $g['dur_u']) {
                // the same length in the other unit: 48 hours are 2 days
                $n = $arg === 'd' ? max(1, (int) round($g['dur_n'] / 24)) : min(720, $g['dur_n'] * 24);
                savedata('save', 'bcg_u', $arg);
                savedata('save', 'bcg_v', $n);
            }
        }
        telegram('answerCallbackQuery', ['callback_query_id' => $callback_query_id, 'cache_time' => 1]);
        $ud = json_decode((string) (select("user", "Processing_value", "id", $from_id, "select", ['cache' => false])['Processing_value'] ?? ''), true);
        [$cap, $kb] = bcg_settings_payload($ud);
        Editmessagetext($from_id, $message_id, $cap, $kb, 'HTML');
        return true;
    }

    // ✅ the broadcast starts: the gift is made from the draft
    function bcg_create(array $ud, $adminId, $lang)
    {
        global $pdo;
        bcg_ensure_schema();
        $g = bcg_draft($ud);
        $dur = $g['dur_n'] * ($g['dur_u'] === 'd' ? 86400 : 3600);
        $pdo->prepare("INSERT INTO bc_gift (kind, tmode, days, per_user, dur, dur_n, dur_u, lang, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$g['kind'], $g['tmode'], $g['days'], $g['per_user'], $dur, $g['dur_n'], $g['dur_u'], (string) $lang, (string) $adminId, time()]);
        return (int) $pdo->lastInsertId();
    }
    function bcg_get($id)
    {
        global $pdo;
        bcg_ensure_schema();
        $st = $pdo->prepare("SELECT * FROM bc_gift WHERE id = ?");
        $st->execute([(int) $id]);
        $g = $st->fetch(PDO::FETCH_ASSOC);
        return $g ?: null;
    }
    // the cron, as each message is delivered: from now on its button holds for this user
    function bcg_mark_sent($giftId, $userId, $msgId)
    {
        global $pdo;
        try {
            bcg_ensure_schema();
            $pdo->prepare("INSERT IGNORE INTO bc_gift_user (gift_id, user_id, sent_at, msg_id) VALUES (?, ?, ?, ?)")
                ->execute([(int) $giftId, (string) $userId, time(), (int) $msgId]);
        } catch (\Throwable $e) {
            error_log('bcgift sent: ' . $e->getMessage());
        }
    }
    // the button under the broadcast, in the readers' language (🎨)
    function bcg_button($lang, $giftId)
    {
        $def = genbtn_defs('xe', lang_tab_texts($lang))[0];
        return genbtn_render($def, genbtn_override($lang, 'users.bcgift.btn', 0), genbtn_tap_cb('xe', 'bcg|' . (int) $giftId));
    }
    function bcg_keyboard($lang, $giftId)
    {
        return json_encode(['inline_keyboard' => [[bcg_button($lang, $giftId)]]]);
    }

    // ---- the customer's side ----

    // the bot's states a service may be in to get it (not ended ones)
    function bcg_live_statuses()
    {
        return ['active', 'sendedwarn', 'send_on_hold'];
    }
    // panels where a volume reset is not really made (it answers «done» and
    // changes nothing), and those that take whole days only
    function bcg_no_reset_types()
    {
        return ['hiddify', 'ciro_agent'];
    }
    function bcg_period_days(array $inv)
    {
        $d = (float) ($inv['Service_time'] ?? 0);
        return $d > 0 ? $d : 0;
    }
    // can this service get this gift, from what the bot knows of it? (the
    // panel is asked again on ✅)
    function bcg_inv_fits(array $g, array $inv, $panelType)
    {
        if (!in_array((string) ($inv['Status'] ?? ''), bcg_live_statuses(), true)) {
            return false;
        }
        $k = bulkgift_kind_of($inv);
        if ($k === 'payg' || $k === 'test') {
            return false;
        }
        $vol = bcg_has_vol($g) && (float) ($inv['Volume'] ?? 0) > 0 && !in_array((string) $panelType, bcg_no_reset_types(), true);
        // a service with no end of time cannot be given more of it
        $time = bcg_has_time($g) && bcg_period_days($inv) > 0;
        if ($g['kind'] === 'vol') {
            return $vol;
        }
        if ($g['kind'] === 'time') {
            return $time;
        }
        return $vol || $time;
    }
    // this user's services that can still get it, newest first
    function bcg_services(array $g, $userId)
    {
        global $pdo;
        $st = $pdo->prepare("SELECT * FROM invoice WHERE id_user = ? AND Status IN ('" . implode("', '", bcg_live_statuses()) . "') AND id_invoice NOT IN (SELECT id_invoice FROM bc_gift_claim WHERE gift_id = ?) ORDER BY CAST(time_sell AS UNSIGNED) DESC");
        $st->execute([(string) $userId, (int) $g['id']]);
        $types = [];
        $out = [];
        while ($inv = $st->fetch(PDO::FETCH_ASSOC)) {
            $loc = (string) $inv['Service_location'];
            if (!array_key_exists($loc, $types)) {
                $p = select("marzban_panel", "type", "name_panel", $loc, "select");
                $types[$loc] = is_array($p) ? (string) $p['type'] : null;
            }
            if ($types[$loc] === null || strlen('bcgc|' . $g['id'] . '|' . $inv['id_invoice']) > 64) {
                continue;
            }
            if (bcg_inv_fits($g, $inv, $types[$loc])) {
                $out[] = $inv;
            }
        }
        return $out;
    }
    function bcg_recipient($giftId, $userId)
    {
        global $pdo;
        $st = $pdo->prepare("SELECT * FROM bc_gift_user WHERE gift_id = ? AND user_id = ?");
        $st->execute([(int) $giftId, (string) $userId]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    function bcg_used($giftId, $userId)
    {
        global $pdo;
        $st = $pdo->prepare("SELECT COUNT(*) FROM bc_gift_claim WHERE gift_id = ? AND user_id = ?");
        $st->execute([(int) $giftId, (string) $userId]);
        return (int) $st->fetchColumn();
    }
    // why this user cannot use it now, as an alert, or null
    function bcg_refusal($g, $rec, $userId, $lang)
    {
        $t = bcg_t($lang);
        if (!is_array($g)) {
            return $t['expired'];
        }
        if ((int) $g['ended'] > 0) {
            return $t['ended'];
        }
        if (!is_array($rec)) {
            return $t['notYours'];
        }
        if (time() > (int) $rec['sent_at'] + (int) $g['dur']) {
            return $t['expired'];
        }
        if (bcg_used($g['id'], $userId) >= (int) $g['per_user']) {
            return strtr($t['limit'], ['{n}' => (int) $g['per_user']]);
        }
        return null;
    }
    // what it gives, in the customer's words
    function bcg_gift_text(array $g, $lang)
    {
        $t = bcg_t($lang);
        $lines = [];
        if (bcg_has_vol($g)) {
            $lines[] = $t['giftVol'];
        }
        if (bcg_has_time($g)) {
            $lines[] = $g['tmode'] === 'period' ? $t['giftPeriod'] : strtr($t['giftDays'], ['{days}' => bcg_days_text($g['days'], $lang)]);
        }
        return implode("\n", $lines);
    }
    function bcg_until_text(array $g, array $rec, $lang)
    {
        return format_datetime('Y/m/d H:i', (int) $rec['sent_at'] + (int) $g['dur'], $lang);
    }
    function bcg_service_label(array $inv)
    {
        $name = trim((string) ($inv['username'] ?? ''));
        $note = trim((string) ($inv['note'] ?? ''));
        return '🔹 ' . mb_substr($name, 0, 40) . ($note !== '' && $note !== '0' ? ' · ' . mb_substr($note, 0, 20) : '');
    }
    // 👇 the list of services to pick from
    function bcg_pick_payload(array $g, array $rec, array $u, array $list, $page = 1)
    {
        $lang = bcg_lang_of($u);
        $t = bcg_t($lang);
        $per = 8;
        $pages = max(1, (int) ceil(count($list) / $per));
        $page = max(1, min($pages, (int) $page));
        $rows = [];
        foreach (array_slice($list, ($page - 1) * $per, $per) as $inv) {
            $rows[] = [['text' => bcg_service_label($inv), 'callback_data' => 'bcgp|' . $g['id'] . '|' . $inv['id_invoice']]];
        }
        if ($pages > 1) {
            $nav = [];
            if ($page > 1) {
                $nav[] = ['text' => '◀️', 'callback_data' => 'bcgl|' . $g['id'] . '|' . ($page - 1)];
            }
            $nav[] = ['text' => "{$page}/{$pages}", 'callback_data' => 'bcgl|' . $g['id'] . '|' . $page];
            if ($page < $pages) {
                $nav[] = ['text' => '▶️', 'callback_data' => 'bcgl|' . $g['id'] . '|' . ($page + 1)];
            }
            $rows[] = $nav;
        }
        $rows[] = [bt_button($lang, 'users.bcgift.closeBtn', $t['closeBtn'], 'bcgx|' . $g['id'], 'danger')];
        $left = max(0, (int) $g['per_user'] - bcg_used($g['id'], $u['id']));
        bottext_extras_key_hint('users.bcgift.pick');
        $cap = strtr($t['pick'], [
            '{gift}' => bcg_gift_text($g, $lang),
            '{left}' => $left,
            '{until}' => bcg_until_text($g, $rec, $lang),
        ]);
        return [$cap, json_encode(['inline_keyboard' => $rows])];
    }

    // What the gift does to one service: reads the panel first, then changes it
    // through the very calls a renewal and «زمان اضافه» go through.
    // ['ok' => bool, 'why' => alert key, 'msg' => panel's words, 'given' => [...], 'partial' => panel's words]
    function bcg_apply(array $g, array $inv)
    {
        global $pdo;
        $panel = select("marzban_panel", "*", "name_panel", $inv['Service_location'], "select");
        if (!is_array($panel)) {
            return ['ok' => false, 'why' => 'failed', 'msg' => 'panel not found'];
        }
        $mp = bulkgift_manage_panel();
        $d = $mp->DataUser($panel['name_panel'], $inv['username']);
        if (!is_array($d) || ($d['status'] ?? '') === 'Unsuccessful' || !is_string($d['status'] ?? null) || trim($d['status']) === '') {
            return ['ok' => false, 'why' => 'failed', 'msg' => is_array($d) ? bulkgift_msg($d['msg'] ?? 'bad answer') : 'bad answer'];
        }
        $state = bulkgift_status($d);
        if (!in_array($state, ['active', 'on_hold'], true)) {
            return ['ok' => false, 'why' => 'inactive'];
        }
        $type = (string) $panel['type'];
        $limit = (float) ($d['data_limit'] ?? 0);
        $used = (float) ($d['used_traffic'] ?? 0);
        $expire = (int) ($d['expire'] ?? 0);
        $volWhy = null;
        if (bcg_has_vol($g)) {
            if ($limit <= 0) {
                $volWhy = 'unlimitedVol';
            } elseif (in_array($type, bcg_no_reset_types(), true)) {
                $volWhy = 'unsupported';
            } elseif ($used <= 0) {
                $volWhy = 'nothingVol';
            }
        }
        $doVol = bcg_has_vol($g) && $volWhy === null;
        $days = 0;
        $hold = null;
        $timeWhy = null;
        if (bcg_has_time($g)) {
            $days = $g['tmode'] === 'period' ? bcg_period_days($inv) : (float) $g['days'];
            if (in_array($type, bcg_no_reset_types(), true)) {
                // these two take whole days only
                $days = (float) round($days);
            }
            if ($days <= 0) {
                $timeWhy = 'unlimitedTime';
            } elseif ($state === 'on_hold') {
                // not started yet: the time goes on its length, and it keeps waiting
                $hold = bulkgift_hold_seconds($panel, $inv['username']);
                if (!$hold) {
                    $timeWhy = 'unsupported';
                }
            } elseif ($expire <= 0) {
                $timeWhy = 'unlimitedTime';
            }
        }
        $doTime = bcg_has_time($g) && $timeWhy === null;
        if (!$doVol && !$doTime) {
            return ['ok' => false, 'why' => $g['kind'] === 'time' ? $timeWhy : ($volWhy ?? $timeWhy ?? 'nothingVol')];
        }
        // extra_time() marks every service with this name active: an old,
        // removed one with the same name would come back
        $st = $pdo->prepare("SELECT id_invoice, Status FROM invoice WHERE username = ? AND id_invoice <> ?");
        $st->execute([$inv['username'], $inv['id_invoice']]);
        $others = $st->fetchAll(PDO::FETCH_ASSOC);
        $given = [];
        if ($doVol) {
            $r = $mp->ResetUserDataUsage($inv['username'], $panel['name_panel']);
            if (!is_array($r) || empty($r['status'])) {
                return ['ok' => false, 'why' => 'failed', 'msg' => bulkgift_msg(is_array($r) ? ($r['msg'] ?? '') : '')];
            }
            $given['vol'] = $used;
            // volume back to zero: its warnings may come again; what was sent
            // about time stays sent
            $n = json_decode((string) ($inv['notifctions'] ?? ''), true);
            $n = is_array($n) ? $n : [];
            unset($n['volumePctSent'], $n['volGbSent'], $n['volEndSent']);
            $n['volume'] = false;
            update("invoice", "notifctions", json_encode($n), 'id_invoice', $inv['id_invoice']);
        }
        $partial = null;
        if ($doTime) {
            if ($hold) {
                $r = $mp->Modifyuser($inv['username'], $panel['name_panel'], bulkgift_hold_config($panel, $hold + (int) round($days * 86400)));
            } else {
                $r = $mp->extra_time($inv['username'], $panel['code_panel'], $days);
            }
            $fix = $pdo->prepare("UPDATE invoice SET Status = ? WHERE id_invoice = ?");
            foreach ($others as $o) {
                $fix->execute([$o['Status'], $o['id_invoice']]);
            }
            // still waiting for its first connection: the bot's reminder about
            // that was sent already, and «active» would send it again
            if ((string) $inv['Status'] === 'send_on_hold' && $state === 'on_hold') {
                $fix->execute(['send_on_hold', $inv['id_invoice']]);
            }
            clearSelectCache('invoice');
            if (!is_array($r) || empty($r['status'])) {
                $msg = bulkgift_msg(is_array($r) ? ($r['msg'] ?? '') : '');
                if (!$given) {
                    return ['ok' => false, 'why' => 'failed', 'msg' => $msg];
                }
                $partial = $msg;
            } else {
                $given['days'] = $days;
            }
        }
        // 🧾 the service's history (👤 مدیریت کاربر ← سفارش‌ها)
        try {
            $ins = $pdo->prepare("INSERT INTO service_other (id_user, username, value, type, time, price, status, output) VALUES (?, ?, ?, ?, ?, '0', 'paid', ?)");
            $out = json_encode(['bc_gift' => (int) $g['id']]);
            if (isset($given['vol'])) {
                $ins->execute([(string) $inv['id_user'], (string) $inv['username'], json_encode(['volume_reset' => $given['vol'], 'old_volume' => $limit, 'expire_old' => $expire]), 'gift_reset', date('Y/m/d H:i:s'), $out]);
            }
            if (isset($given['days'])) {
                $ins->execute([(string) $inv['id_user'], (string) $inv['username'], json_encode(['time_value' => $given['days'], 'old_volume' => $limit, 'expire_old' => $expire]), 'gift_time', date('Y/m/d H:i:s'), $out]);
            }
        } catch (\Throwable $e) {
            error_log('bcgift history: ' . $e->getMessage());
        }
        return ['ok' => true, 'given' => $given, 'partial' => $partial];
    }
    // «🔋 2.5 GB used volume reset · ⏳ 7 days added», in $lang's words
    function bcg_given_text(array $given, $lang)
    {
        $t = bcg_t($lang);
        $lines = [];
        if (isset($given['vol'])) {
            $lines[] = strtr($t['givenVol'], ['{used}' => bulkgift_gb_text($given['vol'] / pow(1024, 3), $lang)]);
        }
        if (isset($given['days'])) {
            $lines[] = strtr($t['givenTime'], ['{days}' => bcg_days_text($given['days'], $lang)]);
        }
        return implode("\n", $lines);
    }
    // 📣 the report group hears of every one - and of a panel that refused
    function bcg_report(array $g, array $u, array $inv, array $res)
    {
        $setting = select("setting", "*", null, null, "select");
        if (!is_array($setting) || (string) ($setting['Channel_Report'] ?? '') === '' || (string) $setting['Channel_Report'] === '0') {
            return;
        }
        $t = bcg_at();
        $ok = !empty($res['ok']);
        $topic = select("topicid", "idreport", "report", $ok && empty($res['partial']) ? 'otherservice' : 'errorreport', "select");
        $text = strtr($ok ? $t['report'] : $t['reportFailed'], [
            '{gift}' => (int) $g['id'],
            '{id}' => (int) $u['id'],
            '{user}' => htmlspecialchars((string) ($u['username'] ?? '')),
            '{service}' => htmlspecialchars((string) $inv['username']),
            '{panel}' => htmlspecialchars((string) $inv['Service_location']),
            '{given}' => $ok ? bcg_given_text($res['given'] ?? [], 'fa') : '',
            '{lines}' => bcg_admin_lines($g),
            '{error}' => htmlspecialchars((string) ($res['partial'] ?? $res['msg'] ?? '')),
            '{time}' => jdate('Y/m/d H:i:s'),
        ]);
        if ($ok && !empty($res['partial'])) {
            $text .= "\n" . strtr($t['reportPartial'], ['{error}' => htmlspecialchars((string) $res['partial'])]);
        }
        telegram('sendmessage', [
            'chat_id' => $setting['Channel_Report'],
            'message_thread_id' => is_array($topic) ? $topic['idreport'] : 0,
            'text' => $text,
            'parse_mode' => 'HTML',
            'reply_markup' => json_encode(['inline_keyboard' => [[
                ['text' => $t['reportUserBtn'], 'callback_data' => 'manageuser_' . $u['id']],
            ]]]),
        ]);
    }
    // all used up: the button under this user's broadcast goes, so nothing old is tapped
    function bcg_drop_button(array $rec)
    {
        if ((int) ($rec['msg_id'] ?? 0) > 0) {
            telegram('editMessageReplyMarkup', [
                'chat_id' => $rec['user_id'],
                'message_id' => (int) $rec['msg_id'],
                'reply_markup' => json_encode(['inline_keyboard' => []]),
            ]);
        }
    }

    // the customer's taps: true when handled
    function bcg_dispatch()
    {
        global $from_id, $datain, $message_id, $user, $callback_query_id, $pdo;
        if (!is_array($user) || !preg_match('/^(bcg|bcgl|bcgp|bcgc|bcgx)\|(\d+)(?:\|([^|]{1,48}))?$/', (string) $datain, $m)) {
            return false;
        }
        bcg_ensure_schema();
        $lang = bcg_lang_of($user);
        $t = bcg_t($lang);
        $alert = fn($s) => telegram('answerCallbackQuery', ['callback_query_id' => $callback_query_id, 'text' => $s, 'show_alert' => true, 'cache_time' => 1]);
        [, $what, $gid] = $m;
        $arg = $m[3] ?? '';
        if ($what === 'bcgx') {
            deletemessage($from_id, $message_id);
            $pdo->prepare("UPDATE bc_gift_user SET pick_msg = 0 WHERE gift_id = ? AND user_id = ? AND pick_msg = ?")->execute([(int) $gid, (string) $from_id, (int) $message_id]);
            return true;
        }
        $g = bcg_get($gid);
        $rec = is_array($g) ? bcg_recipient($g['id'], $from_id) : null;
        // the gift's own screen after its last use: the alert and a ✅ that stays
        $why = bcg_refusal($g, $rec, $from_id, $lang);
        if ($why !== null && $what !== 'bcgc') {
            $alert($why);
            return true;
        }
        if ($what === 'bcg' || $what === 'bcgl') {
            $list = bcg_services($g, $from_id);
            if (!$list) {
                $alert($t['noService']);
                return true;
            }
            telegram('answerCallbackQuery', ['callback_query_id' => $callback_query_id, 'cache_time' => 1]);
            [$cap, $kb] = bcg_pick_payload($g, $rec, $user, $list, $what === 'bcgl' ? max(1, (int) $arg) : 1);
            if ($what === 'bcgl') {
                Editmessagetext($from_id, $message_id, $cap, $kb, 'HTML');
                return true;
            }
            // from the broadcast itself: a screen of its own under it (the
            // broadcast stays), and no second one if it is tapped again
            if ((int) $rec['pick_msg'] > 0) {
                deletemessage($from_id, (int) $rec['pick_msg']);
            }
            $res = sendmessage($from_id, $cap, $kb, 'HTML');
            $pdo->prepare("UPDATE bc_gift_user SET pick_msg = ? WHERE gift_id = ? AND user_id = ?")->execute([(int) ($res['result']['message_id'] ?? 0), (int) $g['id'], (string) $from_id]);
            return true;
        }
        // one service: its own, live, not given this gift yet
        $st = $pdo->prepare("SELECT * FROM invoice WHERE id_invoice = ? AND id_user = ?");
        $st->execute([$arg, (string) $from_id]);
        $inv = $st->fetch(PDO::FETCH_ASSOC);
        $panelRow = is_array($inv) ? select("marzban_panel", "type", "name_panel", $inv['Service_location'], "select") : null;
        if ($what === 'bcgp') {
            $taken = $pdo->prepare("SELECT 1 FROM bc_gift_claim WHERE gift_id = ? AND id_invoice = ?");
            $taken->execute([(int) $g['id'], $arg]);
            if (!is_array($inv) || !is_array($panelRow) || $taken->fetchColumn() || !bcg_inv_fits($g, $inv, $panelRow['type'])) {
                $alert(!is_array($inv) || !is_array($panelRow) || !in_array((string) ($inv['Status'] ?? ''), bcg_live_statuses(), true) ? $t['inactive'] : $t['taken']);
                return true;
            }
            telegram('answerCallbackQuery', ['callback_query_id' => $callback_query_id, 'cache_time' => 1]);
            $kb = json_encode(['inline_keyboard' => [
                [bt_button($lang, 'users.bcgift.confirmBtn', $t['confirmBtn'], 'bcgc|' . $g['id'] . '|' . $inv['id_invoice'], 'success')],
                [bt_button($lang, 'users.bcgift.backBtn', $t['backBtn'], 'bcgl|' . $g['id'] . '|1', 'danger')],
            ]]);
            bottext_extras_key_hint('users.bcgift.confirm');
            Editmessagetext($from_id, $message_id, strtr($t['confirm'], [
                '{service}' => htmlspecialchars((string) $inv['username']),
                '{gift}' => bcg_gift_text($g, $lang),
            ]), $kb, 'HTML');
            return true;
        }
        // ✅ - one user, one gift at a time: everything checked again under the lock
        $lock = 'bcg' . (int) $gid . '_' . preg_replace('/\D/', '', (string) $from_id);
        $got = $pdo->query("SELECT GET_LOCK(" . $pdo->quote($lock) . ", 8)")->fetchColumn();
        if ((string) $got !== '1') {
            $alert($t['busy']);
            return true;
        }
        try {
            $why = bcg_refusal(bcg_get($gid), $rec, $from_id, $lang);
            if ($why !== null) {
                $alert($why);
                return true;
            }
            $taken = $pdo->prepare("SELECT 1 FROM bc_gift_claim WHERE gift_id = ? AND id_invoice = ?");
            $taken->execute([(int) $g['id'], $arg]);
            if ($taken->fetchColumn()) {
                $alert($t['taken']);
                return true;
            }
            if (!is_array($inv) || !is_array($panelRow) || !bcg_inv_fits($g, $inv, $panelRow['type'])) {
                $alert($t['inactive']);
                return true;
            }
            try {
                $pdo->prepare("INSERT INTO bc_gift_claim (gift_id, user_id, id_invoice, username, panel, state, at) VALUES (?, ?, ?, ?, ?, 'pending', ?)")
                    ->execute([(int) $g['id'], (string) $from_id, $inv['id_invoice'], (string) $inv['username'], (string) $inv['Service_location'], time()]);
            } catch (\Throwable $e) {
                $alert($t['taken']);
                return true;
            }
            $claimId = (int) $pdo->lastInsertId();
            telegram('answerCallbackQuery', ['callback_query_id' => $callback_query_id, 'text' => $t['working'], 'cache_time' => 1]);
            $res = bcg_apply($g, $inv);
            if (empty($res['ok'])) {
                // nothing was given: the claim goes, the user may try again
                $pdo->prepare("DELETE FROM bc_gift_claim WHERE id = ?")->execute([$claimId]);
                $alert($t[$res['why']] ?? $t['failed']);
                if (($res['why'] ?? '') === 'failed') {
                    bcg_report($g, $user, $inv, $res);
                }
                return true;
            }
            $pdo->prepare("UPDATE bc_gift_claim SET state = 'done', detail = ?, at = ? WHERE id = ?")
                ->execute([json_encode(['given' => $res['given'], 'partial' => $res['partial']], JSON_UNESCAPED_UNICODE), time(), $claimId]);
        } finally {
            $pdo->query("SELECT RELEASE_LOCK(" . $pdo->quote($lock) . ")");
        }
        bcg_report($g, $user, $inv, $res);
        $rows = [[bt_button($lang, 'users.bcgift.serviceBtn', $t['serviceBtn'], 'product_' . $inv['id_invoice'], 'primary')]];
        $more = bcg_used($g['id'], $from_id) < (int) $g['per_user'] ? bcg_services($g, $from_id) : [];
        if ($more) {
            $rows[] = [bt_button($lang, 'users.bcgift.moreBtn', $t['moreBtn'], 'bcgl|' . $g['id'] . '|1', 'success')];
        } else {
            bcg_drop_button($rec);
            $pdo->prepare("UPDATE bc_gift_user SET pick_msg = 0 WHERE gift_id = ? AND user_id = ?")->execute([(int) $g['id'], (string) $from_id]);
        }
        bottext_extras_key_hint('users.bcgift.done');
        Editmessagetext($from_id, $message_id, strtr($t['done'], [
            '{service}' => htmlspecialchars((string) $inv['username']),
            '{given}' => bcg_given_text($res['given'], $lang),
        ]) . (!empty($res['partial']) ? "\n\n" . $t['partial'] : ''), json_encode(['inline_keyboard' => $rows]), 'HTML');
        return true;
    }

    // ---- the admin's list: 📨 بخش ارسال پیام ← 🎁 گیفت‌های پیام همگانی ----

    function bcg_stats($giftId)
    {
        global $pdo;
        $st = $pdo->prepare("SELECT COUNT(*) AS n, COALESCE(MAX(sent_at), 0) AS last FROM bc_gift_user WHERE gift_id = ?");
        $st->execute([(int) $giftId]);
        $r = $st->fetch(PDO::FETCH_ASSOC) ?: ['n' => 0, 'last' => 0];
        $st = $pdo->prepare("SELECT COUNT(*) AS c, COUNT(DISTINCT user_id) AS u, COALESCE(SUM(state = 'pending'), 0) AS p FROM bc_gift_claim WHERE gift_id = ?");
        $st->execute([(int) $giftId]);
        $c = $st->fetch(PDO::FETCH_ASSOC) ?: ['c' => 0, 'u' => 0, 'p' => 0];
        return ['sent' => (int) $r['n'], 'last' => (int) $r['last'], 'claims' => (int) $c['c'], 'users' => (int) $c['u'], 'pending' => (int) $c['p']];
    }
    // 'live' / 'ended' (by the admin) / 'over' (every button's time is up)
    function bcg_state(array $g, array $s)
    {
        if ((int) $g['ended'] > 0) {
            return 'ended';
        }
        // still being sent: not over while the broadcast run is going
        $sending = is_file(__DIR__ . '/cronbot/info') && (int) (json_decode((string) @file_get_contents(__DIR__ . '/cronbot/info'), true)['gift'] ?? 0) === (int) $g['id'];
        if (!$sending && ($s['sent'] === 0 ? (int) $g['created_at'] : $s['last']) + (int) $g['dur'] < time()) {
            return 'over';
        }
        return 'live';
    }
    function bcg_end($giftId)
    {
        global $pdo;
        bcg_ensure_schema();
        $st = $pdo->prepare("UPDATE bc_gift SET ended = ? WHERE id = ? AND ended = 0");
        $st->execute([time(), (int) $giftId]);
        return $st->rowCount() === 1;
    }
    function bcg_list($limit = 10, $offset = 0)
    {
        global $pdo;
        bcg_ensure_schema();
        $st = $pdo->prepare("SELECT * FROM bc_gift ORDER BY id DESC LIMIT " . (int) $limit . " OFFSET " . (int) $offset);
        $st->execute();
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }
    function bcg_count()
    {
        global $pdo;
        bcg_ensure_schema();
        return (int) $pdo->query("SELECT COUNT(*) FROM bc_gift")->fetchColumn();
    }
    function bcg_list_payload($page = 1)
    {
        $t = bcg_at();
        $per = 8;
        $total = bcg_count();
        $pages = max(1, (int) ceil($total / $per));
        $page = max(1, min($pages, (int) $page));
        $rows = [];
        foreach (bcg_list($per, ($page - 1) * $per) as $g) {
            $s = bcg_stats($g['id']);
            $rows[] = [['text' => strtr($t['listRow'], [
                '{state}' => $t['stateIcon_' . bcg_state($g, $s)],
                '{id}' => (int) $g['id'],
                '{kind}' => $t['kind_' . $g['kind']],
                '{claims}' => $s['claims'],
                '{date}' => jdate('m/d', (int) $g['created_at']),
            ]), 'callback_data' => 'bcga|v|' . $g['id'] . '|' . $page]];
        }
        if ($pages > 1) {
            $nav = [];
            if ($page > 1) {
                $nav[] = ['text' => '◀️', 'callback_data' => 'bcga|list|' . ($page - 1)];
            }
            $nav[] = ['text' => "{$page}/{$pages}", 'callback_data' => 'bcga|list|' . $page];
            if ($page < $pages) {
                $nav[] = ['text' => '▶️', 'callback_data' => 'bcga|list|' . ($page + 1)];
            }
            $rows[] = $nav;
        }
        $rows[] = [['text' => $t['backBtn'], 'callback_data' => 'systemsms', 'style' => 'danger']];
        return [$total > 0 ? $t['listCaption'] : $t['listEmpty'], json_encode(['inline_keyboard' => $rows])];
    }
    function bcg_view_payload(array $g, $page = 1, $askEnd = false)
    {
        global $pdo;
        $t = bcg_at();
        $s = bcg_stats($g['id']);
        $state = bcg_state($g, $s);
        $st = $pdo->prepare("SELECT * FROM bc_gift_claim WHERE gift_id = ? ORDER BY id DESC LIMIT 10");
        $st->execute([(int) $g['id']]);
        $recent = '';
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $c) {
            $recent .= "\n" . strtr($t['claimRow'], [
                '{icon}' => $c['state'] === 'done' ? '✅' : '⏳',
                '{id}' => htmlspecialchars((string) $c['user_id']),
                '{service}' => htmlspecialchars((string) $c['username']),
                '{time}' => jdate('m/d H:i', (int) $c['at']),
            ]);
        }
        $cap = strtr($t['viewCaption'], [
            '{id}' => (int) $g['id'],
            '{state}' => $t['state_' . $state],
            '{lines}' => bcg_admin_lines($g),
            '{lang}' => panel_texts()['bottext']['langs'][$g['lang']] ?? $g['lang'],
            '{created}' => jdate('Y/m/d H:i', (int) $g['created_at']),
            '{sent}' => number_format($s['sent']),
            '{users}' => number_format($s['users']),
            '{claims}' => number_format($s['claims']),
            '{recent}' => $recent !== '' ? strtr($t['recentHead'], ['{rows}' => $recent]) : '',
        ]);
        if ($s['pending'] > 0) {
            $cap .= "\n" . strtr($t['pendingNote'], ['{n}' => $s['pending']]);
        }
        $rows = [];
        if ($state === 'live') {
            $rows[] = $askEnd
                ? [['text' => $t['endYes'], 'callback_data' => 'bcga|endy|' . $g['id'] . '|' . $page, 'style' => 'danger'], ['text' => $t['endNo'], 'callback_data' => 'bcga|v|' . $g['id'] . '|' . $page]]
                : [['text' => $t['endBtn'], 'callback_data' => 'bcga|end|' . $g['id'] . '|' . $page, 'style' => 'danger']];
        }
        $rows[] = [['text' => $t['backToList'], 'callback_data' => 'bcga|list|' . $page, 'style' => 'danger']];
        return [$cap . ($askEnd ? "\n\n" . $t['endAsk'] : ''), json_encode(['inline_keyboard' => $rows])];
    }
    function bcg_list_dispatch()
    {
        global $from_id, $datain, $message_id, $callback_query_id;
        if (!preg_match('/^bcga\|(list|v|end|endy)\|(\d+)(?:\|(\d+))?$/', (string) $datain, $m)) {
            return false;
        }
        $t = bcg_at();
        if ($m[1] === 'list') {
            [$cap, $kb] = bcg_list_payload((int) $m[2]);
            Editmessagetext($from_id, $message_id, $cap, $kb, 'HTML');
            return true;
        }
        $g = bcg_get($m[2]);
        $page = (int) ($m[3] ?? 1);
        if (!$g) {
            telegram('answerCallbackQuery', ['callback_query_id' => $callback_query_id, 'text' => $t['notFound'], 'show_alert' => true]);
            return true;
        }
        if ($m[1] === 'endy') {
            bcg_end($g['id']);
            telegram('answerCallbackQuery', ['callback_query_id' => $callback_query_id, 'text' => $t['endedOk'], 'show_alert' => false]);
            $g = bcg_get($g['id']);
        }
        [$cap, $kb] = bcg_view_payload($g, $page, $m[1] === 'end');
        Editmessagetext($from_id, $message_id, $cap, $kb, 'HTML');
        return true;
    }
}
