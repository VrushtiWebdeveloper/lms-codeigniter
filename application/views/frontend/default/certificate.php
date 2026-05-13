<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo isset($valid) ? 'Certificate Verification' : 'Certificate of Completion'; ?> | <?php echo html_escape($system_name); ?></title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }

  body {
    font-family: 'Georgia', serif;
    background: #f0f0f0;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 20px;
  }

  /* ── Verification page ─────────────────────────────────────────── */
  .verify-box {
    background: #fff;
    border-radius: 12px;
    padding: 40px;
    max-width: 520px;
    width: 100%;
    text-align: center;
    box-shadow: 0 4px 24px rgba(0,0,0,.12);
  }
  .verify-box .icon { font-size: 56px; margin-bottom: 16px; }
  .verify-box h2   { font-size: 22px; margin-bottom: 8px; }
  .verify-box p    { color: #555; margin-bottom: 6px; font-size: 15px; }
  .verify-box .valid   { color: #16a34a; }
  .verify-box .invalid { color: #dc2626; }

  /* ── Certificate ───────────────────────────────────────────────── */
  .cert-wrapper {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 20px;
    width: 100%;
    max-width: 900px;
  }

  .cert-actions {
    display: flex;
    gap: 12px;
  }
  .cert-actions a, .cert-actions button {
    padding: 10px 24px;
    border-radius: 6px;
    font-size: 14px;
    font-family: Arial, sans-serif;
    cursor: pointer;
    text-decoration: none;
    border: none;
  }
  .btn-print  { background: #6366f1; color: #fff; }
  .btn-back   { background: #e5e7eb; color: #374151; }

  /* ── Certificate card ──────────────────────────────────────────── */
  .certificate {
    width: 860px;
    min-height: 580px;
    background: #fff;
    position: relative;
    padding: 50px 60px;
    box-shadow: 0 8px 40px rgba(0,0,0,.18);
    border: 14px solid transparent;
    background-clip: padding-box;
  }

  /* Gold outer border effect */
  .certificate::before {
    content: '';
    position: absolute;
    inset: -14px;
    background: linear-gradient(135deg, #b8860b, #ffd700, #b8860b, #ffd700, #b8860b);
    z-index: -1;
    border-radius: 4px;
  }
  /* Inner decorative border */
  .certificate::after {
    content: '';
    position: absolute;
    inset: 16px;
    border: 2px solid #c9a84c;
    pointer-events: none;
  }

  .cert-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 28px;
  }
  .cert-logo {
    font-size: 22px;
    font-weight: bold;
    color: #1e3a5f;
    letter-spacing: 1px;
  }
  .cert-logo span { color: #c9a84c; }
  .cert-seal {
    width: 72px;
    height: 72px;
    border-radius: 50%;
    background: linear-gradient(135deg, #1e3a5f, #2d5a8e);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ffd700;
    font-size: 28px;
    box-shadow: 0 4px 12px rgba(0,0,0,.25);
  }

  .cert-header {
    text-align: center;
    margin-bottom: 20px;
  }
  .cert-header h1 {
    font-size: 38px;
    letter-spacing: 6px;
    color: #1e3a5f;
    text-transform: uppercase;
    font-weight: 400;
  }
  .cert-header .subtitle {
    font-size: 13px;
    letter-spacing: 3px;
    color: #888;
    text-transform: uppercase;
    margin-top: 4px;
  }

  .cert-divider {
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 16px 0;
  }
  .cert-divider hr { flex: 1; border: none; border-top: 1px solid #c9a84c; }
  .cert-divider span { color: #c9a84c; font-size: 18px; }

  .cert-body { text-align: center; margin-bottom: 28px; }
  .cert-body .presented {
    font-size: 14px;
    color: #888;
    letter-spacing: 2px;
    text-transform: uppercase;
    margin-bottom: 10px;
  }
  .cert-body .student-name {
    font-size: 40px;
    color: #1e3a5f;
    font-style: italic;
    margin-bottom: 14px;
    letter-spacing: 1px;
  }
  .cert-body .description {
    font-size: 15px;
    color: #444;
    line-height: 1.7;
    max-width: 580px;
    margin: 0 auto;
  }
  .cert-body .course-name {
    font-size: 20px;
    color: #1e3a5f;
    font-weight: bold;
    margin: 6px 0;
  }

  .cert-footer {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    margin-top: 32px;
    padding-top: 16px;
  }
  .cert-footer .sig-block { text-align: center; min-width: 160px; }
  .cert-footer .sig-line {
    border-top: 1px solid #333;
    padding-top: 6px;
    font-size: 12px;
    color: #555;
  }
  .cert-footer .sig-title { font-size: 11px; color: #888; margin-top: 2px; }

  .cert-footer .cert-meta { text-align: center; }
  .cert-footer .cert-id {
    font-size: 10px;
    color: #aaa;
    font-family: monospace;
    letter-spacing: 1px;
  }
  .cert-footer .cert-date { font-size: 12px; color: #555; margin-top: 4px; }
  .cert-footer .cert-verify {
    font-size: 10px;
    color: #888;
    margin-top: 4px;
  }

  @media print {
    body { background: #fff; padding: 0; }
    .cert-actions { display: none; }
    .certificate {
      box-shadow: none;
      width: 100%;
      page-break-inside: avoid;
    }
  }

  @media (max-width: 900px) {
    .certificate { width: 100%; padding: 28px 20px; }
    .cert-header h1 { font-size: 26px; letter-spacing: 3px; }
    .cert-body .student-name { font-size: 28px; }
  }
</style>
</head>
<body>

<?php if (isset($valid)): ?>
  <!-- ── VERIFICATION PAGE ──────────────────────────────────────── -->
  <div class="verify-box">
    <?php if ($valid): ?>
      <div class="icon">✅</div>
      <h2 class="valid">Certificate is Valid</h2>
      <p><strong><?php echo html_escape($student['first_name'] . ' ' . $student['last_name']); ?></strong></p>
      <p>successfully completed</p>
      <p><strong><?php echo html_escape($course['title']); ?></strong></p>
      <p style="margin-top:12px;color:#888;font-size:13px;">Issued on <?php echo $issued_date; ?></p>
      <p style="margin-top:8px;font-family:monospace;font-size:11px;color:#bbb;"><?php echo html_escape($cert['token']); ?></p>
      <a href="<?php echo site_url('home/certificate/' . $cert['token']); ?>"
         style="display:inline-block;margin-top:20px;padding:10px 24px;background:#6366f1;color:#fff;border-radius:6px;text-decoration:none;font-family:Arial,sans-serif;font-size:14px;">
        View Certificate
      </a>
    <?php else: ?>
      <div class="icon">❌</div>
      <h2 class="invalid">Certificate Not Found</h2>
      <p style="margin-top:12px;">This certificate token is invalid or does not exist.</p>
    <?php endif; ?>
    <a href="<?php echo site_url(); ?>"
       style="display:inline-block;margin-top:16px;padding:8px 20px;background:#e5e7eb;color:#374151;border-radius:6px;text-decoration:none;font-family:Arial,sans-serif;font-size:13px;">
      ← Back to Home
    </a>
  </div>

<?php else: ?>
  <!-- ── CERTIFICATE ────────────────────────────────────────────── -->
  <div class="cert-wrapper">

    <div class="cert-actions">
      <a href="<?php echo site_url('home/my_courses'); ?>" class="btn-back">← My Courses</a>
      <button class="btn-print" onclick="window.print()">🖨 Print / Save as PDF</button>
      <a href="<?php echo site_url('home/verify_certificate/' . $cert['token']); ?>"
         target="_blank" class="btn-back" style="background:#dcfce7;color:#166534;">🔗 Verify</a>
    </div>

    <div class="certificate">

      <div class="cert-top">
        <div class="cert-logo">
          <?php echo html_escape($system_name); ?>
        </div>
        <div class="cert-seal">🎓</div>
      </div>

      <div class="cert-header">
        <h1>Certificate</h1>
        <div class="subtitle">of Completion</div>
      </div>

      <div class="cert-divider">
        <hr><span>✦</span><hr>
      </div>

      <div class="cert-body">
        <p class="presented">This is to certify that</p>
        <div class="student-name">
          <?php echo html_escape($student['first_name'] . ' ' . $student['last_name']); ?>
        </div>
        <p class="description">
          has successfully completed the course
        </p>
        <div class="course-name">
          "<?php echo html_escape($course['title']); ?>"
        </div>
        <p class="description" style="margin-top:10px;">
          demonstrating commitment to learning and professional development.
        </p>
      </div>

      <div class="cert-divider">
        <hr><span>✦</span><hr>
      </div>

      <div class="cert-footer">
        <div class="sig-block">
          <div class="sig-line"><?php echo html_escape($system_name); ?></div>
          <div class="sig-title">Issued By</div>
        </div>

        <div class="cert-meta">
          <div class="cert-date">📅 <?php echo $issued_date; ?></div>
          <div class="cert-id">ID: <?php echo strtoupper(substr($cert['token'], 0, 16)); ?></div>
          <div class="cert-verify">
            Verify at: <?php echo base_url('home/verify_certificate/' . $cert['token']); ?>
          </div>
        </div>

        <div class="sig-block">
          <div class="sig-line"><?php echo html_escape($student['first_name'] . ' ' . $student['last_name']); ?></div>
          <div class="sig-title">Student</div>
        </div>
      </div>

    </div><!-- .certificate -->
  </div><!-- .cert-wrapper -->
<?php endif; ?>

</body>
</html>