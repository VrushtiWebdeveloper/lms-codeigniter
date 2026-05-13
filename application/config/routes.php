<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * routes.php
 * application/config/routes.php
 *
 * FIX #2.10 — Block Install controller after installation using a lock file.
 *             Once install.lock exists in the webroot, /install/* redirects to home.
 */

// ── Block Install controller if already installed ─────────────────────────
if (file_exists(FCPATH . 'install.lock')) {
    $route['install']       = 'home';
    $route['install/(:any)'] = 'home';
}

// ── Default ───────────────────────────────────────────────────────────────
$route['default_controller']   = 'home';
$route['404_override']         = '';
$route['translate_uri_dashes'] = FALSE;

// ── FEATURE 1: Coupon routes ──────────────────────────────────────────────
$route['home/apply_coupon']               = 'home/apply_coupon';
$route['home/remove_coupon']              = 'home/remove_coupon';

$route['admin/coupons']                   = 'admin/coupons';
$route['admin/coupon_form/(:any)']        = 'admin/coupon_form/$1';
$route['admin/coupon_form/(:any)/(:num)'] = 'admin/coupon_form/$1/$2';
$route['admin/coupon_delete/(:num)']      = 'admin/coupon_delete/$1';

// ── FEATURE 2: Bundle routes ──────────────────────────────────────────────
$route['home/bundles']                    = 'home/bundles';
$route['home/bundle_detail/(:num)']       = 'home/bundle_detail/$1';
$route['home/bundle_checkout/(:num)']     = 'home/bundle_checkout/$1';
$route['home/bundle_payment_success/(:any)/(:num)/(:num)/(:any)'] =
    'home/bundle_payment_success/$1/$2/$3/$4';

$route['admin/bundles']                   = 'admin/bundles';
$route['admin/bundle_form/(:any)']        = 'admin/bundle_form/$1';
$route['admin/bundle_form/(:any)/(:num)'] = 'admin/bundle_form/$1/$2';
$route['admin/bundle_delete/(:num)']      = 'admin/bundle_delete/$1';

// ── FEATURE 3: Subscription routes ───────────────────────────────────────
$route['home/subscription_plans']                               = 'home/subscription_plans';
$route['home/subscribe/(:num)']                                 = 'home/subscribe/$1';
$route['home/subscription_success/(:any)/(:num)/(:num)/(:any)'] =
    'home/subscription_success/$1/$2/$3/$4';
$route['home/my_subscription']                                  = 'home/my_subscription';

$route['admin/subscription_plans']        = 'admin/subscription_plans';
$route['admin/plan_form/(:any)']          = 'admin/plan_form/$1';
$route['admin/plan_form/(:any)/(:num)']   = 'admin/plan_form/$1/$2';
$route['admin/plan_delete/(:num)']        = 'admin/plan_delete/$1';

// ── FEATURE 4: Affiliate routes ───────────────────────────────────────────
$route['home/my_referrals']               = 'home/my_referrals';
$route['admin/affiliate_commissions']     = 'admin/affiliate_commissions';
$route['admin/mark_commission_paid/(:num)'] = 'admin/mark_commission_paid/$1';

// ── Analytics ─────────────────────────────────────────────────────────────
$route['admin/analytics']                 = 'admin/analytics';

// ── Review Moderation ─────────────────────────────────────────────────────
$route['admin/reviews']              = 'admin/reviews';
$route['admin/reviews/(:any)']       = 'admin/reviews/$1';

// ── Certificates ──────────────────────────────────────────────────────────
$route['home/certificate/(:any)']         = 'home/certificate/$1';
$route['home/verify_certificate/(:any)']  = 'home/verify_certificate/$1';
$route['home/mark_lesson_complete']       = 'home/mark_lesson_complete';

// ── REST API
$route['api/auth/login']             = 'api/Auth/login_post';
$route['api/auth/register']          = 'api/Auth/register_post';
$route['api/auth/refresh']           = 'api/Auth/refresh_post';
$route['api/auth/me']                = 'api/Auth/me_get';
$route['api/courses']                = 'api/Course/index_get';
$route['api/courses/(:num)']         = 'api/Course/show_get/$1';
$route['api/courses/(:num)/lessons'] = 'api/Course/lessons_get/$1';
$route['api/courses/(:num)/enroll']  = 'api/Course/enroll_post/$1';
$route['api/lessons/(:num)']         = 'api/Course/lesson_get/$1';
$route['api/user/profile']           = 'api/User/profile_get';
$route['api/user/profile/update']    = 'api/User/profile_put';
$route['api/user/password']          = 'api/User/password_put';
$route['api/user/courses']           = 'api/User/courses_get';
// ── Lesson Comments
$route['lesson_comment/add']           = 'LessonComment/add';
$route['lesson_comment/delete/(:num)'] = 'LessonComment/delete/$1';
$route['lesson_comment/list/(:num)']   = 'LessonComment/list_comments/$1';
// ── Live Classes
$route['live_class/create']           = 'LiveClass/create';
$route['live_class/join/(:num)']      = 'LiveClass/join/$1';
$route['live_class/cancel/(:num)']    = 'LiveClass/cancel/$1';
$route['live_class/manage']           = 'LiveClass/manage';