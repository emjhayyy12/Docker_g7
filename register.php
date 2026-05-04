<?php
require_once 'config/database.php'; require_once 'includes/functions.php';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    require_csrf();
    $name=clean_text($_POST['full_name']??'',150);
    $email=filter_var(trim($_POST['email']??''), FILTER_VALIDATE_EMAIL);
    $pass=$_POST['password']??'';
    if(!$name || !$email || strlen($pass)<6){ flash('danger','Please enter valid details. Password must be at least 6 characters.'); redirect('register.php'); }
    $hash=password_hash($pass,PASSWORD_DEFAULT);
    try{
        $stmt=$conn->prepare('INSERT INTO users(full_name,email,password_hash,role) VALUES(?,?,?,"user")');
        $stmt->bind_param('sss',$name,$email,$hash); $stmt->execute(); $stmt->close();
        flash('success','Account created. Please login.'); redirect('login.php');
    }catch(Exception $e){ flash('danger','Email already exists.'); redirect('register.php'); }
}
require_once 'includes/header.php'; ?>
<div class="row justify-content-center"><div class="col-md-5"><div class="card p-4"><h2>Register</h2><form method="post"><?php echo csrf_input(); ?><div class="mb-3"><label>Full Name</label><input name="full_name" class="form-control" required></div><div class="mb-3"><label>Email</label><input type="email" name="email" class="form-control" required></div><div class="mb-3"><label>Password</label><input type="password" name="password" class="form-control" required></div><button class="btn btn-warning w-100">Create Account</button></form></div></div></div>
<?php require_once 'includes/footer.php'; ?>