<?php
require_once __DIR__ . '/inc/config.php';
require_once __DIR__ . '/inc/icons.php';
require_auth();

// 🎁 گیفت پیام همگانی (bcgift.php): every gift sent under a broadcast - what
// it gives, how many got the message, how many took it and on which
// services - and «⛔️ پایان زودتر», the same as the bot's (📨 بخش ارسال پیام
// ← 🎁 گیفت‌های پیام همگانی). A gift itself is made in the bot, with its
// broadcast; its texts and buttons are in 🎨 (👤 مدیریت کاربر ← 🎁 گیفت پیام همگانی).
$t = $textbotlang['panel'];
bcg_ensure_schema();

$id = (int) ($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check_post();
    $pid = (int) ($_POST['id'] ?? 0);
    if (($_POST['action'] ?? '') === 'end' && $pid > 0) {
        $ok = bcg_end($pid);
        flash($ok ? 'success' : 'error', $ok ? $t['bcgEnded'] : $t['bcgNotFound']);
    }
    header('Location: bcgift.php?' . http_build_query(['id' => $pid]));
    exit;
}

$kindLabel = fn($k) => ['vol' => $t['bcgKindVol'], 'time' => $t['bcgKindTime'], 'both' => $t['bcgKindBoth']][$k] ?? $k;
$giftText = function (array $g) use ($t, $kindLabel) {
    $out = $kindLabel($g['kind']);
    if (in_array($g['kind'], ['time', 'both'], true)) {
        $out .= ' · ' . ($g['tmode'] === 'period' ? $t['bcgTimePeriod'] : sprintf($t['bcgTimeDays'], (int) $g['days']));
    }
    return $out;
};
$validText = fn(array $g) => sprintf($g['dur_u'] === 'd' ? $t['bcgDays'] : $t['bcgHours'], (int) $g['dur_n']);
$stateTags = [
    'live' => ['tag-ok', $t['bcgStateLive']],
    'over' => ['tag-plain', $t['bcgStateOver']],
    'ended' => ['tag-warn', $t['bcgStateEnded']],
];
$when = fn($ts) => (int) $ts > 0 ? htmlspecialchars(format_datetime('Y/m/d H:i', (int) $ts, 'fa')) : '—';

$pageTitle = $t['bcgPageTitle'];
$pageLede = $t['bcgPageLede'];
$activeNav = 'bcgift';

if ($id > 0) {
    $g = bcg_get($id);
    include __DIR__ . '/inc/layout_head.php';
    if (!$g) {
        echo '<div class="notice notice-warn">' . $t['bcgNotFound'] . '</div>';
        include __DIR__ . '/inc/layout_foot.php';
        exit;
    }
    $s = bcg_stats($g['id']);
    $state = bcg_state($g, $s);
    $claims = db_fetchAll($pdo, "SELECT * FROM bc_gift_claim WHERE gift_id = ? ORDER BY id DESC LIMIT 200", [(int) $g['id']]);
    ?>
<div class="card fade-up" style="margin-bottom:14px">
  <div class="card-head"><div>
    <div class="card-title">⟦i:gift⟧ <?= sprintf($t['bcgGiftNo'], (int) $g['id']) ?> · <span class="tag <?= $stateTags[$state][0] ?>"><?= $stateTags[$state][1] ?></span></div>
    <div class="card-subtitle"><?= htmlspecialchars($giftText($g)) ?></div>
  </div><div><a href="bcgift.php" class="btn-link"><?= $t['bcgBack'] ?></a></div></div>
  <div class="card-body">
    <div class="tbl-wrap"><table class="tbl-md"><tbody>
      <tr><th><?= $t['bcgColGift'] ?></th><td><?= htmlspecialchars($giftText($g)) ?></td></tr>
      <tr><th><?= $t['bcgColPer'] ?></th><td class="cn"><?= (int) $g['per_user'] ?></td></tr>
      <tr><th><?= $t['bcgColValid'] ?></th><td><?= htmlspecialchars($validText($g)) ?></td></tr>
      <tr><th><?= $t['bcgColLang'] ?></th><td><?= htmlspecialchars($textbotlang['bottext']['langs'][$g['lang']] ?? $g['lang']) ?></td></tr>
      <tr><th><?= $t['bcgColCreated'] ?></th><td class="cf"><?= $when($g['created_at']) ?></td></tr>
      <tr><th><?= $t['bcgColSent'] ?></th><td class="cn"><?= number_format($s['sent']) ?></td></tr>
      <tr><th><?= $t['bcgColUsers'] ?></th><td class="cn"><?= number_format($s['users']) ?></td></tr>
      <tr><th><?= $t['bcgColClaims'] ?></th><td class="cn"><?= number_format($s['claims']) ?><?php if ($s['pending'] > 0): ?> <span class="tag tag-warn"><?= sprintf($t['bcgPending'], $s['pending']) ?></span><?php endif; ?></td></tr>
    </tbody></table></div>
    <?php if ($state === 'live'): ?>
    <form method="POST" action="bcgift.php" style="margin-top:12px" onsubmit="return confirm(<?= htmlspecialchars(json_encode(ui_plain($t['bcgEndConfirm']), JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>)">
      <input type="hidden" name="_csrf" value="<?= csrf_token() ?>">
      <input type="hidden" name="id" value="<?= (int) $g['id'] ?>">
      <input type="hidden" name="action" value="end">
      <button type="submit" class="btn btn-no"><?= $t['bcgEndBtn'] ?></button>
    </form>
    <?php endif; ?>
  </div>
</div>

<div class="card fade-up">
  <div class="card-head"><div><div class="card-title">⟦i:list⟧ <?= $t['bcgClaimsTitle'] ?> <small>(<?= number_format(count($claims)) ?>)</small></div></div></div>
  <div class="tbl-wrap">
    <table class="tbl-md">
      <thead><tr><th><?= $t['bcgColUser'] ?></th><th><?= $t['bcgColService'] ?></th><th><?= $t['bcgColPanel'] ?></th><th><?= $t['bcgColGiven'] ?></th><th><?= $t['bcgColTime'] ?></th></tr></thead>
      <tbody>
      <?php if (!$claims): ?>
        <tr><td colspan="5"><div class="empty"><p><?= $t['bcgNoClaims'] ?></p></div></td></tr>
      <?php else: foreach ($claims as $c):
        $d = json_decode((string) ($c['detail'] ?? ''), true);
        $gv = is_array($d) ? (array) ($d['given'] ?? []) : [];
        $parts = [];
        if (isset($gv['vol'])) {
            $parts[] = sprintf($t['bcgGivenVol'], round((float) $gv['vol'] / pow(1024, 3), 2));
        }
        if (isset($gv['days'])) {
            $parts[] = sprintf($t['bcgGivenDays'], rtrim(rtrim(number_format((float) $gv['days'], 2, '.', ''), '0'), '.'));
        }
        if ($c['state'] !== 'done') {
            $parts = [$t['bcgStatePending']];
        } elseif (!empty($d['partial'])) {
            $parts[] = $t['bcgPartial'];
        } ?>
        <tr>
          <td class="cm"><?= user_link($c['user_id']) ?></td>
          <td class="cm"><?= htmlspecialchars((string) $c['username']) ?></td>
          <td class="cs"><?= htmlspecialchars(trunc((string) $c['panel'], 24)) ?></td>
          <td><?= htmlspecialchars(implode(' · ', $parts)) ?></td>
          <td class="cf"><?= $when($c['at']) ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
    include __DIR__ . '/inc/layout_foot.php';
    exit;
}

