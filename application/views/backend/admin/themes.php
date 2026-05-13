<!-- start page title -->
<div class="row">
  <div class="col-xl-12">
    <div class="card">
      <div class="card-body">
        <h4 class="page-title"><i class="mdi mdi-apple-keyboard-command title_icon"></i> <?php echo get_phrase('themes'); ?></h4>
      </div>
    </div>
  </div>
</div>

<div class="row justify-content-center">
  <div class="col-xl-12">
    <div class="card">
      <div class="card-body text-center" style="padding: 60px 20px;">
        <i class="mdi mdi-palette-outline" style="font-size: 60px; color: #6c757d;"></i>
        <h4 class="mt-3 mb-2"><?php echo get_phrase('themes'); ?></h4>
        <p class="text-muted mb-4">
          The current active theme is <strong><?php echo ucfirst(get_frontend_settings('theme') ?: 'default'); ?></strong>.
          Additional themes can be installed by placing theme folders inside
          <code>application/views/frontend/</code> and updating the theme setting below.
        </p>

        <form action="<?php echo site_url('admin/update_frontend_settings'); ?>" method="post">
          <input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
          <div class="row justify-content-center">
            <div class="col-md-4">
              <div class="form-group">
                <label><strong>Active Theme</strong></label>
                <?php
                  $theme_path  = APPPATH . 'views/frontend/';
                  $theme_dirs  = is_dir($theme_path) ? array_filter(glob($theme_path . '*'), 'is_dir') : [];
                  $active_theme = get_frontend_settings('theme') ?: 'default';
                ?>
                <select name="theme" class="form-control">
                  <?php foreach ($theme_dirs as $dir):
                    $theme_name = basename($dir); ?>
                    <option value="<?php echo $theme_name; ?>" <?php if ($active_theme === $theme_name) echo 'selected'; ?>>
                      <?php echo ucfirst($theme_name); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <button type="submit" class="btn btn-primary btn-block">
                <i class="mdi mdi-content-save mr-1"></i> Save Theme
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>