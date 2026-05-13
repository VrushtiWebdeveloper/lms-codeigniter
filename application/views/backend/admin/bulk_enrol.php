<!-- start page title -->
<div class="row ">
    <div class="col-xl-12">
        <div class="card">
            <div class="card-body">
                <h4 class="page-title">
                    <i class="mdi mdi-account-multiple title_icon"></i>
                    <?php echo get_phrase('bulk_enrol'); ?>
                </h4>
            </div>
        </div>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-xl-9">
        <div class="card">
            <div class="card-body">
                <h4 class="mb-3 header-title"><?php echo get_phrase('bulk_enrolment_form'); ?></h4>
                <p class="text-muted mb-4"><?php echo get_phrase('select_multiple_students_and_courses'); ?></p>

                <form action="<?php echo site_url('admin/bulk_enrol/enrol'); ?>" method="post">
                    <input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">

                    <div class="form-group">
                        <label for="user_ids"><?php echo get_phrase('select_students'); ?> <span class="required">*</span></label>
                        <select class="form-control select2" data-toggle="select2" name="user_ids[]" id="user_ids" multiple="multiple" required style="width:100%">
                            <?php foreach ($user_list as $user): ?>
                                <option value="<?php echo $user['id']; ?>">
                                    <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name'] . ' (' . $user['email'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted"><?php echo get_phrase('hold_ctrl_to_select_multiple'); ?></small>
                    </div>

                    <div class="form-group mt-3">
                        <label for="course_ids"><?php echo get_phrase('select_courses'); ?> <span class="required">*</span></label>
                        <select class="form-control select2" data-toggle="select2" name="course_ids[]" id="course_ids" multiple="multiple" required style="width:100%">
                            <?php foreach ($course_list as $course):
                                if ($course['status'] != 'active') continue; ?>
                                <option value="<?php echo $course['id']; ?>">
                                    <?php echo htmlspecialchars($course['title']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted"><?php echo get_phrase('hold_ctrl_to_select_multiple'); ?></small>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="mdi mdi-account-multiple-plus"></i>
                            <?php echo get_phrase('enrol_students'); ?>
                        </button>
                        <a href="<?php echo site_url('admin/enrol_history'); ?>" class="btn btn-secondary ml-2">
                            <?php echo get_phrase('cancel'); ?>
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>