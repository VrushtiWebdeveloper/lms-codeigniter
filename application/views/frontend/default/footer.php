<footer class="footer-area" style="border-radius: 25px;">
    <div class="container-xl">
        <div class="row">
            <div class="col-md-6">
                <p class="copyright-text" style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                    <a href="" style="display:inline-flex !important; align-items:center !important; gap:8px !important; text-decoration:none !important;">
                        <img src="<?php echo base_url().'uploads/system/logo-light-sm.png'; ?>" alt="" style="width:36px !important; height:auto !important; filter:brightness(0) saturate(100%) invert(27%) sepia(95%) saturate(3000%) hue-rotate(290deg) brightness(1.1) contrast(1.1) !important;">
                        <span style="color:#ffffff !important; font-size:18px !important; font-weight:700 !important; letter-spacing:-0.3px !important; font-family:inherit !important;">academy</span>
                    </a>
                    <a href="<?php echo get_settings('footer_link') ?: '#'; ?>" target="_blank"><?php echo get_settings('footer_text') ?: ''; ?></a>
                </p>
            </div>
            <div class="col-md-6">
                <ul class="nav justify-content-md-end footer-menu">
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo site_url('home/about_us'); ?>"><?php echo get_phrase('about'); ?></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo site_url('home/privacy_policy'); ?>"><?php echo get_phrase('privacy_policy'); ?></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo site_url('home/terms_and_condition'); ?>"><?php echo get_phrase('terms_&_condition'); ?></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo site_url('home/login'); ?>">
                            <?php echo get_phrase('login'); ?>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</footer>

<!-- PAYMENT MODAL -->
<?php
    // Safely decode payment settings — use defaults if missing
    $paypal_raw  = get_settings('paypal');
    $stripe_raw  = get_settings('stripe_keys');
    $paypal_info = $paypal_raw  ? json_decode($paypal_raw,  true) : null;
    $stripe_info = $stripe_raw  ? json_decode($stripe_raw,  true) : null;

    // FIX: Do NOT disable buttons based on settings.
    // If PayPal/Stripe is not configured, the controller shows an error.
    // Disabling buttons here makes them silently unclickable with no feedback.
    $paypal_status = '';
    $stripe_status = '';
?>
<div class="modal fade" id="paymentModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content payment-in-modal">
            <div class="modal-header">
                <h5 class="modal-title"><?php echo get_phrase('checkout'); ?>!</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <form id="paypal_checkout_form" action="<?php echo site_url('home/paypal_checkout'); ?>" method="post">
                            <input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
                            <!-- FIX: id added so JS can target this input directly -->
                            <input type="hidden" id="paypal_total_input" class="total_price_of_checking_out" name="total_price_of_checking_out" value="">
                            <button type="submit" class="btn btn-default paypal" <?php echo $paypal_status; ?>><?php echo get_phrase('paypal'); ?></button>
                        </form>
                    </div>
                    <div class="col-md-6">
                        <form id="stripe_checkout_form" action="<?php echo site_url('home/stripe_checkout'); ?>" method="post">
                            <input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
                            <!-- FIX: id added so JS can target this input directly -->
                            <input type="hidden" id="stripe_total_input" class="total_price_of_checking_out" name="total_price_of_checking_out" value="">
                            <button type="submit" class="btn btn-primary stripe" <?php echo $stripe_status; ?>><?php echo get_phrase('stripe'); ?></button>
                        </form>
                    </div>
                </div>
            </div>
            <!-- FIX: Populate price inputs WHEN modal opens (not before), avoiding timing bug -->
            <script>
            document.getElementById('paymentModal').addEventListener('show.bs.modal', function() {
                var price = document.getElementById('total_price_of_checking_out')
                            ? document.getElementById('total_price_of_checking_out').innerText
                            : '0';
                document.getElementById('paypal_total_input').value = price;
                document.getElementById('stripe_total_input').value = price;
            });
            // Bootstrap 3 fallback
            $('#paymentModal').on('show.bs.modal', function() {
                var price = $('#total_price_of_checking_out').text() || '0';
                $('#paypal_total_input').val(price);
                $('#stripe_total_input').val(price);
            });
            </script>
        </div>
    </div>
</div><!-- Modal -->

