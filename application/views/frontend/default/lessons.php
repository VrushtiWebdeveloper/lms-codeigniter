<?php
$course_details = $this->crud_model->get_course_by_id($course_id)->row_array();
$user_id        = $this->session->userdata('user_id');

// ── FEATURE 5: Drip content check ──────────────────────────────────────────
if (isset($lesson_id) && $lesson_id > 0 && $user_id) {
    $current_lesson_raw = $this->crud_model->get_lessons('lesson', $lesson_id)->row_array();
    if (!empty($current_lesson_raw)) {
        $drip_status = $this->learning_model->is_lesson_unlocked($current_lesson_raw, $user_id, $course_id);
        if (!$drip_status['unlocked']) {
            echo '<div class="container mt-5 mb-5 text-center">
                <div class="alert alert-warning p-5" style="border-radius:16px;max-width:500px;margin:auto;">
                    <i class="fas fa-lock fa-3x mb-3 text-warning"></i>
                    <h4>This lesson is not available yet</h4>
                    <p class="mb-0">It will unlock on <strong>' . $drip_status['unlocks_on'] . '</strong></p>
                </div>
            </div>';
            return;
        }
    }
}

// ── FEATURE 4: Prerequisites check ─────────────────────────────────────────
if ($user_id) {
    $prereq_check = $this->learning_model->check_prerequisites($course_id, $user_id);
    if (!$prereq_check['passed']) {
        echo '<div class="container mt-5 mb-5 text-center">
            <div class="alert alert-danger p-5" style="border-radius:16px;max-width:560px;margin:auto;">
                <i class="fas fa-graduation-cap fa-3x mb-3"></i>
                <h4>Prerequisites Required</h4>
                <p>Complete these courses first:</p>
                <ul class="list-unstyled">';
        foreach ($prereq_check['missing'] as $m) {
            echo '<li><i class="fas fa-times-circle text-danger"></i> ' . html_escape($m) . '</li>';
        }
        echo '</ul>
            </div>
        </div>';
        return;
    }
}

