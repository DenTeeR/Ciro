<?php
// A stand-in for TetraPay's API v1 (tests/rig/run.sh points the bot at it):
// answers the way tetra98.com/docs describes. What a payment is worth and how
// the account is set up is written by tests/rig/tetrapay.php to
// $RIG_DIR/tetra.json. Only on the rig, like fake_tg.php.
$dir = getenv('RIG_DIR');
if (!$dir) {
    http_response_code(404);
    exit;
}
$file = $dir . '/tetra.json';
$s = json_decode((string) @file_get_contents($file), true) ?: [];
$say = function ($code, array $body) {
    http_response_code($code);
    header('Content-Type: application/json;charset=utf-8');
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
};
// FrenzyEx's create endpoint, for tests/rig/gateway_texts.php
if (parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) === '/frenzyex/api/v1/payment-requests') {
    $say(201, ['request_id' => 'fx_' . bin2hex(random_bytes(4)), 'checkout_url' => 'https://fx.rig/checkout']);
}
$err = fn($http, $code, $more = []) => $say($http, ['error' => ['code' => $code, 'message' => 'rig: ' . $code] + $more]);
if (!empty($s['down'])) {
    $err(500, 'INTERNAL');
}
if (($_SERVER['HTTP_AUTHORIZATION'] ?? '') !== 'Bearer tp_live_rig') {
    $err(401, 'UNAUTHORIZED');
}
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$view = fn($p) => array_intersect_key($p, array_flip(['token', 'status', 'order_id', 'amount', 'payable_amount', 'received_amount', 'net_amount', 'method', 'masked_card', 'partial']));
if ($path === '/payments') {
    $b = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($b)) {
        $err(400, 'BAD_JSON');
    }
    $s['asked'][] = $b;
    file_put_contents($file, json_encode($s));
    if (!is_string($b['amount'] ?? null) || !ctype_digit($b['amount']) || !preg_match('/^[A-Za-z0-9_.:-]{1,64}$/', (string) ($b['order_id'] ?? ''))) {
        $err(422, 'VALIDATION', ['fields' => ['amount', 'order_id']]);
    }
    if ((int) $b['amount'] > 9000000) {
        $err(422, 'AMOUNT_OUT_OF_RANGE', ['min' => '10000', 'max' => '9000000']);
    }
    $toBot = (bool) preg_match('#^https://t\.me/rigbot\?start=[A-Za-z0-9_-]{1,64}$#', (string) ($b['callback_url'] ?? ''));
    if ($toBot !== empty($s['site_only'])) {
        $err(422, 'INVALID_CALLBACK');
    }
    if (isset($b['webhook_url']) && !empty($s['no_webhook_key'])) {
        $err(422, 'WEBHOOK_NOT_CONFIGURED');
    }
    $token = 'tok_' . $b['order_id'];
    $s['pay'][$token] = ['token' => $token, 'status' => 'created', 'order_id' => $b['order_id'], 'amount' => $b['amount'], 'payable_amount' => (string) ((int) $b['amount'] + 2500), 'received_amount' => null, 'net_amount' => $b['amount'], 'method' => null, 'masked_card' => null];
    file_put_contents($file, json_encode($s));
    $say(201, $view($s['pay'][$token]) + ['payment_url' => 'https://tetrapay.online/pay/' . $token, 'bot_payment_url' => 'https://t.me/Tetra98_Bot?start=pay_' . $token]);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && preg_match('#^/payments/([^/]+)/verify$#', $path, $m)) {
    isset($s['pay'][$m[1]]) || $err(404, 'NOT_FOUND');
    $say(200, $view($s['pay'][$m[1]]) + ['verified_before' => false]);
}
$err(404, 'NOT_FOUND');
