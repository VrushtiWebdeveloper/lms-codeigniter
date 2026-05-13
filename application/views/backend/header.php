<!-- Topbar Start -->
<div class="navbar-custom topnav-navbar topnav-navbar-dark" style="border-radius: 25px; background-color: #0f172a;">
    <div class="container-fluid">

        <!-- LOGO -->
        <a href="<?php echo site_url($this->session->userdata('role')); ?>" class="topnav-logo" style="min-width: unset;">
            <span class="topnav-logo-lg">
                <img src="<?php echo base_url('uploads/system/logo-light.png');?>" alt="<?php echo get_settings('system_name'); ?>" height="40">
            </span>
            <span class="topnav-logo-sm">
                <img src="<?php echo base_url('uploads/system/logo-light-sm.png');?>" alt="" height="40">
            </span>
        </a>

        <ul class="list-unstyled topbar-right-menu float-right mb-0">

            <!-- ══════════════════════════════════════════════
                 NOTIFICATION BELL
            ══════════════════════════════════════════════ -->
            <li class="dropdown notification-list" id="notif-bell-li" style="margin-right: 8px;">
                <a class="nav-link dropdown-toggle arrow-none"
                   data-toggle="dropdown"
                   href="#"
                   role="button"
                   id="notif-bell-btn"
                   aria-haspopup="true"
                   aria-expanded="false"
                   style="position:relative;padding:8px 12px;"
                   onclick="markAllReadOnOpen()">

                    <i class="fas fa-bell" style="font-size:18px;color:#fff;"></i>

                    <!-- Unread badge -->
                    <span id="notif-badge"
                          style="display:none;position:absolute;top:2px;right:4px;
                                 background:#ef4444;color:#fff;border-radius:50%;
                                 width:18px;height:18px;font-size:10px;font-weight:700;
                                 line-height:18px;text-align:center;">
                        0
                    </span>
                </a>

                <!-- Notification dropdown -->
                <div class="dropdown-menu dropdown-menu-right dropdown-menu-animated"
                     id="notif-dropdown"
                     style="width:360px;max-height:480px;overflow:hidden;padding:0;
                            border-radius:12px;box-shadow:0 8px 32px rgba(0,0,0,.15);">

                    <!-- Dropdown header -->
                    <div style="padding:14px 18px;background:#7c3aed;display:flex;justify-content:space-between;align-items:center;">
                        <span style="color:#fff;font-weight:700;font-size:14px;">
                            <i class="fas fa-bell"></i> Notifications
                            <span id="notif-header-count"
                                  style="background:rgba(255,255,255,.25);border-radius:20px;
                                         padding:1px 8px;font-size:11px;margin-left:4px;"></span>
                        </span>
                        <a href="#" onclick="ajaxMarkAllRead(); return false;"
                           style="color:rgba(255,255,255,.8);font-size:12px;text-decoration:none;">
                            Mark all read
                        </a>
                    </div>

                    <!-- Scrollable list -->
                    <div id="notif-list"
                         style="max-height:380px;overflow-y:auto;overflow-x:hidden;">
                        <div id="notif-loading" style="padding:28px;text-align:center;color:#9ca3af;">
                            <i class="fas fa-spinner fa-spin"></i> Loading...
                        </div>
                    </div>

                    <!-- Footer -->
                    <div style="padding:10px;text-align:center;border-top:1px solid #f1f5f9;background:#fafafa;">
                        <a href="#" onclick="fetchAllNotifications(); return false;"
                           style="color:#7c3aed;font-size:12px;font-weight:600;text-decoration:none;">
                            <i class="fas fa-sync-alt"></i> Refresh
                        </a>
                    </div>
                </div>
            </li>
            <!-- END NOTIFICATION BELL -->

            <!-- FIX: User dropdown — avatar no longer overlaps text.
                 Uses flexbox with gap so avatar and name/role sit side by side cleanly. -->
            <li class="dropdown notification-list">
                <a class="nav-link dropdown-toggle nav-user arrow-none mr-0"
                   data-toggle="dropdown"
                   id="topbar-userdrop"
                   href="#"
                   role="button"
                   aria-haspopup="true"
                   aria-expanded="false"
                   style="border-radius:25px; background-color:#0f172a;
                          display:flex; align-items:center; gap:8px;
                          padding:4px 12px 4px 6px;">

                    <!-- Avatar: fixed size, no position:absolute, flex-shrink:0 prevents squishing -->
                    <span class="account-user-avatar"
                          style="flex-shrink:0; display:inline-flex; align-items:center;">
                        <img src="<?php echo $this->user_model->get_user_image_url($this->session->userdata('user_id')); ?>"
                             alt="user-image"
                             class="rounded-circle"
                             style="width:32px; height:32px; object-fit:cover;
                                    border:2px solid rgba(255,255,255,0.5);">
                    </span>

                    <!-- Text: name + role stacked vertically, never hidden by avatar -->
                    <span style="color:#fff; display:flex; flex-direction:column;
                                 line-height:1.2; min-width:0;">
                        <?php
                        $logged_in_user_details = $this->user_model->get_all_user($this->session->userdata('user_id'))->row_array();
                        ?>
                        <span class="account-user-name"
                              style="font-weight:600; font-size:13px; white-space:nowrap;
                                     overflow:hidden; text-overflow:ellipsis; max-width:120px;">
                            <?php echo html_escape($logged_in_user_details['first_name'].' '.$logged_in_user_details['last_name']); ?>
                        </span>
                        <span class="account-position"
                              style="font-size:11px; opacity:0.8; white-space:nowrap;">
                            <?php echo strtolower($this->session->userdata('role')) == 'user' ? get_phrase('instructor') : get_phrase('admin'); ?>
                        </span>
                    </span>
                </a>

                <div class="dropdown-menu dropdown-menu-right dropdown-menu-animated topbar-dropdown-menu profile-dropdown"
                     aria-labelledby="topbar-userdrop">
                    <div class="dropdown-header noti-title">
                        <h6 class="text-overflow m-0"><?php echo get_phrase('welcome'); ?> !</h6>
                    </div>
                    <a href="<?php echo site_url(strtolower($this->session->userdata('role')).'/manage_profile'); ?>" class="dropdown-item notify-item">
                        <i class="mdi mdi-account-circle mr-1"></i>
                        <span><?php echo get_phrase('my_account'); ?></span>
                    </a>
                    <?php if (strtolower($this->session->userdata('role')) == 'admin'): ?>
                        <a href="<?php echo site_url('admin/system_settings'); ?>" class="dropdown-item notify-item">
                            <i class="mdi mdi-settings mr-1"></i>
                            <span><?php echo get_phrase('settings'); ?></span>
                        </a>
                    <?php endif; ?>
                    <a href="<?php echo site_url('login/logout'); ?>" class="dropdown-item notify-item">
                        <i class="mdi mdi-logout mr-1"></i>
                        <span><?php echo get_phrase('logout'); ?></span>
                    </a>
                </div>
            </li>

        </ul>

        <a class="button-menu-mobile disable-btn">
            <div class="lines">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </a>
        <div class="app-search">
            <h4 style="color: #ffffff; float: left; font-weight: 700;"><?php echo $this->db->get_where('settings', array('key'=>'system_name'))->row()->value; ?></h4>
            <a href="<?php echo site_url('home'); ?>" target="" class="btn btn-outline-light ml-3"><?php echo get_phrase('visit_website'); ?></a>
        </div>
    </div>
