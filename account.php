<?php
require_once 'auth.php';
require_login();
$uid=current_user_id();
$profile=$conn->prepare('SELECT full_name,email,created_at FROM users WHERE id=? LIMIT 1');
$profile->bind_param('i',$uid);$profile->execute();$user=$profile->get_result()->fetch_assoc();
$error='';$success='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  $current=$_POST['current_password']??'';$new=$_POST['new_password']??'';$confirm=$_POST['confirm_password']??'';
  $s=$conn->prepare('SELECT password_hash FROM users WHERE id=? LIMIT 1');$s->bind_param('i',$uid);$s->execute();$row=$s->get_result()->fetch_assoc();
  if(!$row||!password_verify($current,$row['password_hash'])) $error='Your current password is incorrect.';
  elseif(strlen($new)<8)$error='New password must contain at least 8 characters.';
  elseif($new!==$confirm)$error='New password and confirmation do not match.';
  elseif(password_verify($new,$row['password_hash']))$error='Choose a password different from your current password.';
  else{$hash=password_hash($new,PASSWORD_DEFAULT);$s=$conn->prepare('UPDATE users SET password_hash=? WHERE id=?');$s->bind_param('si',$hash,$uid);$s->execute();$success='Your password has been changed successfully.';}
}
$page_title='Account & Security';require 'header.php';
?>
<div class="row justify-content-center"><div class="col-xl-9">
<div class="d-flex justify-content-between align-items-end mb-4"><div><span class="eyebrow">ACCOUNT</span><h1 class="section-title mb-1">Account & Security</h1><p class="muted mb-0">Manage your SkillBridge account and keep your password secure.</p></div><a class="btn btn-outline-primary" href="dashboard.php"><i class="bi bi-arrow-left"></i> Dashboard</a></div>
<div class="row g-4">
<div class="col-lg-5"><div class="cardx h-100"><div class="auth-icon mb-3"><i class="bi bi-person-circle"></i></div><h4 class="fw-bold">Your account</h4><div class="small muted mb-2">Full name</div><div class="fw-semibold mb-3"><?=h($user['full_name']??'')?></div><div class="small muted mb-2">Email</div><div class="fw-semibold mb-3"><?=h($user['email']??'')?></div><div class="small muted mb-2">Member since</div><div class="fw-semibold"><?=!empty($user['created_at'])?date('d M Y',strtotime($user['created_at'])):'—'?></div></div></div>
<div class="col-lg-7"><div class="cardx"><span class="eyebrow">SECURITY</span><h4 class="fw-bold mt-1">Change password</h4><p class="muted">Use at least 8 characters. If you forget your password later, use <a href="forgot_password.php">Forgot password?</a> on the sign-in page.</p><?php if($error):?><div class="alert alert-danger"><?=h($error)?></div><?php endif;?><?php if($success):?><div class="alert alert-success"><?=h($success)?></div><?php endif;?><form method="post"><label class="form-label fw-semibold">Current password</label><input class="form-control mb-3" type="password" name="current_password" autocomplete="current-password" required><label class="form-label fw-semibold">New password</label><input class="form-control mb-3" type="password" name="new_password" minlength="8" autocomplete="new-password" required><label class="form-label fw-semibold">Confirm new password</label><input class="form-control mb-3" type="password" name="confirm_password" minlength="8" autocomplete="new-password" required><button class="btn btn-primary">Update password <i class="bi bi-shield-check"></i></button></form></div></div>
</div></div></div>
<?php require 'footer.php'; ?>
