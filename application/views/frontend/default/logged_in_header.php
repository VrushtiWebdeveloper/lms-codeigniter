<?php
$user_details = array();
if ($this->session->userdata('user_id')) {
    $user_row = $this->user_model->get_user($this->session->userdata('user_id'))->row_array();
    if (!empty($user_row)) {
        $user_details = $user_row;
    }
}
$user_id    = isset($user_details['id'])         ? $user_details['id']         : 0;
$user_fname = isset($user_details['first_name']) ? $user_details['first_name'] : 'User';
$user_lname = isset($user_details['last_name'])  ? $user_details['last_name']  : '';
$user_email = isset($user_details['email'])      ? $user_details['email']      : '';
$user_photo = file_exists(FCPATH.'uploads/user_image/'.$user_id.'.jpg')
              ? base_url().'uploads/user_image/'.$user_id.'.jpg'
              : base_url().'uploads/user_image/placeholder.png';
?>

<!-- ══════════════════════════════════════════════════════════════════════
     NAVBAR STYLES — dark navy theme matching the screenshot
     All CSS is scoped to .lms-navbar so it won't affect other page styles
════════════════════════════════════════════════════════════════════════ -->
<style>
/* ── Navbar base ──────────────────────────────────────────────────────── */
.lms-navbar-wrapper {
    background-color: #1a2035;
    border-bottom: 1px solid rgba(255,255,255,0.06);
    position: sticky;
    top: 0;
    z-index: 1050;
    width: 100%;
}

.lms-navbar {
    display: flex;
    align-items: center;
    height: 64px;
    padding: 0 24px;
    gap: 12px;
    flex-wrap: nowrap;
    max-width: 1400px;
    margin: 0 auto;
}

/* ── Logo ─────────────────────────────────────────────────────────────── */
.lms-navbar .lms-brand {
    display: flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
    flex-shrink: 0;
    margin-right: 8px;
}
.lms-navbar .lms-brand img {
    height: 36px;
    width: auto;
    object-fit: contain;
    filter: brightness(0) saturate(100%) invert(27%) sepia(95%) saturate(3000%) hue-rotate(290deg) brightness(1.1) contrast(1.1);
}
.lms-navbar .lms-brand-text {
    color: #ffffff;
    font-size: 20px;
    font-weight: 700;
    letter-spacing: -0.3px;
    white-space: nowrap;
    display: inline !important;
}

/* ── Nav links (Courses) ──────────────────────────────────────────────── */
.lms-navbar .lms-nav-links {
    display: flex;
    align-items: center;
    gap: 4px;
    flex-shrink: 0;
}
.lms-navbar .lms-nav-links a {
    color: #c8cfe0;
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
    padding: 6px 14px;
    border-radius: 8px;
    transition: background 0.2s, color 0.2s;
    white-space: nowrap;
    display: flex;
    align-items: center;
    gap: 6px;
}
.lms-navbar .lms-nav-links a:hover {
    background: rgba(255,255,255,0.08);
    color: #ffffff;
}
.lms-navbar .lms-nav-links a i {
    font-size: 13px;
    opacity: 0.8;
}

/* ── Spacer — pushes right-side items to the right ───────────────────── */
.lms-navbar .lms-spacer {
    flex: 1;
}

/* ── Action buttons (Instructor / My Courses) ─────────────────────────── */
.lms-navbar .lms-btn-group {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-shrink: 0;
}

.lms-navbar .lms-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 7px 18px;
    border-radius: 25px;
    font-size: 13.5px;
    font-weight: 500;
    text-decoration: none;
    white-space: nowrap;
    transition: all 0.2s ease;
    cursor: pointer;
    border: none;
    line-height: 1;
}

/* Instructor button — outlined white */
.lms-navbar .lms-btn-instructor {
    background: transparent;
    border: 1.5px solid rgba(255,255,255,0.35);
    color: #e0e6f0;
}
.lms-navbar .lms-btn-instructor:hover {
    background: rgba(255,255,255,0.1);
    border-color: rgba(255,255,255,0.6);
    color: #ffffff;
    text-decoration: none;
}

/* My Courses button — outlined white */
.lms-navbar .lms-btn-mycourses {
    background: transparent;
    border: 1.5px solid rgba(255,255,255,0.35);
    color: #e0e6f0;
    min-width: 108px;
}
.lms-navbar .lms-btn-mycourses:hover {
    background: rgba(255,255,255,0.1);
    border-color: rgba(255,255,255,0.6);
    color: #ffffff;
    text-decoration: none;
}

