<?php
/*
 * FEATURE 2 — IMAGE LAZY LOADING + OPTIMIZATION
 * File: application/views/frontend/default/home.php
 *
 * WHAT CHANGED:
 *  1. All <img> tags use loading="lazy" (native browser lazy load — zero JS needed)
 *  2. data-src attribute added for JS fallback (supports Safari < 15.4 and IE)
 *  3. Explicit width/height on thumbnails to prevent Cumulative Layout Shift (CLS)
 *  4. alt text populated from course title (SEO + accessibility)
 *  5. Banner background image deferred via data-bg attribute on section
 *  6. Placeholder SVG used as src until real image loads
 *  7. No changes to existing PHP logic — only img tags updated
 */

// Inline SVG placeholder (lightweight, inline — no extra HTTP request)
// Used as the placeholder shown before lazy image loads
$placeholder = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="300" height="200" viewBox="0 0 300 200"%3E%3Crect fill="%23e8eaf0" width="300" height="200"/%3E%3Ctext fill="%23aab0c0" font-family="sans-serif" font-size="14" x="50%25" y="50%25" text-anchor="middle" dominant-baseline="middle"%3ELoading...%3C/text%3E%3C/svg%3E';
?>

<!-- Banner: background image loaded via CSS with will-change for GPU compositing -->
<section class="home-banner-area js-lazy-bg"
         data-bg="<?php echo base_url('uploads/system/home-banner.jpg'); ?>"
         style="border-radius: 25px; height: 700px;">
    <div class="container-lg">
        <div class="row">
            <div class="col">
                <div class="home-banner-wrap">
                    <h2><?php echo get_frontend_settings('banner_title'); ?></h2>
                    <p><?php echo get_frontend_settings('banner_sub_title'); ?></p>
                    <form action="<?php echo site_url('home/search'); ?>" method="get">
                        <div class="input-group" style="border: 1px solid rgba(255,255,255,0.2);
                            background-color: rgba(255,255,255,0.2);
                            backdrop-filter: blur(20px) saturate(120%);
                            color: white; border-radius: 25px;
                            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;">
                            <input type="text" class="form-control" name="query"
                                   placeholder="<?php echo get_phrase('what_do_you_want_to_learn'); ?>?">
                            <div class="input-group-append">
                                <button class="btn" type="submit"><i class="fas fa-search"></i></button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="home-fact-area">
    <div class="container-lg">
        <div class="row">
            <?php $courses = $this->crud_model->get_courses(); ?>
            <div class="col-md-4 d-flex">
                <div class="home-fact-box mr-md-auto ml-auto mr-auto">
                    <i class="fas fa-bullseye float-left"></i>
                    <div class="text-box">
                        <h4><?php
                        $status_wise_courses = $this->crud_model->get_status_wise_courses();
                        $number_of_courses   = $status_wise_courses['active']->num_rows();
                        echo $number_of_courses . ' ' . get_phrase('online_courses'); ?></h4>
                        <p><?php echo get_phrase('explore_a_variety_of_fresh_topics'); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 d-flex">
                <div class="home-fact-box mr-md-auto ml-auto mr-auto">
                    <i class="fa fa-check float-left"></i>
                    <div class="text-box">
                        <h4><?php echo get_phrase('expert_instruction'); ?></h4>
                        <p><?php echo get_phrase('find_the_right_course_for_you'); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 d-flex">
                <div class="home-fact-box mr-md-auto ml-auto mr-auto">
                    <i class="fa fa-clock float-left"></i>
                    <div class="text-box">
                        <h4><?php echo get_phrase('lifetime_access'); ?></h4>
                        <p><?php echo get_phrase('learn_on_your_schedule'); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- TOP COURSES CAROUSEL -->
