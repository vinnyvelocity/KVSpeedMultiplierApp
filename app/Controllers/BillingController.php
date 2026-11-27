<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Services\Stripe;

class BillingController
{
    public static function index(): void
    {
        $user = require_login();
        $status = (string) ($_GET['status'] ?? '');

        if ($status === 'success' && !empty($_GET['session_id'])) {
            $session = Stripe::retrieveCheckoutSession((string) $_GET['session_id']);
            if ($session !== null) {
                Stripe::syncCheckoutSession($session);
                Auth::refresh();
                $user = auth_user() ?? $user;
                flash('success', 'Your membership is active. Welcome aboard.');
            } else {
                flash('info', 'Payment received. Stripe will confirm the subscription in a moment.');
            }
        } elseif ($status === 'cancelled') {
            flash('info', 'Checkout was cancelled — no charge was made.');
        }

        view('billing/index', [
            'title'            => 'Membership',
            'active'           => 'billing',
            'user'             => $user,
            'stripeEnabled'    => Stripe::enabled(),
            'webhookConfigured' => Stripe::webhookConfigured(),
            'webhookUrl'       => absolute_url('stripe/webhook'),
            'gatingRequired'   => (bool) config('membership.required', false),
        ]);
    }

    public static function checkout(): void
    {
        $user = require_login();
        $result = Stripe::checkoutUrl($user);

        if (!$result['ok']) {
            flash('error', $result['error'] ?? 'Could not start checkout.');
            redirect('billing');
        }

        redirect_to((string) $result['url']);
    }

    public static function portal(): void
    {
        $user = require_login();
        $result = Stripe::portalUrl($user);

        if (!$result['ok']) {
            flash('error', $result['error'] ?? 'Could not open the billing portal.');
            redirect('billing');
        }

        redirect_to((string) $result['url']);
    }

    public static function webhook(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            echo json_encode(['ok' => false, 'error' => 'POST only']);
            exit;
        }

        $payload = (string) file_get_contents('php://input');
        $signature = (string) ($_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '');

        if (!Stripe::verifyWebhook($payload, $signature)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Invalid signature']);
            exit;
        }

        $event = json_decode($payload, true);
        if (!is_array($event)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Invalid payload']);
            exit;
        }

        try {
            Stripe::applyEvent($event);
        } catch (\Throwable $error) {
            error_log('[kvspeed] Stripe webhook failed: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false]);
            exit;
        }

        echo json_encode(['received' => true]);
        exit;
    }
}
