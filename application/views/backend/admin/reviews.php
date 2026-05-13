<?php
// application/views/backend/admin/reviews.php
// Admin review moderation panel — approve or hide student reviews
?>

<!-- Page title -->
<div class="row">
    <div class="col-xl-12">
        <div class="card">
            <div class="card-body">
                <h4 class="page-title">
                    <i class="mdi mdi-star title_icon"></i> Review Moderation
                </h4>
            </div>
        </div>
    </div>
</div>

<!-- Stats bar -->
<?php
$total    = count($reviews);
$approved = count(array_filter($reviews, function($r){ return $r['approved'] == 1; }));
$pending  = $total - $approved;
?>
<div class="row mb-3">
    <div class="col-md-4">
        <div class="card text-center">
            <div class="card-body py-2">
                <h5 class="mb-0"><?php echo $total; ?></h5>
                <small class="text-muted">Total Reviews</small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-center">
            <div class="card-body py-2">
                <h5 class="mb-0 text-success"><?php echo $approved; ?></h5>
                <small class="text-muted">Approved</small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-center">
            <div class="card-body py-2">
                <h5 class="mb-0 text-warning"><?php echo $pending; ?></h5>
                <small class="text-muted">Hidden / Pending</small>
            </div>
        </div>
    </div>
</div>

<!-- Filter tabs -->
<ul class="nav nav-tabs mb-3" id="reviewTabs">
    <li class="nav-item">
        <a class="nav-link active" data-toggle="tab" href="#all-tab">All (<?php echo $total; ?>)</a>
    </li>
    <li class="nav-item">
        <a class="nav-link" data-toggle="tab" href="#pending-tab">
            Hidden <span class="badge badge-warning"><?php echo $pending; ?></span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link" data-toggle="tab" href="#approved-tab">Approved (<?php echo $approved; ?>)</a>
    </li>
</ul>

<div class="tab-content">
    <?php
    $tabs = [
        'all-tab'      => $reviews,
        'pending-tab'  => array_values(array_filter($reviews, function($r){ return $r['approved'] == 0; })),
        'approved-tab' => array_values(array_filter($reviews, function($r){ return $r['approved'] == 1; })),
    ];
    $first = true;
    foreach ($tabs as $tab_id => $rows):
    ?>
    <div class="tab-pane <?php echo $first ? 'active' : ''; ?>" id="<?php echo $tab_id; ?>">
        <div class="card">
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th style="width:200px;">Student</th>
                            <th style="width:200px;">Course</th>
                            <th style="width:80px;">Rating</th>
                            <th>Review</th>
                            <th style="width:110px;">Date</th>
                            <th style="width:140px;">Status / Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">No reviews found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($rows as $r): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($r['first_name'] . ' ' . $r['last_name']); ?></strong><br>
                                <small class="text-muted"><?php echo htmlspecialchars($r['email']); ?></small>
                            </td>
                            <td><?php echo htmlspecialchars($r['course_title'] ?? '—'); ?></td>
                            <td>
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="mdi mdi-star<?php echo ($i <= $r['rating']) ? '' : '-outline'; ?>"
                                       style="color:#f5a623;"></i>
                                <?php endfor; ?>
                                <br><small><?php echo (float)$r['rating']; ?>/5</small>
                            </td>
                            <td>
                                <span style="white-space:pre-wrap;"><?php echo htmlspecialchars(substr($r['review'] ?? '', 0, 200)); ?><?php echo strlen($r['review'] ?? '') > 200 ? '…' : ''; ?></span>
                            </td>
                            <td><?php echo date('d M Y', (int)$r['date_added']); ?></td>
                            <td>
                                <?php if ($r['approved'] == 1): ?>
                                    <span class="badge badge-success mb-1">Approved</span>
                                    <form method="post" action="<?php echo site_url('admin/reviews/reject'); ?>">
                                        <input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
                                        <input type="hidden" name="rating_id" value="<?php echo (int)$r['id']; ?>">
                                        <button type="submit" class="btn btn-xs btn-danger btn-block">Hide</button>
                                    </form>
                                <?php else: ?>
                                    <span class="badge badge-warning mb-1">Hidden</span>
                                    <form method="post" action="<?php echo site_url('admin/reviews/approve'); ?>">
                                        <input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
                                        <input type="hidden" name="rating_id" value="<?php echo (int)$r['id']; ?>">
                                        <button type="submit" class="btn btn-xs btn-success btn-block">Approve</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php $first = false; endforeach; ?>
</div>