/* ── Icon buttons (wishlist, cart) ────────────────────────────────────── */
.lms-navbar .lms-icon-group {
    display: flex;
    align-items: center;
    gap: 4px;
    flex-shrink: 0;
}

/* Override existing wishlist/cart icon colours to suit dark navbar */
.lms-navbar .menu-icon-box .icon a,
.lms-navbar .menu-icon-box .icon i {
    color: #c8cfe0 !important;
}
.lms-navbar .menu-icon-box .icon a:hover,
.lms-navbar .menu-icon-box .icon a:hover i {
    color: #ffffff !important;
}
/* Badge counts on cart/wishlist */
.lms-navbar .menu-icon-box .icon .count,
.lms-navbar .menu-icon-box .icon span.badge {
    background-color: #e74c3c !important;
    color: #fff !important;
}

/* ── Search bar ────────────────────────────────────────────────────────── */
.lms-navbar .lms-search-wrap {
    flex: 0 1 320px;
    min-width: 160px;
}
.lms-navbar .lms-search-wrap .input-group {
    border-radius: 25px;
    overflow: hidden;
    background: rgba(255,255,255,0.08);
    border: 1px solid rgba(255,255,255,0.12);
    transition: border-color 0.2s, background 0.2s;
}
.lms-navbar .lms-search-wrap .input-group:focus-within {
    background: rgba(255,255,255,0.12);
    border-color: rgba(255,255,255,0.28);
}
.lms-navbar .lms-search-wrap .form-control {
    background: transparent;
    border: none;
    box-shadow: none;
    color: #e0e6f0;
    font-size: 13.5px;
    padding: 8px 16px;
}
.lms-navbar .lms-search-wrap .form-control::placeholder {
    color: rgba(200,207,224,0.55);
}
.lms-navbar .lms-search-wrap .btn {
    background: transparent;
    border: none;
    color: #c8cfe0;
    padding: 8px 14px;
}
.lms-navbar .lms-search-wrap .btn:hover {
    color: #ffffff;
}

/* ── User avatar ──────────────────────────────────────────────────────── */
.lms-navbar .lms-user-wrap {
    flex-shrink: 0;
    position: relative;
}
.lms-navbar .lms-user-wrap .user-box .icon a img,
.lms-navbar .user-box .icon img {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid rgba(255,255,255,0.25);
    transition: border-color 0.2s;
}
.lms-navbar .lms-user-wrap .user-box .icon a:hover img,
.lms-navbar .user-box .icon a:hover img {
    border-color: rgba(255,255,255,0.6);
}

/* ── Mobile nav toggles ───────────────────────────────────────────────── */
.lms-navbar .mobile-header-buttons {
    display: none;
    list-style: none;
    margin: 0;
    padding: 0;
}
@media (max-width: 991px) {
    .lms-navbar .mobile-header-buttons {
        display: flex;
        gap: 8px;
    }
    .lms-navbar .mobile-header-buttons a {
        color: #c8cfe0;
        text-decoration: none;
        font-size: 13px;
        padding: 6px 10px;
        border: 1px solid rgba(255,255,255,0.2);
        border-radius: 6px;
    }
    .lms-navbar .lms-search-wrap { display: none; }
    .lms-navbar .lms-btn-group   { display: none; }
    .lms-navbar .lms-nav-links   { display: none; }
}
</style>

<!-- ══════════════════════════════════════════════════════════════════════
     NAVBAR HTML
