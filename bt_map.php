<?php
// 🎨 شخصی‌سازی, laid out the way the customer walks through the bot: a section
// per main-menu button, in it a page per screen the customer sees - its text
// and its buttons together - and what goes wrong there behind ⚠️. The bot's
// menu (keyboard.php) and the web panel (panel/bottext.php) both draw from
// this one list; a text belongs here once it is in bottext.items, and
// tests/rig/bt_pages.php fails when one is on no page, or on two.
//
// An entry is an item's key, or '@name' for a screen with its own editor
// (bt_map_link()). A page is opened as group "x:<section>[:<page>[:err]]".

if (!function_exists('bt_map')) {
    function bt_map()
    {
        static $map = null;
        if ($map !== null) {
            return $map;
        }
        $map = [
            'start' => [
                'label' => '👋 شروع و منوی اصلی',
                'about' => 'اولین چیزهایی که مشتری توی ربات می‌بینه: خوش‌آمد، دکمه‌های منوی اصلی، عضویت کانال و قوانین.',
                'items' => ['users.text_start', '@mainmenu', 'users.back', 'users.unknownMsg', 'textbot.botOff'],
                'pages' => [
                    'lang' => ['label' => '🌐 صفحه‌ی انتخاب زبان', 'items' => ['bottext.langPickerCaption', '@look:langpick']],
                    'join' => ['label' => '📯 عضویت اجباری کانال', 'items' => ['textbot.channel', 'users.channel.confirmed', 'users.channel.notconfirmed', 'users.channel.left_channel']],
                    'verify' => ['label' => '📞 شماره تماس و قوانین', 'items' => ['users.number.false', 'keyboard.sendPhoneNumber', 'users.number.confirming', 'users.number.active', 'users.number.warning', 'users.number.erroriran', 'textbot.rules', 'keyboard.acceptRules', 'users.Rules']],
                ],
                'err' => ['users.featureUnavailable', 'users.featureUnavailable2', 'users.sectionDisabled', 'users.buttonDisabled', 'users.buttonDisabledForYou', 'users.erroroccurred', 'users.genericRestart', 'users.genericRestart2', 'users.infoFetchErrorRestart', 'common.invalidInput', 'users.block.descriptions', 'users.spam.spamedMessage'],
            ],
            'buy' => [
                'label' => '🛒 خرید اشتراک',
                'about' => 'از زدن دکمه‌ی خرید تا رسیدن سرویس به دست مشتری، به همون ترتیبی که می‌بینه.',
                'items' => [],
                'pages' => [
                    'pick' => ['label' => '1️⃣ انتخاب پنل، دسته و محصول', 'items' => ['textbot.selectLocation', '@look:panel', 'users.sell.selectCategory', '@look:category', 'users.sell.serviceSelect', 'users.sell.serviceSelectFirst', '@look:product', 'users.sell.selectDuration', 'users.sell.backToPanelListBtn', 'users.sell.backToPanelSelectBtn', 'users.sell.backToPreviousBtn', 'bottext.btnCloseBuy']],
                    'name' => ['label' => '2️⃣ نام سرویس و یادداشت', 'items' => ['users.sell.selectUsernamePrompt', 'users.sell.notestep', 'users.invalidusername']],
                    'confirm' => ['label' => '3️⃣ فاکتور و پرداخت', 'items' => ['textbot.preInvoice', 'users.Discount.discountapplied', 'users.Balance.shortMessage', 'users.sell.noCredit', 'users.Balance.directPayCaption', 'users.Balance.directPayGone']],
                    'done' => ['label' => '4️⃣ ساخت و تحویل سرویس', 'items' => ['users.sell.creating', 'textbot.afterPay', 'textbot.getConfigHintBuy', '@cfg:b', 'textbot.manual', 'textbot.wgDashboard', 'textbot.afterPayIbsng']],
                    'bulk' => ['label' => '🗂 خرید عمده', 'items' => ['users.Major.title', 'users.sell.preInvoice2', 'users.sell.created2', 'users.Balance.insufficientBalanceSimple', 'users.Major.minBalance', 'users.Major.disabled']],
                    'cvol' => ['label' => '🧩 حجم دلخواه', 'items' => ['users.cvol.entryBtn', 'users.cvol.caption', 'users.cvol.captionRenew', 'users.cvol.title', 'users.cvol.typePrompt', 'users.cvol.typeHowBoth', 'users.cvol.typeHowVol', 'users.cvol.typeHowDays', '@cfg:c'],
                        'err' => ['users.cvol.minBalance', 'users.cvol.typeInvalid', 'users.cvol.atMax', 'users.cvol.atMin', 'users.cvol.expired', 'users.cvol.unavailable']],
                    'cvolp' => ['label' => '🧱 خط‌های داخل متن حجم دلخواه', 'items' => ['users.cvol.rangeVol', 'users.cvol.rangeDays', 'users.cvol.rangeDaysList', 'users.cvol.unitGb', 'users.cvol.unitDay', 'users.cvol.unitDayUnlimited', 'users.cvol.countLine', 'users.cvol.tierLine', 'users.cvol.tierNext', 'users.cvol.saleLine', 'users.cvol.saleUntil', 'users.cvol.userDiscLine', 'users.cvol.shortLine', 'users.cvol.nudgeLine']],
                    'tariff' => ['label' => '💵 تعرفه اشتراک‌ها', 'items' => ['textbot.tariffListDesc']],
                ],
                'err' => ['users.sell.nullPanel', 'users.sell.nullProduct', 'users.sell.stockFinished', 'users.sell.stockFinishedBuyAnother', 'users.sell.capacityFull', 'users.sell.panelCapacityFull', 'users.sell.panelUnavailable', 'users.sell.noPurchaseUsersOnly', 'users.Balance.maxpurchasereached', 'users.sell.purchaseError', 'users.sell.restartProcess', 'users.sell.errorConfig', 'hardcoded.serviceCreateFailedRefund'],
            ],
            'svc' => [
                'label' => '🛍 سرویس‌های من',
                'about' => 'لیست سرویس‌ها، صفحه‌ی هر سرویس، و هر چیزی که از دکمه‌های اون صفحه باز می‌شه.',
                'items' => [],
                'pages' => [
                    'list' => ['label' => '📋 لیست سرویس‌ها و جستجو', 'items' => ['users.sell.service_sell', 'users.sell.service_not_available', 'users.search.usernamgeget', 'users.status.sendUsername', 'users.status.servicesFound']],
                    'screen' => ['label' => '📊 صفحه‌ی سرویس', 'items' => ['users.status.infoFull', '@statusbtn', 'users.status.svcLocationMore', 'keyboard.infoRefreshed', 'users.status.activedconfig', 'users.status.disabledconfig', 'users.status.svcUsageMenuTitle', 'users.note.sendNote', 'users.note.changednote'],
                        'err' => ['users.status.notchanged', 'users.status.notConnectedCannotChangeStatus', 'users.status.svcUsageUnavailable', 'users.note.errorLongNote']],
                    'ended' => ['label' => '⌛️ سرویس تموم‌شده و فروش دستی', 'items' => ['users.status.infoDetailed', 'users.status.infoBasic', 'users.status.configNote']],
                    'cfg' => ['label' => '📌 دریافت کانفیگ و لینک', 'items' => ['users.status.getConfigHintBuy', '@cfgcols', '@cfg:s', 'users.status.configItem', 'users.status.linksubCaption', 'users.status.subscriptionFile'],
                        'err' => ['users.status.configGone', 'users.status.configReadError']],
                    'renew' => ['label' => '♻️ تمدید سرویس', 'items' => ['users.extend.selectOrderDirect', 'users.extend.selectservice', 'users.extend.invoiceCreated', 'users.extend.renewalinvoice', 'users.extend.insufficientBalanceAlert', 'users.extend.methodsCaption', 'users.extend.success', 'users.extend.success2', 'users.extend.giftCharged'],
                        'err' => ['users.extend.emptyServiceforExtend', 'users.extend.connectFirst', 'users.Balance.insufficientbalance', 'users.extend.notSupportedPanel', 'users.extend.planNotAvailable', 'users.extend.error', 'users.extend.renewalerror', 'users.extend.restartError', 'users.extend.errorSupport', 'hardcoded.serviceRenewFailedRefund', 'hardcoded.renewGenericError']],
                    'auto' => ['label' => '🔁 تمدید خودکار', 'items' => ['users.autorenew.btnOn', 'users.autorenew.btnOff', 'users.autorenew.turnedOn', 'users.autorenew.turnedOff', 'users.autorenew.done', 'users.autorenew.lowBalance', 'users.autorenew.btnTopup'],
                        'err' => ['users.autorenew.failed', 'users.autorenew.noPlanNotice', 'users.autorenew.unavailable', 'users.autorenew.noPlan']],
                    'extra' => ['label' => '➕ حجم و زمان اضافه', 'items' => ['users.extraVolume.prompt', 'users.extraVolume.invoiceCreated', 'users.extraVolume.success', 'users.extraVolume.enterextravolume', 'users.extraVolume.extravolumeinvoice', 'users.extend.thanks', 'users.extraTime.prompt', 'users.extraTime.invoiceCreated', 'users.extraTime.success'],
                        'err' => ['common.invalidVolume', 'common.invalidTime', 'users.extraVolume.notSupportedPanel', 'users.extraVolume.serviceError', 'users.extraTime.notSupportedPanel', 'users.extraTime.serviceError', 'hardcoded.extraFailedRefundFn']],
                    'link' => ['label' => '🔗 تغییر لینک', 'items' => ['users.changeLink.warnchange', 'users.changeLink.updated', 'users.changeLink.serviceInactive', 'users.changeLink.error']],
                    'move' => ['label' => '🚚 انتقال سرویس و تغییر لوکیشن', 'items' => ['users.transfer.description', 'users.transfer.confirm', 'users.transfer.confirmed', 'users.transfer.receivedNotice', 'users.changeLocation.confirmPrompt', 'users.changeLocation.success'],
                        'err' => ['users.transfer.notUserTrans', 'users.transfer.notSendServiceYou', 'users.transfer.transferNotValid', 'users.changeLocation.limitReached', 'users.changeLocation.notPossible', 'users.changeLocation.configUnused']],
                    'remove' => ['label' => '🗑 حذف سرویس و گزارش اختلال', 'items' => ['users.status.descriptionsRemoveService', 'users.status.askDeleteReason', 'users.status.sendrequestsremove', 'users.status.deletedSuccess', 'users.support.disruptionPrompt', 'users.support.disruptionConfirm', 'users.support.requestSubmitted'],
                        'err' => ['users.status.exitsRequests', 'users.status.errorexits', 'users.status.errorusertest']],
                ],
                'err' => ['users.status.panelNotConnected', 'users.serviceNotYours', 'users.status.userNotFound', 'users.status.notUsernameGet', 'users.status.infoUnavailable', 'users.status.error'],
            ],
            'topup' => [
                'label' => '💰 افزایش موجودی',
                'about' => 'از انتخاب مبلغ و درگاه تا شارژ شدن کیف پول.',
                'items' => ['@gateways', '@look:gateway', '@gwgroups', 'bottext.btnCloseTopup'],
                'pages' => [
                    'invoice' => ['label' => '🧾 فاکتور درگاه‌ها', 'items' => ['users.Balance.frenzyexInvoiceCreated', 'users.Balance.tronadoInvoiceCreated', 'users.Balance.hooshpayInvoiceCreated', 'users.Balance.tetrapayInvoiceCreated', 'users.Balance.tetrapayReturnWaiting', 'users.Balance.tetrapayReturnPaid', 'users.Balance.tetrapayReturnExpired', 'users.Balance.invoiceCreated2', 'users.Balance.cubepayCardDetails', 'users.Balance.invoiceCreated', 'users.Balance.transactionCreated3', 'users.Balance.transactionCreatedTron', 'users.Balance.shortRaisedAlert', 'users.Balance.shortCappedAlert']],
                    'receipt' => ['label' => '📌 فرستادن رسید', 'items' => ['users.Balance.askReceiptOrTron', 'users.Balance.sendReceiptAndConfig', 'users.Balance.receiptSentRenew', 'users.Balance.receiptSentExtraVolume', 'users.Balance.receiptSentExtraTime', 'users.Balance.onlyOneImage', 'users.Balance.receiptCooldown']],
                    'done' => ['label' => '✅ بعد از پرداخت', 'items' => ['users.Balance.chargeSuccess', 'users.Balance.chargeSuccessDiscount', 'paymentGateway.giftReport', 'users.Balance.shortCharged', 'users.Balance.shortEnough', 'users.Balance.waiting', 'users.Balance.sending', 'users.Balance.finished', 'users.Balance.Failed', 'users.Balance.refunded', 'users.Balance.expired', 'users.Balance.walletConverted']],
                    'disc' => ['label' => '🎁 تخفیف شارژ', 'items' => ['users.Balance.topupDiscPrompt', 'users.Balance.topupDiscActivated', 'users.Balance.topupDiscInvalid', 'users.Balance.topupDiscActiveBlock', 'users.Balance.topupDiscAutoBlock']],
                    'discl' => ['label' => '🏷 جمله‌ی تخفیف کنار درگاه', 'items' => ['hardcoded.topupDiscPercentCaption', 'hardcoded.topupDiscFixedCaption', 'hardcoded.topupDiscGroupPercentCaption', 'hardcoded.topupDiscGroupFixedCaption', 'hardcoded.topupDiscAllPercentCaption', 'hardcoded.topupDiscAllFixedCaption', 'hardcoded.topupDiscPkgPercent', 'hardcoded.topupDiscPkgFixed']],
                    'discm' => ['label' => '📦 جمله‌ی شرط تخفیف (حداقل مبلغ، بسته‌ها)', 'items' => ['hardcoded.topupDiscMinPercentCaption', 'hardcoded.topupDiscMinFixedCaption', 'hardcoded.topupDiscMinPkgPercent', 'hardcoded.topupDiscMinPkgFixed', 'hardcoded.topupDiscMinSuffix', 'hardcoded.topupDiscScopePackages', 'hardcoded.topupDiscScopeOne', 'hardcoded.topupDiscScopePackagesNote', 'hardcoded.topupDiscScopeOneNote']],
                    'rate' => ['label' => '💱 قیمت ارز (/tron و /usd)', 'items' => ['users.priceArze.tronPrice', 'users.priceArze.tetherPrice', 'users.priceArze.fetchError']],
                ],
                'err' => ['users.sell.noPaymentMethod', 'users.Balance.cardNotAvailable', 'users.Balance.noActiveCard', 'users.Balance.amountRangeError', 'users.Balance.zarinpal', 'users.Balance.changeto', 'users.Balance.queueBusy', 'users.Balance.debtRequired', 'users.Balance.pendingPayment', 'users.Balance.errorLinkPayment', 'users.Balance.alreadyConfirmed', 'users.Balance.transactionExpired', 'users.Balance.confirmError', 'users.Balance.restartPurchaseOrPay', 'users.Balance.shortGone', 'users.Balance.paidInvoiceTaken'],
            ],
            'test' => [
                'label' => '🔑 اکانت تست',
                'about' => 'مسیر گرفتن اکانت تست، از انتخاب پنل تا تموم شدنش.',
                'items' => ['textbot.selectLocationTest', 'bottext.btnCloseTest', 'users.usertest.selectUsernamePrompt', 'textbot.afterText', 'textbot.getConfigHintTest', '@cfg:u', 'users.sell.created', 'textbot.testExpired', 'users.usertest.exhaustedNotice', 'users.usertest.resetNotice'],
                'pages' => [],
                'err' => ['users.usertest.noPanel', 'users.usertest.unavailable', 'users.usertest.limitwarning', 'users.usertest.errorcreat'],
            ],
            'payg' => [
                'label' => '⏱ اکانت ساعتی',
                'about' => 'همه‌ی صفحه‌ها و پیام‌های اشتراک ساعتی. قیمت‌ها و روشن/خاموشش توی 🏬 تنظیمات فروشگاهه.',
                'items' => [],
                'pages' => [
                    'buy' => ['label' => '1️⃣ ساختن اشتراک ساعتی', 'items' => ['users.payg.typeChoice', 'users.payg.btnNormal', 'users.payg.btnPayg', 'users.payg.btnBack', 'users.payg.selectPanel', 'users.payg.offer', 'users.payg.btnCreate', 'users.payg.askUsername', 'users.payg.creating', '@cfg:h'],
                        'err' => ['users.payg.off', 'users.payg.noPanel', 'users.payg.lowBalance', 'users.payg.maxReached', 'users.payg.panelFull', 'users.payg.createFailed']],
                    'svc' => ['label' => '2️⃣ صفحه‌ی سرویس', 'items' => ['users.payg.info', 'users.payg.statusWaiting', 'users.payg.statusActive', 'users.payg.statusStopped', 'users.payg.statusPaused', 'users.payg.statusEnded', 'users.payg.notStarted', 'users.payg.sinceLast', 'users.payg.listLabel', 'users.payg.serviceName']],
                    'btn' => ['label' => '🔘 دکمه‌های صفحه‌ی سرویس', 'items' => ['users.payg.btnRefresh', 'users.payg.btnConvert', 'users.payg.btnTurnOff', 'users.payg.btnTurnOn', 'users.payg.btnUsage', 'users.payg.btnDelete', 'users.payg.btnRemoveFully'],
                        'err' => ['users.payg.pausedOk', 'users.payg.resumedOk', 'users.payg.notActive', 'users.payg.notAllowed', 'users.payg.pauseWaiting', 'users.payg.pauseStopped', 'users.payg.resumeLowBalance', 'users.payg.pauseFailed']],
                    'rate' => ['label' => '💵 خط‌های قیمت و تخمین', 'items' => ['users.payg.rateHour', 'users.payg.rateMinute', 'users.payg.rateTimeFree', 'users.payg.rateGb', 'users.payg.rateVolFree', 'users.payg.startCreate', 'users.payg.startConnect', 'users.payg.estimateTime', 'users.payg.estimateVolume']],
                    'unit' => ['label' => '🔤 کلمه‌های روز، ساعت و دقیقه', 'items' => ['users.payg.unitDay1', 'users.payg.unitDay', 'users.payg.unitHour1', 'users.payg.unitHour', 'users.payg.unitMinute1', 'users.payg.unitMinute', 'users.payg.and']],
                    'conv' => ['label' => '⏩ تبدیل به ماهانه', 'items' => ['users.payg.convertPick', 'users.payg.convertConfirm', 'users.payg.btnConvertYes', 'users.payg.converted', 'users.payg.convertNoProduct', 'users.payg.convertLowBalance', 'users.payg.convertFailed']],
                    'del' => ['label' => '🗑 حذف سرویس', 'items' => ['users.payg.deleteConfirm', 'users.payg.deleteConfirmKeep', 'users.payg.btnDeleteYes', 'users.payg.btnNo', 'users.payg.deleteTooEarly', 'users.payg.deleted', 'users.payg.deletedKept', 'users.payg.removeConfirm', 'users.payg.removedFully']],
                    'notify' => ['label' => '🔔 پیام‌های خودکار ساعتی', 'items' => ['users.payg.warnLow', 'users.payg.btnTopup', 'users.payg.stopped', 'users.payg.deleteSoon', 'users.payg.resumed', 'users.payg.deletedGrace', 'users.payg.deletedAdmin']],
                ],
                'err' => [],
            ],
            'account' => [
                'label' => '👤 حساب کاربری',
                'about' => 'صفحه‌ی حساب کاربری، انتقال موجودی و درخواست نمایندگی.',
                'items' => ['users.account.infoSimple', 'users.account.richHtml', 'bottext.btnTopupAccount', 'bottext.btnCloseAccount'],
                'pages' => [
                    'wt' => ['label' => '💸 انتقال موجودی', 'items' => ['users.wtransfer.entryBtn', 'users.wtransfer.askId', 'users.wtransfer.askAmount', 'users.wtransfer.confirm', 'users.wtransfer.confirmBtn', 'users.wtransfer.cancelBtn', 'users.wtransfer.done', 'users.wtransfer.received'],
                        'err' => ['users.wtransfer.errNotFound', 'users.wtransfer.errSelf', 'users.wtransfer.errCurrency', 'users.wtransfer.errAmount', 'users.wtransfer.errLow', 'users.wtransfer.expired', 'users.wtransfer.cancelled']],
                    'agent' => ['label' => '👨‍💻 درخواست نمایندگی', 'items' => ['textbot.agentRequestDesc', 'users.agent.endrequest', 'users.agent.requestApproved', 'users.agent.requestRejected', 'users.agent.welcome', 'users.selectusername', 'users.agent.usernameSaved', 'users.agent.insufficientbalanceagent', 'users.agent.isagent', 'users.agent.requestreport']],
                ],
                'err' => [],
            ],
            'ref' => [
                'label' => '🎁 زیرمجموعه‌گیری',
                'about' => 'صفحه‌ی دعوت دوستان و همه‌ی پیام‌هایی که دعوت‌کننده و دعوت‌شده می‌گیرن.',
                'items' => [],
                'pages' => [
                    'classic' => ['label' => '💼 هدیه عضویت و پورسانت', 'items' => ['users.affiliates.welcomeGiftInfo', 'users.affiliates.membershipGiftInfo', 'users.affiliates.purchaseCommissionInfo', 'keyboard.receiveMembershipGift', 'keyboard.shareLink', 'users.affiliates.joinGiftActivated', 'users.affiliates.membershipGiftClaimed', 'users.affiliates.notReferral']],
                    'reward' => ['label' => '🎁 کانفیگ رایگان', 'items' => ['users.affiliates.rewardInfo', 'users.affiliates.rewardStatusAuto', 'users.affiliates.rewardStatusAdmin', 'users.affiliates.rewardStatusPending', 'users.affiliates.rewardStatusNaming', 'users.affiliates.rewardSentToAdmin', 'users.affiliates.rewardGiven', 'users.affiliates.rewardRejected']],
                    'rname' => ['label' => '✍️ انتخاب نام کانفیگ رایگان', 'items' => ['users.affiliates.rewardNameAsk', 'users.affiliates.rewardNameBtn', 'users.affiliates.rewardNamePrompt', 'users.affiliates.rewardNameTaken', 'users.affiliates.rewardNameDone']],
                    'rsvc' => ['label' => '📦 سرویس کانفیگ رایگان', 'items' => ['users.affiliates.rewardAfterPay', 'users.affiliates.rewardConfigHint', '@cfg:r', 'users.affiliates.rewardServiceName', 'users.affiliates.rewardListLabel', 'users.affiliates.rewardPaused', 'users.affiliates.rewardResumed', 'users.affiliates.rewardPausedLocked', 'users.affiliates.rewardNoRenew', 'users.affiliates.rewardDeleted']],
                    'invited' => ['label' => '👋 پیام‌های کاربر دعوت‌شده', 'items' => ['users.affiliates.welcomeInvited', 'users.affiliates.welcomeInvitedReward', 'users.affiliates.welcomeInvitedPlain', 'users.affiliates.verifyPhonePrompt', 'users.affiliates.verifyChannelPrompt', 'users.affiliates.verifyChannelBtn', 'users.affiliates.verifyNotYet']],
                    'inviter' => ['label' => '🔔 پیام‌های دعوت‌کننده', 'items' => ['users.affiliates.newReferralJoined', 'users.affiliates.newReferralJoinedReward', 'users.affiliates.newReferralJoinedPlain', 'users.affiliates.newReferralWasMember', 'users.affiliates.joinedGift', 'users.affiliates.balanceGift', 'users.affiliates.commissionPaid']],
                ],
                'err' => ['users.affiliates.offaffiliates', 'users.affiliates.nothingActive', 'users.affiliates.classicBlocked', 'users.affiliates.rewardLimitReached', 'users.affiliates.rewardBlocked', 'users.affiliates.invalidaffiliates', 'users.affiliates.affiliateedago', 'users.affiliates.affiliatesidyou'],
            ],
            'support' => [
                'label' => '☎️ پشتیبانی',
                'about' => 'صفحه‌ی پشتیبانی، سوالات متداول، تیکت‌ها و جواب‌هایی که مشتری می‌گیره.',
                'items' => ['users.support.btnsupport', 'textbot.faqDesc'],
                'pages' => [
                    'send' => ['label' => '✍️ فرستادن پیام به پشتیبانی', 'items' => ['users.support.selectDepartment', 'users.support.sendMessage', 'users.support.sendMessageText', 'users.support.sentForReview', 'users.support.sentForRequestReview', 'users.support.sendmessageadmin', 'users.support.sentSuccess']],
                    'reply' => ['label' => '💬 جواب‌هایی که مشتری می‌گیره', 'items' => ['users.support.messageFromAdmin', 'users.support.messageFromManagement', 'users.support.messageFromManagement2', 'users.support.messageFromAdminAlt', '@replybtn']],
                    'tk' => ['label' => '📨 تیکت‌های من', 'items' => ['users.support.tkMyBtn', 'users.support.tkListCaption', 'users.support.tkListEmpty', 'users.support.tkBackSupportBtn', 'users.support.tkOpenBtn']],
                    'tkv' => ['label' => '🎫 صفحه‌ی یک تیکت', 'items' => ['users.support.tkViewCaption', 'users.support.tkMsgYou', 'users.support.tkMsgSupport', 'users.support.tkStateOpen', 'users.support.tkStateAnswered', 'users.support.tkStateClosed', 'users.support.tkWriteBtn', 'users.support.tkCloseBtn', 'users.support.tkBackBtn', 'users.support.tkClosedAlert', 'users.support.tkGone', 'users.support.tkClosedBySupport']],
                ],
                'err' => [],
            ],
            'help' => [
                'label' => '📚 آموزش',
                'about' => 'صفحه‌های بخش آموزش و ظاهر دکمه‌هاش. اضافه کردن خود آموزش‌ها توی 📚 بخش آموزش پنل مدیریته.',
                'items' => ['users.help.categoryCaption', '@helpcats', 'users.help.listCaption', '@helptuts', 'bottext.btnCloseHelp', 'users.help.disablehelp'],
                'pages' => [],
                'err' => [],
            ],
            'wheel' => [
                'label' => '🎲 گردونه و کد هدیه',
                'about' => 'گردونه شانس، کد هدیه، امتیاز و قرعه‌کشی.',
                'items' => ['users.wheelLuck.winnerCongratulations', 'users.wheelLuck.notWinner', 'users.wheelLuck.alreadyParticipated', 'users.affiliates.pointsEarned1Alt', 'users.affiliates.pointsEarned2Alt', 'hardcoded.lotteryWinnerNotice'],
                'pages' => [
                    'gift' => ['label' => '💝 کد هدیه', 'items' => ['users.Discount.getcode', 'users.Discount.giftcodesuccess', 'users.Discount.notcode', 'users.Discount.errorLimitDiscount', 'users.Discount.giftcodeonce']],
                ],
                'err' => ['users.wheelLuck.featureDisabled', 'users.wheelLuck.resultError'],
            ],
            'app' => [
                'label' => '📲 افزودن به برنامه',
                'about' => 'دکمه‌های سابسکریپشن، لیست برنامه‌ها و صفحه‌ای که برنامه رو باز می‌کنه. این‌ها همه‌جای ربات یکی‌ان.',
                'items' => ['users.subapps.entryBuy', 'users.subapps.listBuy', '@salook', '@salay', '@salinks'],
                'pages' => [
                    'page' => ['label' => '🖥 متن صفحه‌ی باز کردن برنامه', 'items' => ['users.subapps.pageService', 'users.subapps.pageOpening', 'users.subapps.pageButton', 'users.subapps.pageHint', 'users.subapps.pageOpened', 'users.subapps.pageMissingTitle', 'users.subapps.pageMissing', 'users.subapps.pageRetry']],
                    'dl' => ['label' => '⬇️ متن دانلود و نصب', 'items' => ['users.subapps.pageDownload', 'users.subapps.pageDownloadingTitle', 'users.subapps.pageDownloading', 'users.subapps.pageStep1', 'users.subapps.pageStep2', 'users.subapps.pageStep3', 'users.subapps.pageBack']],
                    'store' => ['label' => '🏪 اسم لینک‌های دانلود', 'items' => ['users.subapps.pageStoreCaption', 'users.subapps.pageStoreGoogle', 'users.subapps.pageStoreGithub', 'users.subapps.pageStoreApple', 'users.subapps.pageStoreSite', 'users.subapps.pageNoPlatform']],
                    'link' => ['label' => '🔗 لینک دانلود برنامه (زیر آموزش)', 'items' => ['users.app.selectapp', 'users.app.appempty']],
                ],
                'err' => ['users.subapps.noLink', 'users.subapps.pageError'],
            ],
            'auto' => [
                'label' => '🔔 پیام‌هایی که ربات خودش می‌فرسته',
                'about' => 'پیام‌هایی که مشتری بدون زدن دکمه‌ای می‌گیره: هشدار مصرف، تغییر موجودی، پیام همگانی و هدیه.',
                'items' => ['@notices', '@page:support:reply'],
                'pages' => [
                    'wallet' => ['label' => '💰 تغییر موجودی کیف پول', 'items' => ['users.Balance.addedNotice', 'users.Balance.deductedNotice2', 'users.Balance.deductedNotice', 'users.Balance.addedNotice3', 'users.Balance.giftFromManagement', 'users.Balance.addedNotice2', 'users.Balance.addedNotice4', 'users.Balance.addedNotice5']],
                    'svc' => ['label' => '🛍 تغییر سرویس', 'items' => ['users.status.deleteRequestApproved', 'users.status.deleteRequestApproved2', 'users.status.deleteRequestRejected', 'users.status.assignedNotice', 'users.status.assignedServiceName', 'users.status.bulkGiftVolume', 'users.status.bulkGiftTime']],
                    'acc' => ['label' => '👤 وضعیت حساب', 'items' => ['users.account.verifiedByAdmin', 'hardcoded.accountVerifiedSuccess', 'users.account.notVerifiedNotice', 'users.block.unblockedNotice', 'users.Balance.cardEnabledNotice']],
                    'bc' => ['label' => '📣 پیام همگانی', 'items' => ['users.broadcast.message', 'bottext.bcBuyBtn', 'bottext.bcStartBtn', 'bottext.bcTestBtn', 'bottext.bcHelpBtn', 'bottext.bcAffBtn', 'bottext.bcTopupBtn']],
                    'gift' => ['label' => '🎁 هدیه‌ی زیر پیام همگانی', 'items' => ['users.bcgift.btn', 'users.bcgift.pick', 'users.bcgift.confirm', 'users.bcgift.confirmBtn', 'users.bcgift.backBtn', 'users.bcgift.closeBtn', 'users.bcgift.done', 'users.bcgift.moreBtn', 'users.bcgift.serviceBtn'],
                        'err' => ['users.bcgift.partial', 'users.bcgift.working', 'users.bcgift.expired', 'users.bcgift.ended', 'users.bcgift.notYours', 'users.bcgift.limit', 'users.bcgift.noService', 'users.bcgift.inactive', 'users.bcgift.taken', 'users.bcgift.unlimitedVol', 'users.bcgift.unlimitedTime', 'users.bcgift.nothingVol', 'users.bcgift.unsupported', 'users.bcgift.failed', 'users.bcgift.busy']],
                    'giftl' => ['label' => '🧱 خط‌های توضیح هدیه', 'items' => ['users.bcgift.giftVol', 'users.bcgift.giftDays', 'users.bcgift.giftPeriod', 'users.bcgift.givenVol', 'users.bcgift.givenTime']],
                    'back' => ['label' => '💌 برگشت مشتری (با تخفیف)', 'items' => ['users.winback.message', 'users.winback.btnBuy']],
                ],
                'err' => [],
            ],
        ];
        return $map;
    }
    // Texts with a better place than a row here: the main menu's names
    // (@mainmenu), and what each gateway words for itself (@gateways)
    function bt_map_elsewhere($key, $label = '')
    {
        return mb_strpos((string) $label, 'دکمه:') === 0 && strpos((string) $key, 'textbot.') === 0
            || in_array($key, ['textbot.cardRandomAmountNotice', 'users.Balance.askReceiptImage', 'users.Balance.receiptNeedsPhotoOrText', 'users.Balance.sendReceipt', 'users.Balance.linkpayments'], true);
    }
    // the gateways whose customers read this text - a text of theirs is offered
    // only while one of them is on; [] for a text of the whole shop
    function bt_text_gateways($key)
    {
        static $of = null;
        if ($of === null) {
            $of = [
                'users.Balance.cubepayCardDetails' => ['cubepay'],
                'users.Balance.tetrapayReturnWaiting' => ['tetrapay'],
                'users.Balance.tetrapayReturnPaid' => ['tetrapay'],
                'users.Balance.tetrapayReturnExpired' => ['tetrapay'],
                'users.Balance.zarinpal' => ['zarinpal', 'aqayepardakht'],
                'users.Balance.changeto' => ['digitaltron'],
                'users.Balance.queueBusy' => ['abangateway'],
                'users.Balance.askReceiptOrTron' => ['digitaltron'],
                'users.Balance.sendReceipt' => ['card', 'digitaltron'],
                'users.Balance.sendReceiptAndConfig' => ['card', 'digitaltron'],
            ];
            foreach (['users.Balance.cardNotAvailable', 'users.Balance.noActiveCard', 'users.Balance.askReceiptImage', 'users.Balance.receiptNeedsPhotoOrText', 'users.Balance.receiptSentRenew',
                'users.Balance.receiptSentExtraVolume', 'users.Balance.receiptSentExtraTime', 'users.Balance.onlyOneImage', 'users.Balance.receiptCooldown', 'textbot.cardRandomAmountNotice'] as $k) {
                $of[$k] = ['card'];
            }
            foreach (gateway_all_keys() as $g) {
                if (($k = topup_gw_invoice_text_key($g)) !== null) {
                    $of[$k][] = $g;
                }
            }
        }
        return $of[(string) $key] ?? [];
    }
    function bt_text_off($key, $lang)
    {
        $of = bt_text_gateways($key);
        return $of && !array_filter($of, fn($g) => gateway_live($g, $lang));
    }
    // of these gateways (all of them by default), the ones this language has
    // but that are off
    function bt_gateways_off($lang, $among = null)
    {
        return array_values(array_filter($among ?? gateway_all_keys(), fn($g) => gateway_applicable_for_lang($g, $lang) && !gateway_live($g, $lang)));
    }
    function bt_gateway_names(array $keys, $lang)
    {
        return array_map(fn($g) => trim(strip_tags((string) gateway_tab_name($lang, $g))), $keys);
    }
    // 🔒 under a list the off gateways are left out of: which, and where to turn
    // them on; '' when none is
    function bt_gateways_note($lang, array $off)
    {
        global $textbotlang;
        if (!$off) {
            return '';
        }
        $t = $textbotlang['bottext']['menu'];
        $names = array_map(fn($n) => htmlspecialchars($n, ENT_NOQUOTES), bt_gateway_names(array_values(array_unique($off)), $lang));
        return strtr($t['gwOffNote'], ['{list}' => implode('، ', $names)]);
    }
    // the same as a pop-up, for a tap on what belongs to a gateway that is off
    function bt_gateway_off_alert(array $of, $lang)
    {
        global $textbotlang, $callback_query_id;
        $t = $textbotlang['bottext']['menu'];
        $off = bt_gateways_off($lang, $of);
        telegram('answerCallbackQuery', [
            'callback_query_id' => $callback_query_id,
            'text' => strtr($t[$off ? 'gwOffAlert' : 'gwNotHere'], [
                '{gateway}' => mb_strimwidth(implode(' / ', bt_gateway_names($off ?: $of, $lang)), 0, 60, '…'),
                '{lang}' => $textbotlang['bottext']['langs'][$lang] ?? $lang,
            ]),
            'show_alert' => true,
            'cache_time' => 1,
        ]);
    }
    // the pages an old group name now means: a 🎨 message sent before the new
    // layout, and the buttons other menus open a group with, still land right
    function bt_map_alias($group)
    {
        return [
            'buyflow' => 'x:buy', 'cvol' => 'x:buy:cvol', 'cvolpieces' => 'x:buy:cvolp',
            'myservices' => 'x:svc', 'msmore' => 'x:svc', 'msmore:ms_autorenew' => 'x:svc:auto', 'msmore:ms_winback' => 'x:auto:back',
            'msmore:ms_extra' => 'x:svc:extra', 'msmore:ms_extendmsg' => 'x:svc:renew', 'msmore:ms_linkres' => 'x:svc:link',
            'msmore:ms_transfer' => 'x:svc:move', 'msmore:ms_location' => 'x:svc:move', 'msmore:ms_note' => 'x:svc:screen',
            'msmore:ms_remove' => 'x:svc:remove', 'msmore:ms_onoff' => 'x:svc:screen', 'msmore:ms_disruption' => 'x:svc:remove', 'msmore:ms_search' => 'x:svc:list',
            'topup' => 'x:topup', 'topupdisc' => 'x:topup:disc', 'account' => 'x:account', 'help' => 'x:help', 'verify' => 'x:start:verify',
            'wheel' => 'x:wheel', 'referral' => 'x:ref', 'subapps' => 'x:app', 'misc' => 'x:support', 'usermgmt' => 'x:auto',
            'payg' => 'x:payg', 'paygbuy' => 'x:payg:buy', 'paygfail' => 'x:payg:buy:err', 'paygsvc' => 'x:payg:svc', 'paygrate' => 'x:payg:rate',
            'paygdel' => 'x:payg:del', 'paygconv' => 'x:payg:conv', 'paygnotify' => 'x:payg:notify',
        ][$group] ?? (strpos((string) $group, 'x:') === 0 ? $group : null);
    }
    // "x:<section>[:<page>[:err]]" => [section, page, err?], or null when there is no such page
    function bt_map_parse($group)
    {
        $p = explode(':', (string) $group);
        $s = bt_map()[$p[1] ?? ''] ?? null;
        if ($p[0] !== 'x' || $s === null) {
            return null;
        }
        $page = $p[2] ?? '';
        $err = ($p[3] ?? '') === 'err' || $page === 'err';
        $page = $page === 'err' ? '' : $page;
        return $page !== '' && !isset($s['pages'][$page]) ? [$p[1], '', false] : [$p[1], $page, $err];
    }
    // what a page lists itself (its ⚠️ and sub-pages not counted)
    function bt_map_items($section, $page = '', $err = false)
    {
        $s = bt_map()[$section] ?? [];
        $node = $page === '' ? $s : ($s['pages'][$page] ?? []);
        return $node[$err ? 'err' : 'items'] ?? [];
    }
    // every key in a section or page, all the way down
    function bt_map_keys($group)
    {
        [$s, $page, $err] = bt_map_parse($group) ?? ['', '', false];
        $all = bt_map_items($s, $page, $err);
        if (!$err) {
            $all = array_merge($all, bt_map_items($s, $page, true));
            foreach ($page === '' ? array_keys(bt_map()[$s]['pages'] ?? []) : [] as $p) {
                $all = array_merge($all, bt_map_items($s, $p), bt_map_items($s, $p, true));
            }
        }
        return $all;
    }
    // the page a key is on, '' for none
    function bt_map_page($key)
    {
        static $at = null;
        if ($at === null) {
            $at = [];
            foreach (bt_map() as $s => $sec) {
                foreach (['' => $sec] + $sec['pages'] as $p => $node) {
                    $g = "x:{$s}" . ($p !== '' ? ":{$p}" : '');
                    foreach ($node['items'] as $k) {
                        $at[$k] = $at[$k] ?? $g;
                    }
                    foreach ($node['err'] ?? [] as $k) {
                        $at[$k] = $at[$k] ?? $g . ':err';
                    }
                }
            }
        }
        return $at[$key] ?? '';
    }
    // "🛒 خرید اشتراک ← 3️⃣ فاکتور و پرداخت"
    function bt_map_path($group)
    {
        $at = bt_map_parse($group);
        if ($at === null) {
            return '';
        }
        $s = bt_map()[$at[0]];
        return $s['label'] . ($at[1] !== '' ? ' ← ' . $s['pages'][$at[1]]['label'] : '') . ($at[2] ? ' ← ' . bt_map_err_label() : '');
    }
    function bt_map_err_label()
    {
        return '⚠️ خطاها و پاپ‌آپ‌ها';
    }
    // '@name' => [label, callback, changed?] for the screens with an editor of
    // their own; null for a name that is not one
    function bt_map_link($name, $lang)
    {
        global $textbotlang;
        $t = $textbotlang;
        $be = json_decode((string) (select("setting", "*", null, null, "select")['button_edit'] ?? ''), true);
        $be = is_array($be) ? ($be[$lang] ?? []) : [];
        $kind = strpos($name, ':') !== false ? explode(':', $name)[1] : '';
        switch (explode(':', $name)[0]) {
            case '@mainmenu':
                $n = bt_reset_counts($lang, $textbotlang);
                return ['🔘 دکمه‌های منوی اصلی (نام، رنگ، استیکر، چیدمان)', "bt_btnsettings|{$lang}", $n['mm_sticker'] + $n['mm_color'] + $n['mm_emoji'] + $n['mm_visibility'] > 0];
            case '@look':
                if ($kind === 'langpick') {
                    return ['🔘 ظاهر دکمه‌های انتخاب زبان', 'btnstyle_kindhub:langpick:fa', !empty(help_layout_get()['fa']['langpick'])];
                }
                $l = $t['Admin']['LangScope'];
                return [['panel' => $l['panelStyleBtn'], 'category' => $l['categoryStyleBtn'], 'product' => $l['productStyleBtn'], 'gateway' => $l['gatewaysBtn']][$kind], "btnstyle_kindhub:{$kind}:{$lang}", !empty(help_layout_get()[$lang][$kind])];
            case '@cfg':
                return ['📌 نحوه‌ی نمایش کانفیگ (هر پنل)', "cfgdeliv|list|{$lang}|{$kind}", config_delivery_touched(['b' => 'purchase', 'c' => 'cvol', 's' => 'svc', 'u' => 'usertest', 'h' => 'payg', 'r' => 'affrw'][$kind], $lang)];
            case '@cfgcols':
                return ['🗂 ترتیب و رنگ دکمه‌های دریافت کانفیگ', "btact|cfgcolbuy|{$lang}|users.status.getConfigHintBuy", !empty($be['configDisplayBuy'])];
            case '@statusbtn':
                return ['🔘 دکمه‌های صفحه‌ی سرویس (تمدید، روشن/خاموش، ...)', "statusbtn|list|{$lang}", !empty($be[statusbtn_bucket('mine')])];
            case '@gateways':
                $n = bt_reset_counts($lang, $textbotlang);
                return [$t['Admin']['TopupPkg']['gwListBtn'], "topupgwlist:{$lang}", $n['topup_text'] + $n['topup_look'] > 0];
            case '@gwgroups':
                // the customer meets the category buttons only while the switch
                // for them (💎 مالی ← 💳 درگاه‌های پرداخت) is on
                return topup_group_methods_on($lang) ? ['🗂 متن و دکمه‌های دسته‌بندی درگاه‌ها', "gwgrp:{$lang}", topup_group_caption_has_override($lang)] : null;
            case '@page':
                $to = 'x:' . substr($name, 6);
                return [bt_map()[explode(':', $to)[1]]['label'] . ' ← ' . bt_map()[explode(':', $to)[1]]['pages'][explode(':', $to)[2]]['label'], "bt_group|{$lang}|{$to}", false];
            case '@replybtn':
                return ['↩️ دکمه‌ی پاسخ', "gbs|hub|{$lang}|ma", !empty($be['users.support.messageFromAdminAlt'])];
            case '@helpcats':
                return ['🎨 ظاهر دکمه‌های دسته‌بندی', "help_disp_cat:{$lang}:bt", !empty(help_layout_get()[$lang]['categories'])];
            case '@helptuts':
                return ['🎨 ظاهر دکمه‌های آموزش‌ها', "help_disp_tut:{$lang}:bt", !empty(help_layout_get()[$lang]['tutorials'])];
            case '@salook':
                return ['🖼 طرح و رنگ صفحه‌ی باز کردن برنامه', "salook|{$lang}", subapp_look($lang) !== 'glass' || subapp_theme($lang) !== 'auto'];
            case '@salay':
                return [$t['bottext']['saLayRow'], "salay|{$lang}", subapp_layout_changed($lang)];
            case '@salinks':
                return [$t['bottext']['saLinksRow'], "salinks|{$lang}", (bool) subapp_links($lang)];
            case '@notices':
                return ['🔋 هشدار و اتمام حجم و زمان سرویس', "volpct|hub|{$lang}", notice_section_customized($lang)];
        }
        return null;
    }
}

