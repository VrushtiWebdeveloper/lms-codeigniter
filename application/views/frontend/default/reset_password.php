<?php
/**
 * application/views/frontend/default/reset_password.php
 *
 * THE MISSING FILE — this view did not exist at all.
 *
 * When a user clicked the reset link:
 *   1. Login::reset_password($token) validated the token correctly ✓
 *   2. It set page_name = 'reset_password' ✓
 *   3. frontend/default/index.php tried to: include 'reset_password.php' ✗
 *   4. File not found → PHP fatal error → link appears broken
 *
 * This file creates the new-password form that the user fills in after
 * clicking the reset link in their email.
 *
 * Styled to exactly match login.php (same classes, same structure).
 * Submits to: Login::do_reset_password() via POST /login/do_reset_password
 */
?>

<section class="category-header-area" style="background-color: green;">
    <div class="container-lg">
        <div class="row">
            <div class="col">
                <nav>
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item">
                            <a href="<?php echo site_url('home'); ?>"><i class="fas fa-home"></i></a>
                        </li>
                        <li class="breadcrumb-item">
                            <a href="#"><?php echo get_phrase('reset_password'); ?></a>
                        </li>
                    </ol>
                </nav>
                <h1 class="category-name">
                    <?php echo get_phrase('reset_password'); ?>
                </h1>
            </div>
        </div>
    </div>
</section>

<section class="category-course-list-area">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <div class="user-dashboard-box mt-3">
                    <div class="user-dashboard-content w-100 login-form">

                        <div class="content-title-box">
                            <div class="title"><?php echo get_phrase('reset_password'); ?></div>
                            <div class="subtitle"><?php echo get_phrase('enter_your_new_password_below'); ?>.</div>
                        </div>

                        <?php if ($this->session->flashdata('error_message')): ?>
                        <div class="alert alert-danger">
                            <?php echo $this->session->flashdata('error_message'); ?>
                        </div>
                        <?php endif; ?>

                        <form action="<?php echo site_url('login/do_reset_password'); ?>" method="post">
                            <input type="hidden"
                                   name="<?php echo $this->security->get_csrf_token_name(); ?>"
                                   value="<?php echo $this->security->get_csrf_hash(); ?>">

                            <?php /* Token passed from Login::reset_password() via $page_data */ ?>
                            <input type="hidden" name="token" value="<?php echo html_escape($token); ?>">

                            <div class="content-box">
                                <div class="basic-group">

                                    <div class="form-group">
                                        <label for="new-password">
                                            <span class="input-field-icon"><i class="fas fa-lock"></i></span>
                                            <?php echo get_phrase('new_password'); ?>:
                                        </label>
                                        <input type="password"
                                               class="form-control"
                                               name="password"
                                               id="new-password"
                                               placeholder="<?php echo get_phrase('enter_new_password'); ?>"
                                               minlength="8"
                                               required>
                                        <small class="form-text text-muted">
                                            <?php echo get_phrase('password_must_be_at_least_8_characters'); ?>.
                                            <?php echo get_phrase('password_must_contain_a_number'); ?>.
                                            <?php echo get_phrase('password_must_contain_a_special_character'); ?>.
                                        </small>
                                    </div>

                                    <div class="form-group">
                                        <label for="confirm-password">
                                            <span class="input-field-icon"><i class="fas fa-lock"></i></span>
                                            <?php echo get_phrase('confirm_password'); ?>:
                                        </label>
                                        <input type="password"
                                               class="form-control"
                                               name="confirm_password"
                                               id="confirm-password"
                                               placeholder="<?php echo get_phrase('confirm_new_password'); ?>"
                                               minlength="8"
                                               required>
                                    </div>

                                </div>
                            </div>

                            <div class="content-update-box">
                                <button type="submit" class="btn">
                                    <?php echo get_phrase('save_new_password'); ?>
                                </button>
                            </div>

                            <div class="forgot-pass text-center mt-3">
                                <a href="<?php echo site_url('home/login'); ?>">
                                    &larr; <?php echo get_phrase('back_to_login'); ?>
                                </a>
                            </div>

                        </form>

                    </div><!-- end user-dashboard-content -->
                </div><!-- end user-dashboard-box -->
            </div>
        </div>
    </div>
</section>

<script>
// Client-side confirm password match check before submit
document.querySelector('form').addEventListener('submit', function(e) {
    var pw  = document.getElementById('new-password').value;
    var cpw = document.getElementById('confirm-password').value;
    if (pw !== cpw) {
        e.preventDefault();
        alert('<?php echo get_phrase('passwords_do_not_match'); ?>');
        document.getElementById('confirm-password').focus();
    }
});
</script>