// ── FEATURE 3: Video progress for resume ────────────────────────────────────
$video_progress = array('watched_seconds' => 0, 'percent' => 0, 'completed' => 0);
if ($user_id && isset($lesson_id) && $lesson_id > 0) {
    $video_progress = $this->learning_model->get_video_progress($user_id, $lesson_id);
}
?>
<meta name="csrf-name"  content="<?php echo $this->security->get_csrf_token_name(); ?>">
<meta name="csrf-token" content="<?php echo $this->security->get_csrf_hash(); ?>">
<script>var SITE_URL = '<?php echo site_url(); ?>';</script>
<div class="container-fluid">
    <div class="row">
        <div class="col-lg-3">
            <div class="text-center" style="margin-top: 10px;">
                <h4><?php echo html_escape($course_details['title']); ?></h4>
            </div>
            <div class="accordion" id="accordionExample">
                <?php
                $section_counter = 0;
                foreach ($sections as $section):
                    $section_counter++;
                    $lessons = $this->crud_model->get_lessons('section', $section['id'])->result_array();?>
                    <div class="card" style="margin:10px 0px;">
                        <div class="card-header" id="<?php echo 'heading-'.$section['id']; ?>">

                            <h5 class="mb-0">
                                <button class="btn btn-link w-100 text-left" type="button" data-toggle="collapse" data-target="<?php echo '#collapse-'.$section['id']; ?>" aria-expanded="true" aria-controls="<?php echo 'collapse-'.$section['id']; ?>" style="color: #535a66; background: none; border: none; white-space: normal;">
                                    <h6 style="color: #686f7a; font-size: 15px;">section <?php echo $section_counter;?></h6>
                                    <?php echo html_escape($section['title']); ?>
                                </button>
                            </h5>
                        </div>

                        <div id="<?php echo 'collapse-'.$section['id']; ?>" class="collapse <?php if($section_id == $section['id']) echo 'show'; ?>" aria-labelledby="<?php echo 'heading-'.$section['id']; ?>" data-parent="#accordionExample">
                            <div class="card-body"  style="padding:0px;">
                                <table style="width: 100%;">
                                    <?php foreach ($lessons as $lesson): ?>

                                        <tr style="width: 100%; padding: 5px 0px;">
                                            <td style="text-align: left;padding:10px; border-bottom:1px solid #ccc;">
                                                <?php
                                                $drip_info = $this->learning_model->is_lesson_unlocked($lesson, $user_id, $course_id);
                                                if ($drip_info['unlocked']):
                                                ?>
                                                <a href="<?php echo site_url('home/lesson/'.slugify($course_details['title']).'/'.$course_id.'/'.$lesson['id']); ?>" id = "<?php echo $lesson['id']; ?>">
                                                    <i class="fa fa-play" style="font-size: 12px;color: #909090;padding: 10px;"></i>
                                                    <?php if ($lesson['lesson_type'] != 'other'):?>
                                                        <?php echo html_escape($lesson['title']); ?>
                                                    <?php else: ?>
                                                        <?php echo html_escape($lesson['title']); ?> <i class="fa fa-paperclip"></i>
                                                    <?php endif; ?>
                                                </a>
                                                <?php else: ?>
                                                <span class="text-muted" style="padding:10px;display:block;">
                                                    <i class="fa fa-lock" style="font-size:12px;padding:10px;"></i>
                                                    <?php echo html_escape($lesson['title']); ?>
                                                    <small class="d-block" style="padding-left:32px;font-size:11px;">
                                                        Unlocks <?php echo $drip_info['unlocks_on']; ?>
                                                    </small>
                                                </span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="text-align: right; padding:10px; border-bottom:1px solid #ccc;">
                                                <span class="lesson_duration">
                                                    <?php if ($lesson['lesson_type'] == 'video' || $lesson['lesson_type'] == '' || $lesson['lesson_type'] == NULL): ?>
                                                        <?php echo $lesson['duration']; ?>
                                                    <?php elseif($lesson['lesson_type'] == 'quiz'): ?>
                                                        <i class="far fa-question-circle"></i>
                                                    <?php else:
                                                        $tmp           = explode('.', $lesson['attachment']);
                                                        $fileExtension = strtolower(end($tmp));?>

                                                        <?php if ($fileExtension == 'jpg' || $fileExtension == 'jpeg' || $fileExtension == 'png' || $fileExtension == 'bmp' || $fileExtension == 'svg'): ?>
                                                            <i class="fas fa-camera-retro"></i>
                                                        <?php elseif($fileExtension == 'pdf'): ?>
                                                            <i class="far fa-file-pdf"></i>
                                                        <?php elseif($fileExtension == 'doc' || $fileExtension == 'docx'): ?>
                                                            <i class="far fa-file-word"></i>
                                                        <?php elseif($fileExtension == 'txt'): ?>
                                                            <i class="far fa-file-alt"></i>
                                                        <?php else: ?>
                                                            <i class="fa fa-file"></i>
                                                        <?php endif; ?>

                                                    <?php endif; ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php if (isset($lesson_id)): ?>
            <div class="col-lg-9" id = "video_player_area">
                <!-- <div class="" style="background-color: #333;"> -->
                <div class="" style="text-align: center;">
                    <?php
                    $lesson_details = $this->crud_model->get_lessons('lesson', $lesson_id)->row_array();
                    $lesson_thumbnail_url = $this->crud_model->get_lesson_thumbnail_url($lesson_id);

                    // If the lesson type is video
                    // i am checking the null and empty values because of the existing users does not have video in all video lesson as type
                    if($lesson_details['lesson_type'] == 'video' || $lesson_details['lesson_type'] == '' || $lesson_details['lesson_type'] == NULL):
                        $video_url = trim($lesson_details['video_url'] ?? '');
                        $provider  = strtolower(trim($lesson_details['video_type'] ?? ''));

                        // FIX ERROR 4: Convert YouTube watch URLs to embed URLs.
                        // YouTube blocks watch?v= URLs in iframes via X-Frame-Options.
                        // Convert ALL YouTube URL formats to the clean embed format.
                        if ($provider === 'youtube' && !empty($video_url)) {
                            $yt_id = '';
                            if (preg_match('/youtube\.com\/embed\/([a-zA-Z0-9_-]{11})/', $video_url, $m)) {
                                $yt_id = $m[1]; // already embed — extract ID to rebuild cleanly
                            } elseif (preg_match('/[?&]v=([a-zA-Z0-9_-]{11})/', $video_url, $m)) {
                                $yt_id = $m[1]; // watch?v= format
                            } elseif (preg_match('/youtu\.be\/([a-zA-Z0-9_-]{11})/', $video_url, $m)) {
                                $yt_id = $m[1]; // youtu.be short URL
                            }
                            if (!empty($yt_id)) {
                                $video_url = 'https://www.youtube.com/embed/' . $yt_id;
                            }
                        }

                        // FIX: Decode any html_escape() damage on stored URLs.
                        // Old add_lesson() called html_escape() turning & into &amp;
                        $video_url = html_entity_decode($video_url, ENT_QUOTES, 'UTF-8');
                        ?>

                        <?php if (empty($video_url)): ?>
                            <!-- No video URL set for this lesson -->
                            <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;height:420px;background:#1e2a3a;border-radius:8px;color:#94a3b8;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="margin-bottom:16px;opacity:.5;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 10l4.553-2.276A1 1 0 0121 8.723v6.554a1 1 0 01-1.447.894L15 14M3 8a2 2 0 012-2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V8z"/></svg>
                                <h5 style="color:#cbd5e1;margin-bottom:8px;">No Video Available</h5>
                                <p style="color:#64748b;font-size:14px;">The instructor has not added a video for this lesson yet.</p>
                            </div>

                        <!-- If the video is youtube video -->
                        <?php elseif ($provider == 'youtube'): ?>
                            <!------------- PLYR.IO ------------>
                            <link rel="stylesheet" href="<?php echo base_url();?>assets/global/plyr/plyr.css">

                            <!-- Video Progress Bar -->
                            <div id="video-progress-wrap" style="display:flex;align-items:center;gap:10px;margin-bottom:8px;padding:0 4px;">
                                <div style="flex:1;background:#e2e8f0;border-radius:4px;height:8px;overflow:hidden;">
                                    <div id="video-progress-bar" style="height:100%;background:linear-gradient(90deg,#e040a0,#7c3aed);border-radius:4px;transition:width .5s;width:<?php echo $video_progress['percent']; ?>%;"></div>
                                </div>
                                <span id="video-progress-label" style="font-size:12px;color:#64748b;min-width:36px;"><?php echo $video_progress['percent']; ?>%</span>
                                <?php if ($video_progress['completed']): ?>
                                    <span id="lesson-completed-badge" class="badge badge-success"><i class="fas fa-check-circle"></i> Complete</span>
                                <?php endif; ?>
                            </div>

                            <div class="plyr__video-embed" id="player">
                                <!-- FIX: origin must match the page host so YouTube postMessage
                                     does not throw "target origin does not match recipient" -->
                                <iframe height="500" src="<?php echo $video_url;?>?origin=<?php echo urlencode(base_url()); ?>&amp;iv_load_policy=3&amp;modestbranding=1&amp;playsinline=1&amp;showinfo=0&amp;rel=0&amp;enablejsapi=1" allowfullscreen allowtransparency allow="autoplay"></iframe>
                            </div>

                            <script src="<?php echo base_url();?>assets/global/plyr/plyr.js"></script>
                            <script>
                            const player = new Plyr('#player');
                            // Resume + track YouTube via Plyr events
                            (function(){
                                var lessonId = <?php echo (int)$lesson_id; ?>;
                                var courseId = <?php echo (int)$course_id; ?>;
                                var resumeAt  = <?php echo (int)$video_progress['watched_seconds']; ?>;
                                var saveTimer = null;
                                var csrfName  = document.querySelector('meta[name="csrf-name"]')  ? document.querySelector('meta[name="csrf-name"]').content  : '';
                                var csrfValue = document.querySelector('meta[name="csrf-token"]') ? document.querySelector('meta[name="csrf-token"]').content : '';

                                player.on('ready', function() {
                                    if (resumeAt > 5) { player.currentTime = resumeAt; }
                                });
                                player.on('play', function() {
                                    saveTimer = setInterval(function(){
                                        var d = {};
                                        d['lesson_id'] = lessonId; d['course_id'] = courseId;
                                        d['watched_seconds'] = Math.floor(player.currentTime);
                                        d['total_seconds']   = Math.floor(player.duration) || 0;
                                        d[csrfName] = csrfValue;
                                        $.post(SITE_URL + 'learning/save_video_progress', d, function(res){
                                            if(res && res.percent !== undefined){
                                                document.getElementById('video-progress-bar').style.width = res.percent + '%';
                                                document.getElementById('video-progress-label').textContent = res.percent + '%';
                                                if(res.completed && !document.getElementById('lesson-completed-badge')){
                                                    document.getElementById('video-progress-wrap').insertAdjacentHTML('beforeend','<span id="lesson-completed-badge" class="badge badge-success"><i class="fas fa-check-circle"></i> Complete</span>');
                                                }
                                            }
                                        }, 'json');
                                    }, 10000);
                                });
                                player.on('pause ended', function() {
                                    clearInterval(saveTimer);
                                    var d = {};
                                    d['lesson_id'] = lessonId; d['course_id'] = courseId;
                                    d['watched_seconds'] = Math.floor(player.currentTime);
                                    d['total_seconds']   = Math.floor(player.duration) || 0;
                                    d[csrfName] = csrfValue;
                                    $.post(SITE_URL + 'learning/save_video_progress', d, null, 'json');
                                });
                            })();
                            </script>
                            <!------------- PLYR.IO ------------>

                        <!-- If the video is vimeo video -->
                        <?php elseif ($provider == 'vimeo'):
                            $video_details = $this->video_model->getVideoDetails($video_url);
                            $video_id = $video_details['video_id'];?>
                            <!------------- PLYR.IO ------------>
                            <link rel="stylesheet" href="<?php echo base_url();?>assets/global/plyr/plyr.css">
                            <div class="plyr__video-embed" id="player">
                                <iframe height="500" src="https://player.vimeo.com/video/<?php echo $video_id; ?>?loop=false&amp;byline=false&amp;portrait=false&amp;title=false&amp;speed=true&amp;transparent=0&amp;gesture=media" allowfullscreen allowtransparency allow="autoplay"></iframe>
                            </div>

                            <script src="<?php echo base_url();?>assets/global/plyr/plyr.js"></script>
                            <script>const player = new Plyr('#player');</script>
                            <!------------- PLYR.IO ------------>

                        <!-- If the video is html5 video -->
                        <?php else :?>
                            <!------------- PLYR.IO ------------>
                            <link rel="stylesheet" href="<?php echo base_url();?>assets/global/plyr/plyr.css">

                            <!-- Video Progress Bar -->
                            <div id="video-progress-wrap" style="display:flex;align-items:center;gap:10px;margin-bottom:8px;padding:0 4px;">
                                <div style="flex:1;background:#e2e8f0;border-radius:4px;height:8px;overflow:hidden;">
                                    <div id="video-progress-bar" style="height:100%;background:linear-gradient(90deg,#e040a0,#7c3aed);border-radius:4px;transition:width .5s;width:<?php echo $video_progress['percent']; ?>%;"></div>
                                </div>
                                <span id="video-progress-label" style="font-size:12px;color:#64748b;min-width:36px;"><?php echo $video_progress['percent']; ?>%</span>
                                <?php if ($video_progress['completed']): ?>
                                    <span id="lesson-completed-badge" class="badge badge-success"><i class="fas fa-check-circle"></i> Complete</span>
                                <?php endif; ?>
                            </div>

                            <video poster="<?php echo $lesson_thumbnail_url;?>" id="player" playsinline controls>
                            <?php if (get_video_extension($video_url) == 'mp4'): ?>
                                <source src="<?php echo $video_url; ?>" type="video/mp4">
                                <?php elseif (get_video_extension($video_url) == 'webm'): ?>
                                    <source src="<?php echo $video_url; ?>" type="video/webm">
                                    <?php else: ?>
                                        <h4><?php get_phrase('video_url_is_not_supported'); ?></h4>
                                    <?php endif; ?>
                                </video>

                                <script src="<?php echo base_url();?>assets/global/plyr/plyr.js"></script>
                                <script>
                                const player = new Plyr('#player');
                                (function(){
                                    var lessonId  = <?php echo (int)$lesson_id; ?>;
                                    var courseId  = <?php echo (int)$course_id; ?>;
                                    var resumeAt  = <?php echo (int)$video_progress['watched_seconds']; ?>;
                                    var saveTimer = null;
                                    var csrfName  = document.querySelector('meta[name="csrf-name"]')  ? document.querySelector('meta[name="csrf-name"]').content  : '';
                                    var csrfValue = document.querySelector('meta[name="csrf-token"]') ? document.querySelector('meta[name="csrf-token"]').content : '';

                                    player.on('ready', function(){
                                        if (resumeAt > 5) { player.currentTime = resumeAt; }
                                    });
                                    player.on('play', function(){
                                        saveTimer = setInterval(function(){
                                            var d = {};
                                            d['lesson_id'] = lessonId; d['course_id'] = courseId;
                                            d['watched_seconds'] = Math.floor(player.currentTime);
                                            d['total_seconds']   = Math.floor(player.duration) || 0;
                                            d[csrfName] = csrfValue;
                                            $.post(SITE_URL + 'learning/save_video_progress', d, function(res){
                                                if(res && res.percent !== undefined){
                                                    document.getElementById('video-progress-bar').style.width = res.percent + '%';
                                                    document.getElementById('video-progress-label').textContent = res.percent + '%';
                                                    if(res.completed && !document.getElementById('lesson-completed-badge')){
                                                        document.getElementById('video-progress-wrap').insertAdjacentHTML('beforeend','<span id="lesson-completed-badge" class="badge badge-success"><i class="fas fa-check-circle"></i> Complete</span>');
                                                    }
                                                }
                                            }, 'json');
                                        }, 10000);
                                    });
                                    player.on('pause ended', function(){
                                        clearInterval(saveTimer);
                                        var d = {};
                                        d['lesson_id'] = lessonId; d['course_id'] = courseId;
                                        d['watched_seconds'] = Math.floor(player.currentTime);
                                        d['total_seconds']   = Math.floor(player.duration) || 0;
                                        d[csrfName] = csrfValue;
                                        $.post(SITE_URL + 'learning/save_video_progress', d, null, 'json');
                                    });
                                })();
                                </script>
                                <!------------- PLYR.IO ------------>
                            <?php endif; ?>
                    <?php elseif ($lesson_details['lesson_type'] == 'quiz'): ?>
                        <div class="mt-5">
                            <?php include 'quiz_view.php'; ?>
                        </div>
                    <?php else: ?>
                        <div class="mt-5">
                            <a href="<?php echo base_url().'uploads/lesson_files/'.$lesson_details['attachment']; ?>" class="btn btn-sign-up" download style="color: #fff;">
                                <i class="fa fa-download" style="font-size: 20px;"></i> <?php echo get_phrase('download').' '.$lesson_details['title']; ?>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                        <div class="" style="margin: 20px 0;" id = "lesson-summary">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo $lesson_details['lesson_type'] == 'quiz' ? get_phrase('instruction') : get_phrase("note"); ?>:</h5>
                                    <?php if ($lesson_details['summary'] == ""): ?>
                                        <p class="card-text"><?php echo $lesson_details['lesson_type'] == 'quiz' ? get_phrase('no_instruction_found') : get_phrase("no_summary_found"); ?></p>
                                    <?php else: ?>
                                        <p class="card-text"><?php echo $lesson_details['summary']; ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>


