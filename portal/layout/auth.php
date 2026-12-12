<?php /** Sign-in / activation / reset layout. Vars: $title, $body */ ?><!doctype html><html lang="en" class="h-full"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"><title><?= e($title) ?> — Asset IQ</title>
<link rel="manifest" href="<?= e(url('manifest.webmanifest')) ?>"><meta name="theme-color" content="#000000"><link rel="apple-touch-icon" href="<?= asset('img/apple-touch-icon.png') ?>"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="Asset IQ">
<link rel="icon" href="<?= asset('img/favicon.png') ?>"><link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600;700;800&family=Barlow:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"><script src="https://cdn.tailwindcss.com/3.4.16"></script>
<script>tailwind.config={darkMode:'class',theme:{extend:{fontFamily:{sans:['Barlow','sans-serif'],display:['"Barlow Condensed"','sans-serif']},colors:['canvas','surface','surface2','ink','inksoft','muted','line','accent','accentink','nav','navink'].reduce(function(o,k){o[k]='rgb(var(--ny-'+k+') / <alpha-value>)';return o},{})}}};if(matchMedia('(prefers-color-scheme: dark)').matches)document.documentElement.classList.add('dark');</script>
<link rel="stylesheet" href="<?= asset('css/assetiq.css') ?>"><link rel="stylesheet" href="<?= asset('css/portal.css') ?>"></head>
<body class="min-h-full bg-canvas text-ink font-sans antialiased">
<div class="min-h-screen lg:grid lg:grid-cols-2">
  <div class="relative ny-brandpanel px-6 pb-20 lg:pb-6 text-center text-white flex flex-col items-center justify-center lg:min-h-screen" style="padding-top:max(2.5rem,env(safe-area-inset-top))">
    <div class="absolute inset-0 bg-gradient-to-b from-black/0 via-black/10 to-black/55"></div>
    <div class="relative">
      <img src="<?= asset('img/logo-full-dark.svg') ?>" class="mx-auto h-16 lg:h-24 w-auto drop-shadow-xl" alt="Asset IQ Property Management System">
      <p class="font-display text-3xl lg:text-5xl font-bold mt-6 drop-shadow">Welcome home</p>
      <p class="text-sm lg:text-base text-white/85 mt-1 max-w-xs mx-auto"><?= e(setting('portal_welcome', 'Your house, your bills and your help desk — all in one place.')) ?></p>
    </div>
    <div class="absolute bottom-0 inset-x-0 h-16 lg:h-24 opacity-25" style="background:url('<?= asset('img/skyline.svg') ?>') bottom center / auto 100% repeat-x;filter:invert(1)"></div>
  </div>
  <div class="relative -mt-8 lg:mt-0 px-4 pb-8 lg:flex lg:items-center lg:justify-center">
    <div class="mx-auto w-full max-w-md ny-panel overflow-hidden shadow-xl lg:shadow-none lg:border-0 lg:bg-transparent">
      <div class="ny-dots lg:hidden"></div>
      <div class="p-6 lg:p-2"><?= $body ?></div>
    </div>
    <p class="text-center text-xs text-muted mt-6 lg:absolute lg:bottom-6 lg:inset-x-0"><?= e(setting('company_name')) ?> · <?= e(setting('company_phone')) ?> · powered by Asset IQ, a Battle Cloud product</p>
  </div>
</div>
<script>if('serviceWorker' in navigator)navigator.serviceWorker.register('<?= e(url('sw.js')) ?>').catch(()=>{});</script>
</body></html>
