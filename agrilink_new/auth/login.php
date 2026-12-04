<?php
require_once __DIR__ . '/../includes/functions.php'; require_once __DIR__ . '/../config/db.php';
if (current_role()) redirect(dashboard_for(current_role()));
$error=''; $email='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf(); $email=strtolower(trim((string)($_POST['email']??''))); $password=(string)($_POST['password']??'');
    if (filter_var($email,FILTER_VALIDATE_EMAIL)) {
        $adminStmt = $pdo->prepare('SELECT * FROM admins WHERE email=?');
        $adminStmt->execute([$email]);
        $admin = $adminStmt->fetch();
        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['actor_role'] = 'admin';
            $_SESSION['actor_id'] = (int)$admin['admin_id'];
            $_SESSION['actor_name'] = $admin['full_name'];
            redirect(dashboard_for('admin'));
        }
        foreach (['farmer'=>'farmers','buyer'=>'buyers'] as $role=>$table) {
            $stmt=$pdo->prepare("SELECT * FROM {$table} WHERE email=?"); $stmt->execute([$email]); $account=$stmt->fetch();
            if ($account && $account['account_status'] === 'Active' && password_verify($password,$account['password_hash'])) {
                session_regenerate_id(true); $_SESSION['actor_role']=$role; $_SESSION['actor_id']=$account[$role.'_id']; $_SESSION['actor_name']=$account['full_name'];
                redirect(dashboard_for($role));
            }
        }
    }
    $error='Email or password is incorrect.';
}
$layout='auth'; $pageTitle='Log in'; require __DIR__.'/../includes/header.php';
?>
<div class="auth-card">
    <div class="d-flex justify-content-start mb-2"><a class="btn btn-outline-success btn-sm" href="/agrilink_new/"><i class="bi bi-arrow-left" aria-hidden="true"></i> Home</a></div>
    <div class="auth-logo"><?= brand_html() ?></div>
    <div class="auth-tabs"><a class="active" href="/agrilink_new/auth/login.php">Log in</a><a href="/agrilink_new/auth/register.php">Register</a></div>
    <h1 class="h3 text-center">Welcome back!</h1>
    <p class="text-center text-secondary mb-4">Log in to your AgriLink account</p>
    <?php if($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post"><?= csrf_field() ?>
        <div class="mb-3"><label class="form-label" for="email">Email address</label><div class="input-icon"><i class="bi bi-envelope"></i><input class="form-control" type="email" id="email" name="email" autocomplete="email" required value="<?= e($email) ?>"></div></div>
        <div class="mb-2"><label class="form-label" for="password">Password</label><div class="input-icon"><i class="bi bi-lock"></i><input class="form-control" type="password" id="password" name="password" autocomplete="current-password" required></div></div>
        <div class="form-check mb-4"><input class="form-check-input" type="checkbox" id="showpw"><label class="form-check-label" for="showpw">Show password</label></div>
        <button class="btn btn-success btn-lg w-100" type="submit">Log in</button>
    </form>
    <p class="mt-3 mb-0 text-center text-secondary">New to AgriLink? <a class="fw-semibold" href="/agrilink_new/auth/register.php">Create an account</a></p>
</div>
<script>document.getElementById('showpw').addEventListener('change',function(){document.getElementById('password').type=this.checked?'text':'password'});</script>
<?php require __DIR__.'/../includes/footer.php'; ?>

