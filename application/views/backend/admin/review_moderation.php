<!-- start page title -->
<div class="row ">
    <div class="col-xl-12">
        <div class="card">
            <div class="card-body">
                <h4 class="page-title">
                    <i class="mdi mdi-star-outline title_icon"></i>
                    <?php echo get_phrase('review_moderation'); ?>
                </h4>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-xl-12">
        <div class="card">
            <div class="card-body">
                <h4 class="mb-3 header-title"><?php echo get_phrase('pending_reviews'); ?></h4>

                <?php if (empty($pending_reviews)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="mdi mdi-check-circle-outline" style="font-size:48px;opacity:.4;"></i>
                        <p class="mt-2"><?php echo get_phrase('no_pending_reviews'); ?></p>
                    </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-centered mb-0">
                        <thead>
                            <tr>
                                <th><?php echo get_phrase('student'); ?></th>
                                <th><?php echo get_phrase('course'); ?></th>
                                <th><?php echo get_phrase('rating'); ?></th>
                                <th><?php echo get_phrase('review'); ?></th>
                                <th><?php echo get_phrase('date'); ?></th>
                                <th><?php echo get_phrase('action'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($pending_reviews as $r): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($r['student_name']); ?></td>
                                <td><?php echo htmlspecialchars($r['course_title']); ?></td>
                                <td>
                                    <?php
                                    $rating = (float)$r['rating'];
                                    for ($s = 1; $s <= 5; $s++) {
                                        echo $s <= $rating
                                            ? '<i class="mdi mdi-star text-warning"></i>'
                                            : '<i class="mdi mdi-star-outline text-muted"></i>';
                                    }
                                    ?>
                                    <small class="text-muted">(<?php echo number_format($rating, 1); ?>)</small>
                                </td>
                                <td style="max-width:300px;">
                                    <?php echo htmlspecialchars($r['review'] ?? '—'); ?>
                                </td>
                                <td>
                                    <small><?php echo !empty($r['date_added']) ? date('d M Y', $r['date_added']) : '—'; ?></small>
                                </td>
                                <td>
                                    <a href="<?php echo site_url('admin/review_moderation/approve/' . $r['id']); ?>"
                                       class="btn btn-success btn-sm"
                                       onclick="return confirm('Approve this review?');">
                                        <i class="mdi mdi-check"></i> <?php echo get_phrase('approve'); ?>
                                    </a>
                                    <a href="<?php echo site_url('admin/review_moderation/reject/' . $r['id']); ?>"
                                       class="btn btn-danger btn-sm ml-1"
                                       onclick="return confirm('Reject this review?');">
                                        <i class="mdi mdi-close"></i> <?php echo get_phrase('reject'); ?>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
</div>