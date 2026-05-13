<?php
// application/views/frontend/default/subscription_plans.php
?>
<section class="page-header-area" style="background-color:green;">
    <div class="container">
        <div class="row">
            <div class="col">
                <h1 class="page-title">Subscription Plans</h1>
                <p class="page-subtitle">Get unlimited access to all courses</p>
            </div>
        </div>
    </div>
</section>

<style>
.plan-card {
    background: #fff;
    border-radius: 20px;
    border: 2px solid #e2e8f0;
    padding: 36px 28px;
    text-align: center;
    transition: all 0.25s ease;
    position: relative;
    overflow: hidden;
    margin-bottom: 24px;
}
.plan-card:hover, .plan-card.featured {
    border-color: #e040a0;
    transform: translateY(-6px);
    box-shadow: 0 16px 40px rgba(224,64,160,0.2);
}
.plan-card.featured::before {
    content: 'MOST POPULAR';
    position: absolute; top: 16px; right: -28px;
    background: linear-gradient(135deg,#e040a0,#7c3aed);
    color: #fff; font-size: 10px; font-weight: 700;
    letter-spacing: 1px; padding: 4px 40px;
    transform: rotate(35deg);
}
.plan-card .plan-title { font-size:20px; font-weight:800; color:#1e293b; margin-bottom:8px; }
.plan-card .plan-desc  { font-size:13px; color:#64748b; margin-bottom:20px; }
.plan-card .plan-price { font-size:40px; font-weight:800; color:#e040a0; line-height:1; }
.plan-card .plan-price span { font-size:14px; font-weight:400; color:#94a3b8; }
.plan-card .plan-duration { font-size:13px; color:#64748b; margin:8px 0 24px; }
.plan-subscribe-btn {
    display: block; width: 100%;
    background: linear-gradient(135deg,#e040a0,#7c3aed);
    color: #fff !important; border: none; border-radius: 12px;
    font-size: 14px; font-weight: 700; padding: 12px 0;
    text-decoration: none; text-align:center; transition: all 0.2s;
}
.plan-subscribe-btn:hover { opacity:0.88; transform:translateY(-1px); color:#fff !important; }
.plan-subscribe-btn.active-plan {
    background: rgba(16,185,129,0.12); color:#059669 !important;
    border: 1.5px solid #10b981; cursor: default;
}
.plan-features { list-style:none; padding:0; margin:0 0 24px; text-align:left; }
.plan-features li { padding:6px 0; font-size:13px; color:#475569; border-bottom:1px solid #f8fafc; }
.plan-features li i { color:#10b981; margin-right:8px; width:14px; }
</style>

<section style="background:#f1f5f9; padding:48px 0 60px;">
    <div class="container">

        <!-- Active subscription notice -->
        <?php if (!empty($active_sub)): ?>
        <div style="background:rgba(16,185,129,0.1);border:1px solid rgba(16,185,129,0.3);border-radius:12px;padding:16px 20px;margin-bottom:28px;display:flex;align-items:center;gap:12px;">
            <i class="fas fa-crown" style="color:#059669;font-size:20px;"></i>
            <div>
                <strong style="color:#059669;">You have an active subscription!</strong>
                <div style="font-size:13px;color:#475569;margin-top:2px;">
                    Expires: <?php echo date('d M Y', $active_sub['expires_at']); ?>
                    &nbsp;·&nbsp;
                    <a href="<?php echo site_url('home/my_subscription'); ?>">View details</a>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="row justify-content-center">
            <?php foreach ($plans as $i => $plan): ?>
            <div class="col-md-6 col-lg-4">
                <div class="plan-card <?php echo ($i === 1) ? 'featured' : ''; ?>">
                    <div class="plan-title"><?php echo htmlspecialchars($plan['title']); ?></div>
                    <div class="plan-desc"><?php echo htmlspecialchars($plan['description']); ?></div>
                    <div class="plan-price">
                        <?php echo currency($plan['price']); ?>
                        <span>/ <?php echo $plan['duration_days']; ?> days</span>
                    </div>
                    <div class="plan-duration">
                        <?php
                        if ($plan['duration_days'] == 30)       echo 'Monthly Plan';
                        elseif ($plan['duration_days'] == 365)  echo 'Yearly Plan';
                        elseif ($plan['duration_days'] == 90)   echo 'Quarterly Plan';
                        else echo $plan['duration_days'].' Day Access';
                        ?>
                    </div>

                    <ul class="plan-features">
                        <li><i class="fas fa-check"></i>Access to all courses</li>
                        <li><i class="fas fa-check"></i>Download resources</li>
                        <li><i class="fas fa-check"></i>Certificate on completion</li>
                        <li><i class="fas fa-check"></i><?php echo ucfirst($plan['access_type']); ?> course access</li>
                    </ul>

                    <?php
                    $is_current = !empty($active_sub) && $active_sub['plan_id'] == $plan['id'];
                    if ($is_current): ?>
                        <a class="plan-subscribe-btn active-plan">
                            <i class="fas fa-check-circle mr-2"></i>Current Plan
                        </a>
                    <?php elseif ($this->session->userdata('user_login')): ?>
                        <a href="<?php echo site_url('home/subscribe/'.$plan['id']); ?>"
                           class="plan-subscribe-btn">
                            <i class="fas fa-crown mr-2"></i>Subscribe Now
                        </a>
                    <?php else: ?>
                        <a href="<?php echo site_url('home/login'); ?>" class="plan-subscribe-btn">
                            Log In to Subscribe
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

    </div>
</section>