<!-- application/views/backend/admin/plan_form.php -->
<div class="row">
    <div class="col-xl-12">
        <div class="card">
            <div class="card-body">
                <h4 class="page-title">
                    <i class="mdi mdi-crown title_icon"></i>
                    <?php echo ($action === 'add') ? 'Add Subscription Plan' : 'Edit Plan'; ?>
                    <a href="<?php echo site_url('admin/subscription_plans'); ?>"
                       class="btn btn-outline-secondary btn-rounded alignToTitle">
                        <i class="mdi mdi-arrow-left"></i> Back
                    </a>
                </h4>
            </div>
        </div>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-xl-6">
        <div class="card">
            <div class="card-body">
                <form class="required-form"
                      action="<?php echo site_url('admin/plan_form/'.$action.($action==='edit'?'/'.$plan_id:'')); ?>"
                      method="post">
                    <input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>"
                           value="<?php echo $this->security->get_csrf_hash(); ?>">

                    <div class="form-group">
                        <label>Plan Title *</label>
                        <input type="text" name="title" class="form-control"
                               value="<?php echo htmlspecialchars($plan['title'] ?? ''); ?>"
                               placeholder="e.g. Monthly Pro" required>
                    </div>

                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="3"><?php echo htmlspecialchars($plan['description'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>Price *</label>
                        <input type="number" name="price" class="form-control" step="0.01" min="0"
                               value="<?php echo $plan['price'] ?? ''; ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Duration (Days) *</label>
                        <select name="duration_days" class="form-control select2">
                            <option value="30"  <?php if(($plan['duration_days']??30)==30)  echo 'selected'; ?>>Monthly (30 days)</option>
                            <option value="90"  <?php if(($plan['duration_days']??30)==90)  echo 'selected'; ?>>Quarterly (90 days)</option>
                            <option value="180" <?php if(($plan['duration_days']??30)==180) echo 'selected'; ?>>Half-Yearly (180 days)</option>
                            <option value="365" <?php if(($plan['duration_days']??30)==365) echo 'selected'; ?>>Yearly (365 days)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Access Type</label>
                        <select name="access_type" class="form-control select2">
                            <option value="all"      <?php if(($plan['access_type']??'all')==='all')      echo 'selected'; ?>>All Courses</option>
                            <option value="selected" <?php if(($plan['access_type']??'all')==='selected') echo 'selected'; ?>>Selected Courses</option>
                        </select>
                    </div>

                    <?php if ($action === 'edit'): ?>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="is_active" class="form-control select2">
                            <option value="1" <?php if(($plan['is_active']??1)==1) echo 'selected'; ?>>Active</option>
                            <option value="0" <?php if(($plan['is_active']??1)==0) echo 'selected'; ?>>Inactive</option>
                        </select>
                    </div>
                    <?php endif; ?>

                    <button type="submit" class="btn btn-primary">
                        <i class="mdi mdi-content-save mr-1"></i>
                        <?php echo ($action === 'add') ? 'Create Plan' : 'Update Plan'; ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>