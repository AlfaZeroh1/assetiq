<?php
/** Account activation: choose a unique username and password. */
define('NY_APP', 'portal');
require __DIR__ . '/core/bootstrap.php';
$token = (string)($_GET['token'] ?? $_POST['token'] ?? '');
$acc = $token !== '' ? portal_find_by_token($token) : null;
$errors = [];
if ($acc && is_post()) {
    verify_csrf();
    $u = strtolower(trim((string)input('username')));
    $pw = (string)($_POST['password'] ?? '');
    if (!preg_match('/^[a-z0-9][a-z0-9._]{2,29}$/', $u)) $errors['username'] = '3–30 characters: letters, numbers, dot or underscore.';
    elseif (val("SELECT 1 FROM prt_accounts WHERE username = ? AND id <> ?", [$u, $acc['id']])) $errors['username'] = 'That username is taken — try another.';
    if (strlen($pw) < 8 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) $errors['password'] = 'At least 8 characters with letters and a number.';
    elseif ($pw !== ($_POST['password2'] ?? '')) $errors['password2'] = 'Passwords do not match.';
    if (empty($_POST['terms'])) $errors['terms'] = 'Please accept the terms.';
    if (!$errors) {
        update('prt_accounts', ['username' => $u, 'password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'status' => 'active', 'activated_at' => date('Y-m-d H:i:s'), 'activation_token_hash' => null, 'activation_expires_at' => null], 'id = :id', ['id' => $acc['id']]);
        portal_login($u, $pw);
        audit('portal', 'activate', 'party', $acc['party_id'], 'Activated resident app account (@' . $u . ')');
        portal_notify((int)$acc['party_id'], 'welcome', 'Welcome to Asset IQ 👋', 'Install the app from your browser menu to open your home in one tap.', 'fa-house');
        flash('success', 'Welcome, ' . ($acc['first_name'] ?: $acc['display_name']) . '! Your account is ready.');
        redirect(url('', ['p' => 'home', 'welcome' => 1]));
    }
}
$title = 'Activate your account';
$suggest = $acc ? strtolower(preg_replace('/[^a-z0-9]/i', '', (string)($acc['first_name'] ?: $acc['display_name']))) : '';
ob_start();
if (!$acc): ?>
  <div class="text-center py-4"><div class="mx-auto grid h-14 w-14 place-items-center rounded-lg bg-rose-500/10 text-rose-600 text-xl"><i class="fa-solid fa-link-slash"></i></div>
    <h1 class="font-display text-xl font-bold mt-3">This link has expired</h1><p class="text-sm text-muted mt-1">Activation links work for 7 days and only once. Ask the office to send you a new one, or sign in if you've already activated.</p>
    <a class="ny-btn-accent mt-5" href="<?= e(url('login.php')) ?>">Go to sign in</a></div>
<?php else: $err = fn($k) => isset($errors[$k]) ? '<p class="ny-error"><i class="fa-solid fa-circle-exclamation"></i> ' . e($errors[$k]) . '</p>' : ''; ?>
<form method="post" class="space-y-4">
  <?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>">
  <div><p class="text-[11px] font-extrabold uppercase tracking-[.2em] text-accent">Welcome</p><h1 class="font-display text-[1.7rem] leading-tight font-extrabold">Hi <?= e($acc['first_name'] ?: $acc['display_name']) ?> 👋</h1><p class="text-sm text-muted">Create your sign-in details. You'll use them on any phone or computer.</p></div>
  <label class="block"><span class="ny-label">Choose a username</span><div class="relative"><span class="absolute left-3.5 top-3 text-muted">@</span><input name="username" value="<?= e(input('username', $suggest)) ?>" class="ny-input !pl-8" autocapitalize="none" autocomplete="username" required></div><?= $err('username') ?></label>
  <label class="block"><span class="ny-label">Password</span><input type="password" name="password" class="ny-input" autocomplete="new-password" required><?= $err('password') ?></label>
  <label class="block"><span class="ny-label">Confirm password</span><input type="password" name="password2" class="ny-input" autocomplete="new-password" required><?= $err('password2') ?></label>
  <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="terms" value="1" class="mt-1 accent-red-700" <?= !empty($_POST['terms']) ? 'checked' : '' ?>><span>I agree that notices, bills and receipts may be delivered to me through this resident app and by email/SMS.</span></label><?= $err('terms') ?>
  <button class="ny-btn-dark w-full !py-3.5">Open my house<i class="fa-solid fa-key"></i></button>
</form>
<?php endif; $body = ob_get_clean(); include __DIR__ . '/layout/auth.php';
