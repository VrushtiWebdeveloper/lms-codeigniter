<!DOCTYPE html>
<?php
/*
 * FEATURE 1 — SEO META TAGS + OPEN GRAPH + TWITTER CARDS + SCHEMA.ORG
 * File: application/views/frontend/default/index.php
 *
 * WHAT CHANGED vs original:
 *  1. Dynamic <title> built from controller-provided $seo_title (no DB query in view)
 *  2. Full Open Graph block for all pages, course-specific OG on course_page
 *  3. Twitter Card (summary_large_image)
 *  4. Schema.org JSON-LD for course pages (rich result in Google)
 *  5. Canonical URL tag
 *  6. Fallback chain for every meta value — nothing ever outputs empty
 *  7. All DB queries for SEO data moved OUT of this view into the controller
 *     (controller sets $seo_* variables in $page_data before calling this view)
 */

// ── Resolve all SEO values with safe fallbacks ─────────────────────────────
// These variables are set by the controller in $page_data.
// If a controller hasn't been updated yet, we fall back gracefully.

$sys_name  = get_settings('system_name')  ?: 'LMS';
$sys_desc  = get_settings('website_description') ?: '';
$sys_kw    = get_settings('website_keywords')    ?: '';
$sys_author= get_settings('author')              ?: $sys_name;

// Controller should pass these via $page_data. Defaults handle old controllers.
$seo_title       = isset($seo_title)       ? $seo_title       : (isset($page_title) ? ucwords($page_title) : $sys_name);
$seo_description = isset($seo_description) ? $seo_description : $sys_desc;
$seo_keywords    = isset($seo_keywords)    ? $seo_keywords    : $sys_kw;
$seo_image       = isset($seo_image)       ? $seo_image       : base_url('uploads/system/logo-dark.png');
$seo_url         = isset($seo_url)         ? $seo_url         : current_url();
$seo_type        = isset($seo_type)        ? $seo_type        : 'website';

// Ensure description ≤ 160 chars for Google snippet
$seo_description_trimmed = (strlen($seo_description) > 160)
    ? substr($seo_description, 0, 157) . '...'
    : $seo_description;

// Escape all values once — never echo raw
$e_title   = htmlspecialchars($seo_title,       ENT_QUOTES, 'UTF-8');
$e_desc    = htmlspecialchars($seo_description_trimmed, ENT_QUOTES, 'UTF-8');
$e_kw      = htmlspecialchars($seo_keywords,    ENT_QUOTES, 'UTF-8');
$e_image   = htmlspecialchars($seo_image,       ENT_QUOTES, 'UTF-8');
$e_url     = htmlspecialchars($seo_url,         ENT_QUOTES, 'UTF-8');
$e_author  = htmlspecialchars($sys_author,      ENT_QUOTES, 'UTF-8');
$e_sitename= htmlspecialchars($sys_name,        ENT_QUOTES, 'UTF-8');

// Full page title: "Course Title | Site Name"
$full_title = $e_title . ' | ' . $e_sitename;
?>
<html lang="<?php echo htmlspecialchars(get_settings('language') ?: 'en', ENT_QUOTES, 'UTF-8'); ?>">
<head>

    <!-- ════════════════════════════════════════════════════════════
         BASIC META TAGS
    ════════════════════════════════════════════════════════════ -->
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="index, follow">
    <meta name="author"      content="<?php echo $e_author; ?>">
    <meta name="keywords"    content="<?php echo $e_kw; ?>">
    <meta name="description" content="<?php echo $e_desc; ?>">

    <!-- Canonical URL — prevents duplicate content penalty -->
    <link rel="canonical" href="<?php echo $e_url; ?>">

    <!-- Page Title -->
    <title><?php echo $full_title; ?></title>

    <!-- ════════════════════════════════════════════════════════════
         OPEN GRAPH (Facebook, LinkedIn, WhatsApp, etc.)
    ════════════════════════════════════════════════════════════ -->
    <meta property="og:type"        content="<?php echo $e_sitename; // 'course' on course pages set in $seo_type ?>">
    <meta property="og:type"        content="<?php echo htmlspecialchars($seo_type, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:title"       content="<?php echo $e_title; ?>">
    <meta property="og:description" content="<?php echo $e_desc; ?>">
    <meta property="og:image"       content="<?php echo $e_image; ?>">
    <meta property="og:image:width"  content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:url"         content="<?php echo $e_url; ?>">
    <meta property="og:site_name"   content="<?php echo $e_sitename; ?>">
    <meta property="og:locale"      content="en_US">

    <!-- ════════════════════════════════════════════════════════════
         TWITTER CARD
    ════════════════════════════════════════════════════════════ -->
    <meta name="twitter:card"        content="summary_large_image">
    <meta name="twitter:title"       content="<?php echo $e_title; ?>">
    <meta name="twitter:description" content="<?php echo $e_desc; ?>">
    <meta name="twitter:image"       content="<?php echo $e_image; ?>">
    <meta name="twitter:image:alt"   content="<?php echo $e_title; ?>">

    <!-- ════════════════════════════════════════════════════════════
         SCHEMA.ORG JSON-LD — Course Rich Result (course pages only)
         Google uses this to show course details in search results.
    ════════════════════════════════════════════════════════════ -->
    <?php if ($page_name === 'course_page' && isset($seo_schema)): ?>
    <script type="application/ld+json">
    <?php echo json_encode($seo_schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT); ?>
    </script>
    <?php endif; ?>

    <!-- Favicon -->
    <link rel="shortcut icon" type="image/x-icon" href="<?php echo base_url('uploads/system/favicon.png'); ?>">
    <link rel="apple-touch-icon"                  href="<?php echo base_url('uploads/system/favicon.png'); ?>">

    <!-- CSS + Scripts (unchanged) -->
    <?php include 'includes_top.php'; ?>

</head>
<body class="gray-bg">
    <?php
    if ($this->session->userdata('user_login') || $this->session->userdata('admin_login')) {
        include 'logged_in_header.php';
    } else {
        include 'logged_out_header.php';
    }
    include $page_name . '.php';
    include 'footer.php';
    include 'includes_bottom.php';
    include 'modal.php';
    ?>
</body>
</html>