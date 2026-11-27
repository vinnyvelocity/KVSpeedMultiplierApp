<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Stripe Checkout + Billing Portal + webhook handling for one recurring plan.
 * Implemented with cURL and form-encoded requests; no SDK or composer required.
 */
class Stripe
{
    public static function enabled(): bool
    {
        return trim((string) config('stripe.secret', '')) !== ''
            && trim((string) config('stripe.price_id', '')) !== '';
    }

    public static function webhookConfigured(): bool
    {
        return trim((string) config('stripe.webhook_secret', '')) !== '';
    }

    /**
     * @return array{ok: bool, url?: string, error?: string}
     */
    public static function checkoutUrl(array $user): array
    {
        if (!self::enabled()) {
            return ['ok' => false, 'error' => 'Stripe is not configured yet. Add your secret key and price ID in config.php.'];
        }

        $params = [
            'mode'                    => 'subscription',
            'line_items[0][price]'    => (string) config('stripe.price_id'),
            'line_items[0][quantity]' => '1',
            'success_url'             => absolute_url('billing', ['status' => 'success']) . '&session_id={CHECKOUT_SESSION_ID}',
            'cancel_url'              => absolute_url('billing', ['status' => 'cancelled']),
            'client_reference_id'     => (string) $user['id'],
            'metadata[user_id]'       => (string) $user['id'],
            'subscription_data[metadata][user_id]' => (string) $user['id'],
            'allow_promotion_codes'   => 'true',
        ];

        if (!empty($user['stripe_customer_id'])) {
            $params['customer'] = (string) $user['stripe_customer_id'];
        } else {
            $params['customer_email'] = (string) $user['email'];
        }

        $response = self::request('POST', 'checkout/sessions', $params);
        if (!$response['ok']) {
            return ['ok' => false, 'error' => $response['error']];
        }

        $url = $response['data']['url'] ?? '';
        if (!is_string($url) || $url === '') {
            return ['ok' => false, 'error' => 'Stripe did not return a checkout URL.'];
        }
        return ['ok' => true, 'url' => $url];
    }

    /**
     * @return array{ok: bool, url?: string, error?: string}
     */
    public static function portalUrl(array $user): array
    {
        if (trim((string) config('stripe.secret', '')) === '') {
            return ['ok' => false, 'error' => 'Add your Stripe secret key to config.php first.'];
        }
        if (empty($user['stripe_customer_id'])) {
            return ['ok' => false, 'error' => 'No Stripe customer is linked to this account yet.'];
        }

        $response = self::request('POST', 'billing_portal/sessions', [
            'customer'   => (string) $user['stripe_customer_id'],
            'return_url' => absolute_url('billing'),
        ]);

        if (!$response['ok']) {
            return ['ok' => false, 'error' => $response['error']];
        }
        $url = $response['data']['url'] ?? '';
        if (!is_string($url) || $url === '') {
            return ['ok' => false, 'error' => 'Stripe did not return a portal URL.'];
        }
        return ['ok' => true, 'url' => $url];
    }

    public static function retrieveCheckoutSession(string $sessionId): ?array
    {
        $response = self::request('GET', 'checkout/sessions/' . rawurlencode($sessionId));
        return $response['ok'] ? $response['data'] : null;
    }

    public static function syncCheckoutSession(array $session): void
    {
        $userId = (int) ($session['client_reference_id'] ?? $session['metadata']['user_id'] ?? 0);
        if ($userId <= 0) {
            return;
        }

        $fields = [
            'membership_status' => 'active',
            'updated_at'        => date('Y-m-d H:i:s'),
        ];
        if (!empty($session['customer']) && is_string($session['customer'])) {
            $fields['stripe_customer_id'] = $session['customer'];
        }
        if (!empty($session['subscription']) && is_string($session['subscription'])) {
            $fields['stripe_subscription_id'] = $session['subscription'];
        }

        db()->update('users', $fields, 'id = ?', [$userId]);
    }