</div>
<!-- end Topbar -->

<!-- ══════════════════════════════════════════════════════════════
     NOTIFICATION SYSTEM JAVASCRIPT
══════════════════════════════════════════════════════════════ -->
<style>
.notif-item {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 12px 16px;
    border-bottom: 1px solid #f1f5f9;
    cursor: pointer;
    transition: background .15s;
    text-decoration: none !important;
    color: #374151 !important;
}
.notif-item:hover { background: #f8fafc; }
.notif-item.unread { background: #f5f3ff; border-left: 3px solid #7c3aed; }
.notif-item.unread:hover { background: #ede9fe; }
.notif-icon {
    width: 38px; height: 38px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0; font-size: 14px; color: #fff;
}
.notif-icon.success   { background: #10b981; }
.notif-icon.primary   { background: #7c3aed; }
.notif-icon.info      { background: #0ea5e9; }
.notif-icon.warning   { background: #f59e0b; }
.notif-icon.secondary { background: #6b7280; }
.notif-icon.danger    { background: #ef4444; }
.notif-title { font-weight: 600; font-size: 13px; line-height: 1.4; margin: 0 0 2px; }
.notif-body  { font-size: 12px; color: #6b7280; margin: 0 0 2px; }
.notif-time  { font-size: 11px; color: #9ca3af; }
.notif-dot   { width: 8px; height: 8px; border-radius: 50%; background: #7c3aed; flex-shrink: 0; margin-top: 6px; }
#notif-list::-webkit-scrollbar { width: 4px; }
#notif-list::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 2px; }

/* FIX: ensure the nav-user avatar doesn't overflow or overlap sibling text */
.nav-user .account-user-avatar {
    position: static !important;
    margin-right: 0 !important;
}
.nav-user .account-user-avatar img {
    width: 32px !important;
    height: 32px !important;
    object-fit: cover;
}
</style>

<script>
var NOTIF_SITE_URL   = '<?php echo site_url(); ?>';
var NOTIF_USER_ID    = <?php echo (int)$this->session->userdata('user_id'); ?>;
var notifLastId      = 0;
var notifPollTimer   = null;
var notifOpened      = false;

$(document).ready(function() {
    if (NOTIF_USER_ID > 0) {
        fetchAllNotifications();
        startNotifPolling();
    }
});

function fetchAllNotifications() {
    $.ajax({
        url:      NOTIF_SITE_URL + 'notification/fetch',
        type:     'GET',
        dataType: 'json',
        success:  function(data) {
            if (!data || !data.success) return;
            renderNotifications(data.notifications, data.unread_count);
            if (data.notifications.length > 0) {
                notifLastId = data.notifications[0].id;
            }
        }
    });
}

function startNotifPolling() {
    notifPollTimer = setInterval(function() {
        $.ajax({
            url:      NOTIF_SITE_URL + 'notification/poll/' + notifLastId,
            type:     'GET',
            dataType: 'json',
            success:  function(data) {
                if (!data) return;
                updateBadge(data.unread_count);
                if (data.notifications && data.notifications.length > 0) {
                    notifLastId = data.notifications[0].id;
                    data.notifications.forEach(function(n) {
                        $('#notif-list').prepend(buildNotifItem(n));
                    });
                    $('#notif-loading').hide();
                }
            }
        });
    }, 20000);
}

function renderNotifications(notifications, unreadCount) {
    updateBadge(unreadCount);
    $('#notif-loading').hide();
    var listEl = $('#notif-list');
    listEl.empty();
    if (!notifications || notifications.length === 0) {
        listEl.html(
            '<div style="padding:32px;text-align:center;color:#9ca3af;">' +
            '<i class="fas fa-bell-slash fa-2x mb-2"></i><br>No notifications yet</div>'
        );
        return;
    }
    notifications.forEach(function(n) {
        listEl.append(buildNotifItem(n));
    });
}

function buildNotifItem(n) {
    var unreadClass = (n.is_read == 0) ? 'unread' : '';
    var url = n.url
        ? NOTIF_SITE_URL + 'notification/redirect/' + n.id
        : '#';
    var senderHtml = n.sender_name
        ? '<span style="color:#7c3aed;font-weight:600;">' + n.sender_name + '</span> &mdash; '
        : '';
    return '<a href="' + url + '" class="notif-item ' + unreadClass + '" data-id="' + n.id + '"' +
           ' onclick="markOneRead(' + n.id + ')">' +
           '  <div class="notif-icon ' + (n.color || 'primary') + '">' +
           '    <i class="' + (n.icon || 'fas fa-bell') + '"></i>' +
           '  </div>' +
           '  <div style="flex:1;min-width:0;">' +
           '    <p class="notif-title">' + (n.title || '') + '</p>' +
           (n.body ? '<p class="notif-body">' + senderHtml + n.body + '</p>' : '') +
           '    <span class="notif-time"><i class="fas fa-clock"></i> ' + (n.time_ago || '') + '</span>' +
           '  </div>' +
           (n.is_read == 0 ? '<div class="notif-dot"></div>' : '') +
           '</a>';
}

function updateBadge(count) {
    var badge = $('#notif-badge');
    var headerCount = $('#notif-header-count');
    if (count > 0) {
        badge.text(count > 99 ? '99+' : count).show();
        headerCount.text('(' + count + ' unread)');
    } else {
        badge.hide();
        headerCount.text('');
    }
}

function markOneRead(notifId) {
    $.post(NOTIF_SITE_URL + 'notification/mark_read/' + notifId, {}, function() {
        var item = $('[data-id="' + notifId + '"]');
        item.removeClass('unread');
        item.find('.notif-dot').remove();
        var current = parseInt($('#notif-badge').text()) || 0;
        if (current > 1) {
            updateBadge(current - 1);
        } else {
            updateBadge(0);
        }
    });
}

function markAllReadOnOpen() {
    if (!notifOpened) {
        notifOpened = true;
        setTimeout(function() { notifOpened = false; }, 3000);
    }
}

function ajaxMarkAllRead() {
    $.post(NOTIF_SITE_URL + 'notification/mark_all_read', {}, function(res) {
        updateBadge(0);
        $('#notif-list .notif-item').removeClass('unread');
        $('#notif-list .notif-dot').remove();
    }, 'json');
}
</script>
<!-- END NOTIFICATION SYSTEM -->