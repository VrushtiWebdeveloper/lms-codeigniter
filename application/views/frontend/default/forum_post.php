<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo html_escape($post['title']); ?> | <?php echo get_settings('system_name'); ?></title>
    <?php include 'includes_top.php'; ?>
    <style>
        .post-body-card { background:#fff; border-radius:12px; padding:28px; box-shadow:0 2px 12px rgba(0,0,0,.07); margin-bottom:24px; }
        .reply-card { background:#fff; border-radius:10px; padding:16px 20px; margin-bottom:10px; box-shadow:0 1px 5px rgba(0,0,0,.05); display:flex; gap:12px; }
        .reply-card .avatar-sm { width:36px; height:36px; border-radius:50%; object-fit:cover; flex-shrink:0; }
        .reply-author { font-weight:700; font-size:14px; }
        .reply-time { font-size:11px; color:#94a3b8; }
        .reply-form-card { background:#fff; border-radius:12px; padding:22px; box-shadow:0 2px 12px rgba(0,0,0,.07); }
    </style>
</head>
<body class="gray-bg">
<?php include 'logged_in_header.php'; ?>

<div class="container mt-4 mb-5">
    <div class="mb-3">
        <a href="<?php echo site_url('forum/index/' . $post['course_id']); ?>" class="text-muted">
            <i class="fas fa-arrow-left"></i> Back to Forum
        </a>
    </div>

    <?php if ($this->session->flashdata('flash_message')): ?>
        <div class="alert alert-success"><?php echo $this->session->flashdata('flash_message'); ?></div>
    <?php endif; ?>

    <!-- Original Post -->
    <div class="post-body-card">
        <div class="d-flex justify-content-between align-items-start">
            <div class="d-flex gap-3">
                <img src="<?php echo $this->user_model->get_user_image_url($post['user_id']); ?>"
                     style="width:48px;height:48px;border-radius:50%;object-fit:cover;" alt="">
                <div>
                    <h4 class="mb-1"><?php echo html_escape($post['title']); ?></h4>
                    <small class="text-muted">
                        By <strong><?php echo html_escape($post['first_name'] . ' ' . $post['last_name']); ?></strong>
                        &middot; <?php echo date('M d, Y H:i', $post['date_added']); ?>
                    </small>
                </div>
            </div>
            <?php
            $role = strtolower($this->session->userdata('role'));
            $can_delete = ($role === 'admin' || $post['user_id'] == $this->session->userdata('user_id') || (!empty($course['user_id']) && $course['user_id'] == $this->session->userdata('user_id')));
            if ($can_delete): ?>
                <a href="<?php echo site_url('forum/delete_post/' . $post['id']); ?>"
                   onclick="return confirm('Delete this post?')"
                   class="btn btn-sm btn-outline-danger">
                    <i class="fas fa-trash"></i>
                </a>
            <?php endif; ?>
        </div>
        <hr>
        <div style="font-size:15px;line-height:1.7;"><?php echo nl2br(html_escape($post['body'])); ?></div>
    </div>

    <!-- Replies -->
    <h6 class="font-weight-bold mb-3" id="replies">
        <i class="fas fa-reply text-primary"></i> <?php echo count($replies); ?> Replies
    </h6>

    <?php if (empty($replies)): ?>
        <p class="text-muted">No replies yet. Be the first to respond!</p>
    <?php endif; ?>

    <?php foreach ($replies as $reply): ?>
    <div class="reply-card">
        <img src="<?php echo $this->user_model->get_user_image_url($reply['user_id']); ?>"
             class="avatar-sm" alt="">
        <div class="flex-grow-1">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <span class="reply-author"><?php echo html_escape($reply['first_name'] . ' ' . $reply['last_name']); ?></span>
                    <span class="reply-time ml-2"><?php echo date('M d, Y H:i', $reply['date_added']); ?></span>
                </div>
                <?php
                $can_del_reply = ($role === 'admin' || $reply['user_id'] == $this->session->userdata('user_id') || (!empty($course['user_id']) && $course['user_id'] == $this->session->userdata('user_id')));
                if ($can_del_reply): ?>
                    <a href="<?php echo site_url('forum/delete_reply/' . $reply['id']); ?>"
                       onclick="return confirm('Delete this reply?')"
                       class="btn btn-sm text-danger p-0">
                        <i class="fas fa-times"></i>
                    </a>
                <?php endif; ?>
            </div>
            <div class="mt-1" style="font-size:14px;"><?php echo nl2br(html_escape($reply['body'])); ?></div>
        </div>
    </div>
    <?php endforeach; ?>

    <!-- Reply Form -->
    <div class="reply-form-card mt-4">
        <h6 class="font-weight-bold mb-3"><i class="fas fa-pen text-primary"></i> Post a Reply</h6>
        <form action="<?php echo site_url('forum/reply/' . $post['id']); ?>" method="post">
            <input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
            <div class="form-group">
                <textarea name="body" class="form-control" rows="4"
                          placeholder="Write your reply..." required></textarea>
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-paper-plane"></i> Post Reply
            </button>
        </form>
    </div>
</div>

<?php include 'footer.php'; ?>
<?php include 'includes_bottom.php'; ?>
</body>
</html>