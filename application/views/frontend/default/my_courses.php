<?php
// Load analytics model and get progress for all courses
$this->load->model('analytics_model');
$user_id    = $this->session->userdata('user_id');
$my_courses = $this->user_model->my_courses()->result_array();

// Build progress map: course_id => progress%
$progress_map = array();
foreach ($this->analytics_model->get_all_progress_for_user($user_id) as $p) {
    $progress_map[$p['course_id']] = $p['progress'];
}

// Build category list for filter
$categories = array();
foreach ($my_courses as $my_course) {
    $cd = $this->crud_model->get_course_by_id($my_course['course_id'])->row_array();
    if (!in_array($cd['category_id'], $categories)) {
        array_push($categories, $cd['category_id']);
    }
}
?>

<!-- ── Page header ── -->
<section class="page-header-area my-course-area" style="background-color: green;">
    <div class="container">
        <div class="row">
            <div class="col">
                <h1 class="page-title"><?php echo get_phrase('my_courses'); ?></h1>
                <ul>
                    <li class="active"><a href="<?php echo site_url('home/my_courses'); ?>"><?php echo get_phrase('all_courses'); ?></a></li>
                    <li><a href="<?php echo site_url('home/my_wishlist'); ?>"><?php echo get_phrase('wishlists'); ?></a></li>
                    <li><a href="<?php echo site_url('home/my_messages'); ?>"><?php echo get_phrase('my_messages'); ?></a></li>
                    <li><a href="<?php echo site_url('home/purchase_history'); ?>"><?php echo get_phrase('purchase_history'); ?></a></li>
                    <li><a href="<?php echo site_url('home/profile/user_profile'); ?>"><?php echo get_phrase('user_profile'); ?></a></li>
                </ul>
            </div>
        </div>
    </div>
</section>

<!-- ── Styles ── -->
<style>
/* Page background */
.my-courses-page-wrap {
    background: #f1f5f9;
    padding: 32px 0 60px;
    min-height: 60vh;
}

/* Filter bar */
.my-course-filter-bar {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 12px 16px;
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 24px;
    box-shadow: 0 2px 8px rgba(11,24,48,0.06);
}
.my-course-filter-bar span {
    font-size: 13px;
    font-weight: 600;
    color: #475569;
}
.my-course-filter-bar .btn-outline-secondary {
    border-color: #e2e8f0 !important;
    color: #475569 !important;
    font-size: 13px !important;
    border-radius: 8px !important;
    padding: 6px 14px !important;
}
.my-course-filter-bar .btn-outline-secondary:hover {
    background: linear-gradient(135deg,#e040a0,#7c3aed) !important;
    border-color: transparent !important;
    color: #fff !important;
}
.my-course-filter-bar .reset-btn {
    font-size: 13px !important;
    color: #94a3b8 !important;
    border: 1px solid #e2e8f0 !important;
    border-radius: 8px !important;
    padding: 6px 14px !important;
}

/* Search bar */
.my-course-search-bar .input-group {
    border-radius: 25px !important;
    overflow: hidden;
    border: 1.5px solid #e2e8f0;
    background: #fff;
    box-shadow: 0 2px 8px rgba(11,24,48,0.06);
    margin-bottom: 24px;
}
.my-course-search-bar .form-control {
    border: none !important;
    background: transparent !important;
    font-size: 14px !important;
    color: #334155 !important;
    padding: 0 16px !important;
    height: 44px !important;
    box-shadow: none !important;
}
.my-course-search-bar .btn {
    background: linear-gradient(135deg,#e040a0,#7c3aed) !important;
    border: none !important;
    color: #fff !important;
    padding: 0 20px !important;
    height: 44px !important;
    border-radius: 0 25px 25px 0 !important;
}

/* Course card */
.mc-card {
    background: #fff;
    border-radius: 16px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 2px 12px rgba(11,24,48,0.08);
    overflow: hidden;
    transition: all 0.22s ease;
    margin-bottom: 24px;
    display: flex;
    flex-direction: column;
}
.mc-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 10px 32px rgba(11,24,48,0.14);
    border-color: rgba(224,64,160,0.2);
}

/* Thumbnail */
.mc-card .mc-thumb {
    position: relative;
    overflow: hidden;
    aspect-ratio: 16/9;
}
.mc-card .mc-thumb img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.35s ease;
    display: block;
}
.mc-card:hover .mc-thumb img { transform: scale(1.04); }

