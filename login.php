<?php
require_once 'config/database.php'; require_once 'includes/functions.php';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    require_csrf();
    $email=trim(strtolower($_POST['email']??'')); $pass=$_POST['password']??''; $ip=client_ip();
    $check=$conn->prepare("SELECT COUNT(*) c FROM login_attempts WHERE email=? AND ip_address=? AND attempt_time > (NOW() - INTERVAL 15 MINUTE)");
    $check->bind_param('ss',$email,$ip); $check->execute(); $attempts=(int)$check->get_result()->fetch_assoc()['c']; $check->close();
    if($attempts>=5){ flash('danger','Too many failed login attempts. Please wait 15 minutes and try again.'); redirect('login.php'); }
    $stmt=$conn->prepare('SELECT * FROM users WHERE email=? LIMIT 1');
    $stmt->bind_param('s',$email); $stmt->execute(); $user=$stmt->get_result()->fetch_assoc(); $stmt->close();
    if($user && (int)($user['is_active'] ?? 1)===1 && (int)($user['email_verified'] ?? 1)===1 && password_verify($pass,$user['password_hash'])){
        session_regenerate_id(true);
        $_SESSION['user_id']=$user['id']; $_SESSION['full_name']=$user['full_name']; $_SESSION['role']=$user['role']; $_SESSION['profile_image']=$user['profile_image'] ?? 'uploads/default.png';
        $del=$conn->prepare('DELETE FROM login_attempts WHERE email=? AND ip_address=?'); $del->bind_param('ss',$email,$ip); $del->execute(); $del->close();
        $up=$conn->prepare('UPDATE users SET last_login=NOW() WHERE id=?'); $up->bind_param('i',$user['id']); $up->execute(); $up->close();
        redirect($user['role']==='admin'?'admin/index.php':'index.php');
    }
    $ins=$conn->prepare('INSERT INTO login_attempts(email,ip_address) VALUES(?,?)'); $ins->bind_param('ss',$email,$ip); $ins->execute(); $ins->close();
    flash('danger','Invalid email/password, inactive account, or unverified email.'); redirect('login.php');
}
require_once 'includes/header.php'; ?>
<style>
.login-page-wrap{min-height:calc(100vh - 170px);display:flex;align-items:center;justify-content:center;}
.login-card{width:100%;max-width:520px;border-radius:18px;}
</style>
<div class="login-page-wrap">
  <div class="card p-4 shadow-sm login-card">
    <h2 class="fw-bold text-center mb-3">Login</h2>
    <form method="post"><?php echo csrf_input(); ?>
      <div class="mb-3"><label>Email</label><input type="email" name="email" class="form-control" required></div>
      <div class="mb-3"><label>Password</label><input type="password" name="password" class="form-control" required></div>
      <button class="btn btn-warning w-100">Login</button>
    </form>
    <div class="small text-muted mt-3 text-center">Protected with CSRF token, password hashing, and login attempt limit.</div>
  </div>
</div>
<?php require_once 'includes/footer.php'; ?>
