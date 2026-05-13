<!-- application/views/backend/admin/bundle_form.php -->
<div class="row">
    <div class="col-xl-12">
        <div class="card">
            <div class="card-body">
                <h4 class="page-title">
                    <i class="mdi mdi-package-variant title_icon"></i>
                    <?php echo ($action === 'add') ? 'Create Bundle' : 'Edit Bundle'; ?>
                    <a href="<?php echo site_url('admin/bundles'); ?>"
                       class="btn btn-outline-secondary btn-rounded alignToTitle">
                        <i class="mdi mdi-arrow-left"></i> Back
                    </a>
                </h4>
            </div>
        </div>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-xl-8">
        <div class="card">
            <div class="card-body">
                <form class="required-form"
                      action="<?php echo site_url('admin/bundle_form/'.$action.($action==='edit'?'/'.$bundle_id:'')); ?>"
                      method="post" enctype="multipart/form-data">
                    <input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>"
                           value="<?php echo $this->security->get_csrf_hash(); ?>">

                    <div class="form-group">
                        <label>Bundle Title *</label>
                        <input type="text" name="title" class="form-control"
                               value="<?php echo htmlspecialchars($bundle['title'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="3"><?php echo htmlspecialchars($bundle['description'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>Bundle Price *</label>
                        <input type="number" name="price" class="form-control" step="0.01" min="0"
                               value="<?php echo $bundle['price'] ?? ''; ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Thumbnail</label>
                        <input type="file" name="thumbnail" class="form-control" accept="image/*">
                    </div>

                    <div class="form-group">
                        <label>Select Courses for this Bundle *</label>
                        <select name="course_ids[]" class="form-control select2" multiple style="height:200px;">
                            <?php foreach ($all_courses as $course): ?>
                                <option value="<?php echo $course['id']; ?>"
                                    <?php if (in_array($course['id'], $bundle_courses ?? [])) echo 'selected'; ?>>
                                    <?php echo htmlspecialchars($course['title']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Hold Ctrl (Windows) or Cmd (Mac) to select multiple courses.</small>
                    </div>

                    <?php if ($action === 'edit'): ?>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="is_active" class="form-control select2">
                            <option value="1" <?php if(($bundle['is_active']??1)==1) echo 'selected'; ?>>Active</option>
                            <option value="0" <?php if(($bundle['is_active']??1)==0) echo 'selected'; ?>>Inactive</option>
                        </select>
                    </div>
                    <?php endif; ?>

                    <button type="submit" class="btn btn-primary">
                        <i class="mdi mdi-content-save mr-1"></i>
                        <?php echo ($action === 'add') ? 'Create Bundle' : 'Update Bundle'; ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>