<script type="text/javascript">
// Auto-mark lesson as complete when page loads (student is viewing this lesson)
$(document).ready(function() {
    var course_id = <?php echo (int)$course_id; ?>;
    var lesson_id = <?php echo (int)$lesson_id; ?>;
    // Read CSRF token from meta tags (already present in this view)
    var csrfName  = document.querySelector('meta[name="csrf-name"]')  ? document.querySelector('meta[name="csrf-name"]').content  : '';
    var csrfToken = document.querySelector('meta[name="csrf-token"]') ? document.querySelector('meta[name="csrf-token"]').content : '';
    if (course_id > 0 && lesson_id > 0) {
        var postData = { course_id: course_id, lesson_id: lesson_id };
        if (csrfName) { postData[csrfName] = csrfToken; }
        $.ajax({
            type: 'POST',
            url: '<?php echo site_url('home/mark_lesson_complete'); ?>',
            data: postData,
            success: function(res) {
                try {
                    var data = JSON.parse(res);
                    if (data.status === 'success') {
                        // Show progress toast
                        if (typeof success_notify === 'function') {
                            success_notify('Progress: ' + data.progress + '% complete');
                        }
                        // Show certificate alert if just completed
                        if (data.token) {
                            setTimeout(function() {
                                if (confirm('Congratulations! You completed this course. Download your certificate?')) {
                                    window.open('<?php echo site_url('home/certificate/'); ?>' + data.token, '_blank');
                                }
                            }, 800);
                        }
                    }
                } catch(e) {}
            }
        });
    }
});
</script>

