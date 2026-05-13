<!DOCTYPE html>
<html lang="en">
<head>
    <title>Stripe | <?php echo get_settings('system_name'); ?></title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="<?php echo base_url('assets/payment/css/stripe.css'); ?>" rel="stylesheet">
    <link name="favicon" type="image/x-icon" href="<?php echo base_url(); ?>uploads/system/favicon.png" rel="shortcut icon" />
    <style>
        #card-errors { color: #fa755a; margin-top: 8px; font-size: 14px; }
        #submit-btn:disabled { opacity: 0.6; cursor: not-allowed; }
    </style>
</head>
<body>

<?php
    // Resolve the correct Stripe public key (test vs live)
    $stripe_settings = json_decode(get_settings('stripe_keys'));
    $public_key = '';
    if (!empty($stripe_settings) && isset($stripe_settings[0])) {
        $public_key = ($stripe_settings[0]->testmode == 'on')
            ? $stripe_settings[0]->public_key
            : $stripe_settings[0]->public_live_key;
    }
?>

<img src="<?php echo base_url() . 'uploads/system/logo-light.png'; ?>" width="15%;" style="opacity: 0.05;">

<form id="stripe-form" method="post" action="<?php echo site_url('home/payment_success/stripe'); ?>">
    <input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
    <!-- stripeToken is kept for backward compatibility; we now populate it with a PaymentMethod ID -->
    <input type="hidden" name="stripeToken" id="stripeToken" value="">

    <label>
        <div id="card-element" class="field is-empty"></div>
        <span><?php echo get_phrase('credit_/_debit_card'); ?></span>
    </label>

    <div id="card-errors" role="alert"></div>

    <button type="submit" id="submit-btn">
        <?php echo get_phrase('pay'); ?> <?php echo $amount_to_pay . ' ' . get_settings('stripe_currency'); ?>
    </button>

    <div class="package-details">
        <strong><?php echo get_phrase('student_name'); ?> | <?php echo htmlspecialchars($user_details['first_name'] . ' ' . $user_details['last_name']); ?></strong><br>
        <strong><?php echo get_phrase('amount_to_pay'); ?> | <?php echo htmlspecialchars($amount_to_pay); ?></strong><br>
    </div>
</form>

<img src="https://stripe.com/img/about/logos/logos/blue.png" width="25%;" style="opacity: 0.05;">

<script src="https://js.stripe.com/v3/"></script>
<script>
(function () {
    var publicKey = <?php echo json_encode($public_key); ?>;

    if (!publicKey) {
        document.getElementById('card-errors').textContent = 'Payment configuration error. Please contact support.';
        document.getElementById('submit-btn').disabled = true;
        return;
    }

    var stripe  = Stripe(publicKey);
    var elements = stripe.elements();
    var card = elements.create('card');
    card.mount('#card-element');

    card.addEventListener('change', function (event) {
        document.getElementById('card-errors').textContent = event.error ? event.error.message : '';
    });

    var form = document.getElementById('stripe-form');
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var btn = document.getElementById('submit-btn');
        btn.disabled = true;
        btn.textContent = '<?php echo get_phrase('processing'); ?>...';

        // Create a PaymentMethod (not a Token) — works with current Stripe SDK
        stripe.createPaymentMethod({
                type: 'card',
                card: card,
                billing_details: {
                    name: '<?php echo addslashes($user_details["first_name"] . " " . $user_details["last_name"]); ?>',
                    email: '<?php echo addslashes($user_details["email"]); ?>'
                }
            }).then(function (result) {
            if (result.error) {
                document.getElementById('card-errors').textContent = result.error.message;
                btn.disabled = false;
                btn.textContent = '<?php echo get_phrase('pay'); ?> <?php echo $amount_to_pay . ' ' . get_settings('stripe_currency'); ?>';
            } else {
                // Put the PaymentMethod ID into the hidden field and submit
                document.getElementById('stripeToken').value = result.paymentMethod.id;
                form.submit();
            }
        });
    });
})();
</script>
</body>
</html>