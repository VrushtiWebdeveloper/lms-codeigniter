<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Login_rate_limiter.php
 * application/libraries/Login_rate_limiter.php
 *
 * FIX #2.8 — Store failed attempts in the database (keyed by IP),
 *             not in the session cookie. A bot can no longer bypass
 *             the limit by deleting its session cookie.
 *
 * REQUIRED — Run this SQL before deploying:
 *
 *   CREATE TABLE IF NOT EXISTS login_attempts (
 *       ip           VARCHAR(45)  NOT NULL,
 *       attempts     INT UNSIGNED NOT NULL DEFAULT 1,
 *       last_attempt INT UNSIGNED NOT NULL,
 *       PRIMARY KEY (ip)
 *   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
 *
 *   -- Optional: auto-purge stale rows
 *   CREATE EVENT IF NOT EXISTS purge_login_attempts
 *       ON SCHEDULE EVERY 1 HOUR
 *       DO DELETE FROM login_attempts
 *          WHERE UNIX_TIMESTAMP() - last_attempt > 900;
 */
class Login_rate_limiter
{
    /** Max failed attempts before lockout */
    const MAX_ATTEMPTS    = 5;

    /** Lockout duration in seconds (15 minutes) */
    const LOCKOUT_SECONDS = 900;

    /** CI super-object */
    protected $CI;

    public function __construct()
    {
        $this->CI = &get_instance();
        $this->CI->load->database();
    }

    /**
     * Check whether the current IP is locked out.
     * @return bool TRUE if locked out
     */
    public function is_locked_out()
    {
        $ip  = $this->CI->input->ip_address();
        $row = $this->_get_row($ip);

        if (empty($row)) {
            return FALSE;
        }

        $elapsed = time() - (int) $row['last_attempt'];

        // Lockout window expired — clean up and allow
        if ($elapsed >= self::LOCKOUT_SECONDS) {
            $this->_delete($ip);
            return FALSE;
        }

        return ((int) $row['attempts'] >= self::MAX_ATTEMPTS);
    }

    /**
     * How many seconds remain in the current lockout.
     * @return int
     */
    public function remaining_seconds()
    {
        $ip  = $this->CI->input->ip_address();
        $row = $this->_get_row($ip);

        if (empty($row)) {
            return 0;
        }

        $elapsed   = time() - (int) $row['last_attempt'];
        $remaining = self::LOCKOUT_SECONDS - $elapsed;
        return max(0, $remaining);
    }

    /**
     * Record one failed login attempt.
     * Uses INSERT … ON DUPLICATE KEY UPDATE so it's a single atomic query.
     */
    public function record_failure()
    {
        $ip = $this->CI->input->ip_address();

        // Atomic upsert: insert first attempt or increment existing counter.
        // If lockout window has passed, reset counter to 1 instead of incrementing.
        $this->CI->db->query(
            'INSERT INTO login_attempts (ip, attempts, last_attempt)
             VALUES (?, 1, UNIX_TIMESTAMP())
             ON DUPLICATE KEY UPDATE
                 attempts     = IF(UNIX_TIMESTAMP() - last_attempt >= ?, 1, attempts + 1),
                 last_attempt = UNIX_TIMESTAMP()',
            [$ip, self::LOCKOUT_SECONDS]
        );
    }

    /**
     * Clear the counter on successful login.
     */
    public function clear_on_success()
    {
        $this->_delete($this->CI->input->ip_address());
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function _get_row($ip)
    {
        return $this->CI->db
            ->get_where('login_attempts', ['ip' => $ip])
            ->row_array();
    }

    private function _delete($ip)
    {
        $this->CI->db->delete('login_attempts', ['ip' => $ip]);
    }
}