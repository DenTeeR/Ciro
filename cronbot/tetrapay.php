<?php
// Reconciliation for TetraPay (درگاه ارزی ریالی تتراپی): asks about the open
// invoices whose customer never came back and whose webhook never arrived (or
// was never set up). A paid one is credited through the same tetrapay_settle()
// the webhook uses, which claims the row first - whichever gets there first wins.
//
// Same requires as cronbot/hooshpay.php, for the same reason: DirectPayment()
// builds the service through the panel classes. admin.php must NOT be
// required from a cron.
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../botapi.php';
require_once __DIR__ . '/../panels.php';
require_once __DIR__ . '/../function.php';
require_once __DIR__ . '/../jdf.php';
require __DIR__ . '/../vendor/autoload.php';

$ManagePanel = new ManagePanel();
$setting = select("setting", "*", null, null, "select");
$textbotlang = languagechange(null, 'fa');
$GLOBALS['textbotlang'] = $textbotlang;

if (tetrapay_setting('tetrapay_api_key') === '') {
    return; // never configured - nothing to reconcile
}
// what this account's invoices are held to, for the minimum the customer reads
tetrapay_range_refresh();

// TetraPay's usual plan is sixty requests a minute, shared with the customers
// making invoices at this moment: at most thirty here. In random order, so a
// pile of abandoned invoices cannot keep a paid one from its turn.
$rows = $pdo->query("SELECT * FROM Payment_report WHERE payment_Status = 'Unpaid' AND Payment_Method = 'tetrapay' ORDER BY RAND() LIMIT 30")
    ->fetchAll(PDO::FETCH_ASSOC);
// An invoice the bot closed ('expire', cronbot/payment_expire.php) can still be
// paid, and a card to card can wait for a review: the last two days of them are
// asked about too, one run in five, with whatever room is left.
if ((int) floor(time() / 180) % 5 === 0 && count($rows) < 30) {
    $expired = $pdo->query("SELECT * FROM Payment_report WHERE payment_Status = 'expire' AND Payment_Method = 'tetrapay' ORDER BY id DESC LIMIT 200")
        ->fetchAll(PDO::FETCH_ASSOC);
    $since = time() - 2 * 86400;
    $expired = array_values(array_filter($expired, function ($r) use ($since) {
        $t = strtotime((string) ($r['time'] ?? ''));
        return $t !== false && $t >= $since;
    }));
    shuffle($expired);
    $rows = array_merge($rows, array_slice($expired, 0, 30 - count($rows)));
}

foreach ($rows as $row) {
    $token = tetrapay_row_token($row);
    // a mismatch has already been reported once - nothing more to ask
    if ($token === '' || strpos((string) $row['dec_not_confirmed'], '| MISMATCH') !== false) {
        continue;
    }
    $v = tetrapay_verify($token, $http);
    if ($http === 404) {
        continue; // not a link of this account (its key was changed)
    }
    if (!is_array($v)) {
        // no answer, the key refused, or over the rate limit: the rest would
        // meet the same, so they wait for the next run
        error_log('tetrapay cron: could not verify order=' . $row['id_order'] . ' - stopping this run');
        break;
    }
    tetrapay_settle($row, $v);
}
