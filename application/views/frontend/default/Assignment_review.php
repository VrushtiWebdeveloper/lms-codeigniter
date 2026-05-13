<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Review Submission | <?php echo get_settings('system_name'); ?></title>
    <?php include 'includes_top.php'; ?>
</head>
<body class="gray-bg">
<?php include 'logged_in_header.php'; ?>

<div class="container mt-4 mb-5" style="max-width:680px;">
    <div class="card shadow-sm">
        <div class="card-header" style="background:linear-gradient(135deg,#1e3a5f,#2d5986);color:#fff;">
            <h5 class="mb-0"><i class="fas fa-star"></i> Review Submission</h5>
        </div>
        <div class="card-body p-4">

            <div class="mb-3 p-3" style="background:#f8fafc;border-radius:8px;">
                <strong>Assignment:</strong> <?php echo html_escape($assignment['title']); ?><br>
                <strong>Max Marks:</strong> <?php echo $assignment['max_marks']; ?><br>
                <strong>File:</strong>
                <a href="<?php echo site_url('assignment/download/' . $submission['id']); ?>">
                    <i class="fas fa-download"></i> <?php echo html_escape($submission['original_name']); ?>
                </a>
                <?php if (!empty($submission['note'])): ?>
                    <br><strong>Student Note:</strong> <?php echo html_escape($submission['note']); ?>
                <?php endif; ?>
            </div>

            <form action="" method="post">
                <input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">

                <div class="form-group">
                    <label><strong>Marks Obtained *</strong> (out of <?php echo $assignment['max_marks']; ?>)</label>
                    <input type="number" name="marks_obtained" class="form-control"
                           min="0" max="<?php echo $assignment['max_marks']; ?>" required
                           value="<?php echo isset($submission['marks_obtained']) ? $submission['marks_obtained'] : ''; ?>">
                </div>

                <div class="form-group">
                    <label><strong>Feedback</strong></label>
                    <textarea name="feedback" class="form-control" rows="4"
                              placeholder="Provide constructive feedback to the student..."><?php echo isset($submission['feedback']) ? html_escape($submission['feedback']) : ''; ?></textarea>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" name="submit" class="btn btn-success px-4">
                        <i class="fas fa-save"></i> Save Review
                    </button>
                    <a href="<?php echo site_url('assignment/submissions/' . $submission['assignment_id']); ?>"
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