<?php
// ── LESSON COMMENTS ───────────────────────────────────────────────────────────
// FIX 1: $lesson_data was never defined — fetch it from the lesson_id the
//         controller passed to the view.
// FIX 2: $this->load->model() does not work reliably inside a view.
//         Use the CI super-object singleton get_instance() instead.
$CI =& get_instance();

// Build $lesson_data from the $lesson_id variable passed by Home::lesson()
$lesson_data = array();
if (!empty($lesson_id)) {
    $lesson_data = $CI->crud_model->get_lessons('lesson', $lesson_id)->row_array();
}

// If lesson_data is still empty (no valid lesson selected), skip the comments block
if (empty($lesson_data)) {
    // Nothing to show yet — a lesson must be selected first
} else {

$CI->load->model('LessonComment_model');
$comments      = $CI->LessonComment_model->get_by_lesson($lesson_data['id']);
$avg           = $CI->LessonComment_model->get_avg_rating($lesson_data['id']);
$user_id       = (int)$CI->session->userdata('user_id');
$is_enrolled   = $CI->db->where(['user_id'=>$user_id,'course_id'=>$lesson_data['course_id']])->count_all_results('enrol') > 0;
$has_commented = $CI->db->where(['lesson_id'=>$lesson_data['id'],'user_id'=>$user_id])->count_all_results('lesson_comments') > 0;
?>
<div class="lesson-comments-section mt-5" style="border-top:2px solid #eee;padding-top:30px;">
  <h4>Student Reviews <?php if($avg['total']>0): ?><span class="badge badge-warning"><?php echo $avg['average']; ?> ★ (<?php echo $avg['total']; ?>)</span><?php endif; ?></h4>

  <?php if ($is_enrolled && !$has_commented): ?>
  <div class="card mb-4"><div class="card-body">
    <h5>Leave a Review</h5>
    <?php if ($this->session->flashdata('error')): ?><div class="alert alert-danger"><?php echo $this->session->flashdata('error'); ?></div><?php endif; ?>
    <form action="<?php echo site_url('lesson_comment/add'); ?>" method="POST">
      <input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
      <input type="hidden" name="lesson_id" value="<?php echo $lesson_data['id']; ?>">
      <div class="form-group">
        <label>Rating (optional)</label>
        <div style="display:flex;flex-direction:row-reverse;justify-content:flex-end;">
          <?php for($s=5;$s>=1;$s--): ?>
          <input type="radio" id="star<?php echo $s; ?>" name="rating" value="<?php echo $s; ?>" style="display:none">
          <label for="star<?php echo $s; ?>" style="font-size:28px;color:#ccc;cursor:pointer;padding:0 3px;">&#9733;</label>
          <?php endfor; ?>
        </div>
      </div>
      <div class="form-group">
        <textarea name="comment" class="form-control" rows="4" placeholder="Share your thoughts..." required maxlength="2000"></textarea>
      </div>
      <button type="submit" class="btn btn-primary">Submit Review</button>
    </form>
  </div></div>
  <?php elseif ($has_commented): ?>
  <div class="alert alert-info">You have already reviewed this lesson.</div>
  <?php endif; ?>

  <?php foreach ($comments as $c): ?>
  <div class="card mb-3">
    <div class="card-body">
      <div class="d-flex justify-content-between">
        <div>
          <strong><?php echo htmlspecialchars($c['first_name'].' '.$c['last_name']); ?></strong>
          <small class="text-muted ml-2"><?php echo date('d M Y', strtotime($c['created_at'])); ?></small>
          <?php if ($c['rating']): ?><span class="ml-2 text-warning"><?php echo str_repeat('★',$c['rating']).str_repeat('☆',5-$c['rating']); ?></span><?php endif; ?>
        </div>
        <?php if ($this->session->userdata('admin_login') || $c['user_id']==$user_id): ?>
        <form action="<?php echo site_url('lesson_comment/delete/'.$c['id']); ?>" method="POST" style="display:inline">
          <input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
          <button class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete?')"><i class="fas fa-trash"></i></button>
        </form>
        <?php endif; ?>
      </div>
      <p class="mt-2 mb-0"><?php echo nl2br(htmlspecialchars($c['comment'])); ?></p>
    </div>
  </div>
  <?php endforeach; ?>
  <?php if (empty($comments)): ?><p class="text-muted">No reviews yet.</p><?php endif; ?>
</div>
<?php } // end if (!empty($lesson_data)) ?>
<style>
input[type=radio][name=rating]:checked ~ label, label[for^=star]:hover, label[for^=star]:hover ~ label { color:#f5a623; }
</style>