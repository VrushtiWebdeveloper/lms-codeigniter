<?php
// application/views/frontend/default/shopping_cart.php
// Existing cart view + coupon input added to sidebar
?>
<section class="page-header-area" style="background-color: green;">
    <div class="container">
        <div class="row">
            <div class="col">
                <nav>
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="<?php echo site_url('home'); ?>"><i class="fas fa-home"></i></a></li>
                        <li class="breadcrumb-item"><a href="#"><?php echo get_phrase('shopping_cart'); ?></a></li>
                    </ol>
                </nav>
                <h1 class="page-title"><?php echo get_phrase('shopping_cart'); ?></h1>
            </div>
        </div>
    </div>
</section>

<section class="cart-list-area">
    <div class="container">
        <div class="row" id="cart_items_details">
            <div class="col-lg-9">
                <div class="in-cart-box">
                    <div class="title"><?php echo sizeof($this->session->userdata('cart_items')).' '.get_phrase('courses_in_cart'); ?></div>
                    <ul class="cart-course-list">
                        <?php
                        $actual_price = 0;
                        $total_price  = 0;
                        foreach ($this->session->userdata('cart_items') as $cart_item):
                            $course_details     = $this->crud_model->get_course_by_id($cart_item)->row_array();
                            $instructor_details = $this->user_model->get_all_user($course_details['user_id'])->row_array();
                        ?>
                        <li>
                            <div class="cart-course-wrapper">
                                <div class="image">
                                    <a href="<?php echo site_url('home/course/'.slugify($course_details['title']).'/'.$course_details['id']); ?>">
                                        <img src="<?php echo $this->crud_model->get_course_thumbnail_url($cart_item); ?>" alt="" class="img-fluid">
                                    </a>
                                </div>
                                <div class="details">
                                    <a href="<?php echo site_url('home/course/'.slugify($course_details['title']).'/'.$course_details['id']); ?>">
                                        <div class="name"><?php echo html_escape($course_details['title']); ?></div>
                                    </a>
                                    <a href="<?php echo site_url('home/instructor_page/'.$instructor_details['id']); ?>">
                                        <div class="instructor">
                                            <?php echo get_phrase('by'); ?>
                                            <span class="instructor-name"><?php echo html_escape($instructor_details['first_name']).' '.$instructor_details['last_name']; ?></span>
                                        </div>
                                    </a>
                                </div>
                                <div class="move-remove">
                                    <div id="<?php echo $course_details['id']; ?>" onclick="removeFromCartList(this)"><?php echo get_phrase('remove'); ?></div>
                                </div>
                                <div class="price">
                                    <?php if ($course_details['discount_flag'] == 1): ?>
                                        <div class="current-price">
                                            <?php $total_price += $course_details['discounted_price']; echo currency($course_details['discounted_price']); ?>
                                        </div>
                                        <div class="original-price">
                                            <?php $actual_price += $course_details['price']; echo currency($course_details['price']); ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="current-price">
                                            <?php $actual_price += $course_details['price']; $total_price += $course_details['price']; echo currency($course_details['price']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>

            <!-- ── Sidebar with coupon + total ── -->
            <div class="col-lg-3">
                <div class="cart-sidebar">

                    <!-- Coupon box -->
                    <div style="margin-bottom:16px;">
                        <div style="font-size:13px;font-weight:700;color:#475569;margin-bottom:8px;">
                            <i class="fas fa-tag" style="color:#e040a0;margin-right:5px;"></i>Have a coupon?
                        </div>
                        <div style="display:flex;gap:6px;" id="coupon-input-row">
                            <input type="text" id="coupon_code_input"
                                   class="form-control"
                                   placeholder="Enter code"
                                   style="border-radius:8px;font-size:13px;height:38px;"
                                   value="<?php echo $this->session->userdata('applied_coupon') ? $this->session->userdata('applied_coupon')['code'] : ''; ?>">
                            <button onclick="applyCoupon()"
                                    class="btn"
                                    style="background:linear-gradient(135deg,#e040a0,#7c3aed);color:#fff;border-radius:8px;font-size:12px;font-weight:700;white-space:nowrap;height:38px;padding:0 12px;">
                                Apply
                            </button>
                        </div>
                        <div id="coupon_message" style="font-size:12px;margin-top:6px;"></div>
                        <?php
                        $applied = $this->session->userdata('applied_coupon');
                        if (!empty($applied)):
                        ?>
                        <div id="coupon-applied-row"
                             style="display:flex;align-items:center;justify-content:space-between;background:rgba(16,185,129,0.08);border:1px solid rgba(16,185,129,0.2);border-radius:8px;padding:8px 12px;margin-top:8px;">
                            <span style="font-size:12px;font-weight:700;color:#059669;">
                                <i class="fas fa-check-circle mr-1"></i><?php echo htmlspecialchars($applied['code']); ?>
                            </span>
                            <span style="font-size:12px;color:#059669;">-<?php echo currency($applied['discount']); ?></span>
                            <button onclick="removeCoupon()" style="background:none;border:none;color:#ef4444;font-size:16px;cursor:pointer;padding:0;line-height:1;">&times;</button>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Totals -->
                    <div class="total"><?php echo get_phrase('total'); ?>:</div>
                    <?php
                    $discount     = !empty($applied) ? (float)$applied['discount'] : 0;
                    $final_total  = max(0, $total_price - $discount);
                    ?>
                    <span id="total_price_of_checking_out" hidden><?php echo $final_total; ?></span>
                    <div class="total-price" id="display_total"><?php echo currency($final_total); ?></div>

                    <?php if ($discount > 0): ?>
                    <div style="font-size:12px;color:#059669;margin-bottom:4px;">
                        Coupon discount: -<?php echo currency($discount); ?>
                    </div>
                    <?php endif; ?>

                    <div class="total-original-price">
                        <span class="original-price"><?php echo currency($actual_price); ?></span>
                    </div>
                    <button type="button" class="btn btn-primary btn-block checkout-btn" onclick="handleCheckOut()">
                        <?php echo get_phrase('checkout'); ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FIX: Removed broken PayPal DG Flow script — was crashing on page load
     and interfering with the checkout modal buttons. Standard PayPal
     checkout now goes through home/paypal_checkout controller. -->

<script type="text/javascript">
var cartTotal = <?php echo $total_price; ?>;

function applyCoupon() {
    var code = document.getElementById('coupon_code_input').value.trim();
    if (!code) return;

    $.ajax({
        url:  '<?php echo site_url('home/apply_coupon'); ?>',
        type: 'POST',
        data: {
            coupon_code: code,
            cart_total:  cartTotal,
            '<?php echo $this->security->get_csrf_token_name(); ?>': '<?php echo $this->security->get_csrf_hash(); ?>'
        },
        success: function(res) {
            var r = JSON.parse(res);
            var msg = document.getElementById('coupon_message');
            if (r.status === 'success') {
                msg.style.color = '#059669';
                msg.innerHTML = '<i class="fas fa-check-circle mr-1"></i>' + r.message;
                document.getElementById('total_price_of_checking_out').textContent = r.new_total;
                document.getElementById('display_total').textContent = r.new_total_formatted;
                // Reload sidebar to show applied badge
                location.reload();
            } else {
                msg.style.color = '#ef4444';
                msg.innerHTML = '<i class="fas fa-times-circle mr-1"></i>' + r.message;
            }
        }
    });
}

function removeCoupon() {
    $.ajax({
        url:  '<?php echo site_url('home/remove_coupon'); ?>',
        type: 'POST',
        data: { '<?php echo $this->security->get_csrf_token_name(); ?>': '<?php echo $this->security->get_csrf_hash(); ?>' },
        success: function() { location.reload(); }
    });
}

function removeFromCartList(elem) {
    var url1 = '<?php echo site_url('home/handleCartItems'); ?>';
    var url2 = '<?php echo site_url('home/refreshWishList'); ?>';
    var url3 = '<?php echo site_url('home/refreshShoppingCart'); ?>';
    $.ajax({
        url: url1, type: 'POST', data: { course_id: elem.id },
        success: function(response) {
            $('#cart_items').html(response);
            $.ajax({ url: url2, type: 'POST', success: function(r) { $('#wishlist_items').html(r); } });
            $.ajax({ url: url3, type: 'POST', success: function(r) { $('#cart_items_details').html(r); } });
        }
    });
}

function handleCheckOut() {
    $.ajax({
        url: '<?php echo site_url('home/isLoggedIn'); ?>',
        success: function(response) {
            if (!response) {
                window.location.replace('<?php echo site_url('login'); ?>');
            } else {
                // FIX: Set price BEFORE showing modal so inputs are populated
                // when the form submits. footer.php also handles this via
                // show.bs.modal event as a double-safety net.
                var price = $('#total_price_of_checking_out').text() || '0';
                $('#paypal_total_input').val(price);
                $('#stripe_total_input').val(price);
                $('#paymentModal').modal('show');
            }
        }
    });
}
</script>