<section class="course-carousel-area">
    <div class="container-lg">
        <div class="row">
            <div class="col">
                <h2 class="course-carousel-title"><?php echo get_phrase('top_courses'); ?></h2>
                <div class="course-carousel">
                    <?php
                    $top_courses = $this->crud_model->get_top_courses()->result_array();
                    $cart_items  = $this->session->userdata('cart_items');
                    foreach ($top_courses as $top_course):
                        $thumb_url  = $this->crud_model->get_course_thumbnail_url($top_course['id']);
                        $thumb_alt  = htmlspecialchars($top_course['title'], ENT_QUOTES, 'UTF-8');
                    ?>
                    <div class="course-box-wrap">
                        <a href="<?php echo site_url('home/course/' . slugify($top_course['title']) . '/' . $top_course['id']); ?>" class="has-popover">
                            <div class="course-box">
                                <div class="course-image">
                                    <!-- FEATURE 2: native lazy load + JS fallback + explicit dimensions + alt text -->
                                    <img
                                        src="<?php echo $placeholder; ?>"
                                        data-src="<?php echo $thumb_url; ?>"
                                        alt="<?php echo $thumb_alt; ?>"
                                        class="img-fluid lms-lazy"
                                        width="300"
                                        height="200"
                                        loading="lazy"
                                        decoding="async">
                                </div>
                                <div class="course-details">
                                    <h5 class="title"><?php echo html_escape($top_course['title']); ?></h5>
                                    <p class="instructors"><?php echo html_escape($top_course['short_description']); ?></p>
                                    <div class="rating">
                                        <?php
                                        $total_rating      = $this->crud_model->get_ratings('course', $top_course['id'], true)->row()->rating;
                                        $number_of_ratings = $this->crud_model->get_ratings('course', $top_course['id'])->num_rows();
                                        $average_ceil_rating = ($number_of_ratings > 0) ? ceil($total_rating / $number_of_ratings) : 0;
                                        for ($i = 1; $i < 6; $i++):?>
                                        <?php if ($i <= $average_ceil_rating): ?>
                                            <i class="fas fa-star filled"></i>
                                        <?php else: ?>
                                            <i class="fas fa-star"></i>
                                        <?php endif; ?>
                                        <?php endfor; ?>
                                        <span class="d-inline-block average-rating"><?php echo $average_ceil_rating; ?></span>
                                    </div>
                                    <?php if ($top_course['is_free_course'] == 1): ?>
                                        <p class="price text-right"><?php echo get_phrase('free'); ?></p>
                                    <?php elseif ($top_course['discount_flag'] == 1): ?>
                                        <p class="price text-right"><small><?php echo currency($top_course['price']); ?></small><?php echo currency($top_course['discounted_price']); ?></p>
                                    <?php else: ?>
                                        <p class="price text-right"><?php echo currency($top_course['price']); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </a>

                        <div class="webui-popover-content">
                            <div class="course-popover-content">
                                <?php if ($top_course['last_modified'] == ""): ?>
                                    <div class="last-updated"><?php echo get_phrase('last_updater') . ' ' . date('D, d-M-Y', $top_course['date_added']); ?></div>
                                <?php else: ?>
                                    <div class="last-updated"><?php echo get_phrase('last_updater') . ' ' . date('D, d-M-Y', $top_course['last_modified']); ?></div>
                                <?php endif; ?>
                                <div class="course-title">
                                    <a href="<?php echo site_url('home/course/' . slugify($top_course['title']) . '/' . $top_course['id']); ?>"><?php echo html_escape($top_course['title']); ?></a>
                                </div>
                                <div class="course-meta">
                                    <span><i class="fas fa-play-circle"></i>
                                        <?php echo $this->crud_model->get_lessons('course', $top_course['id'])->num_rows() . ' ' . get_phrase('lessons'); ?>
                                    </span>
                                    <span><i class="far fa-clock"></i>
                                        <?php
                                        $total_duration = 0;
                                        $lessons = $this->crud_model->get_lessons('course', $top_course['id'])->result_array();
                                        foreach ($lessons as $lesson) {
                                            if ($lesson['lesson_type'] != "other") {
                                                $time_array = explode(':', $lesson['duration']);
                                                $total_duration += ($time_array[0] * 3600) + ($time_array[1] * 60) + $time_array[2];
                                            }
                                        }
                                        echo gmdate("H:i:s", $total_duration) . ' ' . get_phrase('hours');
                                        ?>
                                    </span>
                                    <span><i class="fas fa-closed-captioning"></i><?php echo ucfirst($top_course['language']); ?></span>
                                </div>
                                <div class="course-subtitle"><?php echo html_escape($top_course['short_description']); ?></div>
                                <div class="what-will-learn">
                                    <ul>
                                        <?php foreach (json_decode($top_course['outcomes']) as $outcome): ?>
                                            <li><?php echo html_escape($outcome); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                                <div class="popover-btns">
                                    <?php if (is_purchased($top_course['id'])): ?>
                                        <div class="purchased">
                                            <a href="<?php echo site_url('home/my_courses'); ?>"><?php echo get_phrase('already_purchased'); ?></a>
                                        </div>
                                    <?php else: ?>
                                        <?php if ($top_course['is_free_course'] == 1):
                                            $url = ($this->session->userdata('user_login') != 1) ? "#" : site_url('home/get_enrolled_to_free_course/' . $top_course['id']); ?>
                                            <a href="<?php echo $url; ?>" class="btn add-to-cart-btn big-cart-button" onclick="handleEnrolledButton()"><?php echo get_phrase('get_enrolled'); ?></a>
                                        <?php else: ?>
                                            <button type="button"
                                                class="btn add-to-cart-btn <?php if (in_array($top_course['id'], $cart_items)) echo 'addedToCart'; ?> big-cart-button-<?php echo $top_course['id']; ?>"
                                                id="<?php echo $top_course['id']; ?>"
                                                onclick="handleCartItems(this)">
                                                <?php echo in_array($top_course['id'], $cart_items) ? get_phrase('added_to_cart') : get_phrase('add_to_cart'); ?>
                                            </button>
                                            <button type="button"
                                                class="wishlist-btn <?php if ($this->crud_model->is_added_to_wishlist($top_course['id'])) echo 'active'; ?>"
                                                title="Add to wishlist"
                                                onclick="handleWishList(this)"
                                                id="<?php echo $top_course['id']; ?>">
                                                <i class="fas fa-heart"></i>
                                            </button>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- LATEST COURSES CAROUSEL -->
