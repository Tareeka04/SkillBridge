<?php
require_once 'auth.php';
$message='';$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $email=strtolower(trim($_POST['email']??''));
 if(!filter_var($email,FILTER_VALIDATE_EMAIL)) $error='Enter the email address used for your SkillBridge account.';
 else{
  $s=$conn->prepare('SELECT id,full_name FROM users WHERE email=? LIMIT 1');$s->bind_param('s',$email);$s->execute();$u=$s->get_result()->fetch_assoc();
  if($u){$token=bin2hex(random_bytes(32));$hash=hash('sha256',$token);$exp=date('Y-m-d H:i:s',time()+1800);$s=$conn->prepare('UPDATE users SET reset_token_hash=?, reset_token_expires=? WHERE id=?');$s->bind_param('ssi',$hash,$exp,$u['id']);$s->execute();$base=rtrim(dirname($_SERVER['PHP_SELF']),'/\\');$link='http://'.$_SERVER['HTTP_HOST'].$base.'/reset_password.php?token='.$token;$message='We found your account and generated a secure reset link for this local XAMPP installation. Open the link below to choose a new password. In production, this same token should be delivered by email through SMTP.';$reset_link=$link;} else {$message='If an account exists for this email, a reset option is available. Check your email in a production deployment.';}
 }
}
$page_title='Forgot password';require 'header.php';?>
<div class="row justify-content-center py-3"><div class="col-md-7 col-lg-5"><div class="cardx auth-card"><div class="auth-icon"><i class="bi bi-key"></i></div><span class="eyebrow">ACCOUNT RECOVERY</span><h2 class="fw-800 mt-2">Reset your password</h2><p class="muted">Enter the email associated with your SkillBridge account.</p>
<?php if($error):?><div class="alert alert-danger"><?=h($error)?></div><?php endif;?><?php if($message):?><div class="alert alert-success"><?=h($message)?></div><?php if(!empty($reset_link)):?><div class="alert alert-light border text-break"><strong>Local reset link:</strong><br><a href="<?=h($reset_link)?>"><?=h($reset_link)?></a><div class="small muted mt-2">This link expires in 30 minutes and can be used once.</div></div><?php endif;endif;?>
<form method="post"><label class="form-label fw-semibold">Email address</label><input class="form-control mb-3" type="email" name="email" autocomplete="email" required><button class="btn btn-primary w-100 py-2">Generate reset link</button></form><div class="auth-links mt-3"><a href="login.php">Back to sign in</a><span>·</span><a href="register.php">Create account</a></div></div></div></div><?php require 'footer.php';?>
