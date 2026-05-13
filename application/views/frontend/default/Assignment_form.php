<?php
$is_edit = !empty($assignment['id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo $is_edit ? 'Edit' : 'Create'; ?> Assignment | <?php echo get_settings('system_name'); ?></title>
    <?php include 'includes_top.php'; ?>
</head>
<body class="gray-bg">
<?php include 'logged_in_header.php'; ?>

<div class="container mt-4 mb-5" style="max-width:720px;">
    <div class="card shadow-sm">
        <div class="card-header" style="background:linear-gradient(135deg,#1e3a5f,#2d5986);color:#fff;">
            <h5 class="mb-0"><i class="fas fa-tasks"></i> <?php echo $is_edit ? 'Edit' : 'Create'; ?> Assignment</h5>
        </div>
        <div class="card-body p-4">
            <form action="" method="post">
                <input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">

                <div class="form-group">
                    <label><strong>Title *</strong></label>
                    <input type="text" name="title" class="form-control" required
                           value="<?php echo isset($assignment['title']) ? html_escape($assignment['title']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label><strong>Description</strong></label>
                    <textarea name="description" class="form-control" rows="4"><?php echo isset($assignment['description']) ? html_escape($assignment['description']) : ''; ?></textarea>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><strong>Max Marks</strong></label>
                            <input type="number" name="max_marks" class="form-control" min="1" max="1000"
                                   value="<?php echo isset($assignment['max_marks']) ? $assignment['max_marks'] : 100; ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><strong>Deadline (optional)</strong></label>
                            <input type="datetime-local" name="deadline" class="form-control"
                                   value="<?php echo !empty($assignment['deadline']) ? date('Y-m-d\TH:i', $assignment['deadline']) : ''; ?>">
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label><strong>Allowed File Types</strong> <small class="text-muted">(comma-separated)</small></label>
                    <input type="text" name="allowed_types" class="form-control"
                           value="<?php echo isset($assignment['allowed_types']) ? html_escape($assignment['allowed_types']) : 'pdf,doc,docx,jpg,jpeg,png'; ?>">
                    <small class="text-muted">e.g. pdf,doc,docx,jpg,png</small>
                </div>

                <?php if (!empty($lessons)): ?>
                <div class="form-group">
                    <label><strong>Attach to Lesson (optional)</strong></label>
                    <select name="lesson_id" class="form-control">
                        <option value="">— Not attached to a specific lesson —</option>
                        <?php foreach ($lessons as $lesson): ?>
                            <option value="<?php echo $lesson['id']; ?>"
                                <?php echo (isset($assignment['lesson_id']) && $assignment['lesson_id'] == $lesson['id']) ? 'selected' : ''; ?>>
                                <?php echo html_escape($lesson['title']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <div class="d-flex gap-2">
                    <button type="submit" name="submit" class="btn btn-primary px-4">
                        <i class="fas fa-save"></i> <?php echo $is_edit ? 'Update' : 'Create'; ?> Assignment
                    </button>
                    <a href="<?php echo site_url('home/course/'.slugify($course['title']).'/'.$course_id); ?>"
                       class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
<?php include 'includes_bottom.php'; ?>
</body>
</html>