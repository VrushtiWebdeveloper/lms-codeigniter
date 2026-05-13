<?php
/*
 * includes_top.php
 * File: application/views/frontend/default/includes_top.php
 *
 * FEATURE 2 CHANGE:
 *   Added lazy-load.css link (last line of CSS section).
 *   Everything else is identical to original.
 */
?>
<link rel="favicon" href="<?php echo base_url().'assets/frontend/default/img/icons/favicon.ico' ?>">
<link rel="apple-touch-icon" href="<?php echo base_url().'assets/frontend/default/img/icons/icon.png'; ?>">
<link rel="stylesheet" href="<?php echo base_url().'assets/frontend/default/css/jquery.webui-popover.min.css'; ?>">
<link rel="stylesheet" href="<?php echo base_url().'assets/frontend/default/css/select2.min.css'; ?>">
<link rel="stylesheet" href="<?php echo base_url().'assets/frontend/default/css/slick.css'; ?>">
<link rel="stylesheet" href="<?php echo base_url().'assets/frontend/default/css/slick-theme.css'; ?>">
<!-- font awesome 5 -->
<link rel="stylesheet" href="<?php echo base_url().'assets/frontend/default/css/fontawesome-all.min.css'; ?>">

<link rel="stylesheet" href="<?php echo base_url().'assets/frontend/default/css/bootstrap.min.css'; ?>">
<link rel="stylesheet" href="<?php echo base_url().'assets/frontend/default/css/bootstrap-tagsinput.css'; ?>">
<link rel="stylesheet" href="<?php echo base_url().'assets/frontend/default/css/main.css'; ?>">
<link rel="stylesheet" href="<?php echo base_url().'assets/frontend/default/css/responsive.css'; ?>">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?php echo base_url().'assets/global/toastr/toastr.css' ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/nestable2/1.6.0/jquery.nestable.min.css" />

<!-- ====== UI Redesign CSS (load AFTER main.css so overrides apply) ====== -->
<link rel="stylesheet" href="<?php echo base_url().'assets/frontend/default/css/theme-vars.css'; ?>">
<link rel="stylesheet" href="<?php echo base_url().'assets/frontend/default/css/navbar.css'; ?>">
<link rel="stylesheet" href="<?php echo base_url().'assets/frontend/default/css/home.css'; ?>">
<link rel="stylesheet" href="<?php echo base_url().'assets/frontend/default/css/courses.css'; ?>">
<link rel="stylesheet" href="<?php echo base_url().'assets/frontend/default/css/auth.css'; ?>">
<link rel="stylesheet" href="<?php echo base_url().'assets/frontend/default/css/dashboard.css'; ?>">
<link rel="stylesheet" href="<?php echo base_url().'assets/frontend/default/css/footer.css'; ?>">

<!-- FEATURE 2: Lazy load CSS — fade-in + CLS prevention -->
<link rel="stylesheet" href="<?php echo base_url().'assets/frontend/default/css/lazy-load.css'; ?>">
<!-- ====================================================================== -->

<script src="<?php echo base_url('assets/backend/js/jquery-3.3.1.min.js'); ?>"></script>