/**
 * VIDEO PROGRESS TRACKER
 * File: assets/backend/js/video_progress.js
 *
 * Include this on lesson_page.php AFTER the video element is rendered.
 * Works with HTML5 <video> tags and YouTube iFrame API.
 *
 * Usage:
 *   initVideoProgress(lessonId, courseId, videoElement);
 *   initYouTubeProgress(lessonId, courseId, playerId);
 */

// ── HTML5 Video Progress Tracker ────────────────────────────────────────────

function initVideoProgress(lessonId, courseId, videoSelector) {
    var video = document.querySelector(videoSelector);
    if (!video) return;

    var saveInterval = null;
    var lastSaved    = 0;
    var csrfName     = document.querySelector('meta[name="csrf-name"]')  ? document.querySelector('meta[name="csrf-name"]').content  : '';
    var csrfValue    = document.querySelector('meta[name="csrf-token"]') ? document.querySelector('meta[name="csrf-token"]').content : '';

    // Resume from last position
    $.ajax({
        url: SITE_URL + 'learning/get_video_progress/' + lessonId,
        type: 'GET',
        success: function(data) {
            if (data && data.watched_seconds > 5) {
                video.currentTime = data.watched_seconds;
                if (data.completed) {
                    showCompletedBadge();
                }
            }
        }
    });

    function saveProgress() {
        var current = Math.floor(video.currentTime);
        var total   = Math.floor(video.duration) || 0;
        if (current === lastSaved || total === 0) return;
        lastSaved = current;

        var payload = {
            lesson_id:       lessonId,
            course_id:       courseId,
            watched_seconds: current,
            total_seconds:   total
        };
        payload[csrfName] = csrfValue;

        $.ajax({
            url:  SITE_URL + 'learning/save_video_progress',
            type: 'POST',
            data: payload,
            success: function(res) {
                updateProgressBar(res.percent);
                if (res.completed && !$('#lesson-completed-badge').length) {
                    showCompletedBadge();
                }
                // Refresh CSRF token for next call
                $.ajax({ url: SITE_URL + 'home/get_csrf_token', success: function(r) {
                    if (r && r.token_name) {
                        csrfName  = r.token_name;
                        csrfValue = r.token_value;
                    }
                }});
            }
        });
    }

    // Save every 10 seconds while playing
    video.addEventListener('play', function() {
        saveInterval = setInterval(saveProgress, 10000);
    });
    video.addEventListener('pause', function() {
        clearInterval(saveInterval);
        saveProgress(); // save on pause
    });
    video.addEventListener('ended', function() {
        clearInterval(saveInterval);
        saveProgress(); // save on end
    });
}

// ── YouTube iFrame Progress Tracker ─────────────────────────────────────────

function initYouTubeProgress(lessonId, courseId, playerId) {
    // Requires YouTube iFrame API (already loaded by YouTube embed)
    var saveInterval = null;
    var lastSaved    = 0;
    var csrfName     = document.querySelector('meta[name="csrf-name"]')  ? document.querySelector('meta[name="csrf-name"]').content  : '';
    var csrfValue    = document.querySelector('meta[name="csrf-token"]') ? document.querySelector('meta[name="csrf-token"]').content : '';

    // Resume
    $.ajax({
        url:SITE_URL + 'learning/get_video_progress/' + lessonId,
        type:'GET',
        success: function(data) {
            if (data && data.watched_seconds > 5 && window[playerId]) {
                window[playerId].seekTo(data.watched_seconds, true);
            }
        }
    });

    function saveYTProgress() {
        if (!window[playerId]) return;
        var current = Math.floor(window[playerId].getCurrentTime());
        var total   = Math.floor(window[playerId].getDuration()) || 0;
        if (current === lastSaved || total === 0) return;
        lastSaved = current;

        var payload = { lesson_id: lessonId, course_id: courseId, watched_seconds: current, total_seconds: total };
        payload[csrfName] = csrfValue;

        $.ajax({ url: SITE_URL + 'learning/save_video_progress', type:'POST', data: payload,
            success: function(res) {
                updateProgressBar(res.percent);
                if (res.completed) showCompletedBadge();
                $.ajax({ url: SITE_URL + 'home/get_csrf_token', success: function(r) {
                    if (r && r.token_name) { csrfName = r.token_name; csrfValue = r.token_value; }
                }});
            }
        });
    }

    // Called by YouTube player state change
    window['onYTPlayerStateChange_' + playerId] = function(event) {
        if (event.data === YT.PlayerState.PLAYING) {
            saveInterval = setInterval(saveYTProgress, 10000);
        } else {
            clearInterval(saveInterval);
            saveYTProgress();
        }
    };
}

// ── UI Helpers ───────────────────────────────────────────────────────────────

function updateProgressBar(percent) {
    var bar = document.getElementById('video-progress-bar');
    if (bar) {
        bar.style.width = percent + '%';
        bar.setAttribute('aria-valuenow', percent);
        var label = document.getElementById('video-progress-label');
        if (label) label.textContent = percent + '%';
    }
}

function showCompletedBadge() {
    var wrap = document.getElementById('video-progress-wrap');
    if (wrap && !document.getElementById('lesson-completed-badge')) {
        wrap.insertAdjacentHTML('beforeend',
            '<span id="lesson-completed-badge" class="badge badge-success ml-2">' +
            '<i class="fas fa-check-circle"></i> Lesson Complete!</span>'
        );
    }
}