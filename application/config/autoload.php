<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
 * autoload.php
 * application/config/autoload.php
 *
 * FEATURE 3 CHANGE:
 *  - Added 'cache' to $autoload['drivers'] so $this->cache is available
 *    in all controllers without manually calling $this->load->driver('cache').
 *
 * Everything else unchanged.
 */

// ── Auto-load Packages ────────────────────────────────────────
$autoload['packages'] = array();

// ── Auto-load Libraries ───────────────────────────────────────
$autoload['libraries'] = array('xmlrpc', 'pagination');

// ── Auto-load Drivers ─────────────────────────────────────────
// FEATURE 3: Added 'cache' driver — enables $this->cache in all controllers
$autoload['drivers'] = array('cache');

// ── Auto-load Helpers ─────────────────────────────────────────
$autoload['helper'] = array(
    'url', 'file', 'form', 'security', 'string', 'inflector',
    'directory', 'download', 'user', 'multi_language',
    'common', 'pagination'
);

// ── Auto-load Config ──────────────────────────────────────────
$autoload['config'] = array();

// ── Auto-load Language ────────────────────────────────────────
$autoload['language'] = array();

// ── Auto-load Models ──────────────────────────────────────────
$autoload['model'] = array(
    'user_model',
    'crud_model',
    'video_model',
    'email_model',
    'payment_model',
    'analytics_model',
    'coupon_model',
    'bundle_model',
    'subscription_model',
    'affiliate_model',
    'learning_model',  // FIX: required by lessons.php view (drip, prerequisites, video progress)
);