<?php
require_once 'config/db.php'; require_once 'includes/functions.php';
if (logged_in()) redirect('dashboard.php');
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $email=trim($_POST['email']??''); $password=$_POST['password']??'';
  $stmt=$pdo->prepare('SELECT id,name,password FROM users WHERE email=?'); $stmt->execute([$email]); $u=$stmt->fetch();
  if ($u && password_verify($password,$u['password'])) { $_SESSION['user_id']=$u['id']; $_SESSION['user_name']=$u['name']; redirect('dashboard.php'); }
  $error='Email or password is incorrect.';
}
$pageTitle='Welcome back'; require 'includes/header.php';
?>
<section class="auth-wrap"><div class="auth-visual"><div class="orb orb-one"></div><div class="orb orb-two"></div><div class="auth-brand">✦ AI CareerPath</div><div class="auth-message"><span class="eyebrow">YOUR FUTURE, UNLOCKED</span><h1>Make your next<br><em>move</em> meaningful.</h1><p>Turn your interests into a career direction, one smart step at a time.</p><div class="floating-stat"><b>✧</b><span><strong>Clarity starts here</strong><small>Your personal career companion</small></span></div></div></div>
<div class="auth-form"><div class="form-box"><div class="eyebrow">WELCOME BACK</div><h2>Sign in to your space</h2><p class="muted">Continue building the future you want.</p><?php if($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post"><label>Email address</label><input type="email" name="email" placeholder="you@example.com" required><label>Password</label><input type="password" name="password" placeholder="Enter your password" required><button class="btn primary full">Sign in <span>→</span></button></form><p class="form-foot">New to CareerPath? <a href="register.php">Create an account</a></p><small class="demo-note">Create your own student account to get started.</small></div></div></section>
<?php require 'includes/footer.php'; ?>
