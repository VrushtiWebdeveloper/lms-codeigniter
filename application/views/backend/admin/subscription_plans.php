<!-- application/views/backend/admin/subscription_plans.php -->
<div class="row">
    <div class="col-xl-12">
        <div class="card">
            <div class="card-body">
                <h4 class="page-title">
                    <i class="mdi mdi-crown title_icon"></i> Subscription Plans
                    <a href="<?php echo site_url('admin/plan_form/add'); ?>"
                       class="btn btn-outline-primary btn-rounded alignToTitle">
                        <i class="mdi mdi-plus"></i> Add New Plan
                    </a>
                </h4>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <?php foreach ($plans as $plan): ?>
    <div class="col-md-6 col-xl-4">
        <div class="card" style="border-top: 4px solid #e040a0;">
            <div class="card-body text-center">
                <h4 class="mb-1"><?php echo htmlspecialchars($plan['title']); ?></h4>
                <div style="font-size:32px;font-weight:800;color:#e040a0;margin:10px 0;">
                    <?php echo currency($plan['price']); ?>
                </div>
                <div class="text-muted mb-2"><?php echo $plan['duration_days']; ?> days</div>
                <p class="text-muted mb-3" style="font-size:13px;"><?php echo htmlspecialchars($plan['description']); ?></p>
                <span class="badge <?php echo $plan['is_active'] ? 'badge-success-lighten' : 'badge-danger-lighten'; ?> mb-3">
                    <?php echo $plan['is_active'] ? 'Active' : 'Inactive'; ?>
                </span>
                <div class="d-flex gap-2 justify-content-center">
                    <a href="<?php echo site_url('admin/plan_form/edit/'.$plan['id']); ?>"
                       class="btn btn-outline-info btn-sm">
                        <i class="mdi mdi-pencil mr-1"></i>Edit
                    </a>
                    <a href="#"
                       onclick="confirm_modal('<?php echo site_url('admin/plan_delete/'.$plan['id']); ?>');"
                       class="btn btn-outline-danger btn-sm">
                        <i class="mdi mdi-delete mr-1"></i>Delete
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    <?php if (empty($plans)): ?>
        <div class="col-12">
            <div class="card"><div class="card-body text-center text-muted py-5">
                No plans yet. <a href="<?php echo site_url('admin/plan_form/add'); ?>">Create one</a>
            </div></div>
        </div>
    <?php endif; ?>
</div>