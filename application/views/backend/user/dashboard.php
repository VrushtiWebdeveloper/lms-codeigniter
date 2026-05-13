<?php
/*
 * views/backend/user/index.php
 *
 * WHY THIS FILE IS NEEDED:
 * backend/index.php (the shared layout) uses:
 *   include $logged_in_user_role . '/' . $page_name . '.php';
 *
 * When an instructor's session role = 'User' (strtolower = 'user')
 * and page_name is not set (or = 'index'), PHP tries to include:
 *   views/backend/user/index.php
 * This file did not exist → "Unable to load the requested file" crash.
 *
 * Fix: This file acts as the instructor dashboard.
 * It shows course/lesson/revenue summary stats and links to key pages.
 */

$instructor_id = $this->session->userdata('user_id');

// Stats for this instructor only
$my_courses    = $this->crud_model->get_courses_by_user_id($instructor_id);
$active_count  = $my_courses['active']->num_rows();
$pending_count = $my_courses['pending']->num_rows();
$draft_count   = $my_courses['draft']->num_rows();

// Count total lessons across instructor's courses
$all_course_ids = array();
foreach (array_merge(
    $my_courses['active']->result_array(),
    $my_courses['pending']->result_array(),
    $my_courses['draft']->result_array()
) as $c) {
    $all_course_ids[] = $c['id'];
}
$lesson_count = 0;
if (!empty($all_course_ids)) {
    $this->db->where_in('course_id', $all_course_ids);
    $lesson_count = $this->db->count_all_results('lesson');
}

// Enrolment count across instructor's courses
$enrol_count = 0;
if (!empty($all_course_ids)) {
    $this->db->where_in('course_id', $all_course_ids);
    $enrol_count = $this->db->count_all_results('enrol');
}

// Total revenue earned (paid)
$revenue_total = 0;
if (!empty($all_course_ids)) {
    $this->db->select_sum('instructor_revenue');
    $this->db->where_in('course_id', $all_course_ids);
    $revenue_total = $this->db->get('payment')->row()->instructor_revenue ?? 0;
}

// Unpaid revenue
$unpaid_total = 0;
if (!empty($all_course_ids)) {
    $this->db->select_sum('instructor_revenue');
    $this->db->where_in('course_id', $all_course_ids);
    $this->db->where('instructor_payment_status', 0);
    $unpaid_total = $this->db->get('payment')->row()->instructor_revenue ?? 0;
}
?>

<div class="row">
    <div class="col-xl-12">
        <div class="card">
            <div class="card-body">
                <h4 class="page-title">
                    <i class="mdi mdi-view-dashboard title_icon"></i>
                    <?php echo get_phrase('instructor_dashboard'); ?>
                </h4>
            </div>
        </div>
    </div>
</div>

<!-- ── Stats row ─────────────────────────────────────────────────────────── -->
<div class="row">
    <div class="col-12">
        <div class="card widget-inline">
            <div class="card-body p-0">
                <div class="row no-gutters">

                    <div class="col-sm-6 col-xl-3">
                        <a href="<?php echo site_url('user/courses'); ?>" class="text-secondary">
                            <div class="card shadow-none m-0">
                                <div class="card-body text-center">
                                    <i class="dripicons-archive text-muted" style="font-size:24px;"></i>
                                    <h3><?php echo $active_count + $pending_count; ?></h3>
                                    <p class="text-muted font-15 mb-0"><?php echo get_phrase('my_courses'); ?></p>
                                </div>
                            </div>
                        </a>
                    </div>

                    <div class="col-sm-6 col-xl-3">
                        <a href="<?php echo site_url('user/courses'); ?>" class="text-secondary">
                            <div class="card shadow-none m-0 border-left">
                                <div class="card-body text-center">
                                    <i class="dripicons-camcorder text-muted" style="font-size:24px;"></i>
                                    <h3><?php echo $lesson_count; ?></h3>
                                    <p class="text-muted font-15 mb-0"><?php echo get_phrase('number_of_lessons'); ?></p>
                                </div>
                            </div>
                        </a>
                    </div>

                    <div class="col-sm-6 col-xl-3">
                        <a href="<?php echo site_url('user/instructor_revenue'); ?>" class="text-secondary">
                            <div class="card shadow-none m-0 border-left">
                                <div class="card-body text-center">
                                    <i class="dripicons-network-3 text-muted" style="font-size:24px;"></i>
                                    <h3><?php echo $enrol_count; ?></h3>
                                    <p class="text-muted font-15 mb-0"><?php echo get_phrase('number_of_enrolment'); ?></p>
                                </div>
                            </div>
                        </a>
                    </div>

                    <div class="col-sm-6 col-xl-3">
                        <a href="<?php echo site_url('user/instructor_revenue'); ?>" class="text-secondary">
                            <div class="card shadow-none m-0 border-left">
                                <div class="card-body text-center">
                                    <i class="dripicons-wallet text-muted" style="font-size:24px;"></i>
                                    <h3><?php echo currency($revenue_total); ?></h3>
                                    <p class="text-muted font-15 mb-0"><?php echo get_phrase('total_revenue'); ?></p>
                                </div>
                            </div>
                        </a>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<!-- ── Course overview + Unpaid revenue ──────────────────────────────────── -->
