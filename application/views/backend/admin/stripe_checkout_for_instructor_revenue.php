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

<img src="<?php echo base_url() . 'uploads/system/logo-light.png'; ?>" width="15%;" style="opacity: 0.05;">

<form id="stripe-form" method="post"
      action="<?php echo site_url('admin/payment_success/stripe/' . $payment_id); ?>">
    <input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>"
           value="<?php echo $this->security->get_csrf_hash(); ?>">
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
        <strong><?php echo get_phrase('instructor'); ?> | <?php echo htmlspecialchars($instructor_name); ?></strong><br>
        <strong><?php echo get_phrase('course_title'); ?> | <?php echo htmlspecialchars($course_title); ?></strong><br>
        <strong><?php echo get_phrase('payment_due'); ?> | <?php echo htmlspecialchars($amount_to_pay); ?></strong><br>
    </div>
</form>

<img src="https://stripe.com/img/about/logos/logos/blue.png" width="25%;" style="opacity: 0.05;">

<script src="https://js.stripe.com/v3/"></script>
<script>
(function () {
    // Public key is passed from the controller — never embed the secret key in HTML
    var publicKey = <?php echo json_encode($public_live_key); ?>;

    if (!publicKey) {
        document.getElementById('card-errors').textContent = 'Stripe is not configured. Please add keys in payment settings.';
        document.getElementById('submit-btn').disabled = true;
        return;
    }

    var stripe   = Stripe(publicKey);
    var elements = stripe.elements();
    var card     = elements.create('card', {
        style: {
            base: { iconColor: '#8898AA', color: 'white', lineHeight: '36px',
                    fontWeight: 300, fontSize: '19px',
                    '::placeholder': { color: '#8898AA' } },
            invalid: { iconColor: '#e85746', color: '#e85746' }
        },
        classes: { focus: 'is-focused', empty: 'is-empty' }
    });
    card.mount('#card-element');

    card.addEventListener('change', function (e) {
        document.getElementById('card-errors').textContent = e.error ? e.error.message : '';
    });

    document.getElementById('stripe-form').addEventListener('submit', function (e) {
        e.preventDefault();
        var btn = document.getElementById('submit-btn');
        btn.disabled = true;
        btn.textContent = '<?php echo get_phrase('processing'); ?>...';

        stripe.createPaymentMethod({ type: 'card', card: card }).then(function (result) {
            if (result.error) {
                document.getElementById('card-errors').textContent = result.error.message;
                btn.disabled = false;
                btn.textContent = '<?php echo get_phrase('pay'); ?> <?php echo $amount_to_pay . ' ' . get_settings('stripe_currency'); ?>';
            } else {
                document.getElementById('stripeToken').value = result.paymentMethod.id;
                document.getElementById('stripe-form').submit();
            }
        });
    });
})();
</script>
</body>
</html>