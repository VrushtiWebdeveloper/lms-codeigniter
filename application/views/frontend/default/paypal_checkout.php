<!DOCTYPE html>
<html lang="en">
<head>
    <title>Paypal | <?php echo get_settings('system_name'); ?></title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="<?php echo base_url('assets/payment/css/stripe.css'); ?>" rel="stylesheet">
    <link name="favicon" type="image/x-icon" href="<?php echo base_url(); ?>uploads/system/favicon.png" rel="shortcut icon" />
    <style>
        #paypal-button-container { margin-top: 20px; max-width: 400px; min-height: 45px; }
        #paypal-error { color: #c0392b; margin-top: 10px; font-size: 14px; display: none; }
        #paypal-loading { color: #8798AB; margin-top: 10px; font-size: 14px; }
    </style>
</head>
<body>

<?php
    // Safely decode PayPal settings
    $paypal_settings_raw = get_settings('paypal');
    $paypal = json_decode($paypal_settings_raw);

    $client_id  = '';
    $paypal_env = 'sandbox';

    if (!empty($paypal) && isset($paypal[0])) {
        $paypal_env = $paypal[0]->mode ?? 'sandbox';
        $client_id  = ($paypal_env === 'production')
            ? ($paypal[0]->production_client_id ?? '')
            : ($paypal[0]->sandbox_client_id ?? '');
    }

    $currency     = strtoupper(get_settings('paypal_currency') ?: 'USD');
    $amount       = number_format((float)$amount_to_pay, 2, '.', '');
    $student_name = htmlspecialchars($user_details['first_name'] . ' ' . $user_details['last_name']);
?>

<img src="<?php echo base_url() . 'uploads/system/logo-light.png'; ?>" width="15%;" style="opacity: 0.05;">

<div class="package-details">
    <strong><?php echo get_phrase('student_name'); ?> | <?php echo $student_name; ?></strong><br>
    <strong><?php echo get_phrase('amount_to_pay'); ?> | <?php echo htmlspecialchars($amount_to_pay); ?></strong><br>

    <?php if (empty($client_id)): ?>
        <p style="color:red; margin-top:15px;">
            PayPal is not configured correctly. Please contact the administrator.
        </p>
    <?php else: ?>
        <div id="paypal-loading">Loading PayPal...</div>
        <div id="paypal-button-container"></div>
        <div id="paypal-error"><?php echo get_phrase('an_error_occurred_during_payment'); ?></div>
    <?php endif; ?>
</div>

<img src="https://www.paypalobjects.com/webstatic/i/logo/rebrand/ppcom-white.svg" width="25%;" style="opacity: 0.05;">

<?php if (!empty($client_id)): ?>

<!-- PayPal JS SDK — loaded with data-namespace to avoid conflicts -->
<script
    src="https://www.paypal.com/sdk/js?client-id=<?php echo htmlspecialchars($client_id); ?>&currency=<?php echo $currency; ?>"
    data-namespace="paypalSDK"
    onerror="paypalLoadError()">
</script>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>

<script>
(function () {

    var AMOUNT       = '<?php echo $amount; ?>';
    var CURRENCY     = '<?php echo $currency; ?>';
    var SUCCESS_URL  = '<?php echo site_url('home/payment_success/paypal'); ?>';
    var HOME_URL     = '<?php echo site_url('home'); ?>';
    var CSRF_URL     = '<?php echo site_url('home/get_csrf_token'); ?>';

    function showError(msg) {
        var el = document.getElementById('paypal-error');
        if (msg) el.textContent = msg;
        el.style.display = 'block';
        document.getElementById('paypal-loading').style.display = 'none';
    }

    function hideLoading() {
        document.getElementById('paypal-loading').style.display = 'none';
    }

    // Called if the SDK <script> tag itself fails to load (network error, blocked, etc.)
    window.paypalLoadError = function () {
        showError('PayPal could not be loaded. Please disable any ad blocker and refresh the page.');
    };

    function initPayPal() {
        // Confirm the SDK actually loaded — covers silent failures
        if (typeof paypal === 'undefined') {
            showError('PayPal could not be loaded. Please disable any ad blocker and refresh the page.');
            return;
        }

        hideLoading();

        paypal.Buttons({
            style: {
                label:  'pay',
                layout: 'vertical',
                color:  'blue',
                shape:  'rect'
            },

            createOrder: function (data, actions) {
                return actions.order.create({
                    purchase_units: [{
                        amount: {
                            value:         AMOUNT,
                            currency_code: CURRENCY
                        }
                    }]
                });
            },

            onApprove: function (data, actions) {
                return actions.order.capture().then(function (details) {
                    // Fetch a fresh CSRF token — the one baked into the page
                    // may have expired during the PayPal popup flow.
                    $.getJSON(CSRF_URL, function (csrf) {
                        var postData = { orderID: data.orderID };
                        postData[csrf.token_name] = csrf.token_value;
                        $.ajax({
                            url:     SUCCESS_URL,
                            type:    'POST',
                            data:    postData,
                            success: function () {
                                window.location = HOME_URL;
                            },
                            error: function () {
                                showError();
                            }
                        });
                    }).fail(function () {
                        showError();
                    });
                });
            },

            onCancel: function () {
                // User closed the PayPal popup — just show the button again, no error
                hideLoading();
            },

            onError: function (err) {
                console.error('PayPal SDK error:', err);
                showError('An error occurred with PayPal. Please try again or use a different payment method.');
            }

        }).render('#paypal-button-container').catch(function (err) {
            // .render() itself can throw if the container is missing or SDK issue
            console.error('PayPal render error:', err);
            showError('PayPal could not be initialised. Please refresh the page and try again.');
        });
    }

    // Wait for full page load so the SDK and DOM are both ready
    if (document.readyState === 'complete') {
        initPayPal();
    } else {
        window.addEventListener('load', initPayPal);
    }

})();
</script>

<?php endif; ?>

</body>
</html>