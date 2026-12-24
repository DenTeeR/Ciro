<?php
require_once __DIR__ . '/inc/config.php';
require_once __DIR__ . '/inc/icons.php';
require_once __DIR__ . '/inc/langsync.php';
require_once __DIR__ . '/inc/btfield.php';
require_auth();

// The bot's own 🎨 شخصی‌سازی پیام‌های ربات, on the web: the same items, one
// language tab at a time, saved into the same places - the text in
// setting.text_edit, the sticker and reaction in setting.keyboardmain's
// text_stickers / text_reactions, a message's own switch in bt_item_lang. A
// change here is the change the bot makes, and its 🎨 screen shows it too.
$t = $textbotlang['panel'];
$bt = $textbotlang['bottext'];
$lang = web_lang_pick();

// Laid out by the same list the bot's 🎨 is (bt_map.php): a section per part of
// the bot, a page per screen the customer sees. Two pages are the web's own:
// the bot words these on the screens of the main menu and of the gateways.
$webPages = ['x:start:mainmenu' => '⟦i:layout-grid⟧ ' . $t['btMainMenuNames'], 'x:topup:gateways' => '⟦i:credit-card⟧ ' . $t['btGatewayWords']];
$labels = [];
$byKey = bt_items_by_key();
foreach (bottext_all_item_keys($textbotlang) as $key) {
    $byKey[$key] = $byKey[$key] ?? ['label' => $key];
}
foreach ($byKey as $key => $it) {
    $label = (string) ($it['label'] ?? $key);
    $labels[$key] = ['label' => $label, 'page' => bt_map_page($key) ?: (strpos($key, 'textbot.') === 0 && mb_strpos($label, 'دکمه:') === 0 ? 'x:start:mainmenu' : 'x:topup:gateways')];
}
// in the order the customer meets them
$pos = [];
foreach (array_keys(bt_map()) as $s) {
    foreach (bt_map_keys("x:{$s}") as $k) {
        $pos[$k] = count($pos);
    }
}
uksort($labels, fn($a, $b) => ($pos[$a] ?? 9999) <=> ($pos[$b] ?? 9999));
// what the language says before any change: its own file, Persian where it has no word
$defaults = require dirname(__DIR__) . '/lang/' . $lang . '.php';
if ($lang !== 'fa') {
    $defaults = bt_lang_fill_defaults($defaults, require dirname(__DIR__) . '/lang/fa.php');
}
$dig = function ($arr, $key) {
    foreach (explode('.', $key) as $p) {
        if (!is_array($arr) || !array_key_exists($p, $arr)) {
            return null;
        }
        $arr = $arr[$p];
    }
    return is_string($arr) ? $arr : null;
};
$row = db_fetch($pdo, "SELECT text_edit, keyboardmain FROM setting LIMIT 1") ?? [];
$map = json_decode((string) ($row['text_edit'] ?? ''), true);
$map = is_array($map) ? $map : [];
$layout = json_decode((string) ($row['keyboardmain'] ?? ''), true);
$stickers = is_array($layout['text_stickers'] ?? null) ? $layout['text_stickers'] : [];
$reactions = is_array($layout['text_reactions'] ?? null) ? $layout['text_reactions'] : [];
$noSticker = array_flip(bt_nosticker_keys());
// a reaction goes on the customer's own message - only these have one
$canReact = array_flip(bt_react_keys());
$switchable = bt_item_switch_defaults();
// the items shown as a popup: plain text only, 200 characters at most
$isAlert = array_flip(bt_alert_keys());

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check_post();
    $err = null;
    foreach ((array) ($_POST['texts'] ?? []) as $key => $value) {
        $key = (string) $key;
        $default = isset($labels[$key]) ? $dig($defaults, $key) : null;
        if ($default === null || !is_string($value)) {
            continue;
        }
        $value = trim(str_replace("\r\n", "\n", $value));
        if (!isset($map[$lang]) || !is_array($map[$lang])) {
            $map[$lang] = [];
        }
        // empty or the default again: back to the default, as «0» does in the bot
        if ($value === '' || $value === $default) {
            bottext_dotted_unset($map[$lang], $key);
        } else {
            bottext_dotted_set($map[$lang], $key, $value);
        }
    }
    if (isset($map[$lang]) && empty($map[$lang])) {
        unset($map[$lang]);
    }
    // the reaction - one emoji, as the bot takes it - and the sticker
    $mediaChanged = false;
    foreach ((array) ($_POST['react'] ?? []) as $key => $value) {
        $key = (string) $key;
        if (!isset($labels[$key]) || !isset($canReact[$key])) {
            continue;
        }
        $value = trim((string) $value);
        $own = bt_media_lookup_own($reactions, $key, $lang);
        if ($value === $own) {
            continue;
        }
        if ($value === '') {
            bt_media_unset($reactions, $key, $lang);
        } elseif (!preg_match('/^\X$/u', $value) || preg_match('/^[0-9a-zA-Z]$/', $value)) {
            $err = sprintf($t['btReactionInvalid'], $labels[$key]['label']);
            continue;
        } else {
            bt_media_set($reactions, $key, $lang, $value);
        }
        $mediaChanged = true;
    }
    foreach ((array) ($_POST['sticker'] ?? []) as $key => $value) {
        $key = (string) $key;
        if (!isset($labels[$key]) || isset($noSticker[$key])) {
            continue;
        }
        $value = trim((string) $value);
        if (!empty($_POST['sticker_del'][$key])) {
            bt_media_unset($stickers, $key, $lang);
            $mediaChanged = true;
        } elseif ($value !== '' && $value !== bt_media_lookup_own($stickers, $key, $lang)) {
            // a Telegram file id: the one way to name a sticker outside Telegram
            if (!preg_match('/^[A-Za-z0-9_-]{20,}$/', $value)) {
                $err = sprintf($t['btStickerInvalid'], $labels[$key]['label']);
                continue;
            }
            bt_media_set($stickers, $key, $lang, $value);
            $mediaChanged = true;
        }
    }
    if ($mediaChanged && is_array($layout) && isset($layout['keyboard'])) {
        $layout['text_stickers'] = $stickers;
        $layout['text_reactions'] = $reactions;
        db_query($pdo, "UPDATE setting SET keyboardmain = ?", [json_encode($layout, JSON_UNESCAPED_UNICODE)]);
    }
    // 📲 افزودن سرویس به برنامه: the look of the page an app opens through
    $postedLook = (string) ($_POST['subapp_look'] ?? '');
    if (isset(subapp_looks()[$postedLook]) && $postedLook !== subapp_look($lang)) {
        feature_setting_set('subapp_look', $lang, $postedLook);
    }
    $postedTheme = (string) ($_POST['subapp_theme'] ?? '');
    if (isset(subapp_themes()[$postedTheme]) && $postedTheme !== subapp_theme($lang)) {
        feature_setting_set('subapp_theme', $lang, $postedTheme);
    }
    foreach ($switchable as $key => $default) {
        if (isset($_POST['on'][$key])) {
            $on = $_POST['on'][$key] === '1';
            if ($on !== bt_item_enabled($key, $lang)) {
                bt_item_set_enabled($key, $lang, $on);
            }
        }
    }
    db_query($pdo, "UPDATE setting SET text_edit = ?", [empty($map) ? null : json_encode($map, JSON_UNESCAPED_UNICODE)]);
    flash($err === null ? 'success' : 'error', $err ?? $t['bottextSaved']);
    // saved from ./subapps.php: back to it
    if (($_POST['return'] ?? '') === 'subapps') {
        header('Location: subapps.php?' . http_build_query(['lang' => $lang]));
        exit;
    }
    header('Location: bottext.php?' . http_build_query(['lang' => $lang, 'group' => $_GET['group'] ?? null, 'own' => $_GET['own'] ?? null, 'q' => $_GET['q'] ?? null, 'changed' => $_GET['changed'] ?? null]));
    exit;
}

