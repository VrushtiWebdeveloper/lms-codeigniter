<!-- ══════════════════════════════════════════════════════════════════════
     LOGGED-OUT NAVBAR STYLES — dark navy theme matching logged_in_header
════════════════════════════════════════════════════════════════════════ -->
<style>
/* Uses the same .lms-navbar-wrapper / .lms-navbar rules defined in
   logged_in_header.php. If this file is shown on pages WITHOUT the
   logged-in header, paste the full CSS block from logged_in_header.php
   here too. The styles below handle the logged-out specific additions. */

/* Sign In / Sign Up buttons */
.lms-signin-group {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-shrink: 0;
}

.lms-btn-login {
    display: inline-flex;
    align-items: center;
    padding: 7px 20px;
    border-radius: 25px;
    font-size: 13.5px;
    font-weight: 500;
    text-decoration: none;
    white-space: nowrap;
    transition: all 0.2s ease;
    background: transparent;
    border: 1.5px solid rgba(255,255,255,0.35);
    color: #e0e6f0;
    line-height: 1;
}
.lms-btn-login:hover {
    background: rgba(255,255,255,0.1);
    border-color: rgba(255,255,255,0.6);
    color: #ffffff;
    text-decoration: none;
}

.lms-btn-signup {
    display: inline-flex;
    align-items: center;
    padding: 7px 20px;
    border-radius: 25px;
    font-size: 13.5px;
    font-weight: 600;
    text-decoration: none;
    white-space: nowrap;
    transition: all 0.2s ease;
    background: #e74c3c;
    border: 1.5px solid #e74c3c;
    color: #ffffff;
    line-height: 1;
}
.lms-btn-signup:hover {
    background: #c0392b;
    border-color: #c0392b;
    color: #ffffff;
    text-decoration: none;
}

/* Admin button */
.lms-btn-admin {
    display: inline-flex;
    align-items: center;
    padding: 7px 18px;
    border-radius: 25px;
    font-size: 13.5px;
    font-weight: 500;
    text-decoration: none;
    white-space: nowrap;
    background: transparent;
    border: 1.5px solid rgba(255,255,255,0.35);
    color: #e0e6f0;
    transition: all 0.2s ease;
    line-height: 1;
}
.lms-btn-admin:hover {
    background: rgba(255,255,255,0.1);
    border-color: rgba(255,255,255,0.6);
    color: #ffffff;
    text-decoration: none;
}

/* ── Duplicate the base navbar CSS here so logged-out pages also get
      the correct dark style even if logged_in_header is never loaded ── */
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
.lms-navbar .lms-spacer { flex: 1; }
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
.lms-navbar .lms-search-wrap .btn:hover { color: #ffffff; }
.lms-navbar .lms-icon-group {
    display: flex;
    align-items: center;
    gap: 4px;
    flex-shrink: 0;
}
.lms-navbar .menu-icon-box .icon a,
.lms-navbar .menu-icon-box .icon i { color: #c8cfe0 !important; }
.lms-navbar .menu-icon-box .icon a:hover,
.lms-navbar .menu-icon-box .icon a:hover i { color: #ffffff !important; }
.lms-navbar .menu-icon-box .icon .count,
.lms-navbar .menu-icon-box .icon span.badge {
    background-color: #e74c3c !important;
    color: #fff !important;
}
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
    .lms-navbar .lms-signin-group { display: none; }
    .lms-navbar .lms-nav-links    { display: none; }
}
</style>

<!-- ══════════════════════════════════════════════════════════════════════
     NAVBAR HTML (logged-out state)
════════════════════════════════════════════════════════════════════════ -->
<div class="lms-navbar-wrapper">
  <div class="lms-navbar">

    <!-- Mobile toggles -->
    <ul class="mobile-header-buttons">
      <li><a class="mobile-nav-trigger" href="#mobile-primary-nav">Menu<span></span></a></li>
      <li><a class="mobile-search-trigger" href="#mobile-search">Search<span></span></a></li>
    </ul>

    <!-- ── Logo ──────────────────────────────────────────────────────── -->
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

    <!-- ── Search bar ────────────────────────────────────────────────── -->
    <div class="lms-search-wrap">
      <form class="inline-form" action="<?php echo site_url('home/search'); ?>" method="get">
        <div class="input-group search-box mobile-search">
          <input type="text" name="query" class="form-control"
                 placeholder="<?php echo get_phrase('search_for_courses'); ?>">
          <div class="input-group-append">
            <button class="btn" type="submit"><i class="fas fa-search"></i></button>
          </div>
        </div>
      </form>
    </div>

    <!-- ── Admin button (if admin is logged in on logged-out header) ─── -->
    <?php if ($this->session->userdata('admin_login')): ?>
    <a href="<?php echo site_url('admin'); ?>" class="lms-btn-admin">
      <?php echo get_phrase('administrator'); ?>
    </a>
    <?php endif; ?>

    <!-- ── Cart icon ─────────────────────────────────────────────────── -->
    <div class="lms-icon-group">
      <div class="cart-box menu-icon-box" id="cart_items">
        <?php include 'cart_items.php'; ?>
      </div>
    </div>

    <!-- ── Sign In / Sign Up buttons ─────────────────────────────────── -->
    <?php if (!$this->session->userdata('user_login') && !$this->session->userdata('admin_login')): ?>
    <div class="lms-signin-group">
      <a href="<?php echo site_url('home/login'); ?>" class="lms-btn-login">
        <?php echo get_phrase('log_in'); ?>
      </a>
      <a href="<?php echo site_url('home/sign_up'); ?>" class="lms-btn-signup">
        <?php echo get_phrase('sign_up'); ?>
      </a>
    </div>
    <?php endif; ?>

  </div><!-- /.lms-navbar -->
</div><!-- /.lms-navbar-wrapper -->