<!-- application/views/backend/admin/analytics.php -->
<div class="row">
    <div class="col-xl-12">
        <div class="card">
            <div class="card-body">
                <h4 class="page-title">
                    <i class="mdi mdi-chart-bar title_icon"></i> Analytics
                </h4>
            </div>
        </div>
    </div>
</div>

<?php
    $total_users   = $this->db->count_all('users');
    $total_courses = $this->db->count_all('course');
    $total_enrols  = $this->db->count_all('enrol');
    $total_revenue = $this->db->select_sum('amount')->get('payment')->row()->amount;
    $total_revenue = $total_revenue ? $total_revenue : 0;
?>

<div class="row">
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <i class="mdi mdi-account-group" style="font-size:32px;color:#6c5dd3;"></i>
                <h3 class="mt-2 mb-0"><?php echo $total_users; ?></h3>
                <p class="text-muted">Total Users</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <i class="mdi mdi-book-open-variant" style="font-size:32px;color:#00b8d4;"></i>
                <h3 class="mt-2 mb-0"><?php echo $total_courses; ?></h3>
                <p class="text-muted">Total Courses</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <i class="mdi mdi-school" style="font-size:32px;color:#ff9800;"></i>
                <h3 class="mt-2 mb-0"><?php echo $total_enrols; ?></h3>
                <p class="text-muted">Total Enrolments</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <i class="mdi mdi-currency-usd" style="font-size:32px;color:#4caf50;"></i>
                <h3 class="mt-2 mb-0"><?php echo currency(number_format($total_revenue, 2)); ?></h3>
                <p class="text-muted">Total Revenue</p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-3">Top Enrolled Courses</h5>
                <table class="table table-sm">
                    <thead><tr><th>Course</th><th>Enrolments</th></tr></thead>
                    <tbody>
                        <?php
                        $top_courses = $this->db->select('course_id, COUNT(*) as total')
                            ->group_by('course_id')->order_by('total', 'DESC')
                            ->limit(5)->get('enrol')->result_array();
                        foreach ($top_courses as $row):
                            $course = $this->db->get_where('course', array('id' => $row['course_id']))->row_array();
                        ?>
                        <tr>
                            <td><?php echo !empty($course) ? htmlspecialchars($course['title']) : 'N/A'; ?></td>
                            <td><span class="badge badge-primary-lighten"><?php echo $row['total']; ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($top_courses)): ?>
                        <tr><td colspan="2" class="text-center text-muted">No enrolments yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-3">Recent Payments</h5>
                <table class="table table-sm">
                    <thead><tr><th>User</th><th>Amount</th><th>Date</th></tr></thead>
                    <tbody>
                        <?php
                        $payments = $this->db->order_by('id', 'DESC')->limit(5)->get('payment')->result_array();
                        foreach ($payments as $pay):
                            $user = $this->db->get_where('users', array('id' => $pay['user_id']))->row_array();
                        ?>
                        <tr>
                            <td><?php echo !empty($user) ? htmlspecialchars($user['first_name'].' '.$user['last_name']) : 'N/A'; ?></td>
                            <td><?php echo currency($pay['amount']); ?></td>
                            <td><?php echo date('d M Y', $pay['date_added']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($payments)): ?>
                        <tr><td colspan="3" class="text-center text-muted">No payments yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>