<!-- application/views/backend/admin/coupons.php -->
<div class="row">
    <div class="col-xl-12">
        <div class="card">
            <div class="card-body">
                <h4 class="page-title">
                    <i class="mdi mdi-tag title_icon"></i> Coupon Codes
                    <a href="<?php echo site_url('admin/coupon_form/add'); ?>"
                       class="btn btn-outline-primary btn-rounded alignToTitle">
                        <i class="mdi mdi-plus"></i> Add New Coupon
                    </a>
                </h4>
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
                            <th>Code</th>
                            <th>Discount</th>
                            <th>Min Amount</th>
                            <th>Uses</th>
                            <th>Expiry</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($coupons)): ?>
                        <?php foreach ($coupons as $i => $coupon): ?>
                        <tr>
                            <td><?php echo $i + 1; ?></td>
                            <td><strong><?php echo htmlspecialchars($coupon['code']); ?></strong></td>
                            <td>
                                <?php if (isset($coupon['type']) && $coupon['type'] == 'fixed'): ?>
                                    <?php echo currency($coupon['value']); ?>
                                <?php else: ?>
                                    <?php echo number_format($coupon['value'], 2); ?>%
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php echo isset($coupon['min_amount']) && $coupon['min_amount'] > 0
                                    ? currency($coupon['min_amount'])
                                    : '-'; ?>
                            </td>
                            <td>
                                <?php echo $coupon['used_count']; ?>
                                /
                                <?php echo $coupon['max_uses'] == 0 ? '∞' : $coupon['max_uses']; ?>
                            </td>
                            <td><?php echo !empty($coupon['expiry_date']) ? $coupon['expiry_date'] : 'No Expiry'; ?></td>
                            <td>
                                <?php if ($coupon['is_active']): ?>
                                    <span class="badge badge-success-lighten">Active</span>
                                <?php else: ?>
                                    <span class="badge badge-danger-lighten">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="<?php echo site_url('admin/coupon_form/edit/'.$coupon['id']); ?>"
                                   class="btn btn-outline-info btn-sm">
                                    <i class="mdi mdi-pencil"></i> Edit
                                </a>
                                <a href="#"
                                   onclick="confirm_modal('<?php echo site_url('admin/coupon_delete/'.$coupon['id']); ?>');"
                                   class="btn btn-outline-danger btn-sm">
                                    <i class="mdi mdi-delete"></i> Delete
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                No coupons yet.
                                <a href="<?php echo site_url('admin/coupon_form/add'); ?>">Create your first coupon</a>.
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>