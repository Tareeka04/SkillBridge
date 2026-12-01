<?php
require_once 'auth.php';
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $name=trim($_POST['full_name']??'');
 $email=strtolower(trim($_POST['email']??''));
 $pass=$_POST['password']??'';
 $confirm=$_POST['confirm_password']??'';
 if($name===''||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($pass)<8)$error='Enter a valid name, email and password of at least 8 characters.';
 elseif($pass!==$confirm)$error='Password and confirm password do not match.';
 else{
  $s=$conn->prepare('SELECT id FROM users WHERE email=?');$s->bind_param('s',$email);$s->execute();
  if($s->get_result()->num_rows)$error='An account with this email already exists. Please sign in or reset your password.';
  else{
   $hash=password_hash($pass,PASSWORD_DEFAULT);
   $s=$conn->prepare('INSERT INTO users(full_name,email,password_hash) VALUES(?,?,?)');$s->bind_param('sss',$name,$email,$hash);$s->execute();
   session_regenerate_id(true);$_SESSION['user_id']=$s->insert_id;$_SESSION['fullname']=$name;header('Location: career.php');exit;
  }
 }
}
$page_title='Create account'; require 'header.php'; ?>
<div class="row justify-content-center py-3"><div class="col-md-7 col-lg-5"><div class="cardx auth-card">
<div class="auth-icon"><i class="bi bi-person-plus"></i></div><span class="eyebrow">NEW STUDENT ACCOUNT</span><h2 class="fw-800 mt-2">Create your SkillBridge account</h2><p class="muted">Build a personalized career-readiness profile and track your progress from assessment to placement.</p>
<?php if($error):?><div class="alert alert-danger"><?=h($error)?></div><?php endif;?>
<form method="post" novalidate>
<label class="form-label fw-semibold">Full name</label><input class="form-control mb-3" name="full_name" autocomplete="name" required>
<label class="form-label fw-semibold">Email address</label><input class="form-control mb-3" type="email" name="email" autocomplete="email" required>
<label class="form-label fw-semibold">Password</label><input class="form-control mb-3" type="password" name="password" minlength="8" autocomplete="new-password" required><div class="form-text mb-3">Use at least 8 characters.</div>
<label class="form-label fw-semibold">Confirm password</label><input class="form-control mb-3" type="password" name="confirm_password" minlength="8" autocomplete="new-password" required>
<button class="btn btn-primary w-100 py-2">Create account <i class="bi bi-arrow-right"></i></button>
</form>
<div class="auth-links mt-3"><a href="login.php">Already have an account? Sign in</a><span>·</span><a href="forgot_password.php">Forgot password?</a></div><div class="alert alert-light border small mt-3 mb-0"><i class="bi bi-shield-check me-1"></i>Your account stores your career journey, assessment attempts, practice results, mastery and analytics. If you are already signed in and create another account, SkillBridge switches to the new account.</div>
</div></div></div><?php require 'footer.php'; ?>