<!-- Rating Modal -->
<div class="modal fade multi-step" id="EditRatingModal" tabindex="-1" role="dialog" aria-hidden="true" reset-on-close="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content edit-rating-modal">
            <div class="modal-header">
                <h5 class="modal-title step-1" data-step="1"><?php echo get_phrase('step').' 1'; ?></h5>
                <h5 class="modal-title step-2" data-step="2"><?php echo get_phrase('step').' 2'; ?></h5>
                <h5 class="m-progress-stats modal-title">&nbsp;of&nbsp;<span class="m-progress-total"></span></h5>
                <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="m-progress-bar-wrapper"><div class="m-progress-bar"></div></div>
            <div class="modal-body step step-1">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="modal-rating-box">
                                <h4 class="rating-title"><?php echo get_phrase('how_would_you_rate_this_course_overall'); ?>?</h4>
                                <fieldset class="your-rating">
                                    <input type="radio" id="star5" name="rating" value="5" /><label class="full" for="star5"></label>
                                    <input type="radio" id="star4" name="rating" value="4" /><label class="full" for="star4"></label>
                                    <input type="radio" id="star3" name="rating" value="3" /><label class="full" for="star3"></label>
                                    <input type="radio" id="star2" name="rating" value="2" /><label class="full" for="star2"></label>
                                    <input type="radio" id="star1" name="rating" value="1" /><label class="full" for="star1"></label>
                                </fieldset>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="modal-course-preview-box">
                                <div class="card">
                                    <img class="card-img-top img-fluid" id="course_thumbnail_1" alt="">
                                    <div class="card-body">
                                        <h5 class="card-title" id="course_title_1"></h5>
                                        <p class="card-text" id="instructor_details"></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-body step step-2">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="modal-rating-comment-box">
                                <h4 class="rating-title"><?php echo get_phrase('write_a_public_review'); ?></h4>
                                <textarea id="review_of_a_course" name="review_of_a_course" placeholder="<?php echo get_phrase('describe_your_experience_what_you_got_out_of_the_course_and_other_helpful_highlights').'. '.get_phrase('what_did_the_instructor_do_well_and_what_could_use_some_improvement'); ?>?" maxlength="65000" class="form-control"></textarea>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="modal-course-preview-box">
                                <div class="card">
                                    <img class="card-img-top img-fluid" id="course_thumbnail_2" alt="">
                                    <div class="card-body">
                                        <h5 class="card-title" id="course_title_2"></h5>
                                        <p class="card-text">
                                            <?php
                                            $admin_details = $this->user_model->get_admin_details()->row_array();
                                            echo !empty($admin_details) ? '- '.$admin_details['first_name'].' '.$admin_details['last_name'] : '';
                                            ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <input type="hidden" name="course_id" id="course_id_for_rating" value="">
            <div class="modal-footer">
                <button type="button" class="btn btn-primary next step step-1" data-step="1" onclick="sendEvent(2)"><?php echo get_phrase('next'); ?></button>
                <button type="button" class="btn btn-primary previous step step-2 mr-auto" data-step="2" onclick="sendEvent(1)"><?php echo get_phrase('previous'); ?></button>
                <button type="button" class="btn btn-primary publish step step-2" onclick="publishRating($('#course_id_for_rating').val())"><?php echo get_phrase('publish'); ?></button>
            </div>
        </div>
    </div>
</div><!-- Modal -->

<script type="text/javascript">
    function publishRating(course_id) {
        var review     = $('#review_of_a_course').val().trim();
        var starRating = $('input:radio[name="rating"]:checked').val();
        var publishBtn = $('#EditRatingModal .publish');

        if (!starRating) {
            alert('Please select a star rating.');
            sendEvent(1);
            return;
        }
        if (review.length < 5) {
            alert('Please write at least 5 characters in your review.');
            return;
        }

        publishBtn.prop('disabled', true).text('Publishing...');

        $.ajax({
            type    : 'POST',
            url     : '<?php echo site_url('home/rate_course'); ?>',
            dataType: 'json',
            data    : { course_id: course_id, review: review, starRating: starRating },
            success : function(res) {
                if (res && res.success) {
                    publishBtn.text('<?php echo get_phrase('publish'); ?>').prop('disabled', false);
                    // Update star icons on the course card
                    var ratingBox = $('[id="' + course_id + '"]').closest('.your-rating-box');
                    ratingBox.find('.fa-star').each(function(i) {
                        $(this).toggleClass('filled', i < parseInt(starRating));
                    });
                    setTimeout(function() { $('#EditRatingModal').modal('hide'); }, 800);
                } else {
                    alert((res && res.message) ? res.message : 'Failed to submit. Please try again.');
                    publishBtn.text('<?php echo get_phrase('publish'); ?>').prop('disabled', false);
                }
            },
            error   : function() {
                alert('Network error. Please try again.');
                publishBtn.text('<?php echo get_phrase('publish'); ?>').prop('disabled', false);
            }
        });
    }
</script>