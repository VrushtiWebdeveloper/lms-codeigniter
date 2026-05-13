<!-- start page title -->
<div class="row">
  <div class="col-xl-12">
    <div class="card">
      <div class="card-body">
        <h4 class="page-title"><i class="mdi mdi-cellphone title_icon"></i> <?php echo get_phrase('mobile_app'); ?></h4>
      </div>
    </div>
  </div>
</div>

<div class="row justify-content-center">
  <div class="col-xl-12">
    <div class="card">
      <div class="card-body text-center" style="padding: 60px 20px;">
        <i class="mdi mdi-cellphone-link" style="font-size: 60px; color: #6c757d;"></i>
        <h4 class="mt-3 mb-2"><?php echo get_phrase('mobile_app'); ?></h4>
        <p class="text-muted mb-4">
          Connect your LMS to a mobile app by configuring the API below.<br>
          Your API base URL is: <code><?php echo site_url('api'); ?></code>
        </p>

        <div class="row justify-content-center text-left">
          <div class="col-md-6">
            <div class="card border">
              <div class="card-body">
                <h5 class="mb-3"><i class="mdi mdi-api mr-1"></i> API Endpoints</h5>
                <table class="table table-sm table-bordered mb-0">
                  <thead class="thead-light">
                    <tr><th>Endpoint</th><th>Description</th></tr>
                  </thead>
                  <tbody>
                    <tr><td><code>POST api/auth/login</code></td><td>User login</td></tr>
                    <tr><td><code>POST api/auth/register</code></td><td>User registration</td></tr>
                    <tr><td><code>GET api/course/get_courses</code></td><td>List all courses</td></tr>
                    <tr><td><code>GET api/user/get_profile</code></td><td>Get user profile</td></tr>
                  </tbody>
                </table>
                <div class="mt-3">
                  <p class="text-muted mb-1"><strong>API Base URL:</strong></p>
                  <div class="input-group">
                    <input type="text" class="form-control" value="<?php echo site_url('api'); ?>" id="api-url" readonly>
                    <div class="input-group-append">
                      <button class="btn btn-outline-secondary" onclick="copyApiUrl()">
                        <i class="mdi mdi-content-copy"></i> Copy
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
function copyApiUrl() {
    var el = document.getElementById('api-url');
    el.select();
    document.execCommand('copy');
    alert('API URL copied to clipboard!');
}
</script>