    public static function verifyWebhook(string $payload, string $signatureHeader): bool
    {
        $secret = trim((string) config('stripe.webhook_secret', ''));
        if ($secret === '' || $signatureHeader === '') {
            return false;
        }

        $timestamp = null;
        $signatures = [];
        foreach (explode(',', $signatureHeader) as $part) {
            $pair = explode('=', trim($part), 2);
            if (count($pair) !== 2) {
                continue;
            }
            if ($pair[0] === 't') {
                $timestamp = (int) $pair[1];
            } elseif ($pair[0] === 'v1') {
                $signatures[] = $pair[1];
            }
        }

        if ($timestamp === null || $signatures === [] || abs(time() - $timestamp) > 300) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp . '.' . $payload, $secret);
        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }
        return false;
    }

    public static function applyEvent(array $event): void
    {
        $type = (string) ($event['type'] ?? '');
        $object = $event['data']['object'] ?? [];
        if (!is_array($object) || $type === '') {
            return;
        }

        $customer = $object['customer'] ?? null;
        if (is_array($customer)) {
            $customer = $customer['id'] ?? null;
        }
        $customer = is_string($customer) ? $customer : null;

        $userId = (int) ($object['client_reference_id'] ?? $object['metadata']['user_id'] ?? 0);
        $user = null;

        if ($userId > 0) {
            $user = db()->one('SELECT * FROM users WHERE id = ?', [$userId]);
        }
        if (!$user && $customer) {
            $user = db()->one('SELECT * FROM users WHERE stripe_customer_id = ?', [$customer]);
        }
        if (!$user) {
            return;
        }

        $fields = ['updated_at' => date('Y-m-d H:i:s')];
        if ($customer) {
            $fields['stripe_customer_id'] = $customer;
        }

        $subscriptionId = $object['subscription'] ?? $object['id'] ?? null;
        if (is_string($subscriptionId) && str_starts_with($type, 'customer.subscription')) {
            $fields['stripe_subscription_id'] = $subscriptionId;
        }
        if (!empty($object['subscription']) && is_string($object['subscription'])) {
            // checkout.session.completed carries the new subscription ID too.
            $fields['stripe_subscription_id'] = $object['subscription'];
        }

        switch ($type) {
            case 'checkout.session.completed':
                $fields['membership_status'] = 'active';
                break;

            case 'customer.subscription.created':
            case 'customer.subscription.updated':
                $status = (string) ($object['status'] ?? 'inactive');
                $fields['membership_status'] = match ($status) {
                    'active'   => 'active',
                    'trialing' => 'trialing',
                    'past_due' => 'past_due',
                    'canceled' => 'canceled',
                    'paused'   => 'paused',
                    default    => 'inactive',
                };
                $periodEnd = (int) ($object['current_period_end'] ?? 0);
                if ($periodEnd === 0 && isset($object['items']['data'][0]['current_period_end'])) {
                    $periodEnd = (int) $object['items']['data'][0]['current_period_end'];
                }
                if ($periodEnd > 0) {
                    $fields['current_period_end'] = date('Y-m-d H:i:s', $periodEnd);
                }
                break;

            case 'customer.subscription.deleted':
                $fields['membership_status'] = 'canceled';
                break;

            case 'invoice.payment_failed':
                $fields['membership_status'] = 'past_due';
                break;

            case 'invoice.paid':
                if (($user['membership_status'] ?? '') === 'past_due') {
                    $fields['membership_status'] = 'active';
                }
                break;

            default:
                return;
        }

        db()->update('users', $fields, 'id = ?', [(int) $user['id']]);
    }

    /**
     * @return array{ok: bool, data: array, error: ?string}
     */
    private static function request(string $method, string $path, array $params = []): array
    {
        $secret = trim((string) config('stripe.secret', ''));
        if ($secret === '') {
            return ['ok' => false, 'data' => [], 'error' => 'Stripe secret key is missing.'];
        }

        $url = 'https://api.stripe.com/v1/' . ltrim($path, '/');
        $ch = curl_init($url);
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERPWD        => $secret . ':',
            CURLOPT_HTTPAUTH       => CURLAUTH_BASIC,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        ];

        if ($method === 'GET') {
            if ($params !== []) {
                $url .= '?' . http_build_query($params);
                curl_setopt($ch, CURLOPT_URL, $url);
            }
        } else {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = http_build_query($params);
        }
        curl_setopt_array($ch, $options);

        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            return ['ok' => false, 'data' => [], 'error' => $curlError ?: 'Could not reach Stripe.'];
        }

        $data = json_decode((string) $body, true);
        if ($code >= 200 && $code < 300 && is_array($data)) {
            return ['ok' => true, 'data' => $data, 'error' => null];
        }

        $message = is_array($data) ? (string) ($data['error']['message'] ?? '') : '';
        return ['ok' => false, 'data' => is_array($data) ? $data : [], 'error' => $message ?: ('Stripe returned HTTP ' . $code . '.')];
    }
}