// the section and page open now: 'x:<section>[:<page>]', '*' for the front page;
// a name from before this layout (an old link) opens the page it became
$query = trim((string) ($_GET['q'] ?? ''));
$onlyChanged = !empty($_GET['changed']);
$filtered = $query !== '' || $onlyChanged;
$group = (string) ($_GET['group'] ?? '*');
$group = isset($webPages[$group]) ? $group : (string) bt_map_alias($group);
$at = isset($webPages[$group]) ? [explode(':', $group)[1], explode(':', $group)[2], false] : bt_map_parse($group);
[$section, $page] = $at ?? ['', ''];
$group = $section === '' ? '*' : "x:{$section}" . ($page !== '' ? ":{$page}" : '');
// a section's pages: 'x:svc:renew' => its label, its own list first
$pagesOf = function ($s) use ($webPages, $t) {
    $sec = bt_map()[$s];
    $out = $sec['items'] ? ["x:{$s}" => $t['btSectionOwn']] : [];
    foreach ($sec['pages'] as $p => $node) {
        $out["x:{$s}:{$p}"] = $node['label'];
    }
    foreach ($webPages as $g => $label) {
        if (strpos($g, "x:{$s}:") === 0) {
            $out[$g] = $label;
        }
    }
    // no list of its own, only what goes wrong: last
    return $sec['items'] || empty($sec['err']) ? $out : $out + ["x:{$s}" => bt_map_err_label()];
};
if ($section !== '' && $page === '' && !$filtered && !isset($_GET['own']) && !bt_map()[$section]['items'] && bt_map()[$section]['pages']) {
    $page = (string) array_key_first(bt_map()[$section]['pages']);
    $group = "x:{$section}:{$page}";
}
// the web's page for a screen the bot opens an editor of its own for
$linkUrl = function ($name) use ($lang) {
    [$n, $kind] = explode(':', $name, 2) + [1 => ''];
    [$file, $q, $hash] = [
        '@mainmenu' => ['menu.php', [], ''], '@look' => ['looks.php', ['kind' => $kind], ''],
        '@cfg' => ['svclook.php', ['part' => 'delivery', 'kind' => ['b' => 'purchase', 'c' => 'cvol', 's' => 'svc', 'u' => 'usertest', 'h' => 'payg', 'r' => 'affrw'][$kind] ?? 'purchase'], ''],
        '@cfgcols' => ['svclook.php', ['part' => 'delivery', 'kind' => 'svc'], ''], '@statusbtn' => ['svclook.php', ['part' => 'status'], ''],
        '@gateways' => ['topuplook.php', [], ''], '@gwgroups' => ['looks.php', ['kind' => 'gateway'], ''], '@replybtn' => ['buttons.php', [], '#g-ma'],
        '@helpcats' => ['looks.php', ['kind' => 'categories'], ''], '@helptuts' => ['looks.php', ['kind' => 'tutorials'], ''],
        '@salook' => ['subapps.php', [], ''], '@salay' => ['subapps.php', [], ''], '@salinks' => ['subapps.php', [], ''],
        '@notices' => ['svclook.php', ['part' => 'tiers'], ''], '@page' => ['bottext.php', ['group' => "x:{$kind}"], ''],
    ][$n];
    return $file . '?' . http_build_query(['lang' => $lang] + $q) . $hash;
};
// a message's own buttons are on 🔘 دکمه‌ها, a card each
$btnCard = [];
foreach (genbtn_alias_map() as $alias => $key) {
    $btnCard[$key] = $btnCard[$key] ?? genbtn_canonical_alias($alias);
}

