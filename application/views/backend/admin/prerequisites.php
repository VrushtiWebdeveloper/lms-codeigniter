<!-- File: application/views/backend/admin/prerequisites.php -->
<div class="container-fluid">
    <div class="row">
        <div class="col-lg-8 offset-lg-2">
            <div class="card mt-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="mdi mdi-lock-outline"></i> Manage Prerequisites</h5>
                    <small>Course: <strong><?php echo html_escape($course['title']); ?></strong></small>
                </div>
                <div class="card-body">

                    <?php if ($this->session->flashdata('flash_message')): ?>
                        <div class="alert alert-success"><?php echo $this->session->flashdata('flash_message'); ?></div>
                    <?php endif; ?>

                    <p class="text-muted">Select courses that students must complete <strong>before</strong> enrolling in this course.</p>

                    <form action="<?php echo site_url('learning/save_prerequisites'); ?>" method="post">
                        <input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
                        <input type="hidden" name="course_id" value="<?php echo $course_id; ?>">

                        <?php if (empty($all_courses)): ?>
                            <div class="alert alert-info">No other active courses available to set as prerequisites.</div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($all_courses as $c): ?>
                                <div class="col-md-6 mb-2">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox"
                                               class="custom-control-input"
                                               id="prereq_<?php echo $c['id']; ?>"
                                               name="prerequisite_ids[]"
                                               value="<?php echo $c['id']; ?>"
                                               <?php echo in_array($c['id'], $prereq_ids) ? 'checked' : ''; ?>>
                                        <label class="custom-control-label" for="prereq_<?php echo $c['id']; ?>">
                                            <?php echo html_escape($c['title']); ?>
                                        </label>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <hr>
                        <button type="submit" class="btn btn-primary">
                            <i class="mdi mdi-content-save"></i> Save Prerequisites
                        </button>
                        <a href="<?php echo site_url('admin/courses'); ?>" class="btn btn-light ml-2">Cancel</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>