<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
if (current_role()) redirect(dashboard_for(current_role()));
$errors = [];
$role = (string)($_POST['role'] ?? ($_GET['role'] ?? 'buyer'));
$values = ['full_name'=>'','email'=>'','phone'=>'','farm_name'=>'','farm_location'=>'','buyer_type'=>'Household','delivery_address'=>''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($values as $key => $_) $values[$key] = trim((string)($_POST[$key] ?? $values[$key]));
    $role = (string)($_POST['role'] ?? '');
    $email = strtolower($values['email']);
    $password = (string)($_POST['password'] ?? '');
    if (!in_array($role, ['farmer','buyer'], true)) $errors[] = 'Choose Farmer or Buyer.';
    if ($values['full_name'] === '' || mb_strlen($values['full_name']) > 100) $errors[] = 'Enter a name up to 100 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) $errors[] = 'Enter a valid email address.';
    if (!preg_match('/^09\d{9}$/', $values['phone'])) $errors[] = 'Enter an 11-digit Philippine mobile number beginning with 09.';
    if (strlen($password) < 8) $errors[] = 'Use a password with at least 8 characters.';
    if ($role === 'farmer' && ($values['farm_name'] === '' || $values['farm_location'] === '')) $errors[] = 'Enter your farm name and location.';
    if ($role === 'buyer' && (!in_array($values['buyer_type'], ['Household','Commercial'], true) || $values['delivery_address'] === '')) $errors[] = 'Choose a buyer type and enter a delivery address.';
    if (!$errors) {
        $table = $role === 'farmer' ? 'farmers' : 'buyers';
        $exists = $pdo->prepare("SELECT 1 FROM {$table} WHERE email = ?");
        $exists->execute([$email]);
        if ($exists->fetchColumn()) $errors[] = 'An account with that email already exists for this role.';
        else {
            try {
                if ($role === 'farmer') {
                    $stmt = $pdo->prepare('INSERT INTO farmers (full_name,email,password_hash,phone,farm_name,farm_location) VALUES (?,?,?,?,?,?)');
                    $stmt->execute([$values['full_name'],$email,password_hash($password,PASSWORD_DEFAULT),$values['phone'],$values['farm_name'],$values['farm_location']]);
                } else {
                    $stmt = $pdo->prepare('INSERT INTO buyers (full_name,email,password_hash,phone,buyer_type,delivery_address) VALUES (?,?,?,?,?,?)');
                    $stmt->execute([$values['full_name'],$email,password_hash($password,PASSWORD_DEFAULT),$values['phone'],$values['buyer_type'],$values['delivery_address']]);
                }
                set_message('success','Your account is ready. Please log in.');
                redirect('/agrilink_new/auth/login.php');
            } catch (PDOException $exception) {
                $errors[] = 'That email is already registered. Try signing in instead.';
            }
        }
    }
}
$roleView = in_array($role, ['farmer','buyer'], true) ? $role : 'buyer';
$layout = 'auth'; $authWide = true; $pageTitle = 'Create account'; require __DIR__ . '/../includes/header.php';
?>
<div class="auth-card">
    <div class="d-flex justify-content-start mb-2"><a class="btn btn-outline-success btn-sm" href="/agrilink_new/"><i class="bi bi-arrow-left" aria-hidden="true"></i> Home</a></div>
<div class="auth-logo"><?= brand_html() ?></div>
<div class="auth-tabs"><a href="/agrilink_new/auth/login.php">Log in</a><a class="active" href="/agrilink_new/auth/register.php">Register</a></div>
<h1 class="h3 text-center">Create your account</h1><p class="text-center text-secondary mb-4">It only takes a minute.</p>
<?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" novalidate><?= csrf_field() ?>
<div class="form-label">What do you want to do?</div>
<div class="role-tiles mb-4">
  <div><input type="radio" name="role" id="r_farmer" value="farmer" <?= $roleView==='farmer'?'checked':'' ?>><label for="r_farmer"><img class="farmer-role-icon" src="/agrilink_new/assets/img/farmer-icon.svg" alt=""><strong>I am a Farmer</strong><span>I want to sell my produce</span></label></div>
  <div><input type="radio" name="role" id="r_buyer" value="buyer" <?= $roleView==='buyer'?'checked':'' ?>><label for="r_buyer"><i class="bi bi-basket2"></i><strong>I am a Buyer</strong><span>I want to buy fresh produce</span></label></div>
</div>
<div class="row g-3">
<div class="col-md-6"><label class="form-label" for="full_name">Full name</label><input class="form-control" id="full_name" name="full_name" maxlength="100" autocomplete="name" required value="<?= e($values['full_name']) ?>"></div>
<div class="col-md-6"><label class="form-label" for="email">Email address</label><input class="form-control" type="email" id="email" name="email" maxlength="100" autocomplete="email" required value="<?= e($values['email']) ?>"></div>
<div class="col-md-6"><label class="form-label" for="phone">Mobile number</label><input class="form-control" id="phone" name="phone" inputmode="numeric" pattern="09[0-9]{9}" maxlength="11" autocomplete="tel" required value="<?= e($values['phone']) ?>"><div class="form-hint">Example: 09171234567</div></div>
<div class="col-md-6"><label class="form-label" for="password">Password</label><input class="form-control" type="password" id="password" name="password" minlength="8" autocomplete="new-password" required><div class="form-hint">At least 8 letters or numbers</div></div>
<div class="col-md-6 farmer-field"><label class="form-label" for="farm_name">Farm name</label><input class="form-control" id="farm_name" name="farm_name" maxlength="100" value="<?= e($values['farm_name']) ?>"></div>
<div class="col-md-6 farmer-field"><label class="form-label" for="farm_location">Where is your farm?</label><input class="form-control" id="farm_location" name="farm_location" maxlength="150" value="<?= e($values['farm_location']) ?>"><div class="form-hint">Barangay and city or town</div></div>
<div class="col-md-6 buyer-field"><label class="form-label" for="buyer_type">I am buying for</label><select class="form-select" id="buyer_type" name="buyer_type"><option value="Household" <?= $values['buyer_type']==='Household'?'selected':'' ?>>Household</option><option value="Commercial" <?= $values['buyer_type']==='Commercial'?'selected':'' ?>>Commercial</option></select></div>
<div class="col-12 buyer-field"><label class="form-label" for="delivery_address">Delivery address</label><input class="form-control" id="delivery_address" name="delivery_address" maxlength="200" autocomplete="street-address" value="<?= e($values['delivery_address']) ?>"></div>
<div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="showpw"><label class="form-check-label" for="showpw">Show password</label></div></div>
</div>
<button class="btn btn-success btn-lg w-100 mt-4" type="submit">Create account</button>
<p class="mt-3 mb-0 text-center text-secondary">Already have an account? <a class="fw-semibold" href="/agrilink_new/auth/login.php">Log in</a></p>
</form>
</div>
<script>
const roles=document.querySelectorAll('input[name=role]');
function toggleFields(){const r=document.querySelector('input[name=role]:checked').value;document.querySelectorAll('.farmer-field').forEach(x=>x.hidden=r!=='farmer');document.querySelectorAll('.buyer-field').forEach(x=>x.hidden=r!=='buyer')}
roles.forEach(x=>x.addEventListener('change',toggleFields));toggleFields();
document.getElementById('showpw').addEventListener('change',function(){document.getElementById('password').type=this.checked?'text':'password'});
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>





