<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Subscription_model
 * File: application/models/Subscription_model.php
 */
class Subscription_model extends CI_Model {

    public function __construct()
    {
        parent::__construct();
    }

    // ── Admin: create plan ───────────────────────────────────────
    public function create_plan()
    {
        $data = array(
            'title'        => html_escape($this->input->post('title')),
            'description'  => html_escape($this->input->post('description')),
            'price'        => (float) $this->input->post('price'),
            'duration_days'=> (int)   $this->input->post('duration_days'),
            'access_type'  => $this->input->post('access_type'),
            'is_active'    => 1,
            'date_added'   => time(),
        );
        $this->db->insert('subscription_plans', $data);
        return $this->db->insert_id();
    }

    // ── Admin: update plan ───────────────────────────────────────
    public function update_plan($plan_id)
    {
        $data = array(
            'title'        => html_escape($this->input->post('title')),
            'description'  => html_escape($this->input->post('description')),
            'price'        => (float) $this->input->post('price'),
            'duration_days'=> (int)   $this->input->post('duration_days'),
            'access_type'  => $this->input->post('access_type'),
            'is_active'    => (int)   $this->input->post('is_active'),
        );
        $this->db->where('id', (int)$plan_id);
        $this->db->update('subscription_plans', $data);
    }

    // ── Admin: delete plan ───────────────────────────────────────
    public function delete_plan($plan_id)
    {
        $this->db->delete('subscription_plans', array('id' => (int)$plan_id));
    }

    // ── Get all active plans ─────────────────────────────────────
    public function get_all_plans($active_only = FALSE)
    {
        if ($active_only) $this->db->where('is_active', 1);
        return $this->db->get('subscription_plans')->result_array();
    }

    // ── Get single plan ──────────────────────────────────────────
    public function get_plan_by_id($plan_id)
    {
        return $this->db->get_where('subscription_plans', array('id' => (int)$plan_id))->row_array();
    }

    // ── Activate subscription for user after payment ─────────────
    public function activate_subscription($user_id, $plan_id, $amount_paid, $payment_type)
    {
        $plan = $this->get_plan_by_id($plan_id);
        if (empty($plan)) return FALSE;

        $starts_at  = time();
        $expires_at = $starts_at + ($plan['duration_days'] * 86400);

        // Deactivate any previous active subscription
        $this->db->where('user_id', (int)$user_id);
        $this->db->update('user_subscriptions', array('is_active' => 0));

        $this->db->insert('user_subscriptions', array(
            'user_id'      => (int) $user_id,
            'plan_id'      => (int) $plan_id,
            'amount_paid'  => (float) $amount_paid,
            'payment_type' => $payment_type,
            'starts_at'    => $starts_at,
            'expires_at'   => $expires_at,
            'is_active'    => 1,
            'date_added'   => time(),
        ));
        return TRUE;
    }

    // ── Get active subscription for a user ───────────────────────
    public function get_active_subscription($user_id)
    {
        $this->db->where('user_id',   (int)$user_id);
        $this->db->where('is_active', 1);
        $this->db->where('expires_at >', time());
        return $this->db->get('user_subscriptions')->row_array();
    }

    // ── Check if user has active subscription ─────────────────────
    public function user_has_active_subscription($user_id)
    {
        return !empty($this->get_active_subscription($user_id));
    }

    // ── Expire overdue subscriptions (run via cron or on login) ──
    public function expire_overdue_subscriptions()
    {
        $this->db->where('expires_at <', time());
        $this->db->where('is_active', 1);
        $this->db->update('user_subscriptions', array('is_active' => 0));
    }

    // ── Check if user can access a specific course (subscription) ─
    public function user_can_access_via_subscription($user_id, $course_id)
    {
        $sub = $this->get_active_subscription($user_id);
        if (empty($sub)) return FALSE;

        $plan = $this->get_plan_by_id($sub['plan_id']);
        if (empty($plan)) return FALSE;

        // 'all' access type = every course
        if ($plan['access_type'] === 'all') return TRUE;

        return FALSE;
    }

    // ── Get user subscription history ────────────────────────────
    public function get_user_subscription_history($user_id)
    {
        $this->db->select('us.*, sp.title as plan_title, sp.duration_days');
        $this->db->from('user_subscriptions us');
        $this->db->join('subscription_plans sp', 'sp.id = us.plan_id');
        $this->db->where('us.user_id', (int)$user_id);
        $this->db->order_by('us.date_added', 'DESC');
        return $this->db->get()->result_array();
    }
}