$counts = [];
$changedIn = [];
$visible = [];
$gwOff = [];
foreach ($labels as $key => $meta) {
    $default = $dig($defaults, $key);
    if ($default === null) {
        continue;
    }
    $own = $dig($map[$lang] ?? [], $key);
    $current = $own ?? $default;
    $ownSticker = bt_media_lookup_own($stickers, $key, $lang);
    $ownReaction = bt_media_lookup_own($reactions, $key, $lang);
    $changed = $own !== null || $ownSticker !== '' || $ownReaction !== '' || (isset($switchable[$key]) && bt_item_enabled($key, $lang) !== (bool) $switchable[$key]);
    $isErr = substr($meta['page'], -4) === ':err';
    $onPage = $isErr ? substr($meta['page'], 0, -4) : $meta['page'];
    $sec = explode(':', $onPage)[1];
    if ($onlyChanged && !$changed) {
        continue;
    }
    if ($query !== '' && mb_stripos($key . "\n" . $meta['label'] . "\n" . $current, $query) === false
        && mb_strpos(bt_menu_norm($meta['label'] . "\n" . $current), bt_menu_norm($query)) === false) {
        continue;
    }
    // a text of gateways that are off is not offered; the page says so
    if (bt_text_off($key, $lang)) {
        if ($filtered ? ($section === '' || $sec === $section) : $onPage === $group) {
            $gwOff = array_merge($gwOff, bt_gateways_off($lang, bt_text_gateways($key)));
        }
        continue;
    }
    foreach (['*', $sec, $onPage] as $c) {
        $counts[$c] = ($counts[$c] ?? 0) + 1;
        $changedIn[$c] = ($changedIn[$c] ?? 0) + ($changed ? 1 : 0);
    }
    // a page at a time; a search or «changed only» shows every hit in the section, or everywhere
    if ($filtered ? ($section === '' || $sec === $section) : $onPage === $group) {
        $visible[$onPage][$isErr ? 'err' : 'items'][$key] = ['label' => $meta['label'], 'current' => $current, 'default' => $default, 'textChanged' => $own !== null, 'changed' => $changed,
            'sticker' => $ownSticker, 'reaction' => $ownReaction];
    }
}
$shown = array_sum(array_map(fn($p) => count($p['items'] ?? []) + count($p['err'] ?? []), $visible));
$tabUrl = fn($g, $keep = true) => 'bottext.php?' . http_build_query(['lang' => $lang, 'group' => $g, 'q' => $keep && $query !== '' ? $query : null, 'changed' => $keep && $onlyChanged ? 1 : null]);
$field = function ($key, $v) use ($lang, $t, $isAlert, $switchable, $canReact, $noSticker, $btnCard) {
    bt_web_field($key, $v, $lang, $t, $isAlert, $switchable, $canReact, $noSticker);
    if (isset($btnCard[$key])) {
        echo '<div class="field-hint" style="margin-top:-10px">⟦i:mouse-pointer-click⟧ <a href="buttons.php?' . htmlspecialchars(http_build_query(['lang' => $lang])) . '#g-' . htmlspecialchars($btnCard[$key]) . '">' . $t['btItsButtons'] . '</a></div>';
    }
};