════════════════════════════════════════════════════════════════════════ -->
<div class="lms-navbar-wrapper">
  <div class="lms-navbar">

    <!-- Mobile toggles -->
    <ul class="mobile-header-buttons">
      <li><a class="mobile-nav-trigger" href="#mobile-primary-nav">Menu<span></span></a></li>
      <li><a class="mobile-search-trigger" href="#mobile-search">Search<span></span></a></li>
    </ul>

    <!-- ── Logo ─────────────────────────────────────────────────────── -->
    <a href="<?php echo site_url(''); ?>" class="lms-brand">
      <img src="<?php echo base_url().'uploads/system/logo-light-sm.png'; ?>"
           alt="<?php echo htmlspecialchars(get_settings('system_name')); ?>">
      <span class="lms-brand-text">academy</span>
    </a>

    <!-- ── Nav links ─────────────────────────────────────────────────── -->
    <div class="lms-nav-links">
      <?php include 'menu.php'; ?>
    </div>

    <!-- ── Spacer ────────────────────────────────────────────────────── -->
    <div class="lms-spacer"></div>

    <!-- ── Instructor + My Courses buttons — FIXED: separate, no overlap ── -->
    <div class="lms-btn-group">

      <?php if (get_settings('allow_instructor') == 1): ?>
      <a href="<?php echo site_url('user'); ?>" class="lms-btn lms-btn-instructor">
        <?php echo get_phrase('instructor'); ?>
      </a>
      <?php endif; ?>

      <a href="<?php echo site_url('home/my_courses'); ?>" class="lms-btn lms-btn-mycourses">
        <?php echo get_phrase('my_courses'); ?>
      </a>

    </div>

    <!-- ── Wishlist & Cart icons ─────────────────────────────────────── -->
    <div class="lms-icon-group">
      <div class="wishlist-box menu-icon-box" id="wishlist_items">
        <?php include 'wishlist_items.php'; ?>
      </div>
      <div class="cart-box menu-icon-box" id="cart_items">
        <?php include 'cart_items.php'; ?>
      </div>
    </div>

    <!-- ── Search bar ────────────────────────────────────────────────── -->
    <div class="lms-search-wrap">
      <form class="inline-form" action="<?php echo site_url('home/search'); ?>" method="get">
        <div class="input-group search-box">
          <input type="text" name="query" class="form-control"
                 placeholder="<?php echo get_phrase('search_for_courses'); ?>">
          <div class="input-group-append">
            <button class="btn" type="submit"><i class="fas fa-search"></i></button>
          </div>
        </div>
      </form>
    </div>

    <!-- ── User avatar + dropdown ────────────────────────────────────── -->
    <div class="lms-user-wrap">
      <div class="user-box menu-icon-box">
        <div class="icon">
          <a href="javascript:void(0);">
            <img src="<?php echo $user_photo; ?>" alt="<?php echo htmlspecialchars($user_fname); ?>">
          </a>
        </div>
        <div class="dropdown user-dropdown corner-triangle top-right">
          <ul class="user-dropdown-menu">

            <li class="dropdown-user-info">
              <a href="#">
                <div class="clearfix">
                  <div class="user-image float-left">
                    <img src="<?php echo $user_photo; ?>" alt="" class="img-fluid">
                  </div>
                  <div class="user-details">
                    <div class="user-name">
                      <span class="hi"><?php echo get_phrase('hi'); ?>,</span>
                      <?php echo htmlspecialchars($user_fname.' '.$user_lname); ?>
                    </div>
                    <div class="user-email">
                      <span class="email"><?php echo htmlspecialchars($user_email); ?></span>
                      <span class="welcome"><?php echo get_phrase('welcome_back'); ?></span>
                    </div>
                  </div>
                </div>
              </a>
            </li>

            <li class="user-dropdown-menu-item">
              <a href="<?php echo site_url('home/my_courses'); ?>">
                <i class="far fa-gem"></i><?php echo get_phrase('my_courses'); ?>
              </a>
            </li>
            <li class="user-dropdown-menu-item">
              <a href="<?php echo site_url('home/my_wishlist'); ?>">
                <i class="far fa-heart"></i><?php echo get_phrase('my_wishlist'); ?>
              </a>
            </li>
            <li class="user-dropdown-menu-item">
              <a href="<?php echo site_url('home/my_messages'); ?>">
                <i class="far fa-envelope"></i><?php echo get_phrase('my_messages'); ?>
              </a>
            </li>
            <li class="user-dropdown-menu-item">
              <a href="<?php echo site_url('home/purchase_history'); ?>">
                <i class="fas fa-shopping-cart"></i><?php echo get_phrase('purchase_history'); ?>
              </a>
            </li>
            <li class="user-dropdown-menu-item">
              <a href="<?php echo site_url('home/profile/user_profile'); ?>">
                <i class="fas fa-user"></i><?php echo get_phrase('user_profile'); ?>
              </a>
            </li>
            <li class="dropdown-user-logout user-dropdown-menu-item">
              <a href="<?php echo site_url('login/logout/user'); ?>">
                <?php echo get_phrase('log_out'); ?>
              </a>
            </li>

          </ul>
        </div>
      </div>
    </div>

  </div><!-- /.lms-navbar -->
</div><!-- /.lms-navbar-wrapper -->