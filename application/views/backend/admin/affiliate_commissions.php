<!-- application/views/backend/admin/affiliate_commissions.php -->
<div class="row">
    <div class="col-xl-12">
        <div class="card">
            <div class="card-body">
                <h4 class="page-title">
                    <i class="mdi mdi-account-network title_icon"></i> Affiliate Commissions
                </h4>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-body text-center">
                <h4 class="text-primary"><?php echo $this->db->count_all('affiliate_commissions'); ?></h4>
                <p class="text-muted mb-0">Total Commissions</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-body text-center">
                <h4 class="text-warning"><?php echo $this->db->get_where('affiliate_commissions', array('status' => 'pending'))->num_rows(); ?></h4>
                <p class="text-muted mb-0">Pending</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-body text-center">
                <h4 class="text-success"><?php echo $this->db->get_where('affiliate_commissions', array('status' => 'paid'))->num_rows(); ?></h4>
                <p class="text-muted mb-0">Paid</p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-body">
                <table class="table table-hover" id="example3">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Referrer</th>
                            <th>Referred User</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $commissions = $this->db->order_by('id', 'DESC')->get('affiliate_commissions')->result_array();
                        if (!empty($commissions)):
                        foreach ($commissions as $i => $commission):
                            $referrer = $this->db->get_where('users', array('id' => $commission['referrer_user_id']))->row_array();
                            $referred = $this->db->get_where('users', array('id' => $commission['referred_user_id']))->row_array();
                        ?>
                        <tr>
                            <td><?php echo $i + 1; ?></td>
                            <td><?php echo !empty($referrer) ? htmlspecialchars($referrer['first_name'].' '.$referrer['last_name']) : 'N/A'; ?></td>
                            <td><?php echo !empty($referred) ? htmlspecialchars($referred['first_name'].' '.$referred['last_name']) : 'N/A'; ?></td>
                            <td><?php echo currency($commission['amount']); ?></td>
                            <td>
                                <?php if ($commission['status'] == 'paid'): ?>
                                    <span class="badge badge-success-lighten">Paid</span>
                                <?php else: ?>
                                    <span class="badge badge-warning-lighten">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('d M Y', strtotime($commission['created_at'])); ?></td>
                            <td>
                                <?php if ($commission['status'] == 'pending'): ?>
                                <a href="<?php echo site_url('admin/mark_commission_paid/'.$commission['id']); ?>"
                                   class="btn btn-outline-success btn-sm">
                                    <i class="mdi mdi-check"></i> Mark Paid
                                </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No affiliate commissions recorded yet.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>