$pageTitle = $t['bottextPageTitle'];
$pageLede = $t['bottextPageLede'];
$activeNav = 'bottext';
include __DIR__ . '/inc/layout_head.php';
echo web_lang_assets();
?>

<?= web_lang_tabs($lang, fn($code) => 'bottext.php?' . http_build_query(['lang' => $code, 'group' => $group, 'q' => $query ?: null, 'changed' => $onlyChanged ? 1 : null])) ?>

<div class="card fade-up" style="margin-bottom:14px">
    <div class="toolbar">
        <div class="toolbar-title"><?= $filtered || $section !== '' ? htmlspecialchars($section === '' ? $t['bottextAllGroups'] : ui_plain(bt_map()[$section]['label'])) : $t['btHomeTitle'] ?>
            <small>(<?= $counts[$section === '' ? '*' : $section] ?? 0 ?> <?= $t['bottextCountLabel'] ?> · <?= $changedIn[$section === '' ? '*' : $section] ?? 0 ?> <?= $t['bottextChangedLabel'] ?>)</small>
        </div>
        <form method="GET" class="toolbar-end">
            <input type="hidden" name="lang" value="<?= htmlspecialchars($lang) ?>">
            <input type="hidden" name="group" value="<?= htmlspecialchars($section === '' ? '*' : "x:{$section}") ?>">
            <div class="search-box" style="min-width:220px">
                <?= icon('search', 14) ?>
                <input type="text" name="q" value="<?= htmlspecialchars($query) ?>" placeholder="<?= htmlspecialchars($t['bottextSearchPlaceholder']) ?>">
            </div>
            <label style="display:flex;align-items:center;gap:6px;font-size:.82rem;color:var(--mute);white-space:nowrap">
                <input type="checkbox" name="changed" value="1" <?= $onlyChanged ? 'checked' : '' ?> onchange="this.form.submit()">
                <?= $t['bottextOnlyChanged'] ?>
            </label>
            <button type="submit" class="btn btn-ghost btn-sm"><?= icon('search', 13) ?> <?= $t['bottextFilterBtn'] ?></button>
        </form>
    </div>
    <?php if ($section !== '' || $filtered): ?>
    <div class="bt-tabs">
        <a href="<?= htmlspecialchars($tabUrl('*', $filtered)) ?>"<?= $section === '' ? ' class="on"' : '' ?>><?= $t['bottextAllGroups'] ?></a>
        <?php foreach (bt_map() as $s => $sec): if ($filtered && empty($counts[$s]) && $s !== $section) { continue; } ?>
            <a href="<?= htmlspecialchars($tabUrl("x:{$s}")) ?>"<?= $section === $s ? ' class="on"' : '' ?>><?= htmlspecialchars(ui_plain($sec['label'])) ?><?php if ($filtered): ?> <small>(<?= $counts[$s] ?? 0 ?>)</small><?php elseif (!empty($changedIn[$s])): ?> <i title="<?= $t['bottextChangedLabel'] ?>"></i><?php endif; ?></a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php if ($section === '' && !$filtered): ?>
    <div class="bt-home fade-up">
        <?php foreach (bt_map() as $s => $sec): ?>
            <a class="card" href="<?= htmlspecialchars($tabUrl("x:{$s}")) ?>">
                <b><?= htmlspecialchars(ui_plain($sec['label'])) ?></b>
                <span><?= htmlspecialchars(ui_plain($sec['about'])) ?></span>
                <small><?= $counts[$s] ?? 0 ?> <?= $t['bottextCountLabel'] ?><?php if (!empty($changedIn[$s])): ?> · <em><?= $changedIn[$s] ?> <?= $t['bottextChangedLabel'] ?></em><?php endif; ?></small>
            </a>
        <?php endforeach; ?>
    </div>
