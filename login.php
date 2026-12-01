<?php
require_once 'auth.php';
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $email=strtolower(trim($_POST['email']??''));$pass=$_POST['password']??'';
 $s=$conn->prepare('SELECT id,full_name,password_hash FROM users WHERE email=? LIMIT 1');$s->bind_param('s',$email);$s->execute();$u=$s->get_result()->fetch_assoc();
 if($u&&password_verify($pass,$u['password_hash'])){session_regenerate_id(true);$_SESSION['user_id']=$u['id'];$_SESSION['fullname']=$u['full_name'];header('Location: dashboard.php');exit;}
 $error='Invalid email or password.';
}
$page_title='Sign in'; require 'header.php'; ?>
<div class="row justify-content-center py-3"><div class="col-md-7 col-lg-5"><div class="cardx auth-card">
<div class="auth-icon"><i class="bi bi-box-arrow-in-right"></i></div><span class="eyebrow">RETURNING STUDENT</span><h2 class="fw-800 mt-2">Sign in to SkillBridge</h2><p class="muted">Continue your career-readiness journey.</p>
<?php if($error):?><div class="alert alert-danger"><?=h($error)?></div><?php endif;?>
<form method="post"><label class="form-label fw-semibold">Email address</label><input class="form-control mb-3" type="email" name="email" autocomplete="email" required><div class="d-flex justify-content-between align-items-center"><label class="form-label fw-semibold mb-2">Password</label><a class="small" href="forgot_password.php">Forgot password?</a></div><input class="form-control mb-3" type="password" name="password" autocomplete="current-password" required><button class="btn btn-primary w-100 py-2">Sign in <i class="bi bi-arrow-right"></i></button></form>
<div class="auth-links mt-3"><a href="register.php">New to SkillBridge? Create an account</a><span>·</span><a href="forgot_password.php">Forgot password?</a></div><div class="alert alert-light border small mt-3 mb-0"><i class="bi bi-info-circle me-1"></i>Sign in with the email and password you used when creating your SkillBridge account.</div>
</div></div></div><?php require 'footer.php'; ?>
