<?php
/*
 * FEATURE 2 — LAZY LOADING for courses grid layout
 * File: application/views/frontend/default/category_wise_course_grid_layout.php
 *
 * WHAT CHANGED:
 *  - All <img> tags now use loading="lazy" + data-src + lms-lazy class
 *  - Added explicit width/height to prevent CLS (Cumulative Layout Shift)
 *  - Added alt text from course title (SEO + accessibility)
 *  - Inline SVG placeholder shown until image loads
 *  - Escaped all user output with html_escape()
 *  - No changes to PHP loop logic or structure
 */

$placeholder = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="300" height="200" viewBox="0 0 300 200"%3E%3Crect fill="%23e8eaf0" width="300" height="200"/%3E%3C/svg%3E';
?>
<div class="row">
    <?php foreach ($courses as $course):
        $instructor_details = $this->user_model->get_all_user($course['user_id'])->row_array();
        $thumb_url = $this->crud_model->get_course_thumbnail_url($course['id']);
        $thumb_alt = htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8');
    ?>
    <div class="col-md-4 col-lg-4">
        <div class="course-box-wrap">
            <a href="<?php echo site_url('home/course/' . slugify($course['title']) . '/' . $course['id']); ?>">
                <div class="course-box">
                    <div class="course-image">
                        <!-- FEATURE 2: lazy load + placeholder + dimensions + alt -->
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
                        <h5 class="title"><?php echo html_escape($course['title']); ?></h5>
                        <p class="instructors">
                            <?php echo html_escape($instructor_details['first_name'] . ' ' . $instructor_details['last_name']); ?>
                        </p>
                        <div class="rating">
                            <?php
                            $total_rating      = $this->crud_model->get_ratings('course', $course['id'], true)->row()->rating;
                            $number_of_ratings = $this->crud_model->get_ratings('course', $course['id'])->num_rows();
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
                        <?php if ($course['is_free_course'] == 1): ?>
                            <p class="price text-right"><?php echo get_phrase('free'); ?></p>
                        <?php elseif ($course['discount_flag'] == 1): ?>
                            <p class="price text-right">
                                <small><?php echo currency($course['price']); ?></small>
                                <?php echo currency($course['discounted_price']); ?>
                            </p>
                        <?php else: ?>
                            <p class="price text-right"><?php echo currency($course['price']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </a>
        </div>
    </div>
    <?php endforeach; ?>
</div>