<?php else: ?>
<?php if ($section !== '' && !$filtered && count($pages = $pagesOf($section)) > 1): ?>
    <div class="bt-pages fade-up">
        <?php foreach ($pages as $g => $label): ?>
            <a href="<?= htmlspecialchars($tabUrl($g) . ($g === "x:{$section}" ? '&own=1' : '')) ?>"<?= $g === $group ? ' class="on"' : '' ?>><?= strpos($label, '⟦i:') === 0 ? preg_replace('/^⟦[^⟧]*⟧ /u', '', htmlspecialchars($label)) : htmlspecialchars(ui_plain($label)) ?><?php if (!empty($changedIn[$g])): ?> <i title="<?= $t['bottextChangedLabel'] ?>"></i><?php endif; ?></a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?= web_gateways_off_note($lang, $gwOff) ?>
<div class="card fade-up" style="overflow:visible">
    <?php
    // what has its own editor, on the page the bot has it on
    $links = [];
    if ($section !== '' && !$filtered && !isset($webPages[$group])) {
        foreach (bt_map_items($section, $page) as $k) {
            if ($k[0] === '@' && ($l = bt_map_link($k, $lang)) !== null) {
                $links[$k] = $l;
            }
        }
    }
    ?>
    <?php if (!$shown && !$links): ?>
        <div class="empty" style="padding:60px 20px">
            <p><?= $t['bottextEmpty'] ?></p>
        </div>
    <?php else: ?>
        <form method="POST" onsubmit="this.querySelectorAll('textarea').forEach(function (t) { t.disabled = t.value === t.defaultValue; })">
            <input type="hidden" name="_csrf" value="<?= csrf_token() ?>">
            <div class="card-body" style="display:flex;flex-direction:column;gap:18px">
                <?php if ($links): ?>
                    <div class="bt-links">
                        <?php foreach ($links as $k => $l): ?>
                            <a href="<?= htmlspecialchars($linkUrl($k)) ?>">⟦i:mouse-pointer-click⟧ <?= htmlspecialchars(ui_plain($l[0])) ?><?php if ($l[2]): ?> <span class="tag tag-warn"><?= $t['bottextChangedLabel'] ?></span><?php endif; ?></a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php $tierSwitches = array_diff_key($switchable, $labels); if ($tierSwitches && $group === 'x:auto' && !$filtered): ?>
                    <div class="field">
                        <label><?= $t['btTierSwitches'] ?></label>
                        <div class="lang-chips">
                            <?php foreach ($tierSwitches as $key => $default): $k = htmlspecialchars($key); ?>
                                <label class="lang-chip"><input type="hidden" name="on[<?= $k ?>]" value="0"><input type="checkbox" name="on[<?= $k ?>]" value="1"<?= bt_item_enabled($key, $lang) ? ' checked' : '' ?>> <?= htmlspecialchars($t['btTier_' . str_replace('volpct.', '', $key)] ?? $key) ?></label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                <?php foreach ($visible as $g => $lists): ?>
                    <?php if ($filtered): ?>
                        <h3 class="bt-h"><a href="<?= htmlspecialchars($tabUrl($g, false)) ?>"><?= htmlspecialchars(isset($webPages[$g]) ? ui_plain(bt_map()[explode(':', $g)[1]]['label']) . ' ← ' . preg_replace('/^⟦[^⟧]*⟧ /u', '', $webPages[$g]) : ui_plain(bt_map_path($g))) ?></a></h3>
                    <?php endif; ?>
                    <?php foreach ($lists['items'] ?? [] as $key => $v) { $field($key, $v); } ?>
                    <?php if (!empty($lists['err'])): $errChanged = count(array_filter($lists['err'], fn($v) => $v['changed'])); ?>
                        <details class="bt-err"<?= $filtered || empty($lists['items']) ? ' open' : '' ?>>
                            <summary>⟦i:triangle-alert:warn⟧ <?= htmlspecialchars(ui_plain(bt_map_err_label())) ?> <small>(<?= count($lists['err']) ?>)</small><?php if ($errChanged): ?> <span class="tag tag-warn"><?= $errChanged ?> <?= $t['bottextChangedLabel'] ?></span><?php endif; ?></summary>
                            <?php foreach ($lists['err'] as $key => $v) { $field($key, $v); } ?>
                        </details>
                    <?php endif; ?>
                <?php endforeach; ?>
                <?php if ($shown): ?><div class="field-hint"><?= $t['btStickerHint'] ?> <?= $t['btStickerDefault'] ?></div><?php endif; ?>
            </div>
            <?php if ($shown): ?>
            <div class="modal-foot" style="position:sticky;bottom:0;z-index:5;border-radius:0 0 10px 10px;box-shadow:0 -8px 20px rgba(0,0,0,.25)">
                <button type="submit" class="btn btn-primary"><?= icon('check', 13) ?> <?= $t['bottextSaveBtn'] ?></button>
            </div>
            <?php endif; ?>
        </form>
    <?php endif; ?>
</div>
<?php endif; ?>
<script>
  // on a phone the rows of tabs scroll sideways: the open one into view
  document.querySelectorAll('.bt-tabs .on, .bt-pages .on').forEach(function (a) {
    var row = a.parentNode;
    row.scrollLeft += a.getBoundingClientRect().left - row.getBoundingClientRect().left - (row.clientWidth - a.offsetWidth) / 2;
  });
</script>

<?php include __DIR__ . '/inc/layout_foot.php'; ?>
