<?php
define('NY_APP', 'admin');
require __DIR__ . '/core/bootstrap.php';
if (staff()) redirect(url(''));
$error = null;
if (is_post()) {
    verify_csrf();
    if (!rate_limit('staff_login:' . client_ip(), 10, 600)) $error = 'Too many tries. Wait 10 minutes, then try again.';
    elseif (staff_login((string)input('login'), (string)($_POST['password'] ?? ''))) { $to = $_SESSION['intended'] ?? url(''); unset($_SESSION['intended']); redirect($to); }
    else $error = 'That username / email and password don\'t match.';
}
?><!doctype html><html lang="en" class="h-full"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Sign in — Asset IQ</title>
<meta name="theme-color" content="#000000"><link rel="icon" href="<?= asset('img/favicon.png') ?>">
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600;700;800&family=Barlow:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"><script src="https://cdn.tailwindcss.com/3.4.16"></script>
<script>tailwind.config={darkMode:'class',theme:{extend:{fontFamily:{sans:['Barlow','sans-serif'],display:['"Barlow Condensed"','sans-serif']},colors:['canvas','surface','surface2','ink','inksoft','muted','line','accent','accentink','nav','navink'].reduce(function(o,k){o[k]='rgb(var(--ny-'+k+') / <alpha-value>)';return o},{})}}};if(matchMedia('(prefers-color-scheme: dark)').matches)document.documentElement.classList.add('dark');</script>
<link rel="stylesheet" href="<?= asset('css/assetiq.css') ?>"></head>
<body class="h-full bg-canvas text-ink font-sans">
<div class="min-h-full grid lg:grid-cols-[minmax(420px,5fr)_7fr]">
  <!-- form -->
  <div class="flex flex-col">
    <div class="ny-signal"></div>
    <div class="flex-1 flex items-center justify-center p-6 sm:p-10">
      <form method="post" class="w-full max-w-sm">
        <?= csrf_field() ?>
        <div class="mb-10"><img src="<?= asset('img/logo-full-light.svg') ?>" class="h-16 w-auto dark:hidden" alt="Asset IQ Property Management System"><img src="<?= asset('img/logo-full-dark.svg') ?>" class="h-16 w-auto hidden dark:block" alt="Asset IQ Property Management System"></div>
        <p class="text-xs font-extrabold uppercase tracking-[.2em] text-accent">Welcome back</p>
        <h1 class="font-display text-[2rem] font-extrabold leading-tight mt-1">Sign in to the office</h1>
        <p class="text-muted mt-1 mb-7 text-sm">For staff of <?= e(setting('company_name', 'your company')) ?>.</p>
        <?php if ($error): ?><div class="ny-alert-error mb-4"><?= e($error) ?></div><?php endif; ?>
        <label class="block mb-4"><span class="ny-label">Username or email</span><div class="ny-input-group"><i class="fa-solid fa-user"></i><input name="login" value="<?= e(input('login', '')) ?>" class="ny-input" autofocus autocomplete="username"></div></label>
        <label class="block mb-6"><span class="ny-label">Password</span><div class="ny-input-group"><i class="fa-solid fa-lock"></i><input type="password" name="password" class="ny-input" autocomplete="current-password"></div></label>
        <button class="ny-btn-dark w-full !py-3.5 text-[15px]">Sign in<i class="fa-solid fa-arrow-right-long"></i></button>
        <div class="ny-dots mt-8 opacity-90"></div>
        <p class="mt-4 text-xs text-muted">Tenants and owners sign in on the <a class="text-accent font-bold underline decoration-2 underline-offset-2" href="<?= e(rtrim((string)config('app.portal_url'), '/')) ?>">resident portal</a>.</p>
      </form>
    </div>
  </div>
  <!-- art -->
  <div class="hidden lg:flex relative overflow-hidden ny-brandpanel flex-col items-center justify-center p-12">
    <div class="absolute inset-0 bg-gradient-to-b from-black/10 via-transparent to-black/60"></div>
    <div class="relative text-center text-white">
      <div class="mx-auto grid h-36 w-36 place-items-center rounded-3xl bg-black/80 ring-1 ring-white/15 shadow-2xl backdrop-blur"><img src="<?= asset('img/logo-mark.svg') ?>" class="h-24 w-24" alt=""></div>
      <p class="font-display text-[3.2rem] font-extrabold leading-none mt-8 drop-shadow">Every asset.<br>Every shilling.</p>
      <p class="mt-4 text-white/85 max-w-md mx-auto">Every unit, every shilling and every request — managed with intelligence.</p>
      <div class="mt-8 flex flex-wrap justify-center gap-2 text-[13px] font-bold">
        <?php foreach (['fa-receipt' => 'Rent & bills', 'fa-coins' => 'M-Pesa & bank', 'fa-money-check-dollar' => 'Owner payouts', 'fa-life-ring' => 'Care desk', 'fa-bed' => 'Stays'] as $ic => $t): ?>
          <span class="inline-flex items-center gap-2 rounded bg-white/10 ring-1 ring-white/15 px-3 py-1.5"><i class="fa-solid <?= $ic ?> text-[#FF7606]"></i><?= $t ?></span>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="absolute bottom-0 inset-x-0 h-24 opacity-30" style="background:url('<?= asset('img/skyline.svg') ?>') bottom center / auto 96px repeat-x;filter:invert(1)"></div>
    <p class="absolute bottom-5 right-6 text-[11px] font-bold uppercase tracking-[.25em] text-white/60">A Battle Cloud product</p>
  </div>
</div>
</body></html>
