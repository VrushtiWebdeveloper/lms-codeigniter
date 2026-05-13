<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Discussion Forum | <?php echo get_settings('system_name'); ?></title>
    <?php include 'includes_top.php'; ?>
    <style>
        .forum-header { background:linear-gradient(135deg,#1e3a5f,#2d5986); color:#fff; padding:28px 0; }
        .post-card { background:#fff; border-radius:10px; padding:18px 22px; margin-bottom:12px; box-shadow:0 1px 6px rgba(0,0,0,.06); display:flex; gap:14px; transition:.15s; }
        .post-card:hover { box-shadow:0 4px 16px rgba(0,0,0,.10); }
        .post-card.pinned { border-left:4px solid #f59e0b; }
        .avatar-sm { width:42px; height:42px; border-radius:50%; object-fit:cover; flex-shrink:0; }
        .post-meta { font-size:12px; color:#94a3b8; }
        .reply-chip { background:#f1f5f9; border-radius:20px; padding:2px 10px; font-size:12px; color:#64748b; }
        .pin-badge { background:#fef3c7; color:#b45309; border-radius:20px; padding:2px 10px; font-size:11px; font-weight:700; }
        .new-post-card { background:#fff; border-radius:12px; padding:22px; margin-bottom:24px; box-shadow:0 2px 12px rgba(0,0,0,.07); }
    </style>
</head>
<body class="gray-bg">
<?php include 'logged_in_header.php'; ?>

<div class="forum-header">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h2 class="mb-1"><i class="fas fa-comments"></i> Discussion Forum</h2>
                <p class="mb-0 opacity-75"><?php echo isset($course['title']) ? html_escape($course['title']) : ''; ?></p>
            </div>
            <a href="<?php echo site_url('home/course/'.slugify($course['title']).'/'.$course_id); ?>" class="btn btn-outline-light">
                <i class="fas fa-arrow-left"></i> Back to Course
            </a>
        </div>
    </div>
</div>

<div class="container mt-4 mb-5">

    <?php if ($this->session->flashdata('flash_message')): ?>
        <div class="alert alert-success"><?php echo $this->session->flashdata('flash_message'); ?></div>
    <?php endif; ?>

    <!-- New Post Form -->
    <div class="new-post-card">
        <h6 class="font-weight-bold mb-3"><i class="fas fa-plus-circle text-primary"></i> Start a New Discussion</h6>
        <form action="<?php echo site_url('forum/post/' . $course_id); ?>" method="post">
            <input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
            <div class="form-group">
                <input type="text" name="title" class="form-control" placeholder="Question or topic title *" required>
            </div>
            <div class="form-group mb-2">
                <textarea name="body" class="form-control" rows="3" placeholder="Describe your question or topic..."></textarea>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Post Question</button>
        </form>
    </div>

    <!-- Posts list -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="mb-0 text-muted"><?php echo $total_posts; ?> discussion(s)</h6>
    </div>

    <?php if (empty($posts)): ?>
        <div class="text-center py-5 text-muted">
            <i class="fas fa-comment-slash fa-3x mb-3"></i><br>
            No discussions yet. Be the first to ask a question!
        </div>
    <?php endif; ?>

    <?php foreach ($posts as $post): ?>
    <div class="post-card <?php echo $post['is_pinned'] ? 'pinned' : ''; ?>">
        <img src="<?php echo $this->user_model->get_user_image_url($post['user_id']); ?>"
             class="avatar-sm" alt="">
        <div class="flex-grow-1">
            <div class="d-flex justify-content-between align-items-start flex-wrap">
                <div>
                    <?php if ($post['is_pinned']): ?>
                        <span class="pin-badge"><i class="fas fa-thumbtack"></i> Pinned</span>
                    <?php endif; ?>
                    <a href="<?php echo site_url('forum/view/' . $post['id']); ?>"
                       class="d-block font-weight-bold text-dark mt-1">
                        <?php echo html_escape($post['title']); ?>
                    </a>
                    <p class="text-muted mb-1" style="font-size:13px;"><?php echo ellipsis(html_escape($post['body']), 120); ?></p>
                    <div class="post-meta">
                        By <strong><?php echo html_escape($post['first_name'] . ' ' . $post['last_name']); ?></strong>
                        &middot; <?php echo time_ago($post['date_added']); ?>
                    </div>
                </div>
                <div class="d-flex align-items-center mt-1 gap-2">
                    <span class="reply-chip"><i class="fas fa-reply"></i> <?php echo $post['reply_count']; ?></span>

                    <?php
                    $role = strtolower($this->session->userdata('role'));
                    $is_admin = ($role === 'admin');
                    $is_instructor = (!empty($course['user_id']) && $course['user_id'] == $this->session->userdata('user_id'));
                    $is_author = ($post['user_id'] == $this->session->userdata('user_id'));
                    if ($is_admin || $is_instructor || $is_author):
                    ?>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-light" data-toggle="dropdown"><i class="fas fa-ellipsis-v"></i></button>
                        <div class="dropdown-menu dropdown-menu-right">
                            <?php if ($is_admin || $is_instructor): ?>
                                <a class="dropdown-item" href="<?php echo site_url('forum/pin/'.$post['id'].'/'.($post['is_pinned'] ? 0 : 1)); ?>">
                                    <i class="fas fa-thumbtack"></i> <?php echo $post['is_pinned'] ? 'Unpin' : 'Pin'; ?>
                                </a>
                            <?php endif; ?>
                            <a class="dropdown-item text-danger"
                               onclick="return confirm('Delete this post and all replies?')"
                               href="<?php echo site_url('forum/delete_post/' . $post['id']); ?>">
                                <i class="fas fa-trash"></i> Delete
                            </a>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <!-- Pagination -->
    <?php
    $total_pages = ceil($total_posts / $per_page);
    if ($total_pages > 1):
    ?>
    <nav class="mt-4">
        <ul class="pagination justify-content-center">
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <li class="page-item <?php echo ($i == $current_page) ? 'active' : ''; ?>">
                <a class="page-link" href="<?php echo site_url('forum/index/'.$course_id.'?page='.$i); ?>"><?php echo $i; ?></a>
            </li>
            <?php endfor; ?>
        </ul>
    </nav>
    <?php endif; ?>

</div>

<?php include 'footer.php'; ?>
<?php include 'includes_bottom.php'; ?>
</body>
</html>