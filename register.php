<?php
require_once 'config/db.php'; require_once 'includes/functions.php';
if (logged_in()) redirect('dashboard.php');
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $name=trim($_POST['name']??''); $email=trim($_POST['email']??''); $password=$_POST['password']??'';
  if ($name==='' || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password)<8) $error='Enter a name, valid email and password with at least 8 characters.';
  else {
    try { $stmt=$pdo->prepare('INSERT INTO users(name,email,password) VALUES(?,?,?)'); $stmt->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]); $_SESSION['user_id']=$pdo->lastInsertId(); $_SESSION['user_name']=$name; redirect('dashboard.php'); }
    catch(PDOException $e) { $error='This email may already be registered. Try signing in.'; }
  }
}
$pageTitle='Create account'; require 'includes/header.php';
?>
<section class="auth-wrap"><div class="auth-visual"><div class="orb orb-one"></div><div class="orb orb-two"></div><div class="auth-brand">✦ AI CareerPath</div><div class="auth-message"><span class="eyebrow">START YOUR JOURNEY</span><h1>Your ambition<br>deserves a <em>plan.</em></h1><p>Build skills, explore possibilities and move forward with confidence.</p></div></div><div class="auth-form"><div class="form-box"><div class="eyebrow">CREATE ACCOUNT</div><h2>Start your journey</h2><p class="muted">A few details and you're ready to go.</p><?php if($error): ?><div class="alert"><?=e($error)?></div><?php endif; ?><form method="post"><label>Full name</label><input name="name" placeholder="Your name" required><label>Email address</label><input type="email" name="email" placeholder="you@example.com" required><label>Password</label><input type="password" name="password" minlength="8" placeholder="At least 8 characters" required><button class="btn primary full">Create account <span>→</span></button></form><p class="form-foot">Already registered? <a href="index.php">Sign in</a></p></div></div></section>
<?php require 'includes/footer.php'; ?>
