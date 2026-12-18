<?php
date_default_timezone_set('Asia/Tehran');
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../botapi.php';
require_once __DIR__ . '/../panels.php';
require_once __DIR__ . '/../function.php';
// the customers' own main menus, for 🔔 below (as croncard.php does): no
// reader of its own here, so keyboard.php draws nobody's until asked
$from_id = 0;
require_once __DIR__ . '/../keyboard.php';
$ManagePanel = new ManagePanel();
$textbotlang = languagechange();
usertest_maybe_auto_reset();
// ⏳ each user's own reset, N days after their test (🎁 ریست اکانت تست)
usertest_maybe_peruser_reset();
// 🔔 «تستت دوباره فعال شد» to whoever got their test back, a batch a run
usertest_deliver_due_notices();
        $stmt = $pdo->prepare("SELECT * FROM invoice WHERE status != 'disabled' AND name_product = :mp1 ORDER BY RAND() LIMIT 15");
        $stmt->execute([':mp1' => $textbotlang['Admin']['adminphp']['db_test_service_name']]);
        while ($result = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $resultt  = trim($result['username']);
        $marzban_list_get = select("marzban_panel","*","name_panel",$result['Service_location'],"select");
        if($marzban_list_get == false)continue;
        $get_username_Check = $ManagePanel->DataUser($result['Service_location'],$result['username']);
        // per-panel "delete test account after N hours", counted from when the user
        // took the test (invoice.time_sell, a unix timestamp - same basis on_hold.php
        // already uses). This catches tests that were never used: an untouched account
        // stays 'on_hold' forever, which the status check below deliberately allows.
        // 0 / empty / unset = feature off for this panel, so nothing changes by default.
        $del_hours_usertest = intval($marzban_list_get['del_usertest'] ?? 0);
        $time_sell_usertest = (string) $result['time_sell'];
        $expired_by_age_usertest = false;
        if ($del_hours_usertest > 0 && ctype_digit($time_sell_usertest) && intval($time_sell_usertest) > 0) {
            $expired_by_age_usertest = ((time() - intval($time_sell_usertest)) / 3600) >= $del_hours_usertest;
        }
    if ($expired_by_age_usertest || !in_array($get_username_Check['status'],['active','on_hold',"Unsuccessful","disabled"])) {
            $ManagePanel->RemoveUser($result['Service_location'],$resultt);
        update("invoice","status","disabled","username",$resultt);
        // in the customer's language, and only while its 🔋 switch is on
        notify_test_expired(['username' => $resultt] + $result, $textbotlang);
    }
}