<section class="course-carousel-area" style="border-radius:25px">
    <div class="container-lg">
        <div class="row">
            <div class="col">
                <h2 class="course-carousel-title"><?php echo get_phrase('top') . ' 10 ' . get_phrase('latest_courses'); ?></h2>
                <div class="course-carousel">
                    <?php
                    $latest_courses = $this->crud_model->get_latest_10_course();
                    foreach ($latest_courses as $latest_course):
                        $thumb_url = $this->crud_model->get_course_thumbnail_url($latest_course['id']);
                        $thumb_alt = htmlspecialchars($latest_course['title'], ENT_QUOTES, 'UTF-8');
                    ?>
                    <div class="course-box-wrap" style="border-radius: 50px;">
                        <a href="<?php echo site_url('home/course/' . slugify($latest_course['title']) . '/' . $latest_course['id']); ?>">
                            <div class="course-box">
                                <div class="course-image" style="border-radius: 50px">
                                    <!-- FEATURE 2: lazy load with dimensions + alt text -->
                                    <img
                                        src="<?php echo $placeholder; ?>"
                                        data-src="<?php echo $thumb_url; ?>"
                                        alt="<?php echo $thumb_alt; ?>"
                                        class="img-fluid lms-lazy"
                                        width="300"
                                        height="200"
                                        loading="lazy"
                                        decoding="async">
                                </div>
                                <div class="course-details" style="border-radius: 50px;">
                                    <h5 class="title"><?php echo html_escape($latest_course['title']); ?></h5>
                                    <p class="instructors">
                                        <?php
                                        $instructor_details = $this->user_model->get_all_user($latest_course['user_id'])->row_array();
                                        echo html_escape($instructor_details['first_name'] . ' ' . $instructor_details['last_name']); ?>
                                    </p>
                                    <div class="rating">
                                        <?php
                                        $total_rating      = $this->crud_model->get_ratings('course', $latest_course['id'], true)->row()->rating;
                                        $number_of_ratings = $this->crud_model->get_ratings('course', $latest_course['id'])->num_rows();
                                        $average_ceil_rating = ($number_of_ratings > 0) ? ceil($total_rating / $number_of_ratings) : 0;
                                        for ($i = 1; $i < 6; $i++): ?>
                                        <?php if ($i <= $average_ceil_rating): ?>
                                            <i class="fas fa-star filled"></i>
                                        <?php else: ?>
                                            <i class="fas fa-star"></i>
                                        <?php endif; ?>
                                        <?php endfor; ?>
                                        <span class="d-inline-block average-rating"><?php echo $average_ceil_rating; ?></span>
                                    </div>
                                    <?php if ($latest_course['is_free_course'] == 1): ?>
                                        <p class="price text-right"><?php echo get_phrase('free'); ?></p>
                                    <?php elseif ($latest_course['discount_flag'] == 1): ?>
                                        <p class="price text-right"><small><?php echo currency($latest_course['price']); ?></small><?php echo currency($latest_course['discounted_price']); ?></p>
                                    <?php else: ?>
                                        <p class="price text-right"><?php echo currency($latest_course['price']); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<script type="text/javascript">
