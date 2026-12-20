<?php
// 💰 افزایش موجودی به اندازهٔ کمبود - خرید (کانفیگ و حجم دلخواه) و تمدید.
//
// When a customer is short of balance for a purchase, «💰 افزایش موجودی» takes
// them to the payment methods and the invoice it makes is exactly what they
// lack (the way a renewal always did). Once it is paid the purchase is made
// by itself: the amount is credited, the price comes off, what is left stays.
//
// The gateway's «حداقل / حداکثر افزایش موجودی» still holds, and a method tap
// still ends in an invoice: below the minimum of the method they picked, the
// invoice is for that minimum (the purchase is made and the rest stays in the
// wallet); above its maximum, for the maximum (once it is paid they are told
// what is left, with the button that goes on). A popup says which and why. It
// used to send them to the method's ready amounts and «مبلغ دلخواه» instead,
// which is not where «💰 افزایش موجودی» says it goes.
//
// The method list is the wallet top-up's own (🗂 categories, the 🎨 look of
// every button), its close row replaced by a way back; every way back to it
// (a category's 🔙, an invoice's «بازگشت به روش پرداخت») comes back to this
// list and this amount, not to an ordinary top-up.
//
// What carries it: the user's Processing_value_one / _tow (the same pair a
// payment's id_invoice is made of - «getconfigafterpay|username», «getextenduser
// |username%order»), which the payment-completion flow already resumes from,
// and short_ctx, the numbers the quote and the checks need.

