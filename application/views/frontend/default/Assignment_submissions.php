<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Submissions | <?php echo get_settings('system_name'); ?></title>
    <?php include 'includes_top.php'; ?>
    <style>
        .sub-card { background:#fff; border-radius:10px; padding:16px 20px; margin-bottom:12px; box-shadow:0 1px 6px rgba(0,0,0,.06); border-left:4px solid #e2e8f0; }
        .sub-card.reviewed { border-left-color:#3b82f6; }
        .sub-card.late { border-left-color:#ef4444; }
        .sub-card.submitted { border-left-color:#10b981; }
        .student-avatar { width:38px; height:38px; border-radius:50%; object-fit:cover; }
        .marks-input { width:80px; display:inline-block; }
    </style>
</head>
<body class="gray-bg">
<?php include 'logged_in_header.php'; ?>

<div class="container mt-4 mb-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-0"><?php echo html_escape($assignment['title']); ?></h4>
            <small class="text-muted">
                <?php echo count($submissions); ?> submission(s) &nbsp;|&nbsp;
                Max Marks: <?php echo $assignment['max_marks']; ?>
                <?php if (!empty($assignment['deadline'])): ?>
                    &nbsp;|&nbsp; Deadline: <?php echo date('M d, Y H:i', $assignment['deadline']); ?>
                <?php endif; ?>
            </small>
        </div>
        <a href="<?php echo site_url('assignment/edit/' . $assignment['id']); ?>" class="btn btn-sm btn-outline-primary">
            <i class="fas fa-edit"></i> Edit Assignment
        </a>
    </div>

    <?php if ($this->session->flashdata('flash_message')): ?>
        <div class="alert alert-success"><?php echo $this->session->flashdata('flash_message'); ?></div>
    <?php endif; ?>

    <?php if (empty($submissions)): ?>
        <div class="text-center py-5 text-muted">
            <i class="fas fa-inbox fa-3x mb-3"></i><br>No submissions yet.
        </div>
    <?php else: ?>
        <?php foreach ($submissions as $sub): ?>
        <div class="sub-card <?php echo $sub['status']; ?>">
            <div class="d-flex justify-content-between align-items-start flex-wrap">
                <div class="d-flex align-items-center">
                    <img src="<?php echo $this->user_model->get_user_image_url($sub['student_id']); ?>"
                         class="student-avatar mr-3" alt="">
                    <div>
                        <strong><?php echo html_escape($sub['first_name'] . ' ' . $sub['last_name']); ?></strong>
                        <small class="text-muted d-block"><?php echo html_escape($sub['email']); ?></small>
                        <small class="text-muted">Submitted: <?php echo date('M d, Y H:i', $sub['submitted_at']); ?></small>
                        <?php if ($sub['status'] === 'late'): ?>
                            <span class="badge badge-danger ml-1">Late</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="d-flex align-items-center mt-2 mt-md-0">
                    <?php if ($sub['status'] === 'reviewed'): ?>
                        <span class="badge badge-primary mr-2"><?php echo $sub['marks_obtained']; ?>/<?php echo $assignment['max_marks']; ?></span>
                        <span class="badge badge-info">Reviewed</span>
                    <?php endif; ?>
                    <a href="<?php echo site_url('assignment/download/' . $sub['id']); ?>"
                       class="btn btn-sm btn-outline-secondary ml-2">
                        <i class="fas fa-download"></i> <?php echo html_escape($sub['original_name']); ?>
                    </a>
                    <a href="<?php echo site_url('assignment/review/' . $sub['id']); ?>"
                       class="btn btn-sm btn-primary ml-2">
                        <i class="fas fa-pen"></i> <?php echo $sub['status'] === 'reviewed' ? 'Edit Review' : 'Review'; ?>
                    </a>
                </div>
            </div>
            <?php if (!empty($sub['note'])): ?>
                <div class="mt-2 text-muted"><em>Student note: <?php echo html_escape($sub['note']); ?></em></div>
            <?php endif; ?>
            <?php if ($sub['status'] === 'reviewed' && !empty($sub['feedback'])): ?>
                <div class="mt-2 p-2" style="background:#f0f9ff;border-left:3px solid #0ea5e9;border-radius:4px;">
                    <strong>Feedback:</strong> <?php echo nl2br(html_escape($sub['feedback'])); ?>
                </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
<?php include 'includes_bottom.php'; ?>
</body>
</html>