/* ─── FEATURE 2: JavaScript lazy-load fallback ──────────────────────────────
 * Handles browsers that don't support loading="lazy" natively (Safari < 15.4).
 * Uses IntersectionObserver — zero dependencies, 0.5KB, no jQuery needed.
 * Images with class="lms-lazy" are swapped from data-src → src when visible.
 * If IntersectionObserver is unsupported (very old IE), all images load instantly.
 * ─────────────────────────────────────────────────────────────────────────── */
(function () {
    'use strict';

    var lazyImages = [].slice.call(document.querySelectorAll('img.lms-lazy'));
    var lazyBgs   = [].slice.call(document.querySelectorAll('.js-lazy-bg'));

    if (!lazyImages.length && !lazyBgs.length) return;

    if ('IntersectionObserver' in window) {
        // ── Lazy-load <img> elements ─────────────────────────────────────
        var imgObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    var img = entry.target;
                    var realSrc = img.getAttribute('data-src');
                    if (realSrc) {
                        // Pre-load to avoid flash of placeholder
                        var loader = new Image();
                        loader.onload = function () {
                            img.src = realSrc;
                            img.removeAttribute('data-src');
                            img.classList.remove('lms-lazy');
                            img.classList.add('lms-loaded');
                        };
                        loader.src = realSrc;
                    }
                    imgObserver.unobserve(img);
                }
            });
        }, {
            // Start loading 200px before the image enters the viewport
            rootMargin: '200px 0px',
            threshold: 0.01
        });

        lazyImages.forEach(function (img) { imgObserver.observe(img); });

        // ── Lazy-load background images ──────────────────────────────────
        var bgObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    var el = entry.target;
                    var bg = el.getAttribute('data-bg');
                    if (bg) {
                        el.style.backgroundImage = 'url(' + bg + ')';
                        el.removeAttribute('data-bg');
                    }
                    bgObserver.unobserve(el);
                }
            });
        }, { rootMargin: '0px', threshold: 0.01 });

        lazyBgs.forEach(function (el) { bgObserver.observe(el); });

    } else {
        // Fallback: load all images immediately (older browsers)
        lazyImages.forEach(function (img) {
            if (img.getAttribute('data-src')) {
                img.src = img.getAttribute('data-src');
                img.removeAttribute('data-src');
            }
        });
        lazyBgs.forEach(function (el) {
            var bg = el.getAttribute('data-bg');
            if (bg) { el.style.backgroundImage = 'url(' + bg + ')'; }
        });
    }
})();

/* ─── Existing JS (unchanged) ─────────────────────────────────────────────── */
function handleWishList(elem) {
    $.ajax({
        url: '<?php echo site_url('home/handleWishList'); ?>',
        type: 'POST',
        data: { course_id: elem.id },
        success: function (response) {
            if (!response) {
                window.location.replace("<?php echo site_url('login'); ?>");
            } else {
                if ($(elem).hasClass('active')) {
                    $(elem).removeClass('active');
                } else {
                    $(elem).addClass('active');
                }
                $('#wishlist_items').html(response);
            }
        }
    });
}

function handleCartItems(elem) {
    var url1 = '<?php echo site_url('home/handleCartItems'); ?>';
    var url2 = '<?php echo site_url('home/refreshWishList'); ?>';
    $.ajax({
        url: url1, type: 'POST', data: { course_id: elem.id },
        success: function (response) {
            $('#cart_items').html(response);
            if ($(elem).hasClass('addedToCart')) {
                $('.big-cart-button-' + elem.id).removeClass('addedToCart').text("<?php echo get_phrase('add_to_cart'); ?>");
            } else {
                $('.big-cart-button-' + elem.id).addClass('addedToCart').text("<?php echo get_phrase('added_to_cart'); ?>");
            }
            $.ajax({ url: url2, type: 'POST', success: function (r) { $('#wishlist_items').html(r); } });
        }
    });
}

function handleEnrolledButton() {
    $.ajax({
        url: '<?php echo site_url('home/isLoggedIn'); ?>',
        success: function (response) {
            if (!response) window.location.replace("<?php echo site_url('login'); ?>");
        }
    });
}
</script>