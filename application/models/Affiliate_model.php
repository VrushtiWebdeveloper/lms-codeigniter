<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Affiliate_model
 * File: application/models/Affiliate_model.php
 */
class Affiliate_model extends CI_Model {

    // Commission rate (%) instructors earn on referred purchases
    const COMMISSION_RATE = 10.00;

    public function __construct()
    {
        parent::__construct();
    }

    // ── Generate referral code for a user ────────────────────────
    public function generate_referral_code($user_id)
    {
        $code = strtoupper(substr(md5($user_id . time()), 0, 10));
        $this->db->where('id', (int)$user_id);
        $this->db->update('users', array('referral_code' => $code));
        return $code;
    }

    // ── Get referral code (or generate one) ──────────────────────
    public function get_or_create_referral_code($user_id)
    {
        $user = $this->db->get_where('users', array('id' => (int)$user_id))->row_array();
        if (!empty($user['referral_code'])) return $user['referral_code'];
        return $this->generate_referral_code($user_id);
    }

    // ── Get referral link ─────────────────────────────────────────
    public function get_referral_link($user_id)
    {
        $code = $this->get_or_create_referral_code($user_id);
        return site_url('home/sign_up?ref=' . $code);
    }

    // ── Track referral when new user registers ────────────────────
    // Call this from Login::register() after user is created
    public function track_referral($referred_user_id, $referral_code)
    {
        if (empty($referral_code)) return FALSE;

        // Find referrer by code
        $referrer = $this->db->get_where('users', array('referral_code' => $referral_code))->row_array();
        if (empty($referrer)) return FALSE;

        // Don't self-refer
        if ($referrer['id'] == $referred_user_id) return FALSE;

        // Don't track twice
        $exists = $this->db->get_where('referrals', array('referred_id' => (int)$referred_user_id))->num_rows();
        if ($exists) return FALSE;

        $this->db->insert('referrals', array(
            'referrer_id' => (int) $referrer['id'],
            'referred_id' => (int) $referred_user_id,
            'date_added'  => time(),
        ));

        // Store on user record too
        $this->db->where('id', (int)$referred_user_id);
        $this->db->update('users', array('referred_by' => $referrer['id']));

        return TRUE;
    }

    // ── Record commission when referred user makes a purchase ─────
    // Call this from payment_success flow
    public function record_commission($buyer_user_id, $payment_id, $sale_amount)
    {
        // Check if buyer was referred
        $referral = $this->db->get_where('referrals', array('referred_id' => (int)$buyer_user_id))->row_array();
        if (empty($referral)) return FALSE;

        $commission_amount = round(($sale_amount * self::COMMISSION_RATE) / 100, 2);

        $this->db->insert('affiliate_commissions', array(
            'referrer_id'       => (int)   $referral['referrer_id'],
            'referred_id'       => (int)   $buyer_user_id,
            'payment_id'        => (int)   $payment_id,
            'sale_amount'       => (float) $sale_amount,
            'commission_rate'   => self::COMMISSION_RATE,
            'commission_amount' => $commission_amount,
            'status'            => 'pending',
            'date_added'        => time(),
        ));

        return $commission_amount;
    }

    // ── Get instructor's referral stats ──────────────────────────
    public function get_instructor_stats($instructor_id)
    {
        // Total referred users
        $total_referrals = $this->db->get_where('referrals',
            array('referrer_id' => (int)$instructor_id))->num_rows();

        // Total commissions
        $this->db->select_sum('commission_amount');
        $total_earned = $this->db->get_where('affiliate_commissions',
            array('referrer_id' => (int)$instructor_id))->row()->commission_amount ?? 0;

        // Pending commissions
        $this->db->select_sum('commission_amount');
        $this->db->where('referrer_id', (int)$instructor_id);
        $this->db->where('status', 'pending');
        $pending = $this->db->get('affiliate_commissions')->row()->commission_amount ?? 0;

        return array(
            'total_referrals' => $total_referrals,
            'total_earned'    => (float) $total_earned,
            'pending'         => (float) $pending,
            'paid'            => (float) ($total_earned - $pending),
        );
    }

    // ── Get commission list for instructor ────────────────────────
    public function get_instructor_commissions($instructor_id)
    {
        $this->db->select('ac.*, u.first_name, u.last_name, u.email');
        $this->db->from('affiliate_commissions ac');
        $this->db->join('users u', 'u.id = ac.referred_id');
        $this->db->where('ac.referrer_id', (int)$instructor_id);
        $this->db->order_by('ac.date_added', 'DESC');
        return $this->db->get()->result_array();
    }

    // ── Admin: mark commission as paid ────────────────────────────
    public function mark_commission_paid($commission_id)
    {
        $this->db->where('id', (int)$commission_id);
        $this->db->update('affiliate_commissions', array('status' => 'paid'));
    }

    // ── Admin: get all commissions ────────────────────────────────
    public function get_all_commissions()
    {
        $this->db->select('ac.*, ref.first_name AS ref_fname, ref.last_name AS ref_lname, bu.first_name AS buyer_fname, bu.last_name AS buyer_lname');
        $this->db->from('affiliate_commissions ac');
        $this->db->join('users ref', 'ref.id = ac.referrer_id');
        $this->db->join('users bu',  'bu.id  = ac.referred_id');
        $this->db->order_by('ac.date_added', 'DESC');
        return $this->db->get()->result_array();
    }

    // ── Store referral code in cookie (7 days) ────────────────────
    public function set_referral_cookie($ref_code)
    {
        if (empty($ref_code)) return;
        $this->input->set_cookie('lms_ref', $ref_code, 60 * 60 * 24 * 7);
    }

    // ── Read referral code from cookie or GET param ───────────────
    public function get_referral_code_from_request()
    {
        $ref = $this->input->get('ref');
        if (!empty($ref)) {
            $this->set_referral_cookie($ref);
            return $ref;
        }
        return $this->input->cookie('lms_ref');
    }
}