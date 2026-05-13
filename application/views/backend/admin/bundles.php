<!-- application/views/backend/admin/bundles.php -->
<div class="row">
    <div class="col-xl-12">
        <div class="card">
            <div class="card-body">
                <h4 class="page-title">
                    <i class="mdi mdi-package-variant title_icon"></i> Course Bundles
                    <a href="<?php echo site_url('admin/bundle_form/add'); ?>"
                       class="btn btn-outline-primary btn-rounded alignToTitle">
                        <i class="mdi mdi-plus"></i> Add New Bundle
                    </a>
                </h4>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <?php foreach ($bundles as $bundle): ?>
    <div class="col-md-6 col-xl-4">
        <div class="card">
            <?php if (!empty($bundle['thumbnail'])): ?>
                <img class="card-img-top"
                     src="<?php echo base_url('uploads/thumbnails/bundle_thumbnails/'.$bundle['thumbnail']); ?>"
                     style="height:160px;object-fit:cover;" alt="">
            <?php endif; ?>
            <div class="card-body">
                <h5 class="card-title mb-1"><?php echo htmlspecialchars($bundle['title']); ?></h5>
                <p class="text-muted mb-2" style="font-size:13px;"><?php echo htmlspecialchars($bundle['description']); ?></p>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <strong style="font-size:18px;color:#e040a0;"><?php echo currency($bundle['price']); ?></strong>
                    <span class="badge <?php echo $bundle['is_active'] ? 'badge-success-lighten' : 'badge-danger-lighten'; ?>">
                        <?php echo $bundle['is_active'] ? 'Active' : 'Inactive'; ?>
                    </span>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?php echo site_url('admin/bundle_form/edit/'.$bundle['id']); ?>"
                       class="btn btn-outline-info btn-sm flex-fill text-center">
                        <i class="mdi mdi-pencil mr-1"></i>Edit
                    </a>
                    <a href="#"
                       onclick="confirm_modal('<?php echo site_url('admin/bundle_delete/'.$bundle['id']); ?>');"
                       class="btn btn-outline-danger btn-sm flex-fill text-center">
                        <i class="mdi mdi-delete mr-1"></i>Delete
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    <?php if (empty($bundles)): ?>
        <div class="col-12">
            <div class="card"><div class="card-body text-center text-muted py-5">
                No bundles created yet. <a href="<?php echo site_url('admin/bundle_form/add'); ?>">Create one</a>
            </div></div>
        </div>
    <?php endif; ?>
</div>