if (!function_exists('bt_menu_payload')) {
    // an item's row: [its label with what is changed on it, 'success' once
    // anything is - Telegram's green - or '']
    function bt_item_decorator($lang)
    {
        $bt_can_react_keys = bt_react_keys();
        $bt_list_setting = select("setting", "*", null, null, "select");
        $bt_list_edit = json_decode((string) ($bt_list_setting['text_edit'] ?? ''), true);
        $bt_list_layout = json_decode((string) ($bt_list_setting['keyboardmain'] ?? ''), true);
        $bt_list_st = (is_array($bt_list_layout) && isset($bt_list_layout['text_stickers']) && is_array($bt_list_layout['text_stickers'])) ? $bt_list_layout['text_stickers'] : [];
        $bt_list_re = (is_array($bt_list_layout) && isset($bt_list_layout['text_reactions']) && is_array($bt_list_layout['text_reactions'])) ? $bt_list_layout['text_reactions'] : [];
        // returns [decorated label, telegram button "style" ('success' = real green
        // button, Bot API 9.4+; '' = no style key at all, Telegram's own default]
        $bt_list_be = json_decode((string) ($bt_list_setting['button_edit'] ?? ''), true);
        // A few items were later given stores of their own beyond text/sticker/reaction.
        // Per-button label and colour overrides live in setting.button_edit under the
        // item's own dotted key, which the generic test below already covers; anything
        // that does NOT follow that shape needs an entry here, or the item can be fully
        // configured and still render as untouched - the exact complaint this fixes.
        $bt_extra_stores = [
            // 🔑 تنظیم اکانت تست also owns the config-column display settings -
            // this language's own, the column order included (config_col_name_first)
            'users.usertest.selectUsernamePrompt' => function ($lang, $be, $setting) {
                return !empty($be[$lang]['configDisplay']);
            },
            // the normal purchase's confirm/cancel row ('cf'); the bulk caption's
            // own pair ('cb') sits under its own key, which the test above covers
            'textbot.preInvoice' => function ($lang, $be, $setting) {
                return !empty($be[$lang]['users.sell.confirmButtons']);
            },
            // the buy-only config-column display settings (separate from usertest's above)
            // same reason as the usertest row above
            'users.status.getConfigHintBuy' => function ($lang, $be, $setting) {
                return !empty($be[$lang]['configDisplayBuy']);
            },
            // 📯 also owns its channel buttons (a store of their own) and the
            // "you left the channel" message opened from inside it
            'textbot.channel' => function ($lang, $be, $setting) {
                $te = json_decode((string) ($setting['text_edit'] ?? ''), true);
                return channel_buttons_any_customized($lang) || !empty($be[$lang]['users.channel.left_channel'])
                    || (is_array($te) && bottext_dotted_isset($te[$lang] ?? null, 'users.channel.left_channel'));
            },
        ];
        return function ($key, $label) use ($lang, $bt_list_edit, $bt_list_st, $bt_list_re, $bt_can_react_keys, $bt_list_be, $bt_list_setting, $bt_extra_stores) {
            // a real dotted lookup, not [$parts[0]][$parts[1]]: three-part keys such as
            // users.sell.serviceSelect and users.sell.selectCategory share their first
            // two segments, so the old test turned every sibling green the moment one
            // of them was edited - and missed nothing only because it over-matched
            $custom = is_array($bt_list_edit) && bottext_dotted_isset($bt_list_edit[$lang] ?? null, $key);
            // a message that merely ships with its factory sticker is not customized
            // - and neither is one whose sticker is the shared pre-per-language one,
            // which is why this asks for THIS language's own value and nothing else
            $sticker = bt_media_lookup_own($bt_list_st, $key, $lang);
            if ($sticker !== '' && function_exists('bt_default_sticker') && $sticker === bt_default_sticker($key)) {
                $sticker = '';
            }
            // nor is one stored on a message that never sends it (bt_nosticker_keys())
            if ($sticker !== '' && function_exists('bt_nosticker_keys') && in_array($key, bt_nosticker_keys(), true)) {
                $sticker = '';
            }
            $react = in_array($key, $bt_can_react_keys, true) ? bt_media_lookup_own($bt_list_re, $key, $lang) : '';
            // (.svcbtn: the service buttons under a message that delivers a config)
            $buttons = is_array($bt_list_be) && (!empty($bt_list_be[$lang][$key]) || !empty($bt_list_be[$lang][$key . '.svcbtn']));
            if (!$buttons && isset($bt_extra_stores[$key])) {
                $buttons = (bool) $bt_extra_stores[$key]($lang, is_array($bt_list_be) ? $bt_list_be : [], $bt_list_setting);
            }
            $suffix = '';
            if ($custom) {
                $suffix .= ' ✏️';
            }
            if ($react !== '') {
                $suffix .= ' ❤️';
            }
            if ($sticker !== '') {
                $suffix .= ' 🖼';
            }
            if ($buttons) {
                $suffix .= ' 🔘';
            }
            $style = ($custom || $buttons || $sticker !== '' || $react !== '') ? 'success' : '';
            return [$label . $suffix, $style];
        };
    }
    function bt_item_lang($key, $lang)
    {
        // the language page is one for everyone: its Persian copy is the one read
        return $key === 'bottext.langPickerCaption' ? 'fa' : $lang;
    }
    function bt_items_by_key()
    {
        global $textbotlang;
        return array_column(array_filter($textbotlang['bottext']['items'], fn($i) => !empty($i['key'])), null, 'key');
    }
    // a key's words in this tab, edits included
    function bt_item_text($key, $lang)
    {
        $v = lang_tab_texts(bt_item_lang($key, $lang));
        foreach (explode('.', $key) as $p) {
            $v = is_array($v) ? ($v[$p] ?? null) : null;
        }
        return is_string($v) ? $v : '';
    }
    // one entry of the map as its button, or null when there is nothing to open
    function bt_entry_button($entry, $lang, callable $decorate, array $items)
    {
        if ($entry[0] === '@') {
            $l = bt_map_link($entry, $lang);
            return $l === null ? null : ['text' => $l[0], 'callback_data' => $l[1], 'style' => $l[2] ? 'success' : 'primary'];
        }
        if (!isset($items[$entry]) || bt_text_off($entry, $lang)) {
            return null;
        }
        $at = bt_item_lang($entry, $lang);
        // a button shows itself, as this tab has it now
        $live = in_array($entry, bt_btnitem_keys(), true) ? genbtn_row_label($entry, $lang) : null;
        if ($live === null && !empty($items[$entry]['live']) && trim(bt_item_text($entry, $lang)) !== '') {
            $live = ['🔘 ' . bt_item_text($entry, $lang), ''];
        }
        [$label, $style] = $decorate($entry, $live !== null ? $live[0] : $items[$entry]['label']);
        $btn = ['text' => $label, 'callback_data' => "bt_edit|{$at}|{$entry}", 'style' => $style !== '' ? $style : 'primary'];
        if ($live !== null && $live[1] !== '') {
            $btn['icon_custom_emoji_id'] = $live[1];
        }
        return $btn;
    }
    // is anything under $group changed? $own: only what its 🔁 puts back - a
    // screen with an editor of its own has its own reset
    function bt_menu_touched($group, $lang, callable $decorate, array $items, $own = false)
    {
        foreach (bt_map_keys($group) as $entry) {
            if ($own && $entry[0] === '@' && strpos($entry, '@sa') !== 0) {
                continue;
            }
            if (strpos($entry, '@page:') !== 0 && (bt_entry_button($entry, $lang, $decorate, $items)['style'] ?? '') === 'success') {
                return true;
            }
        }
        return false;
    }
    // the first words of a text, plain
    function bt_menu_snippet($html, $max = 45)
    {
        $t = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        return mb_strlen($t) > $max ? mb_substr($t, 0, $max) . '…' : $t;
    }
    // opened from a feature's own settings: 🔙 goes back there, and there is no
    // way out into 🎨's front page it was never in
    function bt_menu_outside($lang, $group)
    {
        global $from_id;
        $p = explode(':', $group);
        while (count($p) > 1) {
            $o = bt_origin_get($from_id, "bt_group|{$lang}|" . implode(':', $p));
            if ($o !== null && !preg_match('/^(bt_group|bt_edit|bt_lang|btact|gbs)[|:]/', $o)) {
                return true;
            }
            array_pop($p);
        }
        return false;
    }
    function bt_menu_payload($lang, $group = null)
    {
        global $textbotlang, $from_id;
        $t = $textbotlang['bottext']['menu'];
        $langName = $textbotlang['bottext']['langs'][$lang] ?? $lang;
        $close = [['text' => $textbotlang['bottext']['btn_close'], 'callback_data' => 'bt_close', 'style' => 'danger']];
        $home = [['text' => $t['homeBtn'], 'callback_data' => "btact|back|{$lang}", 'style' => 'primary']];
        $group = $group === null ? null : bt_map_alias((string) $group) ?? (string) $group;
        if ($group !== null && preg_match('/^(find|changed)(?::(\d+))?$/', $group, $m)) {
            return bt_menu_list_payload($m[1], $lang, max(1, (int) ($m[2] ?? 1)));
        }
        $decorate = bt_item_decorator($lang);
        $items = bt_items_by_key();
        $at = $group !== null ? bt_map_parse($group) : null;
        if ($at === null) {
            // the front page: a button per place in the bot, two in a row
            $rows = [panel_lang_tabs($lang, 'bt_lang:%s')];
            $rows[] = [['text' => $t['findBtn'], 'callback_data' => "bt_find|{$lang}", 'style' => 'primary']];
            $tiles = [];
            foreach (bt_map() as $s => $sec) {
                $tiles[] = ['text' => $sec['label'], 'callback_data' => "bt_group|{$lang}|x:{$s}", 'style' => bt_menu_touched("x:{$s}", $lang, $decorate, $items) ? 'success' : 'primary'];
            }
            $last = array_pop($tiles);
            $rows = array_merge($rows, array_chunk($tiles, 2), [[$last]]);
            $rows[] = [['text' => $t['changedBtn'], 'callback_data' => "bt_group|{$lang}|changed:1", 'style' => 'primary']];
            $rows[] = [['text' => $textbotlang['bottext']['resetAllLabel'], 'callback_data' => "bt_resetall|{$lang}", 'style' => 'danger']];
            $rows[] = $close;
            return [strtr($t['home'], ['{lang}' => $langName]), json_encode(['inline_keyboard' => $rows])];
        }
        [$s, $page, $err] = $at;
        $sec = bt_map()[$s];
        $self = "x:{$s}" . ($page !== '' ? ":{$page}" : '') . ($err ? ':err' : '');
        $rows = [];
        $see = [];
        $off = [];
        foreach (bt_map_items($s, $page, $err) as $entry) {
            $btn = bt_entry_button($entry, $lang, $decorate, $items);
            if ($btn === null) {
                $off = array_merge($off, bt_gateways_off($lang, bt_text_gateways($entry)));
                continue;
            }
            $rows[] = [$btn];
            // what the customer reads right now, so a name is never a guess
            if ($entry[0] !== '@' && !in_array($entry, bt_btnitem_keys(), true) && empty($items[$entry]['live'])
                && ($w = bt_menu_snippet(bt_item_text($entry, $lang))) !== '') {
                $see[] = '<b>' . htmlspecialchars($items[$entry]['label'], ENT_NOQUOTES) . "</b>\n" . htmlspecialchars($w, ENT_NOQUOTES);
            }
        }
        if (!$err) {
            foreach ($page === '' ? $sec['pages'] : [] as $p => $node) {
                $rows[] = [['text' => $node['label'], 'callback_data' => "bt_group|{$lang}|x:{$s}:{$p}", 'style' => bt_menu_touched("x:{$s}:{$p}", $lang, $decorate, $items) ? 'success' : 'primary']];
            }
            if (bt_map_items($s, $page, true)) {
                $rows[] = [['text' => bt_map_err_label(), 'callback_data' => "bt_group|{$lang}|{$self}:err", 'style' => bt_menu_touched("{$self}:err", $lang, $decorate, $items) ? 'success' : 'primary']];
            }
        }
        $empty = !$rows;
        // only where there is something to put back, and it asks first
        if (bt_menu_touched($self, $lang, $decorate, $items, true)) {
            $rows[] = [['text' => $t['resetBtn'], 'callback_data' => "bt_rstask|{$lang}|{$self}", 'style' => 'danger']];
        }
        $up = $err ? "bt_group|{$lang}|" . substr($self, 0, -4) : ($page !== '' ? "bt_group|{$lang}|x:{$s}" : "btact|back|{$lang}");
        $back = bt_origin_get($from_id, "bt_group|{$lang}|{$self}") ?? $up;
        $rows[] = [['text' => $t['backBtn'], 'callback_data' => $back, 'style' => 'danger']];
        if ($back !== "btact|back|{$lang}" && !bt_menu_outside($lang, $self)) {
            $rows[] = $home;
        }
        $rows[] = $close;
        $text = '<b>' . bt_map_path($self) . "</b>\n{$langName}\n\n" . ($page === '' && !$err ? $sec['about'] : $t[$empty && $off ? 'gwPageEmpty' : ($err ? 'errAbout' : 'pageAbout')]);
        if ($see) {
            $text .= "\n\n" . $t['nowLabel'] . "\n<blockquote expandable>" . implode("\n", $see) . '</blockquote>';
        }
        if ($off) {
            $text .= "\n\n" . bt_gateways_note($lang, $off);
        }
        return [$text . ($empty ? '' : "\n\n" . $t['legend']), json_encode(['inline_keyboard' => $rows])];
    }
    // everything a search can land on: [callback, name, where, words], the map
    // first, then buttons whose editor is not a row of their own
    function bt_menu_index($lang)
    {
        global $textbotlang;
        $all = [];
        foreach (bt_items_by_key() as $key => $it) {
            $page = bt_map_page($key);
            if (bt_text_off($key, $lang)) {
                // found, but locked: the tap says to turn its gateway on first
                if (bt_gateways_off($lang, bt_text_gateways($key))) {
                    $all[] = ["bt_edit|{$lang}|{$key}", '🔒 ' . $it['label'], bt_map_path($page !== '' ? $page : 'x:topup'), bt_item_text($key, $lang)];
                }
                continue;
            }
            if ($page !== '') {
                $live = in_array($key, bt_btnitem_keys(), true) ? genbtn_row_label($key, $lang) : null;
                $all[] = ['bt_edit|' . bt_item_lang($key, $lang) . "|{$key}", $live !== null ? '🔘 ' . $live[0] : $it['label'], bt_map_path($page), $live !== null ? $live[0] : bt_item_text($key, $lang)];
            } elseif (mb_strpos((string) $it['label'], 'دکمه:') !== 0) {
                $all[] = ["bt_edit|{$lang}|{$key}", $it['label'], bt_map_path('x:topup'), bt_item_text($key, $lang)];
            }
        }
        $menu = bt_map_path('x:start') . ' ← دکمه‌های منوی اصلی';
        $names = menu_button_labels(lang_tab_texts($lang));
        foreach ((array) (mainmenu_layout_get($lang)['keyboard'] ?? []) as $row) {
            foreach ((array) $row as $b) {
                $name = is_array($b) ? (trim((string) ($b['custom_text'] ?? '')) ?: (string) ($names[$b['text'] ?? ''] ?? '')) : '';
                if ($name !== '') {
                    $all[] = ["btnset_open:rename:{$lang}", '⌨️ ' . $name, $menu, $name];
                }
            }
        }
        foreach (genbtn_alias_map() as $alias => $key) {
            if (in_array($key, bt_btnitem_keys(), true)) {
                continue;
            }
            foreach (genbtn_defs($alias, lang_tab_texts($lang)) as $i => $d) {
                $name = (string) (genbtn_render($d, genbtn_override($lang, $key, $i), 'none')['text'] ?? '');
                $all[] = ["gbs|hub|{$lang}|{$alias}", '🔘 ' . $name, genbtn_group_title($alias, $textbotlang), $name];
            }
        }
        foreach (array_keys(statusbtn_defs(lang_tab_texts($lang))) as $k) {
            $name = (string) (statusbtn_render($lang, $k, lang_tab_texts($lang))['text'] ?? '');
            $all[] = ["statusbtn|list|{$lang}", '🔘 ' . $name, bt_map_path('x:svc:screen'), $name];
        }
        foreach (array_keys(gateway_registry($textbotlang)) as $k) {
            if (gateway_applicable_for_lang($k, $lang)) {
                $name = gateway_tab_name($lang, $k);
                $all[] = ["topupgw:{$lang}:{$k}", (gateway_live($k, $lang) ? '💳 ' : '🔒 ') . $name, bt_map_path('x:topup'), $name];
            }
        }
        foreach (volumepct_tiers_map() as $i => $tier) {
            if (is_array($tier)) {
                $w = trim((string) ($tier['text'][$lang] ?? '')) ?: volumepct_tier_default_text(lang_tab_texts($lang), volumepct_tier_kind($tier));
                $all[] = ["volpct|hub|{$lang}", '🔋 ' . bt_menu_snippet($w, 30), bt_map_path('x:auto'), $w];
            }
        }
        return $all;
    }
    // letters and digits only, one spelling for each: what someone copies out
    // of the bot, or types from memory, against what the file says
    function bt_menu_norm($s)
    {
        $s = html_entity_decode(strip_tags((string) $s), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $s = preg_replace('/%\d*\$?[sd]|\{\w+\}/u', ' ', $s);
        $s = strtr($s, ['ي' => 'ی', 'ك' => 'ک', 'ة' => 'ه', 'ۀ' => 'ه', 'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ؤ' => 'و', "\u{200C}" => ' ',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9']);
        $s = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $s);
        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($s)));
    }
    // the best matches first: the words as they stand, then most of the words -
    // a message copied out of the chat has a name and a price where ours has
    // {name} and {price}
    function bt_menu_find($query, $lang)
    {
        $q = bt_menu_norm($query);
        if ($q === '') {
            return [];
        }
        $qw = array_unique(array_filter(explode(' ', $q), fn($w) => mb_strlen($w) > 1));
        $hits = [];
        foreach (bt_menu_index($lang) as $n => $e) {
            $words = bt_menu_norm($e[3]);
            $name = bt_menu_norm($e[1]);
            $score = 0;
            if ($words === $q) {
                $score = 100;
            } elseif (strpos(" {$words} ", " {$q} ") !== false) {
                $score = 90;
            } elseif (mb_strlen($q) > 2 && strpos($words, $q) !== false) {
                $score = 80;
            } elseif (mb_strlen($q) > 2 && strpos($name, $q) !== false) {
                $score = 70;
            } elseif (count($qw) > 1) {
                $tw = array_unique(array_filter(explode(' ', $words), fn($w) => mb_strlen($w) > 1));
                $same = count(array_intersect($qw, $tw));
                $part = $same / count($qw);
                $whole = count($tw) > 2 ? $same / count($tw) : 0;
                $score = $same > 1 && max($part, $whole) >= 0.6 ? (int) (60 * max($part, $whole)) : 0;
            }
            if ($score > 0) {
                $hits[] = [$score, $n, $e + [4 => $score]];
            }
        }
        usort($hits, fn($a, $b) => [$b[0], $a[1]] <=> [$a[0], $b[1]]);
        $out = [];
        foreach ($hits as [, , $e]) {
            $out[$e[0] . '|' . $e[1]] = $e;
        }
        return array_slice(array_values($out), 0, 60);
    }
    // everything the admin has changed in this tab, in the menu's own order
    function bt_menu_changed($lang)
    {
        $decorate = bt_item_decorator($lang);
        $items = bt_items_by_key();
        $out = [];
        foreach (array_keys(bt_map()) as $s) {
            foreach (bt_map_keys("x:{$s}") as $entry) {
                $btn = strpos($entry, '@page:') === 0 ? null : bt_entry_button($entry, $lang, $decorate, $items);
                if (($btn['style'] ?? '') === 'success') {
                    $out[] = [$btn['callback_data'], $btn['text'], bt_map_path(bt_map_page($entry)), ''];
                }
            }
        }
        foreach ($items as $key => $it) {
            if (bt_map_page($key) === '' && mb_strpos((string) $it['label'], 'دکمه:') !== 0 && !bt_text_off($key, $lang) && $decorate($key, '')[1] !== '') {
                $out[] = ["bt_edit|{$lang}|{$key}", $decorate($key, $it['label'])[0], bt_map_path('x:topup'), ''];
            }
        }
        return $out;
    }
    function bt_menu_query($adminId, $lang, $set = null)
    {
        $f = __DIR__ . '/storage/bt_find_' . preg_replace('/\D/', '', (string) $adminId) . '.json';
        $m = json_decode((string) @file_get_contents($f), true);
        $m = is_array($m) ? $m : [];
        if ($set !== null) {
            $m[$lang] = mb_substr((string) $set, 0, 1000);
            if (!is_dir(dirname($f))) {
                @mkdir(dirname($f), 0775, true);
            }
            @file_put_contents($f, json_encode($m, JSON_UNESCAPED_UNICODE), LOCK_EX);
        }
        return (string) ($m[$lang] ?? '');
    }
    // 🔎's results and ✏️'s list: ten to a page, where each one lives above them
    function bt_menu_list_payload($kind, $lang, $page)
    {
        global $textbotlang, $from_id;
        $t = $textbotlang['bottext']['menu'];
        $q = $kind === 'find' ? bt_menu_query($from_id, $lang) : '';
        $list = $kind === 'find' ? bt_menu_find($q, $lang) : bt_menu_changed($lang);
        $pages = max(1, (int) ceil(count($list) / 10));
        $page = min($page, $pages);
        $rows = [];
        $lines = [];
        foreach (array_slice($list, ($page - 1) * 10, 10) as $e) {
            $rows[] = [['text' => $e[1], 'callback_data' => $e[0], 'style' => $kind === 'find' ? 'primary' : 'success']];
            $lines[] = '<b>' . htmlspecialchars($e[1], ENT_NOQUOTES) . "</b>\n📍 " . htmlspecialchars($e[2], ENT_NOQUOTES);
        }
        if ($pages > 1) {
            $nav = [];
            if ($page > 1) {
                $nav[] = ['text' => $t['prevBtn'], 'callback_data' => "bt_group|{$lang}|{$kind}:" . ($page - 1), 'style' => 'primary'];
            }
            if ($page < $pages) {
                $nav[] = ['text' => $t['nextBtn'], 'callback_data' => "bt_group|{$lang}|{$kind}:" . ($page + 1), 'style' => 'primary'];
            }
            $rows[] = $nav;
        }
        if ($kind === 'find') {
            $rows[] = [['text' => $t['findAgainBtn'], 'callback_data' => "bt_find|{$lang}", 'style' => 'primary']];
        }
        $rows[] = [['text' => $t['backBtn'], 'callback_data' => "btact|back|{$lang}", 'style' => 'danger']];
        $rows[] = [['text' => $textbotlang['bottext']['btn_close'], 'callback_data' => 'bt_close', 'style' => 'danger']];
        $text = strtr($t[$kind . ($list ? 'Title' : 'None')], [
            '{lang}' => $textbotlang['bottext']['langs'][$lang] ?? $lang,
            '{n}' => count($list),
            '{q}' => htmlspecialchars(bt_menu_snippet($q, 80), ENT_NOQUOTES),
            '{page}' => $pages > 1 ? strtr($t['pageOf'], ['{p}' => $page, '{all}' => $pages]) : '',
        ]);
        return [$text . ($lines ? "\n\n<blockquote>" . implode("\n", $lines) . '</blockquote>' : ''), json_encode(['inline_keyboard' => $rows])];
    }
    // 🔁 on a page: what goes, by name, before it goes
    function bt_menu_reset_ask($lang, $group)
    {
        global $textbotlang;
        $t = $textbotlang['bottext']['menu'];
        $decorate = bt_item_decorator($lang);
        $items = bt_items_by_key();
        $names = [];
        foreach (bt_map_keys($group) as $entry) {
            $btn = $entry[0] === '@' && strpos($entry, '@sa') !== 0 ? null : bt_entry_button($entry, $lang, $decorate, $items);
            if (($btn['style'] ?? '') === 'success') {
                $names[] = htmlspecialchars($btn['text'], ENT_NOQUOTES);
            }
        }
        $more = count($names) - 25;
        $list = implode("\n", array_slice($names, 0, 25)) . ($more > 0 ? "\n…" . strtr($t['more'], ['{n}' => $more]) : '');
        return [strtr($t['resetAsk'], ['{path}' => bt_map_path($group), '{lang}' => $textbotlang['bottext']['langs'][$lang] ?? $lang, '{n}' => count($names), '{list}' => $list]), json_encode(['inline_keyboard' => [
            [['text' => $t['resetYes'], 'callback_data' => "bt_group_resetall|{$lang}|{$group}", 'style' => 'danger']],
            [['text' => $t['resetNo'], 'callback_data' => "bt_group|{$lang}|{$group}", 'style' => 'primary']],
        ]])];
    }
    function bt_menu_reset($lang, $group)
    {
        // what an off gateway has was not on the list that was agreed to: it stays
        $keys = array_values(array_filter(bt_map_keys($group), fn($e) => $e[0] !== '@' && !bt_text_off($e, $lang)));
        bottext_reset_keys(array_values(array_filter($keys, fn($k) => bt_item_lang($k, $lang) === $lang)), $lang);
        if ($shared = array_values(array_filter($keys, fn($k) => bt_item_lang($k, $lang) !== $lang))) {
            bottext_reset_keys($shared, 'fa');
        }
        // 📲 also holds the look of its page
        if (in_array('@salook', bt_map_keys($group), true)) {
            feature_setting_set('subapp_look', $lang, 'glass');
            feature_setting_set('subapp_theme', $lang, 'auto');
            subapp_layout_set($lang, subapp_layout_defaults());
            feature_setting_set('subapp_links', $lang, '');
        }
        lang_tab_texts($lang, true);
    }
    // 🔎 : the ask, and the answer to it (admin.php)
    function bt_find_dispatch()
    {
        global $from_id, $datain, $message_id, $text, $user, $update, $textbotlang;
        $t = $textbotlang['bottext']['menu'];
        if (preg_match('/^bt_find\|([a-z]{2})$/', (string) $datain, $m) && in_array($m[1], panel_langs(), true)) {
            step("btfind:{$m[1]}:{$message_id}", $from_id);
            Editmessagetext($from_id, $message_id, strtr($t['findAsk'], ['{lang}' => $textbotlang['bottext']['langs'][$m[1]] ?? $m[1]]), json_encode(['inline_keyboard' => [
                [['text' => $t['cancelBtn'], 'callback_data' => "btact|back|{$m[1]}", 'style' => 'danger']],
            ]]), 'HTML');
            return true;
        }
        if ((string) $datain !== '' || !preg_match('/^btfind:([a-z]{2}):(\d+)$/', (string) ($user['step'] ?? ''), $m)) {
            return false;
        }
        $said = trim((string) ($update['message']['text'] ?? $update['message']['caption'] ?? ''));
        // a command, or a button of the panel's own bottom keyboard: not a search
        if ($said === '' || $said[0] === '/' || in_array($said, [$textbotlang['Admin']['backAdminBtn'], $textbotlang['Admin']['backMenuBtn']], true)) {
            step('home', $from_id);
            return false;
        }
        [, $lang, $ask] = $m;
        step('home', $from_id);
        bt_menu_query($from_id, $lang, $said);
        $hits = bt_menu_find($said, $lang);
        $results = "bt_group|{$lang}|find:1";
        $one = isset($hits[0]) && strpos($hits[0][0], 'bt_edit|') === 0 && (count($hits) === 1 || ($hits[0][4] === 100 && $hits[1][4] < 100));
        // the ask sits above the admin's message by now: the answer goes under it
        deletemessage($from_id, (int) $ask);
        if ($one) {
            [, $at, $key] = explode('|', $hits[0][0], 3);
            // told before the screen is built: its 🔙 is asked for by then
            bt_origin_note($from_id, 0, $hits[0][0], $results);
            [$x, $k] = bottext_item_menu_payload($key, $at, $textbotlang, $results);
        } else {
            [$x, $k] = bt_menu_list_payload('find', $lang, 1);
        }
        $sent = sendmessage($from_id, $x, $k, 'HTML');
        if (!empty($sent['result']['message_id'])) {
            bt_origin_note($from_id, (int) $sent['result']['message_id'], $one ? $hits[0][0] : $results, $one ? $results : null);
        }
        return true;
    }
}
