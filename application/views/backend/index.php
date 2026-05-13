<?php
    $system_name = $this->db->get_where('settings' , array('key'=>'system_name'))->row()->value;
    $system_title = $this->db->get_where('settings' , array('key'=>'system_title'))->row()->value;
    $user_details = $this->user_model->get_all_user($this->session->userdata('user_id'))->row_array();
    $text_align     = $this->db->get_where('settings', array('key' => 'text_align'))->row()->value;

    // Safely get the role — fallback to 'admin' if session is empty
    $logged_in_user_role = strtolower($this->session->userdata('role'));
    if (empty($logged_in_user_role)) {
        // Re-fetch role from DB using user_id
        $user_id = $this->session->userdata('user_id');
        if ($user_id) {
            $user_row = $this->db->get_where('users', array('id' => $user_id))->row_array();
            if (!empty($user_row)) {
                $role_row = $this->db->get_where('role', array('id' => $user_row['role_id']))->row_array();
                $logged_in_user_role = !empty($role_row) ? strtolower($role_row['role_name']) : 'admin';
            }
        } else {
            // No session at all — redirect to login
            redirect(site_url('admin'));
        }
    }
?>
<!DOCTYPE html>
<html>
<head>
    <title><?php echo get_phrase($page_title); ?> | <?php echo $system_title; ?></title>
    <!-- all the meta tags -->
    <?php include 'metas.php'; ?>
    <!-- all the css files -->
    <?php include 'includes_top.php'; ?>
</head>
<body data-layout="detached">
    <!-- HEADER -->
    <?php include 'header.php'; ?>
    <div class="container-fluid">
        <div class="wrapper">
            <!-- BEGIN CONTENT -->
            <!-- SIDEBAR -->
            <?php include $logged_in_user_role.'/'.'navigation.php' ?>
            <!-- PAGE CONTAINER-->
            <div class="content-page">
                <div class="content">
                    <!-- BEGIN PlACE PAGE CONTENT HERE -->
                    <?php include $logged_in_user_role.'/'.$page_name.'.php';?>
                    <!-- END PLACE PAGE CONTENT HERE -->
                </div>
            </div>
            <!-- END CONTENT -->
        </div>
    </div>
    <!-- all the js files -->
    <?php include 'includes_bottom.php'; ?>
    <?php include 'modal.php'; ?>
</body>
</html>