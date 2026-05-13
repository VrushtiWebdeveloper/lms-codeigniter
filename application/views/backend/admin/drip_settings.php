<!-- File: application/views/backend/admin/drip_settings.php -->
<div class="container-fluid">
    <div class="row">
        <div class="col-lg-6 offset-lg-3">
            <div class="card mt-4">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0"><i class="mdi mdi-timer"></i> Drip Content Settings</h5>
                    <small>Lesson: <strong><?php echo html_escape($lesson['title']); ?></strong></small>
                </div>
                <div class="card-body">

                    <?php if ($this->session->flashdata('flash_message')): ?>
                        <div class="alert alert-success"><?php echo $this->session->flashdata('flash_message'); ?></div>
                    <?php endif; ?>

                    <form action="<?php echo site_url('learning/save_drip'); ?>" method="post">
                        <input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
                        <input type="hidden" name="lesson_id" value="<?php echo $lesson_id; ?>">

                        <div class="form-group">
                            <label><strong>Release Type</strong></label>
                            <div>
                                <div class="custom-control custom-radio mb-2">
                                    <input type="radio" id="drip_immediate" name="drip_type" value="immediate"
                                           class="custom-control-input" onchange="toggleDripFields(this.value)"
                                           <?php echo ($lesson['drip_type'] === 'immediate' || empty($lesson['drip_type'])) ? 'checked' : ''; ?>>
                                    <label class="custom-control-label" for="drip_immediate">
                                        <strong>Immediate</strong> — Available as soon as enrolled
                                    </label>
                                </div>
                                <div class="custom-control custom-radio mb-2">
                                    <input type="radio" id="drip_delay" name="drip_type" value="delay"
                                           class="custom-control-input" onchange="toggleDripFields(this.value)"
                                           <?php echo ($lesson['drip_type'] === 'delay') ? 'checked' : ''; ?>>
                                    <label class="custom-control-label" for="drip_delay">
                                        <strong>After X Days</strong> — Unlock N days after enrollment
                                    </label>
                                </div>
                                <div class="custom-control custom-radio mb-2">
                                    <input type="radio" id="drip_date" name="drip_type" value="date"
                                           class="custom-control-input" onchange="toggleDripFields(this.value)"
                                           <?php echo ($lesson['drip_type'] === 'date') ? 'checked' : ''; ?>>
                                    <label class="custom-control-label" for="drip_date">
                                        <strong>Fixed Date</strong> — Unlock on a specific date
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div id="field_delay" style="display:<?php echo ($lesson['drip_type'] === 'delay') ? 'block' : 'none'; ?>">
                            <div class="form-group">
                                <label>Days after enrollment</label>
                                <input type="number" name="drip_days" class="form-control"
                                       min="1" max="365"
                                       value="<?php echo isset($lesson['drip_days']) ? $lesson['drip_days'] : 7; ?>">
                            </div>
                        </div>

                        <div id="field_date" style="display:<?php echo ($lesson['drip_type'] === 'date') ? 'block' : 'none'; ?>">
                            <div class="form-group">
                                <label>Unlock Date</label>
                                <input type="date" name="drip_date" class="form-control"
                                       value="<?php echo !empty($lesson['drip_date']) ? date('Y-m-d', $lesson['drip_date']) : ''; ?>">
                            </div>
                        </div>

                        <hr>
                        <button type="submit" class="btn btn-warning">
                            <i class="mdi mdi-content-save"></i> Save Drip Settings
                        </button>
                        <a href="javascript:history.back()" class="btn btn-light ml-2">Cancel</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function toggleDripFields(type) {
    document.getElementById('field_delay').style.display = (type === 'delay') ? 'block' : 'none';
    document.getElementById('field_date').style.display  = (type === 'date')  ? 'block' : 'none';
}
</script>