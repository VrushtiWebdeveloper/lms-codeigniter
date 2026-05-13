<!-- application/views/backend/admin/coupon_form.php -->
<div class="row">
    <div class="col-xl-12">
        <div class="card">
            <div class="card-body">
                <h4 class="page-title">
                    <i class="mdi mdi-tag title_icon"></i>
                    <?php echo ($action === 'add') ? 'Add New Coupon' : 'Edit Coupon'; ?>
                    <a href="<?php echo site_url('admin/coupons'); ?>"
                       class="btn btn-outline-secondary btn-rounded alignToTitle">
                        <i class="mdi mdi-arrow-left"></i> Back
                    </a>
                </h4>
            </div>
        </div>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-xl-7">
        <div class="card">
            <div class="card-body">
                <form class="required-form"
                      action="<?php echo site_url('admin/coupon_form/'.$action.($action==='edit'?'/'.$coupon_id:'')); ?>"
                      method="post">
                    <input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>"
                           value="<?php echo $this->security->get_csrf_hash(); ?>">

                    <div class="form-group">
                        <label>Coupon Code *</label>
                        <input type="text" name="code" class="form-control"
                               value="<?php echo htmlspecialchars($coupon['code'] ?? ''); ?>"
                               placeholder="e.g. SAVE20" style="text-transform:uppercase;" required>
                        <small class="text-muted">Will be stored in uppercase automatically.</small>
                    </div>

                    <div class="form-group">
                        <label>Discount Type *</label>
                        <select name="type" class="form-control select2" required>
                            <option value="percent" <?php if(($coupon['type']??'')=='percent') echo 'selected'; ?>>Percentage (%)</option>
                            <option value="fixed"   <?php if(($coupon['type']??'')=='fixed')   echo 'selected'; ?>>Fixed Amount</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Discount Value *</label>
                        <input type="number" name="value" class="form-control" step="0.01" min="0"
                               value="<?php echo $coupon['value'] ?? ''; ?>"
                               placeholder="e.g. 20 for 20% or 10 for $10" required>
                    </div>

                    <div class="form-group">
                        <label>Minimum Cart Amount</label>
                        <input type="number" name="min_amount" class="form-control" step="0.01" min="0"
                               value="<?php echo $coupon['min_amount'] ?? 0; ?>"
                               placeholder="0 = no minimum">
                    </div>

                    <div class="form-group">
                        <label>Max Uses</label>
                        <input type="number" name="max_uses" class="form-control" min="0"
                               value="<?php echo $coupon['max_uses'] ?? 0; ?>"
                               placeholder="0 = unlimited">
                    </div>

                    <div class="form-group">
                        <label>Expiry Date</label>
                        <input type="date" name="expiry_date" class="form-control"
                               value="<?php echo $coupon['expiry_date'] ?? ''; ?>">
                        <small class="text-muted">Leave blank for no expiry.</small>
                    </div>

                    <?php if ($action === 'edit'): ?>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="is_active" class="form-control select2">
                            <option value="1" <?php if(($coupon['is_active']??1)==1) echo 'selected'; ?>>Active</option>
                            <option value="0" <?php if(($coupon['is_active']??1)==0) echo 'selected'; ?>>Inactive</option>
                        </select>
                    </div>
                    <?php endif; ?>

                    <button type="submit" class="btn btn-primary">
                        <i class="mdi mdi-content-save mr-1"></i>
                        <?php echo ($action === 'add') ? 'Create Coupon' : 'Update Coupon'; ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>