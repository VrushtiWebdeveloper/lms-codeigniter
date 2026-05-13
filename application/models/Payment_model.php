<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * application/models/Payment_model.php
 *
 * FIXES IN THIS VERSION:
 *
 *  [FIX-1] stripe_payment() — Replaced old Charges/Sources API
 *           (Customer::create + Charge::create) with PaymentIntents.
 *           The checkout view sends a pm_xxx PaymentMethod ID via
 *           Stripe Elements; passing that to Customer::create as 'card'
 *           caused: "No such token: pm_xxx". PaymentIntent::create() is
 *           the correct API and is supported by bundled Stripe SDK v6.37.
 *
 *  [FIX-2] Zero-amount guard — free/fully-discounted orders skip Stripe
 *           and return TRUE so enrollment still completes.
 *
 *  [FIX-3] Model never calls redirect() — exceptions bubble to controller.
 */
class Payment_model extends CI_Model {

    function __construct()
    {
        parent::__construct();
        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate, post-check=0, pre-check=0');
        $this->output->set_header('Pragma: no-cache');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // stripe_payment()
    //
    // @param  string $payment_method_id  pm_xxx from Stripe Elements createPaymentMethod()
    // @param  int    $user_id            Buyer's user ID (from session, never URL)
    // @param  float  $amount_paid        Amount in base currency units (e.g. 25.00)
    // @param  string $stripe_secret_key  From admin payment settings
    // @return bool                       TRUE on success
    // @throws RuntimeException           On config error, card decline, or API failure
    // ─────────────────────────────────────────────────────────────────────────
    public function stripe_payment($payment_method_id = "", $user_id = "", $amount_paid = "", $stripe_secret_key = "")
    {
        // 1. Validate inputs
        if (empty($payment_method_id) || empty($stripe_secret_key)) {
            throw new RuntimeException(get_phrase('an_error_occurred_during_payment') . ' (invalid config)');
        }

        $amount_paid = (float) $amount_paid;

        // 2. Skip Stripe for free / fully-discounted orders
        if ($amount_paid <= 0) {
            return TRUE;
        }

        // 3. Fetch buyer details for receipt email
        $user_details = $this->user_model->get_all_user($user_id)->row_array();
        if (empty($user_details)) {
            throw new RuntimeException(get_phrase('an_error_occurred_during_payment') . ' (user not found)');
        }

        // 4. Load bundled Stripe SDK (v6.37 supports PaymentIntents)
        require_once(APPPATH . 'libraries/Stripe/init.php');
        \Stripe\Stripe::setApiKey($stripe_secret_key);

        try {
            // ── PaymentIntents API ────────────────────────────────────────────
            // Compatible with pm_xxx PaymentMethod IDs from Stripe Elements.
            // The old Customer::create(['card' => $token]) only accepted tok_xxx
            // from the deprecated Stripe.js v2 createToken() — that is why
            // payment was failing with "No such token: pm_xxx".
            $intent = \Stripe\PaymentIntent::create([
                'amount'               => (int) round($amount_paid * 100),
                'currency'             => strtolower(get_settings('stripe_currency') ?: 'usd'),
                'payment_method'       => $payment_method_id,
                'receipt_email'        => $user_details['email'],
                'confirm'              => true,
                'description'          => get_settings('system_name') . ' — Course Purchase',
                'return_url'           => site_url('home/payment_success/stripe'),
                'automatic_payment_methods' => [
                    'enabled'         => true,
                    'allow_redirects' => 'never',
                ],
            ]);

            if (!in_array($intent->status, ['succeeded', 'requires_capture'])) {
                throw new RuntimeException(
                    get_phrase('an_error_occurred_during_payment') . ' (status: ' . $intent->status . ')'
                );
            }

            return TRUE;

        } catch (\Stripe\Exception\CardException $e) {
            throw new RuntimeException($e->getError()->message);
        } catch (\Stripe\Exception\ApiErrorException $e) {
            log_message('error', 'Stripe API error [user=' . $user_id . ']: ' . $e->getMessage());
            throw new RuntimeException(get_phrase('an_error_occurred_during_payment'));
        }
    }
}