if (!function_exists('sf_ctx_get')) {
    function sf_ensure_schema()
    {
        static $done = false;
        if (!$done) {
            $done = true;
            addFieldToTable('user', 'short_ctx', null, 'TEXT NULL');
        }
    }
    // {t: buy|renew, need, price, inv, at}
    function sf_ctx_get($userRow)
    {
        $c = json_decode((string) (is_array($userRow) ? ($userRow['short_ctx'] ?? '') : ''), true);
        return is_array($c) ? $c : null;
    }
    function sf_ctx_save($userId, array $ctx)
    {
        try {
            sf_ensure_schema();
            update("user", "short_ctx", json_encode($ctx), "id", $userId);
        } catch (\Throwable $e) {
            error_log('sf_ctx_save: ' . $e->getMessage());
        }
    }
    function sf_ctx_clear($userId)
    {
        try {
            update("user", "short_ctx", null, "id", $userId);
        } catch (\Throwable $e) {
            // the column is made on the next update: nothing was saved without it
        }
    }
    // how far apart two amounts of this wallet's currency may be and still be
    // the same (a rial-less toman, or cents)
    function sf_tolerance($userRow)
    {
        $cur = function_exists('currency_get') ? currency_get(currency_for_user($userRow)) : null;
        return ((int) ($cur['decimals'] ?? 0)) > 0 ? 0.02 : 1.0;
    }
    function sf_round($amount, $userRow)
    {
        $cur = function_exists('currency_get') ? currency_get(currency_for_user($userRow)) : null;
        $dec = (int) ($cur['decimals'] ?? 0);
        $v = round((float) $amount, $dec);
        return $dec > 0 ? $v : (int) $v;
    }
    // ...up (a minimum is not met by rounding below it) or down (nor a maximum)
    function sf_round_dir($amount, $userRow, $up)
    {
        $cur = function_exists('currency_get') ? currency_get(currency_for_user($userRow)) : null;
        $dec = (int) ($cur['decimals'] ?? 0);
        $f = pow(10, $dec);
        $x = round((float) $amount * $f, 6);
        $v = ($up ? ceil($x) : floor($x)) / $f;
        return $dec > 0 ? $v : (int) $v;
    }
    // a customer text, in the customer's language and with 🎨's edits
    function sf_text($key, $lang)
    {
        $v = function_exists('bottext_resolve_key') ? bottext_resolve_key('users.Balance.' . $key, $lang) : '';
        if (trim((string) $v) === '') {
            $v = lang_tab_texts($lang)['users']['Balance'][$key] ?? '';
        }
        return (string) $v;
    }

    // Is this customer in the middle of paying for a pending purchase?
    function sf_active($userRow)
    {
        if (!is_array($userRow)) {
            return false;
        }
        if (!in_array((string) ($userRow['Processing_value_tow'] ?? ''), ['getconfigafterpay', 'getextenduser'], true)) {
            return false;
        }
        $step = (string) ($userRow['step'] ?? '');
        if (!($step === 'get_step_payment' || $step === 'topup_pick_method' || strpos($step, 'topup_pkg:') === 0 || strpos($step, 'topup_custom:') === 0)) {
            return false;
        }
        $ctx = sf_ctx_get($userRow);
        // a direct payment (directpay.php) pays the whole price: nothing is lacking
        return $ctx !== null && in_array($ctx['t'] ?? '', ['buy', 'renew'], true);
    }

    // «what is lacking is outside this method's range» - the quote under the
    // amount screens' caption, '' when it is inside it (or nothing is pending).
    // A method tap no longer leads there while something is pending (sf_guard
    // makes the invoice); it is for a customer who was already on such a
    // screen when the bot was updated.
    function sf_range_note($userRow, $gatewayKey)
    {
        if (!sf_active($userRow)) {
            return '';
        }
        $ctx = sf_ctx_get($userRow);
        $need = (float) ($ctx['need'] ?? 0);
        if ($need <= 0) {
            return '';
        }
        $lang = $userRow['lang'] ?? 'fa';
        [$min, $max] = [topup_gateway_min($lang, $gatewayKey), topup_gateway_max($lang, $gatewayKey)];
        if ($min !== null && $need < (float) $min) {
            $key = 'shortUnderMin';
        } elseif ($max !== null && $need > (float) $max) {
            $key = 'shortOverMax';
        } else {
            return '';
        }
        $cur = currency_for_user($userRow);
        $text = strtr(sf_text($key, $lang), [
            '{need}' => money($need, $cur),
            '{min}' => $min === null ? '—' : money($min, $cur),
            '{max}' => $max === null ? '—' : money($max, $cur),
            '{price}' => money((float) ($ctx['price'] ?? 0), $cur),
            '{balance}' => money((float) ($userRow['Balance'] ?? 0), $cur),
        ]);
        return "\n\n<blockquote>" . $text . "</blockquote>";
    }
    function sf_range_note_for($userId, $gatewayKey)
    {
        $row = select("user", "*", "id", $userId, "select");
        return sf_range_note($row, $gatewayKey);
    }

    // ---- the purchase side ----

    // the «موجودی کافی نیست» message of a purchase, with what is lacking and the
    // top-up button that carries it: [text, keyboard json]
    function sf_short_view($userRow, $invoiceId, $price)
    {
        global $textbotlang;
        $lang = $userRow['lang'] ?? 'fa';
        $cur = currency_for_user($userRow);
        $balance = (float) ($userRow['Balance'] ?? 0);
        $need = max(0, (float) $price - $balance);
        // one caption, edited as a whole in 🎨 ← 📝 پیام «موجودی کافی نیست»
        $text = strtr(sf_text('shortMessage', $lang), [
            '{need}' => money($need, $cur),
            '{price}' => money((float) $price, $cur),
            '{balance}' => money($balance, $cur),
        ]);
        // 💳 under it when پرداخت مستقیم is on for this purchase's path
        $inv = select("invoice", "*", "id_invoice", $invoiceId, "select");
        $path = (is_array($inv) && (string) ($inv['cvol'] ?? '') === '1') ? 'cvol' : 'buy';
        $direct = (float) $price > 0 && function_exists('dpay_path_on') && dpay_path_on($lang, $path);
        return [$text, sf_short_kb($lang, $invoiceId, $direct)];
    }
    // its buttons (🎨 alias 'sf'): 💰 افزایش موجودی for what is lacking, and
    // 💳 پرداخت مستقیم for the whole price - order and width from its 📐 چیدمان
    function sf_short_kb($lang, $invoiceId, $withDirect)
    {
        $tx = lang_tab_texts($lang);
        $defs = genbtn_defs('sf', $tx);
        $buttons = [0 => genbtn_render($defs[0], genbtn_override_shown('sf', $lang, 0), "sfg|{$invoiceId}")];
        if ($withDirect) {
            $ov = genbtn_override_shown('sf', $lang, 1);
            if (!genbtn_is_hidden($defs[1], $ov)) {
                $buttons[1] = genbtn_render($defs[1], $ov, "sfd|{$invoiceId}");
            }
        }
        return json_encode(['inline_keyboard' => genbtn_group_rows('sf', $lang, $buttons, $tx)]);
    }
    // The purchase just confirmed with too little balance: the message above in
    // place of the confirm screen. The unpaid invoice it made stays what the
    // payment will complete.
    function sf_purchase_short($userRow, $invoiceId, $price, $messageId)
    {
        global $from_id;
        [$text, $kb] = sf_short_view($userRow, $invoiceId, $price);
        Editmessagetext($from_id, $messageId, $text, $kb, 'HTML');
        step('home', $from_id);
    }

    // The pending purchase or renewal this customer is paying for from the
    // payment methods - a shortfall, or 💳 a direct payment - or null.
    // Processing_value_tow is what says so: every ordinary top-up clears it.
    function sf_pending_ctx($userRow)
    {
        if (!is_array($userRow) || !in_array((string) ($userRow['Processing_value_tow'] ?? ''), ['getconfigafterpay', 'getextenduser'], true)) {
            return null;
        }
        $ctx = sf_ctx_get($userRow);
        return ($ctx !== null && in_array($ctx['t'] ?? '', ['buy', 'renew', 'direct'], true) && (string) ($ctx['inv'] ?? '') !== '') ? $ctx : null;
    }
    // where its 🔙 goes: the «موجودی کافی نیست» message, the renewal invoice or
    // the plan list (a context saved before 'back' was kept works it out)
    function sf_ctx_back(array $ctx, $userRow)
    {
        if ((string) ($ctx['back'] ?? '') !== '') {
            return (string) $ctx['back'];
        }
        $inv = (string) ($ctx['inv'] ?? '');
        if ((string) ($userRow['Processing_value_tow'] ?? '') === 'getextenduser') {
            return "rn_reshow_{$inv}";
        }
        return ($ctx['t'] ?? '') === 'direct' ? "dpb|{$inv}" : "sfb|{$inv}";
    }
    // the 🔙 itself: a renewal's is the renewal invoice's own third button
    // (🎨 ← 📜 فاکتور تمدید سرویس), a purchase's is «shortBackBtn»
    function sf_back_button($callback, $lang)
    {
        if (strpos((string) $callback, 'rn_reshow_') === 0) {
            return genbtn_render(genbtn_defs('rn', lang_tab_texts($lang))[2], genbtn_override($lang, 'users.extend.invoiceCreated', 2), $callback);
        }
        return ['text' => sf_text('shortBackBtn', $lang), 'callback_data' => $callback, 'style' => 'danger'];
    }

    // The payment-method list a pending purchase is paid from: the wallet
    // top-up's own list - its 🎨 look and 🗂 categories - with its ❌ close row
    // replaced by a way back to where it began. It used to be the plain list,
    // so with categories on the customer saw other buttons here than in
    // 💰 شارژ کیف پول.
    function sf_payment_keyboard($backCallback, $lang, $textbotlang, $amount = null)
    {
        global $step_payment;
        // a gateway whose own floor is above the amount is left out
        $kb = json_decode((string) ($amount !== null ? step_payment_for_amount($step_payment, $amount, $lang) : $step_payment), true);
        $rows = [];
        foreach ((array) ($kb['inline_keyboard'] ?? []) as $row) {
            $close = false;
            foreach ($row as $b) {
                if (($b['callback_data'] ?? '') === 'colselist') {
                    $close = true;
                }
            }
            if (!$close) {
                $rows[] = $row;
            }
        }
        if (function_exists('topup_group_methods_on') && topup_group_methods_on($lang)) {
            $rows = topup_group_method_rows($rows, $lang, $textbotlang, $textbotlang['textbot']['cartToCart'] ?? null);
        }
        $rows[] = [sf_back_button($backCallback, $lang)];
        return json_encode(['inline_keyboard' => array_values($rows)]);
    }
    // The caption over it after «💰 افزایش موجودی»: a 🎨 message of its own -
    // for a purchase «💳 یک روش پرداخت انتخاب کن» (users.sell.noCredit, the one
    // 🎨 opens from «موجودی کافی نیست» as the message that follows), for a
    // renewal «💳 کپشن لیست روش‌های پرداخت (تمدید)» (users.extend.methodsCaption)
    // - with the top-up gifts the wallet's method screen announces under it.
    // It used to be the wallet screen's own first line, which 🎨 does not
    // offer, so the premium emoji the admin put in the message never showed.
    function sf_methods_caption($userId, $lang, $textbotlang, $key = 'users.sell.noCredit')
    {
        $full = topup_disc_method_caption($userId, $lang, $textbotlang);
        $base = function_exists('bottext_resolve_key') ? (string) bottext_resolve_key($key, $lang) : '';
        if (trim($base) === '') {
            $node = lang_tab_texts($lang);
            foreach (explode('.', $key) as $part) {
                $node = is_array($node) ? ($node[$part] ?? '') : '';
            }
            $base = is_string($node) ? $node : '';
        }
        if (trim($base) === '') {
            return $full;
        }
        $plain = (string) ($textbotlang['users']['Balance']['selectPaymentGrouped'] ?? '');
        if ($plain !== '' && strpos($full, $plain) === 0) {
            return $base . substr($full, strlen($plain));
        }
        return $base;
    }
    // [caption, keyboard] of the method list a pending payment is at, null
    // when nothing is pending
    function sf_methods_view($userRow)
    {
        global $textbotlang;
        $ctx = sf_pending_ctx($userRow);
        if ($ctx === null) {
            return null;
        }
        $lang = $userRow['lang'] ?? 'fa';
        $back = sf_ctx_back($ctx, $userRow);
        if ($ctx['t'] === 'direct') {
            return dpay_methods_view($userRow, (float) ($ctx['price'] ?? 0), $back);
        }
        $caption = sf_methods_caption($userRow['id'], $lang, $textbotlang, $ctx['t'] === 'buy' ? 'users.sell.noCredit' : 'users.extend.methodsCaption');
        return [$caption, sf_payment_keyboard($back, $lang, $textbotlang, (float) ($ctx['need'] ?? 0))];
    }
    // ➕ حجم اضافه / ⏳ زمان اضافه paid from a gateway (Processing_value_tow says
    // which; Processing_value is the amount; short_ctx {t: extra, need, price}
    // what is lacking and what it costs). The price also travels in the
    // payment itself («…|username%amount%price»), so the payment completes the
    // way a purchase does: credited, the price taken off, the rest kept - and
    // the invoice can be held to the gateway's range like a purchase's.
    function sf_extra_pending($userRow)
    {
        return is_array($userRow)
            && (string) ($userRow['step'] ?? '') === 'get_step_payment'
            && in_array((string) ($userRow['Processing_value_tow'] ?? ''), ['getextravolumeuser', 'getextratimeuser'], true);
    }
    // what an extra lacks, as it was when its methods were first shown (the
    // checkout may have moved Processing_value into a gateway's range since)
    function sf_extra_need($userRow)
    {
        $ctx = sf_ctx_get($userRow);
        if (is_array($ctx) && ($ctx['t'] ?? '') === 'extra' && is_numeric($ctx['need'] ?? null)) {
            return (float) $ctx['need'];
        }
        return (float) ($userRow['Processing_value'] ?? 0);
    }
    // their method list: the shared one with its ❌ close row, grouped into the
    // wallet top-up's 🗂 categories when this language has them on
    function sf_extra_keyboard($amount, $lang, $textbotlang)
    {
        global $step_payment;
        $kb = json_decode((string) step_payment_for_amount($step_payment, $amount, $lang), true);
        if (!is_array($kb['inline_keyboard'] ?? null)) {
            return step_payment_for_amount($step_payment, $amount, $lang);
        }
        if (function_exists('topup_group_methods_on') && topup_group_methods_on($lang)) {
            $kb['inline_keyboard'] = array_values(topup_group_method_rows($kb['inline_keyboard'], $lang, $textbotlang, $textbotlang['textbot']['cartToCart'] ?? null));
        }
        return json_encode($kb);
    }

    // «🔙 بازگشت به روش پرداخت» (a category's own screen, an invoice) while a
    // payment is pending: back to ITS list and ITS amount. It used to open the
    // ordinary top-up list, where a method tap shows ready amounts - and the
    // amount there was no longer what the purchase lacks. true when handled.
    function sf_back_to_methods()
    {
        global $from_id, $user, $message_id, $textbotlang, $noCreditText;
        if (sf_extra_pending($user)) {
            $need = sf_extra_need($user);
            update("user", "Processing_value", $need, "id", $from_id);
            Editmessagetext($from_id, $message_id, $noCreditText, sf_extra_keyboard($need, $user['lang'] ?? 'fa', $textbotlang), 'HTML');
            return true;
        }
        $view = sf_methods_view($user);
        if ($view === null) {
            return false;
        }
        $ctx = sf_pending_ctx($user);
        update("user", "Processing_value", $ctx['need'], "id", $from_id);
        step('get_step_payment', $from_id);
        Editmessagetext($from_id, $message_id, $view[0], $view[1], 'HTML');
        return true;
    }

    // ✅ the taps of the message above. true when handled.
    function sf_dispatch()
    {
        global $from_id, $datain, $message_id, $user, $callback_query_id, $textbotlang, $step_payment_none, $noCreditText;
        if (!preg_match('/^sf([gbd])\|([A-Za-z0-9_]+)$/', (string) $datain, $m)) {
            return false;
        }
        $lang = $user['lang'] ?? 'fa';
        $alert = function ($key) use ($callback_query_id, $lang) {
            telegram('answerCallbackQuery', ['callback_query_id' => $callback_query_id, 'text' => strip_tags(sf_text($key, $lang)), 'show_alert' => true]);
        };
        $inv = select("invoice", "*", "id_invoice", $m[2], "select");
        if (!is_array($inv) || (string) $inv['id_user'] !== (string) $from_id || strtolower((string) $inv['Status']) !== 'unpaid') {
            $alert('shortGone');
            return true;
        }
        $price = (float) $inv['price_product'];
        $need = $price - (float) ($user['Balance'] ?? 0);
        if ($m[1] === 'b') {
            // 🔙 from the payment methods: the message again - and an ordinary
            // invoice again, if it was the direct payment's methods
            dpay_unmark_invoice($m[2]);
            update("user", "Processing_value", "0", "id", $from_id);
            update("user", "Processing_value_one", "0", "id", $from_id);
            update("user", "Processing_value_tow", "0", "id", $from_id);
            sf_ctx_clear($from_id);
            sf_purchase_short($user, $m[2], $price, $message_id);
            return true;
        }
        if ($m[1] === 'd') {
            // 💳 the whole price from a gateway, the wallet left alone - for the
            // invoice this message is about (directpay.php); 🔙 comes back here
            $path = (string) ($inv['cvol'] ?? '') === '1' ? 'cvol' : 'buy';
            if (!dpay_path_on($lang, $path)) {
                $alert('directPayGone');
                return true;
            }
            if (!dpay_start_buy($user, $m[2], $price, $message_id, (string) $inv['username'], "sfb|{$m[2]}")) {
                step('home', $from_id);
            }
            return true;
        }
        // 💰 what is lacking: an ordinary invoice, whatever was tried before
        dpay_unmark_invoice($m[2]);
        if ($need <= sf_tolerance($user)) {
            $alert('shortEnough');
            return true;
        }
        if (!empty($step_payment_none)) {
            sendmessage($from_id, $noCreditText, null, 'HTML');
            return true;
        }
        $need = sf_round($need, $user);
        sf_ctx_save($from_id, ['t' => 'buy', 'inv' => $m[2], 'need' => $need, 'price' => $price, 'back' => "sfb|{$m[2]}", 'at' => time()]);
        update("user", "Processing_value", $need, "id", $from_id);
        update("user", "Processing_value_one", (string) $inv['username'], "id", $from_id);
        update("user", "Processing_value_tow", "getconfigafterpay", "id", $from_id);
        step('get_step_payment', $from_id);
        Editmessagetext($from_id, $message_id, sf_methods_caption($from_id, $lang, $textbotlang), sf_payment_keyboard("sfb|{$m[2]}", $lang, $textbotlang, $need), 'HTML');
        return true;
    }

    // ---- the gateway's range ----

    // At the top of the checkout (topup_gateway_dispatch.php): what is lacking,
    // taken straight to a method, is held to that method's own range by moving
    // the amount into it - up to its minimum, down to its maximum - so the tap
    // always ends in an invoice, as it does inside the range. A popup says what
    // the invoice is for and why. The checkout always goes on: false.
    function sf_guard()
    {
        global $from_id, $user, $datain, $callback_query_id, $textbotlang;
        if (!(sf_active($user) || sf_extra_pending($user)) || (string) ($user['step'] ?? '') !== 'get_step_payment') {
            return false;
        }
        // an extra whose payment was started before its price travelled with it
        // would complete for exactly the amount: left as it is
        if (sf_extra_pending($user) && !is_numeric(explode('%', (string) ($user['Processing_value_one'] ?? ''))[2] ?? null)) {
            return false;
        }
        // a package or a typed amount was chosen by the customer: the checkout's
        // own range check answers for it
        if (!empty($GLOBALS['topup_amount_origin_step'])) {
            return false;
        }
        $key = gateway_button_key(['callback_data' => $datain], $textbotlang['textbot']['cartToCart'] ?? null);
        if ($key === null) {
            return false;
        }
        $lang = $user['lang'] ?? 'fa';
        // the very numbers the checkout holds the amount to right after this
        [$min, $max] = topup_checkout_limits($lang, $key);
        // these two refuse anything under 5,000 before their range is read
        if (in_array($key, ['zarinpal', 'aqayepardakht'], true) && ($min === null || (float) $min < 5000)) {
            $min = 5000;
        }
        $amount = (float) $user['Processing_value'];
        if (!topup_amount_out_of_range($amount, $min, $max)) {
            return false;
        }
        // a range with nothing in it (minimum above maximum) is the admin's to
        // fix: the checkout's own refusal quotes it
        if ($min !== null && $max !== null && (float) $min > (float) $max) {
            return false;
        }
        $raised = $min !== null && $amount < (float) $min;
        $new = sf_round_dir($raised ? (float) $min : (float) $max, $user, $raised);
        update("user", "Processing_value", $new, "id", $from_id);
        // the checkout reads this very row
        $user['Processing_value'] = $new;
        $ctx = sf_ctx_get($user);
        if (!is_array($ctx) || !isset($ctx['need']) || (sf_extra_pending($user) && ($ctx['t'] ?? '') !== 'extra')) {
            $ctx = ['need' => $amount];
        }
        $cur = currency_for_user($user);
        $note = strtr(sf_text($raised ? 'shortRaisedAlert' : 'shortCappedAlert', $lang), [
            '{need}' => money((float) ($ctx['need'] ?? $amount), $cur),
            '{amount}' => money($new, $cur),
            '{min}' => $min === null ? '—' : money((float) $min, $cur),
            '{max}' => $max === null ? '—' : money((float) $max, $cur),
            '{price}' => money((float) ($ctx['price'] ?? 0), $cur),
        ]);
        $note = trim(html_entity_decode(strip_tags($note), ENT_QUOTES, 'UTF-8'));
        if ($note !== '' && !empty($callback_query_id)) {
            telegram('answerCallbackQuery', ['callback_query_id' => $callback_query_id, 'text' => mb_substr($note, 0, 200), 'show_alert' => true]);
        }
        return false;
    }

    // ---- after the payment ----

    // The price a pending renewal costs this customer (the shortfall was taken
    // on the discounted one).
    function sf_discounted($price, $userRow)
    {
        $d = intval($userRow['pricediscount'] ?? 0);
        return $d != 0 ? ((float) $price - ((float) $price * $d) / 100) : (float) $price;
    }
    // true when $balance + $paid covers $price
    function sf_covers($userRow, $paid, $price)
    {
        return ((float) ($userRow['Balance'] ?? 0)) + (float) $paid + sf_tolerance($userRow) >= (float) $price;
    }
    // What a payment that does not cover the pending purchase is: a top-up. The
    // money is credited, the purchase waits, and the customer is told what is
    // left - with the button that goes on from there.
    function sf_settle_short($orderId, array $paymentReport, array $userRow, $price, $topupCallback, $extraRows = [])
    {
        $uid = $userRow['id'];
        $lang = $userRow['lang'] ?? 'fa';
        $rcpt = intval($paymentReport['receipt_msg_id'] ?? 0);
        if ($rcpt > 0) {
            deletemessage($uid, $rcpt);
        }
        balance_add($uid, round((float) $paymentReport['price'], 2));
        update("Payment_report", "payment_Status", "paid", "id_order", $paymentReport['id_order']);
        clearSelectCache('user');
        $fresh = select("user", "*", "id", $uid, "select");
        $cur = currency_for_user($userRow);
        $need = max(0, (float) $price - (float) $fresh['Balance']);
        $text = strtr(sf_text('shortCharged', $lang), [
            '{amount}' => money($paymentReport['price'], $cur, false),
            '{balance}' => money($fresh['Balance'], $cur, false),
            '{need}' => money($need, $cur),
        ]);
        $btn = balancebtn_button($lang, lang_tab_texts($lang));
        $btn['callback_data'] = $topupCallback;
        $rows = [[$btn]];
        foreach ($extraRows as $r) {
            $rows[] = $r;
        }
        sendmessage($uid, $text, json_encode(['inline_keyboard' => $rows]), 'HTML');
        topup_paid_notify($orderId);
    }
}
