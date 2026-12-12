<?php
define('NY_APP', 'portal');
require __DIR__ . '/core/bootstrap.php';
if (portal_party()) redirect(url(''));
$error = null;
if (is_post()) {
    verify_csrf();
    if (!rate_limit('portal_login:' . client_ip(), 12, 900)) $error = 'Too many attempts. Please wait 15 minutes.';
    elseif (portal_login((string)input('login'), (string)($_POST['password'] ?? ''))) { audit('portal', 'login', 'party', portal_party()['id'] ?? null, 'Signed in to the resident app'); redirect(url('')); }
    else $error = 'Wrong username / email or password.';
}
$title = 'Sign in';
ob_start(); ?>
<form method="post" class="space-y-4">
  <?= csrf_field() ?>
  <div><p class="text-[11px] font-extrabold uppercase tracking-[.2em] text-accent">Sign in</p><h1 class="font-display text-[1.8rem] leading-tight font-extrabold">Sign in to your house</h1><p class="text-sm text-muted">Use the username you chose when you activated.</p></div>
  <?php if ($error): ?><div class="ny-alert-error"><?= e($error) ?></div><?php endif; ?>
  <?php if (!empty($_GET['activated'])): ?><div class="rounded-md bg-emerald-500/10 text-emerald-700 p-3 text-sm">Your account is active — sign in below.</div><?php endif; ?>
  <?php if (!empty($_GET['reset'])): ?><div class="rounded-md bg-emerald-500/10 text-emerald-700 p-3 text-sm">Password updated — sign in with your new password.</div><?php endif; ?>
  <label class="block"><span class="ny-label">Username or email</span><input name="login" value="<?= e(input('login', '')) ?>" class="ny-input" autocomplete="username" autocapitalize="none" required></label>
  <label class="block"><span class="ny-label">Password</span><input type="password" name="password" class="ny-input" autocomplete="current-password" required></label>
  <button class="ny-btn-dark w-full !py-3.5">Open my house<i class="fa-solid fa-arrow-right-long"></i></button>
  <p class="text-center text-sm"><a href="<?= e(url('forgot.php')) ?>" class="text-accent font-semibold">Forgot password?</a></p>
  <p class="text-center text-xs text-muted">New here? Use the activation link we emailed you, or ask the office to resend it.</p>
</form>
<?php $body = ob_get_clean(); include __DIR__ . '/layout/auth.php';
