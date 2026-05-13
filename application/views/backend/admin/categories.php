<!-- Page title -->
<div class="row">
    <div class="col-xl-12">
        <div class="card">
            <div class="card-body">
                <h4 class="page-title">
                    <i class="mdi mdi-apple-keyboard-command title_icon"></i>
                    <?php echo get_phrase('categories'); ?>
                    <a href="<?php echo site_url('admin/category_form/add_category'); ?>"
                       class="btn btn-outline-primary btn-rounded alignToTitle">
                        <i class="mdi mdi-plus"></i> <?php echo get_phrase('add_new_category'); ?>
                    </a>
                </h4>
            </div>
        </div>
    </div>
</div>

<!-- Category cards -->
<div class="row">
    <?php foreach ($categories->result_array() as $category):
        if ($category['parent'] > 0) continue;
        $sub_categories = $this->crud_model->get_sub_categories($category['id']);
    ?>

    <div class="col-md-6 col-lg-6 col-xl-4">
        <div class="card d-block category-card">

            <!-- Thumbnail -->
            <img class="card-img-top"
                 src="<?php echo base_url('uploads/thumbnails/category_thumbnails/'.$category['thumbnail']); ?>"
                 alt="<?php echo htmlspecialchars($category['name']); ?>"
                 style="height:180px; object-fit:cover;">

            <!-- Category name + sub count -->
            <div class="card-body pb-2">
                <h4 class="card-title mb-1">
                    <i class="<?php echo $category['font_awesome_class']; ?>"></i>
                    <?php echo htmlspecialchars($category['name']); ?>
                </h4>
                <small class="text-muted" style="font-style:italic;">
                    <?php echo count($sub_categories).' '.get_phrase('sub_categories'); ?>
                </small>
            </div>

            <!-- Sub-categories list -->
            <?php if (count($sub_categories) > 0): ?>
            <ul class="list-group list-group-flush">
                <?php foreach ($sub_categories as $sub): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center py-2">
                    <span>
                        <i class="<?php echo $sub['font_awesome_class']; ?>"></i>
                        <?php echo htmlspecialchars($sub['name']); ?>
                    </span>
                    <span class="d-flex sub-actions">
                        <a href="<?php echo site_url('admin/category_form/edit_category/'.$sub['id']); ?>"
                           class="btn btn-outline-info btn-sm btn-icon"
                           title="Edit">
                            <i class="mdi mdi-pencil"></i>
                        </a>
                        <a href="javascript:void(0);"
                           class="btn btn-outline-danger btn-sm btn-icon"
                           title="Delete"
                           onclick="confirm_modal('<?php echo site_url('admin/categories/delete/'.$sub['id']); ?>');">
                            <i class="mdi mdi-delete"></i>
                        </a>
                    </span>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>

            <!-- Edit / Delete buttons — always visible -->
            <div class="card-body pt-3 pb-3 d-flex justify-content-between align-items-center category-actions">

                <a href="<?php echo site_url('admin/category_form/edit_category/'.$category['id']); ?>"
                   class="btn btn-outline-info btn-sm">
                    <i class="mdi mdi-pencil mr-1"></i><?php echo get_phrase('edit'); ?>
                </a>

                <a href="javascript:void(0);"
                   class="btn btn-outline-danger btn-sm"
                   onclick="confirm_modal('<?php echo site_url('admin/categories/delete/'.$category['id']); ?>');">
                    <i class="mdi mdi-delete mr-1"></i><?php echo get_phrase('delete'); ?>
                </a>

            </div>

        </div><!-- end card -->
    </div><!-- end col -->

    <?php endforeach; ?>
</div>

<style>
/* ── Category card ── */
.category-card {
    transition: all 0.22s ease;
    border-radius: 16px !important;
    overflow: hidden;
}
.category-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 32px rgba(11,24,48,0.14) !important;
}
/* ── Edit button ── */
.category-card .btn-outline-info {
    border: 1.5px solid #0ea5e9 !important;
    color: #0ea5e9 !important;
    font-size: 13px !important;
    font-weight: 600 !important;
    border-radius: 8px !important;
    padding: 6px 16px !important;
    transition: all 0.2s ease !important;
}
.category-card .btn-outline-info:hover {
    background: #0ea5e9 !important;
    color: #fff !important;
    box-shadow: 0 4px 12px rgba(14,165,233,0.3) !important;
}
/* ── Delete button ── */
.category-card .btn-outline-danger {
    border: 1.5px solid #ef4444 !important;
    color: #ef4444 !important;
    font-size: 13px !important;
    font-weight: 600 !important;
    border-radius: 8px !important;
    padding: 6px 16px !important;
    transition: all 0.2s ease !important;
}
.category-card .btn-outline-danger:hover {
    background: #ef4444 !important;
    color: #fff !important;
    box-shadow: 0 4px 12px rgba(239,68,68,0.3) !important;
}
/* ── Small icon buttons for sub-categories ── */
.category-card .btn-icon {
    width: 30px !important;
    height: 30px !important;
    padding: 0 !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    border-radius: 6px !important;
    font-size: 14px !important;
}
/* ── Bottom action bar ── */
.category-actions {
    border-top: 1px solid #f1f5f9;
    background: #fafafa;
}
/* ── Sub-category action buttons spacing ── */
.sub-actions {
    gap: 6px;
    display: flex !important;
}
</style>