/* Card body */
.mc-card .mc-body {
    padding: 14px 16px 8px;
    flex: 1;
}
.mc-card .mc-title {
    font-size: 14px !important;
    font-weight: 700 !important;
    color: #1e293b !important;
    line-height: 1.4 !important;
    margin-bottom: 4px !important;
    text-decoration: none !important;
    display: block;
}
.mc-card .mc-title:hover { color: #e040a0 !important; }
.mc-card .mc-instructor {
    font-size: 12px !important;
    color: #64748b !important;
    margin-bottom: 10px !important;
    text-decoration: none !important;
    display: block;
}

/* Progress bar */
.mc-progress-wrap { margin-bottom: 10px; }
.mc-progress-label {
    display: flex;
    justify-content: space-between;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    margin-bottom: 5px;
}
.mc-progress-track {
    height: 7px;
    background: #e2e8f0;
    border-radius: 4px;
    overflow: hidden;
}
.mc-progress-fill {
    height: 100%;
    border-radius: 4px;
    background: linear-gradient(90deg, #e040a0, #7c3aed);
    transition: width 0.6s ease;
}
.mc-completed-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    background: rgba(16,185,129,0.1);
    color: #059669;
    font-size: 11px;
    font-weight: 700;
    padding: 3px 10px;
    border-radius: 20px;
    margin-bottom: 8px;
}

/* Rating */
.mc-card .rating {
    margin-bottom: 6px;
}
.mc-card .rating .fas.fa-star { color: #e2e8f0; font-size: 12px; }
.mc-card .rating .fas.fa-star.filled { color: #f5c85b; }
.mc-card .your-rating-text {
    font-size: 11px;
    color: #94a3b8;
    cursor: pointer;
    margin: 0;
    display: inline;
}

/* Action buttons row */
.mc-actions {
    display: flex;
    gap: 8px;
    padding: 10px 16px;
    border-top: 1px solid #f1f5f9;
    background: #fafafa;
}
.mc-btn {
    flex: 1;
    height: 36px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    transition: all 0.2s ease;
    border: 1.5px solid #e040a0;
    color: #e040a0 !important;
    background: transparent;
}
.mc-btn:hover {
    background: linear-gradient(135deg, #e040a0, #7c3aed) !important;
    border-color: transparent !important;
    color: #fff !important;
}
.mc-btn.solid {
    background: linear-gradient(135deg, #e040a0, #7c3aed);
    border-color: transparent;
    color: #fff !important;
}
.mc-btn.solid:hover { opacity: 0.88; transform: translateY(-1px); }

/* Certificate button */
.mc-cert-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    margin: 0 16px 14px;
    padding: 9px 0;
    background: linear-gradient(135deg, #e040a0, #7c3aed);
    color: #fff !important;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.2s ease;
    box-shadow: 0 4px 14px rgba(224,64,160,0.3);
}
.mc-cert-btn:hover {
    opacity: 0.88;
    transform: translateY(-1px);
    color: #fff !important;
}

/* Empty state */
.mc-empty {
    text-align: center;
    padding: 60px 20px;
    color: #94a3b8;
}
.mc-empty i { font-size: 48px; margin-bottom: 16px; display: block; }
.mc-empty h5 { font-size: 18px; font-weight: 700; color: #475569; margin-bottom: 8px; }
.mc-empty p { font-size: 14px; }
</style>

<!-- ── Page content ── -->
<div class="my-courses-page-wrap">
    <div class="container">

        <!-- Filter + Search -->
        <div class="row align-items-center mb-2">
            <div class="col-lg-6">
                <div class="my-course-filter-bar">
                    <span><?php echo get_phrase('filter_by'); ?></span>
                    <div class="btn-group">
                        <a class="btn btn-outline-secondary dropdown-toggle" href="#" data-toggle="dropdown">
                            <?php echo get_phrase('categories'); ?>
                        </a>
                        <div class="dropdown-menu">
                            <?php foreach ($categories as $category):
                                $cat = $this->crud_model->get_categories($category)->row_array(); ?>
                                <a class="dropdown-item" href="#" id="<?php echo $category; ?>"
                                   onclick="getCoursesByCategoryId(this.id)">
                                    <?php echo html_escape($cat['name']); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="btn-group">
                        <a href="<?php echo site_url('home/my_courses'); ?>" class="btn reset-btn">
                            <?php echo get_phrase('reset'); ?>
                        </a>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="my-course-search-bar">
                    <div class="input-group">
                        <input type="text" class="form-control"
                               placeholder="<?php echo get_phrase('search my course'); ?>"
                               onkeyup="getCoursesBySearchString(this.value)">
                        <div class="input-group-append">
                            <button class="btn" type="button"><i class="fas fa-search"></i></button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Course cards -->
        <div class="row" id="my_courses_area">
            <?php if (empty($my_courses)): ?>
                <div class="col-12">
                    <div class="mc-empty">
                        <i class="fas fa-graduation-cap"></i>
                        <h5>No courses yet</h5>
                        <p>You have not enrolled in any courses. <a href="<?php echo site_url('home/courses'); ?>">Browse courses</a></p>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($my_courses as $my_course):
                    $course_details     = $this->crud_model->get_course_by_id($my_course['course_id'])->row_array();
                    $instructor_details = $this->user_model->get_all_user($course_details['user_id'])->row_array();
                    $progress           = isset($progress_map[$my_course['course_id']]) ? (int)$progress_map[$my_course['course_id']] : 0;
                    $cert               = $this->analytics_model->get_certificate($user_id, $my_course['course_id']);
                ?>
                <div class="col-sm-6 col-lg-4 col-xl-3">
                    <div class="mc-card">

                        <!-- Thumbnail -->
                        <a href="<?php echo site_url('home/lesson/'.slugify($course_details['title']).'/'.$my_course['course_id']); ?>"
                           class="mc-thumb">
                            <img src="<?php echo $this->crud_model->get_course_thumbnail_url($my_course['course_id']); ?>"
                                 alt="<?php echo htmlspecialchars($course_details['title']); ?>">
                        </a>

                        <!-- Body -->
                        <div class="mc-body">

                            <!-- Title -->
                            <a href="<?php echo site_url('home/course/'.slugify($course_details['title']).'/'.$my_course['course_id']); ?>"
                               class="mc-title">
                                <?php echo ellipsis($course_details['title'], 45); ?>
                            </a>

                            <!-- Instructor -->
                            <a href="<?php echo site_url('home/instructor_page/'.$instructor_details['id']); ?>"
                               class="mc-instructor">
                                <?php echo html_escape($instructor_details['first_name']).' '.$instructor_details['last_name']; ?>
                            </a>

                            <!-- Progress bar -->
                            <div class="mc-progress-wrap">
                                <?php if ($progress >= 100): ?>
                                    <div class="mc-completed-badge">
                                        <i class="fas fa-check-circle"></i> Completed
                                    </div>
                                <?php endif; ?>
                                <div class="mc-progress-label">
                                    <span>Progress</span>
                                    <span><?php echo $progress; ?>%</span>
                                </div>
                                <div class="mc-progress-track">
                                    <div class="mc-progress-fill" style="width:<?php echo $progress; ?>%"></div>
                                </div>
                            </div>

                            <!-- Rating -->
                            <div class="rating your-rating-box"
                                 onclick="event.preventDefault();"
                                 data-toggle="modal"
                                 data-target="#EditRatingModal">
                                <?php
                                $get_my_rating = $this->crud_model->get_user_specific_rating('course', $my_course['course_id']);
                                $my_rating_value = (!empty($get_my_rating) && isset($get_my_rating['rating'])) ? (int)$get_my_rating['rating'] : 0;
                                for ($i = 1; $i < 6; $i++): ?>
                                    <i class="fas fa-star <?php if ($i <= $my_rating_value) echo 'filled'; ?>"></i>
                                <?php endfor; ?>
                                <p class="your-rating-text"
                                   id="<?php echo $my_course['course_id']; ?>"
                                   onclick="getCourseDetailsForRatingModal(this.id)">
                                    <span class="your"><?php echo get_phrase('your'); ?></span>
                                    <span class="edit"><?php echo get_phrase('edit'); ?></span>
                                    <?php echo get_phrase('rating'); ?>
                                </p>
                            </div>

                        </div><!-- end mc-body -->

                        <!-- Action buttons -->
                        <div class="mc-actions">
                            <a href="<?php echo site_url('home/course/'.slugify($course_details['title']).'/'.$my_course['course_id']); ?>"
                               class="mc-btn">
                                <?php echo get_phrase('course_detail'); ?>
                            </a>
                            <a href="<?php echo site_url('home/lesson/'.slugify($course_details['title']).'/'.$my_course['course_id']); ?>"
                               class="mc-btn solid">
                                <?php echo get_phrase('start_lesson'); ?>
                            </a>
                        </div>

                        <!-- Certificate button -->
                        <?php if ($cert): ?>
                            <a href="<?php echo site_url('home/certificate/'.$cert['token']); ?>"
                               target="_blank" class="mc-cert-btn">
                                <i class="fas fa-certificate"></i> Download Certificate
                            </a>
                        <?php elseif ($progress >= 100): ?>
                            <a href="<?php echo site_url('home/certificate/generate/'.$my_course['course_id']); ?>"
                               class="mc-cert-btn">
                                <i class="fas fa-award"></i> Get Certificate
                            </a>
                        <?php endif; ?>

                    </div><!-- end mc-card -->
                </div><!-- end col -->
                <?php endforeach; ?>
            <?php endif; ?>
        </div><!-- end #my_courses_area -->

    </div><!-- end container -->
</div><!-- end page wrap -->

<script type="text/javascript">
function getCoursesByCategoryId(category_id) {
    $.ajax({
        type: 'POST',
        url: '<?php echo site_url('home/my_courses_by_category'); ?>',
        data: { category_id: category_id },
        success: function(response) { $('#my_courses_area').html(response); }
    });
}
function getCoursesBySearchString(search_string) {
    $.ajax({
        type: 'POST',
        url: '<?php echo site_url('home/my_courses_by_search_string'); ?>',
        data: { search_string: search_string },
        success: function(response) { $('#my_courses_area').html(response); }
    });
}
function getCourseDetailsForRatingModal(course_id) {
    // Reset footer modal fields before populating
    $('#course_title_1').text('');
    $('#course_title_2').text('');
    $('input[name="rating"]').prop('checked', false);
    $('#review_of_a_course').val('');
    $('#course_id_for_rating').val(course_id);

    $.ajax({
        type: 'POST',
        url: '<?php echo site_url('home/get_course_details'); ?>',
        data: { course_id: course_id },
        success: function(response) {
            $('#course_title_1').text(response);
            $('#course_title_2').text(response);
            $('#course_thumbnail_1').attr('src', '<?php echo base_url().'uploads/thumbnails/course_thumbnails/'; ?>' + course_id + '.jpg');
            $('#course_thumbnail_2').attr('src', '<?php echo base_url().'uploads/thumbnails/course_thumbnails/'; ?>' + course_id + '.jpg');
        }
    });

    // Pre-fill existing rating if user has rated before
    $.ajax({
        type: 'POST',
        url: '<?php echo site_url('home/get_user_rating'); ?>',
        data: { course_id: course_id },
        success: function(data) {
            if (data && data.rating) {
                $('input[name="rating"][value="' + data.rating + '"]').prop('checked', true);
            }
            if (data && data.review) {
                $('#review_of_a_course').val(data.review);
            }
        }
    });
}

// Update the star icons on the course card after a successful review
function updateCardStars(courseId, rating) {
    var ratingBox = $('[id="' + courseId + '"]').closest('.your-rating-box');
    ratingBox.find('.fas.fa-star').each(function(i) {
        if (i < rating) {
            $(this).addClass('filled');
        } else {
            $(this).removeClass('filled');
        }
    });
}
</script>