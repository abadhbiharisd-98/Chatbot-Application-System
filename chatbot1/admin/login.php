<?php require_once('../config.php') ?>
<!DOCTYPE html>
<html lang="en" class="" style="height: auto;">
 <?php require_once('inc/header.php') ?>
<body class="hold-transition login-page">
  <script>
    start_loader()
  </script>
<div class="login-box">
  <!-- /.login-logo -->
  <div class="card card-outline card-primary">
    <div class="card-header text-center">
      <a href="<?php echo base_url ?>admin/login.php" class="h1"><b>Login</b></a>
    </div>
    <div class="card-body">
      <p class="login-box-msg">Sign in to start your session</p>
      <?php
        $db_ready = ($conn instanceof mysqli);
        $users_ready = false;
        if ($db_ready) {
            $u_chk = @$conn->query("SHOW TABLES LIKE 'users'");
            $users_ready = ($u_chk && $u_chk instanceof mysqli_result && $u_chk->num_rows > 0);
        }
      ?>
      <?php if (!$db_ready): ?>
        <div class="alert alert-danger small">
          <strong><i class="fas fa-exclamation-triangle"></i> Database Not Connected:</strong><br>
          <?php echo htmlspecialchars($db->last_error ?: 'Connection failed'); ?>
          <div class="mt-1">Host: <code><?php echo htmlspecialchars(DB_SERVER . ':' . DB_PORT); ?></code> | DB: <code><?php echo htmlspecialchars(DB_NAME); ?></code></div>
          <?php if (DB_SERVER === 'localhost'): ?>
            <div class="mt-1">Tip: Set <code>DB_SERVER</code>, <code>DB_PORT</code>, <code>DB_USERNAME</code>, <code>DB_PASSWORD</code>, <code>DB_NAME</code>, <code>DB_SSL=true</code> in Render Environment Variables.</div>
          <?php endif; ?>
          <a href="<?php echo base_url ?>db_setup.php" class="btn btn-sm btn-light text-dark mt-2">Open DB Setup &amp; Health Check</a>
        </div>
      <?php elseif (!$users_ready): ?>
        <div class="alert alert-warning small">
          <strong><i class="fas fa-database"></i> Database Empty:</strong> Tables are not imported yet.<br>
          <a href="<?php echo base_url ?>db_setup.php" class="btn btn-sm btn-dark mt-2">Run 1-Click DB Installer (db_setup.php)</a>
        </div>
      <?php endif; ?>

      <form id="login-frm" action="" method="post">
        <div class="input-group mb-3">
          <input type="text" class="form-control" name="username" placeholder="Username">
          <div class="input-group-append">
            <div class="input-group-text">
              <span class="fas fa-user"></span>
            </div>
          </div>
        </div>
        <div class="input-group mb-3">
          <input type="password" class="form-control" name="password" placeholder="Password">
          <div class="input-group-append">
            <div class="input-group-text">
              <span class="fas fa-lock"></span>
            </div>
          </div>
        </div>
        <div class="row">
          <div class="col-8">
            <a href="<?php echo base_url ?>index.php?page=portal">Go to Website</a>
          </div>
          <!-- /.col -->
          <div class="col-4">
            <button type="submit" class="btn btn-primary btn-block">Sign In</button>
          </div>
          <!-- /.col -->
        </div>
      </form>
      <!-- /.social-auth-links -->

      <!-- <p class="mb-1">
        <a href="forgot-password.html">I forgot my password</a>
      </p> -->
      
    </div>
    <!-- /.card-body -->
  </div>
  <!-- /.card -->
</div>
<!-- /.login-box -->

<!-- jQuery -->
<script src="plugins/jquery/jquery.min.js"></script>
<!-- Bootstrap 4 -->
<script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<!-- AdminLTE App -->
<script src="dist/js/adminlte.min.js"></script>

<script>
  $(document).ready(function(){
    end_loader();
  })
</script>
</body>
</html>