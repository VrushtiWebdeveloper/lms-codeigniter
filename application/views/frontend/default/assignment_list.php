<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo get_phrase('assignments'); ?> | <?php echo get_settings('system_name'); ?></title>
    <?php include 'includes_top.php'; ?>
    <style>
        .assignment-card { background:#fff; border-radius:12px; box-shadow:0 2px 12px rgba(0,0,0,.07); padding:22px 26px; margin-bottom:18px; }
        .assignment-card h5 { font-weight:700; margin-bottom:4px; }
        .badge-deadline { font-size:12px; padding:4px 10px; border-radius:20px; }
        .badge-late { background:#fee2e2; color:#dc2626; }
        .badge-submitted { background:#dcfce7; color:#16a34a; }
        .badge-reviewed { background:#dbeafe; color:#2563eb; }
        .marks-chip { display:inline-block; background:linear-gradient(135deg,#e040a0,#7c3aed); color:#fff; border-radius:20px; padding:4px 14px; font-weight:700; font-size:14px; }
        .upload-zone { border:2px dashed #c4b5fd; border-radius:10px; padding:20px; text-align:center; cursor:pointer; transition:.2s; }
        .upload-zone:hover { border-color:#7c3aed; background:#f5f3ff; }
    </style>
</head>
<body class="gray-bg">
<?php include 'logged_in_header.php'; ?>

<section class="page-header-area" style="background:linear-gradient(135deg,#1e3a5f,#2d5986);">
    <div class="container">
        <h1 class="page-title text-white"><?php echo get_phrase('assignments'); ?></h1>
        <p class="text-white-50"><?php echo isset($course['title']) ? $course['title'] : ''; ?></p>
    </div>
</section>

<div class="container mt-4 mb-5">

    <?php if ($this->session->flashdata('flash_message')): ?>
        <div class="alert alert-success alert-dismissible">
            <?php echo $this->session->flashdata('flash_message'); ?>
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
    <?php endif; ?>
    <?php if ($this->session->flashdata('error_message')): ?>
        <div class="alert alert-danger alert-dismissible">
            <?php echo $this->session->flashdata('error_message'); ?>
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
    <?php endif; ?>

    <?php if (empty($assignments)): ?>
        <div class="text-center py-5">
            <i class="fas fa-tasks fa-3x text-muted mb-3"></i>
            <p class="text-muted">No assignments for this course yet.</p>
        </div>
    <?php endif; ?>

    <?php foreach ($assignments as $assignment): ?>
    <div class="assignment-card">
        <div class="d-flex justify-content-between align-items-start flex-wrap">
            <div>
                <h5><?php echo html_escape($assignment['title']); ?></h5>
                <p class="text-muted mb-2"><?php echo nl2br(html_escape($assignment['description'])); ?></p>
                <small class="text-muted">
                    <i class="fas fa-star"></i> Max Marks: <strong><?php echo $assignment['max_marks']; ?></strong>
                    &nbsp;&nbsp;
                    <i class="fas fa-paperclip"></i> Allowed: <?php echo html_escape($assignment['allowed_types']); ?>
                </small>
            </div>
            <div class="text-right mt-2">
                <?php if (!empty($assignment['deadline'])): ?>
                    <div class="badge-deadline <?php echo (time() > $assignment['deadline']) ? 'badge-late' : ''; ?>" style="background:#f1f5f9;color:#475569;">
                        <i class="fas fa-clock"></i>
                        Deadline: <?php echo date('M d, Y H:i', $assignment['deadline']); ?>
                        <?php if (time() > $assignment['deadline']): ?><span class="badge-late ml-1">(Expired)</span><?php endif; ?>
                    </div>
                <?php else: ?>
                    <span class="text-muted"><i class="fas fa-clock"></i> No deadline</span>
                <?php endif; ?>
            </div>
        </div>

        <hr>

        <!-- Submission status -->
        <?php if (!empty($assignment['sub_id'])): ?>
            <div class="d-flex align-items-center justify-content-between flex-wrap">
                <div>
                    <?php if ($assignment['sub_status'] === 'reviewed'): ?>
                        <span class="badge-deadline badge-reviewed"><i class="fas fa-check-circle"></i> Reviewed</span>
                        <span class="marks-chip ml-2"><?php echo $assignment['marks_obtained']; ?> / <?php echo $assignment['max_marks']; ?></span>
                        <?php if (!empty($assignment['feedback'])): ?>
                            <div class="mt-2 p-2" style="background:#f0f9ff;border-left:3px solid #0ea5e9;border-radius:4px;">
                                <strong>Feedback:</strong> <?php echo nl2br(html_escape($assignment['feedback'])); ?>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($assignment['sub_status'] === 'late'): ?>
                        <span class="badge-deadline badge-late"><i class="fas fa-exclamation-circle"></i> Submitted Late</span>
                    <?php else: ?>
                        <span class="badge-deadline badge-submitted"><i class="fas fa-check"></i> Submitted</span>
                    <?php endif; ?>
                    <small class="text-muted ml-2">Submitted on <?php echo date('M d, Y', $assignment['submitted_at']); ?></small>
                </div>
            </div>
        <?php else: ?>
            <!-- Upload form -->
            <form action="<?php echo site_url('assignment/submit/' . $assignment['id']); ?>" method="post" enctype="multipart/form-data">
                <input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
                <div class="row">
                    <div class="col-md-8">
                        <div class="upload-zone" onclick="document.getElementById('file_<?php echo $assignment['id']; ?>').click()">
                            <i class="fas fa-cloud-upload-alt fa-2x text-muted"></i>
                            <p class="mt-2 mb-0 text-muted" id="file_label_<?php echo $assignment['id']; ?>">
                                Click to select file (Max 10MB)
                            </p>
                            <input type="file" id="file_<?php echo $assignment['id']; ?>" name="submission_file"
                                   style="display:none"
                                   accept=".<?php echo str_replace(',', ',.', $assignment['allowed_types']); ?>"
                                   onchange="document.getElementById('file_label_<?php echo $assignment['id']; ?>').textContent = this.files[0].name">
                        </div>
                        <textarea name="note" class="form-control mt-2" rows="2" placeholder="Add a note (optional)"></textarea>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary btn-block">
                            <i class="fas fa-upload"></i> Submit Assignment
                        </button>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>

    <a href="<?php echo site_url('home/course/'.slugify($course['title']).'/'.$course_id); ?>" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left"></i> Back to Course
    </a>
</div>

<?php include 'footer.php'; ?>
<?php include 'includes_bottom.php'; ?>
</body>
</html>