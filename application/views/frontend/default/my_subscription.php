<?php
// application/views/frontend/default/my_subscription.php
?>
<section class="page-header-area my-course-area" style="background-color:green;">
    <div class="container">
        <div class="row">
            <div class="col">
                <h1 class="page-title">My Subscription</h1>
                <ul>
                    <li><a href="<?php echo site_url('home/my_courses'); ?>">All Courses</a></li>
                    <li class="active"><a href="">My Subscription</a></li>
                    <li><a href="<?php echo site_url('home/profile/user_profile'); ?>">User Profile</a></li>
                </ul>
            </div>
        </div>
    </div>
</section>

<section style="background:#f1f5f9;padding:40px 0 60px;">
    <div class="container">
        <div class="row">
            <div class="col-lg-8">

                <?php if (!empty($active_sub)): ?>
                <!-- Active plan card -->
                <div style="background:#fff;border-radius:16px;border:2px solid #10b981;padding:28px;margin-bottom:24px;">
                    <div style="display:flex;align-items:center;gap:14px;margin-bottom:20px;">
                        <div style="width:48px;height:48px;background:linear-gradient(135deg,#e040a0,#7c3aed);border-radius:50%;display:flex;align-items:center;justify-content:center;">
                            <i class="fas fa-crown" style="color:#fff;font-size:20px;"></i>
                        </div>
                        <div>
                            <div style="font-size:18px;font-weight:800;color:#1e293b;">Active Subscription</div>
                            <div style="font-size:13px;color:#059669;font-weight:600;">
                                <i class="fas fa-check-circle mr-1"></i>Your plan is active
                            </div>
                        </div>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                        <div style="background:#f8fafc;border-radius:10px;padding:14px;">
                            <div style="font-size:11px;color:#94a3b8;text-transform:uppercase;letter-spacing:0.8px;margin-bottom:4px;">Plan</div>
                            <div style="font-size:15px;font-weight:700;color:#1e293b;"><?php echo htmlspecialchars($active_sub['plan_title'] ?? 'N/A'); ?></div>
                        </div>
                        <div style="background:#f8fafc;border-radius:10px;padding:14px;">
                            <div style="font-size:11px;color:#94a3b8;text-transform:uppercase;letter-spacing:0.8px;margin-bottom:4px;">Amount Paid</div>
                            <div style="font-size:15px;font-weight:700;color:#1e293b;"><?php echo currency($active_sub['amount_paid']); ?></div>
                        </div>
                        <div style="background:#f8fafc;border-radius:10px;padding:14px;">
                            <div style="font-size:11px;color:#94a3b8;text-transform:uppercase;letter-spacing:0.8px;margin-bottom:4px;">Started</div>
                            <div style="font-size:15px;font-weight:700;color:#1e293b;"><?php echo date('d M Y', $active_sub['starts_at']); ?></div>
                        </div>
                        <div style="background:#f8fafc;border-radius:10px;padding:14px;">
                            <div style="font-size:11px;color:#94a3b8;text-transform:uppercase;letter-spacing:0.8px;margin-bottom:4px;">Expires</div>
                            <div style="font-size:15px;font-weight:700;color:#ef4444;"><?php echo date('d M Y', $active_sub['expires_at']); ?></div>
                        </div>
                    </div>
                    <a href="<?php echo site_url('home/subscription_plans'); ?>"
                       style="display:inline-block;margin-top:18px;font-size:13px;color:#e040a0;font-weight:600;">
                        View all plans →
                    </a>
                </div>
                <?php else: ?>
                <!-- No subscription -->
                <div style="background:#fff;border-radius:16px;border:1px solid #e2e8f0;padding:40px;text-align:center;margin-bottom:24px;">
                    <i class="fas fa-crown" style="font-size:48px;color:#e2e8f0;margin-bottom:16px;display:block;"></i>
                    <h5 style="color:#475569;margin-bottom:8px;">No Active Subscription</h5>
                    <p style="font-size:13px;color:#94a3b8;margin-bottom:20px;">Subscribe to get unlimited access to all courses.</p>
                    <a href="<?php echo site_url('home/subscription_plans'); ?>"
                       style="background:linear-gradient(135deg,#e040a0,#7c3aed);color:#fff;padding:10px 28px;border-radius:10px;font-weight:700;font-size:14px;text-decoration:none;">
                        View Plans
                    </a>
                </div>
                <?php endif; ?>

                <!-- Subscription history -->
                <?php if (!empty($history)): ?>
                <div style="background:#fff;border-radius:16px;border:1px solid #e2e8f0;padding:24px;">
                    <h5 style="font-size:15px;font-weight:800;color:#1e293b;margin-bottom:18px;">Subscription History</h5>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead><tr>
                                <th>Plan</th><th>Amount</th><th>Started</th><th>Expires</th><th>Status</th>
                            </tr></thead>
                            <tbody>
                                <?php foreach ($history as $h): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($h['plan_title']); ?></td>
                                    <td><?php echo currency($h['amount_paid']); ?></td>
                                    <td><?php echo date('d M Y', $h['starts_at']); ?></td>
                                    <td><?php echo date('d M Y', $h['expires_at']); ?></td>
                                    <td>
                                        <span class="badge <?php echo $h['is_active'] ? 'badge-success-lighten' : 'badge-danger-lighten'; ?>">
                                            <?php echo $h['is_active'] ? 'Active' : 'Expired'; ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>