<div class="row">

    <div class="col-xl-4">
        <div class="card">
            <div class="card-body">
                <h4 class="header-title mb-4"><?php echo get_phrase('course_overview'); ?></h4>
                <div class="my-4 chartjs-chart" style="height:202px;">
                    <canvas id="instructor-course-chart"></canvas>
                </div>
                <div class="row text-center mt-2 py-2">
                    <div class="col-4">
                        <i class="mdi mdi-trending-up text-success mt-3 h3"></i>
                        <h3 class="font-weight-normal"><?php echo $active_count; ?></h3>
                        <p class="text-muted mb-0"><?php echo get_phrase('active_courses'); ?></p>
                    </div>
                    <div class="col-4">
                        <i class="mdi mdi-trending-down text-warning mt-3 h3"></i>
                        <h3 class="font-weight-normal"><?php echo $pending_count; ?></h3>
                        <p class="text-muted mb-0"><?php echo get_phrase('pending_courses'); ?></p>
                    </div>
                    <div class="col-4">
                        <i class="mdi mdi-pencil-box-outline text-info mt-3 h3"></i>
                        <h3 class="font-weight-normal"><?php echo $draft_count; ?></h3>
                        <p class="text-muted mb-0"><?php echo get_phrase('draft'); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-8">
        <div class="card">
            <div class="card-body">
                <h4 class="header-title mb-3">
                    <?php echo get_phrase('unpaid_instructor_revenues'); ?>
                    <?php if ($unpaid_total > 0): ?>
                        <span class="badge badge-warning ml-2"><?php echo currency($unpaid_total); ?></span>
                    <?php endif; ?>
                </h4>
                <div class="table-responsive">
                    <table class="table table-centered table-hover mb-0">
                        <thead>
                            <tr>
                                <th><?php echo get_phrase('course_title'); ?></th>
                                <th><?php echo get_phrase('student'); ?></th>
                                <th><?php echo get_phrase('instructor_revenue'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if (!empty($all_course_ids)) {
                                $this->db->where_in('course_id', $all_course_ids);
                                $this->db->where('instructor_payment_status', 0);
                                $this->db->where('instructor_revenue >', 0);
                                $unpaid_rows = $this->db->get('payment')->result_array();
                            } else {
                                $unpaid_rows = array();
                            }
                            if (empty($unpaid_rows)):
                            ?>
                            <tr>
                                <td colspan="3" class="text-center text-muted py-3">
                                    <i class="mdi mdi-check-circle text-success" style="font-size:20px;"></i>
                                    &nbsp; <?php echo get_phrase('no_unpaid_revenues'); ?>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($unpaid_rows as $row):
                                $c = $this->crud_model->get_course_by_id($row['course_id'])->row_array();
                                $s = $this->user_model->get_all_user($row['user_id'])->row_array();
                            ?>
                            <tr>
                                <td>
                                    <h5 class="font-14 my-1">
                                        <a href="<?php echo site_url('home/course/'.slugify($c['title']).'/'.$c['id']); ?>"
                                           class="text-body" target="_blank">
                                            <?php echo htmlspecialchars($c['title']); ?>
                                        </a>
                                    </h5>
                                </td>
                                <td>
                                    <span class="text-body">
                                        <?php echo htmlspecialchars($s['first_name'].' '.$s['last_name']); ?>
                                    </span>
                                </td>
                                <td>
                                    <strong><?php echo currency($row['instructor_revenue']); ?></strong>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- ── Quick action buttons ───────────────────────────────────────────────── -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <h4 class="header-title mb-3"><?php echo get_phrase('quick_actions'); ?></h4>
                <?php if ($this->session->userdata('role_id') == 1): ?>
                <a href="<?php echo site_url('user/course_form/add_course'); ?>"
                   class="btn btn-primary mr-2">
                    <i class="mdi mdi-plus"></i> <?php echo get_phrase('add_new_course'); ?>
                </a>
                <?php endif; ?>
                <a href="<?php echo site_url('user/courses'); ?>"
                   class="btn btn-outline-secondary mr-2">
                    <i class="mdi mdi-book-open-variant"></i> <?php echo get_phrase('my_courses'); ?>
                </a>
                <a href="<?php echo site_url('user/instructor_revenue'); ?>"
                   class="btn btn-outline-success">
                    <i class="mdi mdi-currency-usd"></i> <?php echo get_phrase('my_revenue'); ?>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- ── Mini doughnut chart for course status ─────────────────────────────── -->
<script type="text/javascript">
$(document).ready(function () {
    if (typeof Chart !== 'undefined' && $('#instructor-course-chart').length) {
        var ctx = document.getElementById('instructor-course-chart').getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: [
                    '<?php echo addslashes(get_phrase("active_courses")); ?>',
                    '<?php echo addslashes(get_phrase("pending_courses")); ?>',
                    '<?php echo addslashes(get_phrase("draft")); ?>'
                ],
                datasets: [{
                    data: [<?php echo (int)$active_count; ?>, <?php echo (int)$pending_count; ?>, <?php echo (int)$draft_count; ?>],
                    backgroundColor: ['#0acf97', '#FFC107', '#727cf5'],
                    borderColor: 'transparent',
                    borderWidth: 2
                }]
            },
            options: {
                maintainAspectRatio: false,
                cutoutPercentage: 80,
                legend: { display: false }
            }
        });
    }
});
</script>