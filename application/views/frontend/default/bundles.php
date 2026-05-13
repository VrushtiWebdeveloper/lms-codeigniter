<?php
// application/views/frontend/default/bundles.php
?>
<section class="page-header-area" style="background-color:green;">
    <div class="container">
        <div class="row">
            <div class="col">
                <h1 class="page-title">Course Bundles</h1>
                <p class="page-subtitle">Save more by buying courses together</p>
            </div>
        </div>
    </div>
</section>

<style>
.bundle-card {
    background: #fff;
    border-radius: 16px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 2px 12px rgba(11,24,48,0.07);
    overflow: hidden;
    transition: all 0.22s ease;
    margin-bottom: 24px;
}
.bundle-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 10px 32px rgba(11,24,48,0.13);
    border-color: rgba(224,64,160,0.2);
}
.bundle-card img { width:100%; height:180px; object-fit:cover; }
.bundle-card .bundle-body { padding: 18px; }
.bundle-card .bundle-title { font-size:17px; font-weight:700; color:#1e293b; margin-bottom:6px; }
.bundle-card .bundle-desc  { font-size:13px; color:#64748b; margin-bottom:14px; }
.bundle-card .bundle-courses-count {
    display: inline-flex; align-items: center; gap: 5px;
    background: rgba(124,58,237,0.08); color: #7c3aed;
    font-size: 12px; font-weight: 700;
    padding: 4px 12px; border-radius: 20px; margin-bottom: 12px;
}
.bundle-pricing {
    display: flex; align-items: baseline; gap: 10px; margin-bottom: 14px;
}
.bundle-price { font-size: 24px; font-weight: 800; color: #e040a0; }
.bundle-original { font-size: 14px; color: #94a3b8; text-decoration: line-through; }
.bundle-savings {
    font-size: 12px; font-weight: 700;
    background: rgba(16,185,129,0.1); color: #059669;
    padding: 3px 10px; border-radius: 20px;
}
.bundle-buy-btn {
    display: block; width: 100%;
    background: linear-gradient(135deg, #e040a0, #7c3aed);
    color: #fff !important; border: none; border-radius: 10px;
    font-size: 14px; font-weight: 700;
    padding: 11px 0; text-align: center; text-decoration: none;
    transition: all 0.2s;
}
.bundle-buy-btn:hover { opacity: 0.88; transform: translateY(-1px); color: #fff !important; }
</style>

<section style="background:#f1f5f9; padding: 40px 0 60px;">
    <div class="container">
        <?php if (empty($bundles)): ?>
            <div class="text-center py-5 text-muted">
                <i class="fas fa-box-open" style="font-size:48px;margin-bottom:16px;display:block;"></i>
                <h5>No bundles available yet.</h5>
                <a href="<?php echo site_url('home/courses'); ?>" class="btn mt-3"
                   style="background:linear-gradient(135deg,#e040a0,#7c3aed);color:#fff;border-radius:10px;">
                    Browse Courses
                </a>
            </div>
        <?php else: ?>
        <div class="row">
            <?php
            $this->load->model('bundle_model');
            foreach ($bundles as $bundle):
                $courses = $this->bundle_model->get_bundle_courses($bundle['id']);
                $savings = $this->bundle_model->get_bundle_savings($bundle['id']);
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="bundle-card">
                    <img src="<?php echo $this->bundle_model->get_bundle_thumbnail_url($bundle['id']); ?>" alt="">
                    <div class="bundle-body">
                        <h4 class="bundle-title"><?php echo htmlspecialchars($bundle['title']); ?></h4>
                        <p class="bundle-desc"><?php echo htmlspecialchars($bundle['description']); ?></p>

                        <div class="bundle-courses-count">
                            <i class="fas fa-graduation-cap"></i>
                            <?php echo count($courses); ?> Courses Included
                        </div>

                        <!-- Course list preview -->
                        <ul style="list-style:none;padding:0;margin:0 0 14px;font-size:12px;color:#475569;">
                            <?php foreach (array_slice($courses, 0, 3) as $c): ?>
                            <li style="padding:3px 0;border-bottom:1px solid #f1f5f9;">
                                <i class="fas fa-check" style="color:#10b981;margin-right:6px;"></i>
                                <?php echo htmlspecialchars(ellipsis($c['title'], 45)); ?>
                            </li>
                            <?php endforeach; ?>
                            <?php if (count($courses) > 3): ?>
                            <li style="padding:3px 0;color:#94a3b8;">
                                + <?php echo count($courses) - 3; ?> more courses
                            </li>
                            <?php endif; ?>
                        </ul>

                        <div class="bundle-pricing">
                            <span class="bundle-price"><?php echo currency($bundle['price']); ?></span>
                            <?php if ($savings['savings'] > 0): ?>
                                <span class="bundle-original"><?php echo currency($savings['original_total']); ?></span>
                                <span class="bundle-savings">Save <?php echo currency($savings['savings']); ?></span>
                            <?php endif; ?>
                        </div>

                        <a href="<?php echo site_url('home/bundle_detail/'.$bundle['id']); ?>"
                           class="bundle-buy-btn">
                            <i class="fas fa-shopping-cart mr-2"></i>Get Bundle
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>