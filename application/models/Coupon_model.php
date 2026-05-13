<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Coupon_model
 * File: application/models/Coupon_model.php
 */
class Coupon_model extends CI_Model {

    public function __construct()
    {
        parent::__construct();
    }

    // ── Admin: create coupon ─────────────────────────────────────
    public function create_coupon()
    {
        $expiry = $this->input->post('expiry_date');
        $data = array(
            'code'        => strtoupper(trim($this->input->post('code'))),
            'type'        => $this->input->post('type'),
            'value'       => (float) $this->input->post('value'),
            'min_amount'  => (float) $this->input->post('min_amount'),
            'max_uses'    => (int)   $this->input->post('max_uses'),
            'expiry_date' => !empty($expiry) ? $expiry : NULL,
            'is_active'   => 1,
            'date_added'  => time(),
        );
        $this->db->insert('coupons', $data);
        return $this->db->insert_id();
    }

    // ── Admin: update coupon ─────────────────────────────────────
    public function update_coupon($id)
    {
        $expiry = $this->input->post('expiry_date');
        $data = array(
            'code'        => strtoupper(trim($this->input->post('code'))),
            'type'        => $this->input->post('type'),
            'value'       => (float) $this->input->post('value'),
            'min_amount'  => (float) $this->input->post('min_amount'),
            'max_uses'    => (int)   $this->input->post('max_uses'),
            'expiry_date' => !empty($expiry) ? $expiry : NULL,
            'is_active'   => (int) $this->input->post('is_active'),
        );
        $this->db->where('id', (int)$id);
        $this->db->update('coupons', $data);
    }

    // ── Admin: delete coupon ─────────────────────────────────────
    public function delete_coupon($id)
    {
        $this->db->delete('coupons', array('id' => (int)$id));
    }

    // ── Admin: get all coupons ───────────────────────────────────
    public function get_all_coupons()
    {
        return $this->db->get('coupons')->result_array();
    }

    // ── Admin: get single coupon ─────────────────────────────────
    public function get_coupon_by_id($id)
    {
        return $this->db->get_where('coupons', array('id' => (int)$id))->row_array();
    }

    // ── Validate coupon at checkout ──────────────────────────────
    // Returns array: ['valid' => bool, 'message' => string, 'coupon' => array|null]
    public function validate_coupon($code, $cart_total)
    {
        $code   = strtoupper(trim($code));
        $coupon = $this->db->get_where('coupons', array('code' => $code, 'is_active' => 1))->row_array();

        if (empty($coupon)) {
            return array('valid' => FALSE, 'message' => 'Coupon code is invalid.', 'coupon' => NULL);
        }

        // Expiry check
        if (!empty($coupon['expiry_date']) && strtotime($coupon['expiry_date']) < strtotime(date('Y-m-d'))) {
            return array('valid' => FALSE, 'message' => 'This coupon has expired.', 'coupon' => NULL);
        }

        // Usage limit check
        if ($coupon['max_uses'] > 0 && $coupon['used_count'] >= $coupon['max_uses']) {
            return array('valid' => FALSE, 'message' => 'This coupon has reached its usage limit.', 'coupon' => NULL);
        }

        // Minimum amount check
        if ($cart_total < $coupon['min_amount']) {
            return array(
                'valid'   => FALSE,
                'message' => 'Minimum cart amount for this coupon is '.currency($coupon['min_amount']).'.',
                'coupon'  => NULL
            );
        }

        return array('valid' => TRUE, 'message' => 'Coupon applied successfully!', 'coupon' => $coupon);
    }

    // ── Calculate discounted total ───────────────────────────────
    public function calculate_discount($coupon, $cart_total)
    {
        if ($coupon['type'] === 'percent') {
            $discount = ($cart_total * $coupon['value']) / 100;
        } else {
            $discount = $coupon['value'];
        }
        $discount = min($discount, $cart_total); // can't discount more than total
        return round($discount, 2);
    }

    // ── Increment used_count after successful payment ────────────
    public function increment_used_count($code)
    {
        $this->db->set('used_count', 'used_count + 1', FALSE);
        $this->db->where('code', strtoupper($code));
        $this->db->update('coupons');
    }
}