<?php
// application/views/frontend/default/my_referrals.php
?>
<section class="page-header-area my-course-area" style="background-color:green;">
    <div class="container">
        <div class="row">
            <div class="col">
                <h1 class="page-title">My Referrals & Commissions</h1>
                <ul>
                    <li><a href="<?php echo site_url('home/my_courses'); ?>">My Courses</a></li>
                    <li class="active"><a href="">Referrals</a></li>
                </ul>
            </div>
        </div>
    </div>
</section>

<section style="background:#f1f5f9;padding:40px 0 60px;">
    <div class="container">

        <!-- Stats row -->
        <div class="row mb-4">
            <div class="col-sm-6 col-lg-3">
                <div style="background:#fff;border-radius:14px;border:1px solid #e2e8f0;padding:20px;text-align:center;box-shadow:0 2px 8px rgba(11,24,48,0.06);">
                    <i class="fas fa-users" style="font-size:28px;color:#e040a0;margin-bottom:10px;display:block;"></i>
                    <div style="font-size:28px;font-weight:800;color:#1e293b;"><?php echo $stats['total_referrals']; ?></div>
                    <div style="font-size:12px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:0.6px;">Total Referrals</div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div style="background:#fff;border-radius:14px;border:1px solid #e2e8f0;padding:20px;text-align:center;box-shadow:0 2px 8px rgba(11,24,48,0.06);">
                    <i class="fas fa-coins" style="font-size:28px;color:#f59e0b;margin-bottom:10px;display:block;"></i>
                    <div style="font-size:28px;font-weight:800;color:#1e293b;"><?php echo currency($stats['total_earned']); ?></div>
                    <div style="font-size:12px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:0.6px;">Total Earned</div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div style="background:#fff;border-radius:14px;border:1px solid #e2e8f0;padding:20px;text-align:center;box-shadow:0 2px 8px rgba(11,24,48,0.06);">
                    <i class="fas fa-clock" style="font-size:28px;color:#7c3aed;margin-bottom:10px;display:block;"></i>
                    <div style="font-size:28px;font-weight:800;color:#1e293b;"><?php echo currency($stats['pending']); ?></div>
                    <div style="font-size:12px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:0.6px;">Pending</div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div style="background:#fff;border-radius:14px;border:1px solid #e2e8f0;padding:20px;text-align:center;box-shadow:0 2px 8px rgba(11,24,48,0.06);">
                    <i class="fas fa-check-circle" style="font-size:28px;color:#10b981;margin-bottom:10px;display:block;"></i>
                    <div style="font-size:28px;font-weight:800;color:#1e293b;"><?php echo currency($stats['paid']); ?></div>
                    <div style="font-size:12px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:0.6px;">Paid Out</div>
                </div>
            </div>
        </div>

        <!-- Referral link box -->
        <div style="background:#fff;border-radius:16px;border:1px solid #e2e8f0;padding:24px;margin-bottom:24px;box-shadow:0 2px 8px rgba(11,24,48,0.06);">
            <h5 style="font-size:15px;font-weight:800;color:#1e293b;margin-bottom:6px;">
                <i class="fas fa-link" style="color:#e040a0;margin-right:8px;"></i>Your Referral Link
            </h5>
            <p style="font-size:13px;color:#64748b;margin-bottom:14px;">
                Share this link. When someone signs up and purchases a course, you earn <?php echo \Affiliate_model::COMMISSION_RATE; ?>% commission.
            </p>
            <div style="display:flex;gap:8px;align-items:center;">
                <input type="text" id="ref_link_input" value="<?php echo htmlspecialchars($referral_link); ?>"
                       class="form-control" readonly style="font-size:13px;border-radius:10px;">
                <button onclick="copyReferralLink()"
                        style="background:linear-gradient(135deg,#e040a0,#7c3aed);color:#fff;border:none;border-radius:10px;padding:0 20px;height:42px;font-size:13px;font-weight:700;white-space:nowrap;cursor:pointer;">
                    <i class="fas fa-copy mr-1"></i>Copy
                </button>
            </div>
            <div id="copy_msg" style="font-size:12px;color:#059669;margin-top:6px;display:none;">
                <i class="fas fa-check-circle mr-1"></i>Link copied to clipboard!
            </div>
        </div>

        <!-- Commission history -->
        <div style="background:#fff;border-radius:16px;border:1px solid #e2e8f0;padding:24px;box-shadow:0 2px 8px rgba(11,24,48,0.06);">
            <h5 style="font-size:15px;font-weight:800;color:#1e293b;margin-bottom:18px;">Commission History</h5>
            <?php if (empty($commissions)): ?>
                <div style="text-align:center;padding:30px;color:#94a3b8;">
                    <i class="fas fa-receipt" style="font-size:32px;margin-bottom:12px;display:block;"></i>
                    No commissions yet. Share your referral link to start earning!
                </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr>
                        <th>Student</th>
                        <th>Email</th>
                        <th>Sale Amount</th>
                        <th>Your Commission</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr></thead>
                    <tbody>
                        <?php foreach ($commissions as $c): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($c['first_name'].' '.$c['last_name']); ?></td>
                            <td style="font-size:12px;color:#64748b;"><?php echo htmlspecialchars($c['email']); ?></td>
                            <td><?php echo currency($c['sale_amount']); ?></td>
                            <td><strong style="color:#e040a0;"><?php echo currency($c['commission_amount']); ?></strong></td>
                            <td>
                                <span style="font-size:11px;font-weight:700;padding:3px 10px;border-radius:20px;
                                    background:<?php echo $c['status']==='paid' ? 'rgba(16,185,129,0.1)' : 'rgba(245,158,11,0.1)'; ?>;
                                    color:<?php echo $c['status']==='paid' ? '#059669' : '#d97706'; ?>;">
                                    <?php echo ucfirst($c['status']); ?>
                                </span>
                            </td>
                            <td style="font-size:12px;color:#94a3b8;"><?php echo date('d M Y', $c['date_added']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

    </div>
</section>

<script>
function copyReferralLink() {
    var input = document.getElementById('ref_link_input');
    input.select();
    input.setSelectionRange(0, 99999);
    navigator.clipboard.writeText(input.value).then(function() {
        document.getElementById('copy_msg').style.display = 'block';
        setTimeout(function() {
            document.getElementById('copy_msg').style.display = 'none';
        }, 3000);
    });
}
</script>