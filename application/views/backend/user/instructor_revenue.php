<!-- start page title -->
<div class="row ">
    <div class="col-xl-12">
        <div class="card">
            <div class="card-body">
                <h4 class="page-title">
                    <i class="mdi mdi-apple-keyboard-command title_icon"></i>
                    <?php echo get_phrase('instructor_revenue'); ?>
                </h4>
            </div>
        </div>
    </div>
</div>

<!-- Feature 5: Monthly Earnings Chart -->
<div class="row">
    <div class="col-xl-12">
        <div class="card">
            <div class="card-body">
                <h4 class="mb-3 header-title"><?php echo get_phrase('monthly_earnings_trend'); ?></h4>
                <canvas id="earningsChart" height="80"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-xl-12">
        <div class="card">
            <div class="card-body">
                <h4 class="mb-3 header-title"><?php echo get_phrase('instructor_revenue'); ?></h4>

                <!-- Date range filter -->
                <div class="row justify-content-md-center">
                    <div class="col-xl-6">
                        <form class="form-inline" action="<?php echo site_url('user/instructor_revenue/filter_by_date_range'); ?>" method="get">
                            <div class="col-xl-10">
                                <div class="form-group">
                                    <div id="reportrange" class="form-control"
                                         data-toggle="date-picker-range"
                                         data-target-display="#selectedValue"
                                         data-cancel-class="btn-light"
                                         style="width: 100%;">
                                        <i class="mdi mdi-calendar"></i>&nbsp;
                                        <span id="selectedValue">
                                            <?php echo date("F d, Y", $timestamp_start) . " - " . date("F d, Y", $timestamp_end); ?>
                                        </span>
                                        <i class="mdi mdi-menu-down"></i>
                                    </div>
                                    <input id="date_range" type="hidden" name="date_range"
                                           value="<?php echo date("d F, Y", $timestamp_start) . " - " . date("d F, Y", $timestamp_end); ?>">
                                </div>
                            </div>
                            <div class="col-xl-2">
                                <button type="submit" class="btn btn-info" id="submit-button"
                                        onclick="update_date_range();">
                                    <?php echo get_phrase('filter'); ?>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Revenue table -->
                <div class="table-responsive-sm mt-4">
                    <table class="table table-striped table-centered mb-0">
                        <thead>
                            <tr>
                                <th><?php echo get_phrase('enrolled_course'); ?></th>
                                <th><?php echo get_phrase('instructor_revenue'); ?></th>
                                <th><?php echo get_phrase('status'); ?></th>
                                <th><?php echo get_phrase('option'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($payment_history)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted">
                                        <?php echo get_phrase('no_data_found'); ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($payment_history as $payment):
                                    $course_data = $this->db->get_where('course', array('id' => $payment['course_id']))->row_array();
                                    if (empty($course_data)) continue;
                                ?>
                                <tr>
                                    <td>
                                        <strong>
                                            <a href="<?php echo site_url('home/course/' . slugify($course_data['title']) . '/' . $course_data['id']); ?>"
                                               target="_blank">
                                                <?php echo ellipsis($course_data['title']); ?>
                                            </a>
                                        </strong><br>
                                        <small class="text-muted">
                                            <?php echo get_phrase('enrolment_date') . ': ' . date('D, d-M-Y', $payment['date_added']); ?>
                                        </small>
                                    </td>
                                    <td>
                                        <?php echo currency($payment['instructor_revenue']); ?><br>
                                        <small class="text-muted">
                                            <?php echo get_phrase('total_amount') . ': ' . currency($payment['amount']); ?>
                                        </small>
                                    </td>
                                    <td style="text-align: center;">
                                        <?php if ($payment['instructor_payment_status'] == 0): ?>
                                            <div class="badge badge-danger"><?php echo get_phrase('pending'); ?></div>
                                        <?php elseif ($payment['instructor_payment_status'] == 1): ?>
                                            <div class="badge badge-success"><?php echo get_phrase('paid'); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <a href="<?php echo site_url('user/invoice/' . $payment['id']); ?>"
                                           class="btn btn-outline-primary btn-rounded btn-sm">
                                            <i class="mdi mdi-printer-settings"></i>
                                        </a>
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

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script type="text/javascript">
function update_date_range() {
    var x = $("#selectedValue").html();
    $("#date_range").val(x);
}

// Feature 5: Render the monthly earnings trend chart
(function () {
    var labels  = <?php echo json_encode(array_column($monthly_earnings, 'label')); ?>;
    var amounts = <?php echo json_encode(array_column($monthly_earnings, 'amount')); ?>;

    new Chart(document.getElementById('earningsChart'), {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: '<?php echo get_phrase("earnings"); ?>',
                data: amounts,
                borderColor: '#7c3aed',
                backgroundColor: 'rgba(124,58,237,0.08)',
                borderWidth: 2,
                fill: true,
                tension: 0.35,
                pointRadius: 4,
                pointBackgroundColor: '#7c3aed'
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(ctx) {
                            return ' ' + ctx.parsed.y.toFixed(2);
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) { return value.toFixed(2); }
                    }
                }
            }
        }
    });
}());
</script>