// ---- the list ----
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 30;
$total = bcg_count();
$list = bcg_list($perPage, ($page - 1) * $perPage);
$totalPages = max(1, (int) ceil($total / $perPage));
include __DIR__ . '/inc/layout_head.php';
?>
<div class="notice notice-ok fade-up" style="margin-bottom:14px">⟦i:info⟧ <?= $t['bcgHow'] ?> <a href="bottext.php?<?= http_build_query(['group' => 'x:auto:gift']) ?>" class="btn-link"><?= $t['bcgTextsLink'] ?></a></div>
<div class="card fade-up">
  <div class="toolbar">
    <div class="toolbar-title"><?= $t['bcgListTitle'] ?> <small>(<?= number_format($total) ?>)</small></div>
  </div>
  <div class="tbl-wrap">
    <table class="tbl-md">
      <thead><tr><th>#</th><th><?= $t['bcgColGift'] ?></th><th><?= $t['bcgColPer'] ?></th><th><?= $t['bcgColValid'] ?></th><th><?= $t['bcgColSent'] ?></th><th><?= $t['bcgColClaims'] ?></th><th><?= $t['bcgColState'] ?></th><th><?= $t['bcgColCreated'] ?></th></tr></thead>
      <tbody>
      <?php if (!$list): ?>
        <tr><td colspan="8"><div class="empty"><p><?= $t['bcgEmpty'] ?></p></div></td></tr>
      <?php else: foreach ($list as $g):
        $s = bcg_stats($g['id']);
        $st = bcg_state($g, $s); ?>
        <tr>
          <td class="cm"><a href="bcgift.php?<?= http_build_query(['id' => (int) $g['id']]) ?>">#<?= (int) $g['id'] ?></a></td>
          <td data-title><a href="bcgift.php?<?= http_build_query(['id' => (int) $g['id']]) ?>"><?= htmlspecialchars($giftText($g)) ?></a></td>
          <td class="cn"><?= (int) $g['per_user'] ?></td>
          <td><?= htmlspecialchars($validText($g)) ?></td>
          <td class="cn"><?= number_format($s['sent']) ?></td>
          <td class="cn"><?= number_format($s['claims']) ?></td>
          <td><span class="tag <?= $stateTags[$st][0] ?>"><?= $stateTags[$st][1] ?></span></td>
          <td class="cf"><?= $when($g['created_at']) ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
  <div class="tbl-foot">
    <span><?= number_format($total) ?></span>
    <div class="pager">
      <?php $qs = fn($p) => '?' . http_build_query(['page' => $p]); ?>
      <a class="<?= $page <= 1 ? 'dis' : '' ?>" href="<?= $qs(max(1, $page - 1)) ?>">‹</a>
      <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
        <a class="<?= $p === $page ? 'cur' : '' ?>" href="<?= $qs($p) ?>"><?= $p ?></a>
      <?php endfor; ?>
      <a class="<?= $page >= $totalPages ? 'dis' : '' ?>" href="<?= $qs(min($totalPages, $page + 1)) ?>">›</a>
    </div>
  </div>
</div>
<?php include __DIR__ . '/inc/layout_foot.php'; ?>
