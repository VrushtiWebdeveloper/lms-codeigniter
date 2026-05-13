<?php
/*
 * FEATURE 2 — LAZY LOADING for courses list layout
 * File: application/views/frontend/default/category_wise_course_list_layout.php
 *
 * CHANGES: lazy load on thumbnail, alt text, width/height, html_escape on output
 */

$placeholder = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="300" height="200" viewBox="0 0 300 200"%3E%3Crect fill="%23e8eaf0" width="300" height="200"/%3E%3C/svg%3E';
?>
<ul>
    <?php foreach ($courses as $course):
        $instructor_details = $this->user_model->get_all_user($course['user_id'])->row_array();
        $thumb_url = $this->crud_model->get_course_thumbnail_url($course['id']);
        $thumb_alt = htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8');
    ?>
    <li>
        <div class="course-box-2">
            <div class="course-image">
                <a href="<?php echo site_url('home/course/' . slugify($course['title']) . '/' . $course['id']); ?>">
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
                </a>
            </div>
            <div class="course-details">
                <a href="<?php echo site_url('home/course/' . slugify($course['title']) . '/' . $course['id']); ?>"
                   class="course-title"><?php echo html_escape($course['title']); ?></a>
                <a href="<?php echo site_url('home/instructor_page/' . $instructor_details['id']); ?>" class="course-instructor">
                    <span class="instructor-name"><?php echo html_escape($instructor_details['first_name'] . ' ' . $instructor_details['last_name']); ?></span> -
                </a>
                <div class="course-subtitle"><?php echo html_escape($course['short_description']); ?></div>
                <div class="course-meta">
                    <span><i class="fas fa-play-circle"></i>
                        <?php echo $this->crud_model->get_lessons('course', $course['id'])->num_rows() . ' ' . get_phrase('lessons'); ?>
                    </span>
                    <span><i class="far fa-clock"></i>
                        <?php echo $this->crud_model->get_total_duration_of_lesson_by_course_id($course['id']); ?>
                    </span>
                    <span><i class="fas fa-closed-captioning"></i><?php echo ucfirst($course['language']); ?></span>
                    <span><i class="fa fa-level-up"></i><?php echo ucfirst($course['level']); ?></span>
                </div>
            </div>
            <div class="course-price-rating">
                <div class="course-price">
                    <?php if ($course['is_free_course'] == 1): ?>
                        <span class="current-price"><?php echo get_phrase('free'); ?></span>
                    <?php elseif ($course['discount_flag'] == 1): ?>
                        <span class="current-price"><?php echo currency($course['discounted_price']); ?></span>
                        <span class="original-price"><?php echo currency($course['price']); ?></span>
                    <?php else: ?>
                        <span class="current-price"><?php echo currency($course['price']); ?></span>
                    <?php endif; ?>
                </div>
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
                <div class="rating-number">
                    <?php echo $this->crud_model->get_ratings('course', $course['id'])->num_rows() . ' ' . get_phrase('ratings'); ?>
                </div>
            </div>
        </div>
    </li>
    <?php endforeach; ?>
</ul>