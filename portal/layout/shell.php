<?php
/** Asset IQ resident portal shell — black top bar with nav (desktop), bottom bar with a centre Pay button (phones).
 *  Vars: $me, $title, $back, $actions, $content, $p */
$landlord = is_landlord($pid);
$unread = portal_unread($pid);
$waiting = (int)val("SELECT COUNT(*) FROM crm_tickets WHERE party_id = ? AND status IN ('awaiting_customer')", [$pid]);
$nav = ['home' => ['Home', 'fa-house-chimney'], 'units' => [$landlord ? 'My houses' : 'My house', 'fa-key'], 'invoices' => ['Pay & bills', 'fa-wallet'], 'tickets' => ['Help', 'fa-life-ring'],
        'inbox' => ['Messages', 'fa-envelope'], 'documents' => ['Papers', 'fa-scroll']];
if ($landlord) $nav = array_slice($nav, 0, 2, true) + ['revenue' => ['Earnings', 'fa-sack-dollar']] + array_slice($nav, 2, null, true);
$active = fn($k) => $p === $k || ($k === 'invoices' && in_array($p, ['invoice', 'payments', 'statements'], true)) || ($k === 'tickets' && in_array($p, ['ticket', 'new-ticket'], true)) || ($k === 'units' && $p === 'unit') || ($k === 'documents' && $p === 'document') || ($k === 'revenue' && $p === 'remittance');
$tabs = [['home', 'Home', 'fa-house-chimney'], ['units', $landlord ? 'Houses' : 'House', 'fa-key'], null, ['tickets', 'Help', 'fa-life-ring'], ['more', 'More', 'fa-grip']];
?><!doctype html>
<html lang="en" class="h-full">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title><?= e($title) ?> — Asset IQ</title>
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>"><meta name="base-url" content="<?= e(root_path()) ?>">
  <link rel="manifest" href="<?= e(url('manifest.webmanifest')) ?>"><meta name="theme-color" content="#000000">
  <meta name="apple-mobile-web-app-capable" content="yes"><meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-status-bar-style" content="black"><meta name="apple-mobile-web-app-title" content="Asset IQ">
  <link rel="apple-touch-icon" href="<?= asset('img/apple-touch-icon.png') ?>"><link rel="icon" href="<?= asset('img/favicon.png') ?>">
  <script>(function(){var p=<?= json_encode($me['portal_theme'] ?? 'system') ?>;try{p=p!=='system'?p:(localStorage.getItem('ny-theme')||'system')}catch(e){}document.documentElement.classList.toggle('dark',p==='dark'||(p==='system'&&matchMedia('(prefers-color-scheme: dark)').matches))})();</script>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600;700;800&family=Barlow:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <script src="https://cdn.tailwindcss.com/3.4.16"></script>
  <script>tailwind.config={darkMode:'class',theme:{extend:{fontFamily:{sans:['Barlow','system-ui','sans-serif'],display:['"Barlow Condensed"','Barlow','sans-serif']},colors:['canvas','surface','surface2','ink','inksoft','muted','line','accent','accentink','nav','navink'].reduce(function(o,k){o[k]='rgb(var(--ny-'+k+') / <alpha-value>)';return o},{})}}};</script>
  <link rel="stylesheet" href="<?= asset('css/assetiq.css') ?>"><link rel="stylesheet" href="<?= asset('css/portal.css') ?>">
</head>
<body class="min-h-full bg-canvas text-ink font-sans antialiased">
<header class="r-top sticky top-0 z-30" style="padding-top:env(safe-area-inset-top)">
  <div class="flex items-center gap-2 h-14 lg:h-16 px-3 lg:px-8 max-w-6xl mx-auto">
    <?php if ($back): ?><a href="<?= e($back) ?>" class="r-top-btn lg:hidden" aria-label="Back"><i class="fa-solid fa-arrow-left-long"></i></a><?php endif; ?>
    <a href="<?= e(portal_page('home')) ?>" class="flex items-center gap-2.5 <?= $back ? 'hidden lg:flex' : '' ?>"><img src="<?= asset('img/logo-mark.svg') ?>" class="h-9 w-9" alt=""><span class="ny-wordmark text-[1.35rem] leading-none <?= $p === 'home' ? '' : 'hidden lg:inline' ?>"><span class="a">A</span><span class="b">sset IQ</span></span></a>
    <p class="font-display font-bold text-white truncate lg:hidden <?= $p === 'home' ? 'sr-only' : 'ml-1' ?>"><?= e($title) ?></p>
    <nav class="hidden lg:flex items-center gap-1 ml-6">
      <?php foreach ($nav as $k => [$l, $ic]): ?><a href="<?= e(portal_page($k)) ?>" class="r-nav <?= $active($k) ? 'is-active' : '' ?>"><i class="fa-solid <?= $ic ?>"></i><?= e($l) ?><?= $k === 'inbox' && $unread ? '<span class="r-badge">' . min(99, $unread) . '</span>' : '' ?></a><?php endforeach; ?>
    </nav>
    <div class="ml-auto flex items-center gap-1">
      <a href="<?= e(portal_page('inbox')) ?>" class="r-top-btn relative lg:hidden" aria-label="Messages"><i class="fa-regular fa-envelope"></i><?= $unread ? '<span class="absolute top-1 right-0.5 grid h-4 min-w-4 px-1 place-items-center rounded bg-[#0D98FF] text-[10px] font-bold text-white">' . min(99, $unread) . '</span>' : '' ?></a>
      <a href="<?= e(portal_page('profile')) ?>" class="flex items-center gap-2 rounded-md px-1.5 py-1 hover:bg-white/10" aria-label="My profile"><?= ui_avatar($me['display_name'], 'h-8 w-8') ?><span class="hidden xl:block text-sm font-semibold text-white"><?= e($me['first_name'] ?: $me['display_name']) ?></span></a>
    </div>
  </div>
  <div class="ny-signal"></div>
</header>
<main class="px-4 lg:px-8 pt-5 pb-28 lg:pb-12 max-w-6xl mx-auto">
  <?php if ($p !== 'home'): ?>
    <div class="hidden lg:flex items-end gap-3 mb-6"><div class="min-w-0"><?php if ($back): ?><a href="<?= e($back) ?>" class="text-xs font-bold uppercase tracking-wider text-muted hover:text-accent"><i class="fa-solid fa-arrow-left-long mr-1"></i>Back</a><?php endif; ?><h1 class="ny-page-title mt-1"><?= e($title) ?></h1></div><div class="ml-auto flex items-center gap-2"><?= $actions ?></div></div>
    <?php if ($actions): ?><div class="lg:hidden flex justify-end gap-2 -mt-1 mb-3"><?= $actions ?></div><?php endif; ?>
  <?php endif; ?>
  <?php foreach (take_flashes() as $f): ?><div class="ny-flash" hidden data-type="<?= e($f['type']) ?>" data-msg="<?= e($f['msg']) ?>"></div><?php endforeach; ?>
  <?= $content ?>
</main>
<footer class="hidden lg:block border-t border-line"><div class="ny-dots ny-dots-thin"></div><div class="max-w-6xl mx-auto px-8 py-4 text-xs text-muted flex justify-between"><span><?= e(setting('company_name')) ?> · <?= e(setting('company_phone')) ?></span><span>Asset IQ · by Battle Cloud</span></div></footer>

<!-- phone bottom bar with centre Pay button -->
<nav class="lg:hidden fixed bottom-0 inset-x-0 z-40 r-bottom" style="padding-bottom:env(safe-area-inset-bottom)">
  <div class="grid grid-cols-5 items-end">
    <?php foreach ($tabs as $t): if ($t === null): ?>
      <a href="<?= e(portal_page('invoices')) ?>" class="r-pay <?= $active('invoices') ? 'is-active' : '' ?>" aria-label="Pay & bills"><span><i class="fa-solid fa-wallet"></i></span><b>Pay</b></a>
    <?php continue; endif; [$k, $l, $ic] = $t; ?>
      <?php if ($k === 'more'): ?><button type="button" class="r-tab" data-modal-open="#m-more"><i class="fa-solid <?= $ic ?>"></i><span><?= $l ?></span></button>
      <?php else: ?><a href="<?= e(portal_page($k)) ?>" class="r-tab <?= $active($k) ? 'is-active' : '' ?>"><span class="relative"><i class="fa-solid <?= $ic ?>"></i><?= $k === 'tickets' && $waiting ? '<span class="absolute -top-1 -right-2 h-2 w-2 rounded-sm bg-[#0D98FF]"></span>' : '' ?></span><span><?= e($l) ?></span></a><?php endif; ?>
    <?php endforeach; ?>
  </div>
</nav>
<div id="m-more" class="ny-modal hidden"><div class="ny-modal-backdrop" data-modal-close></div><div class="ny-modal-card max-w-md !mt-auto !mb-0 sm:!my-auto"><div class="px-5 pt-4 pb-2 flex items-center"><p class="font-display font-extrabold text-lg">Everything</p><button class="ml-auto ny-icon-btn" data-modal-close aria-label="Close"><i class="fa-solid fa-xmark"></i></button></div><div class="px-4 pb-5 grid grid-cols-3 gap-2">
  <?php foreach ($nav + ['statements' => ['Statements', 'fa-book'], 'profile' => ['Me', 'fa-user']] as $k => [$l, $ic]): ?><a href="<?= e(portal_page($k)) ?>" class="flex flex-col items-center gap-1.5 rounded-md p-3 hover:bg-surface2 text-center"><span class="grid h-11 w-11 place-items-center rounded-md bg-black text-white shadow-[inset_0_-3px_0_#0D98FF]"><i class="fa-solid <?= $ic ?>"></i></span><span class="text-xs font-bold"><?= e($l) ?></span></a><?php endforeach; ?>
  <a href="<?= e(url('logout.php')) ?>" class="flex flex-col items-center gap-1.5 rounded-md p-3 hover:bg-surface2 text-center"><span class="grid h-11 w-11 place-items-center rounded-md border-2 border-[#0D98FF] text-accent"><i class="fa-solid fa-door-open"></i></span><span class="text-xs font-bold">Sign out</span></a>
</div></div></div>
<!-- install prompt -->
<div id="install-banner" class="hidden fixed inset-x-3 bottom-24 lg:bottom-6 lg:left-auto lg:right-6 lg:w-96 z-50 ny-panel overflow-hidden shadow-2xl">
  <div class="ny-signal"></div>
  <div class="p-4">
    <div class="flex gap-3"><img src="<?= asset('img/icon-192.png') ?>" class="h-12 w-12 rounded-lg" alt=""><div class="flex-1"><p class="font-display font-extrabold">Put Asset IQ on your phone</p><p class="text-xs text-muted">Your house, bills and help desk — one tap away, like any other app.</p></div><button class="ny-icon-btn !h-8 !w-8" id="install-x" aria-label="Not now"><i class="fa-solid fa-xmark"></i></button></div>
    <div id="install-android" class="hidden mt-3"><button class="ny-btn-accent w-full justify-center" id="install-go"><i class="fa-solid fa-mobile-screen-button"></i>Install Asset IQ</button></div>
    <ol id="install-ios" class="hidden mt-3 text-sm space-y-2">
      <li class="flex items-center gap-3"><span class="grid h-7 w-7 place-items-center rounded bg-[#111] text-white font-bold text-xs">1</span>Tap <b>Share</b> <i class="fa-solid fa-arrow-up-from-bracket text-sky-500"></i> in Safari's toolbar</li>
      <li class="flex items-center gap-3"><span class="grid h-7 w-7 place-items-center rounded bg-[#111] text-white font-bold text-xs">2</span>Choose <b>Add to Home Screen</b> <i class="fa-regular fa-square-plus"></i></li>
      <li class="flex items-center gap-3"><span class="grid h-7 w-7 place-items-center rounded bg-[#FF7606] text-white font-bold text-xs">3</span>Tap <b>Add</b> — the Asset IQ icon appears with your apps</li>
    </ol>
  </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert2/11.10.8/sweetalert2.all.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script src="<?= asset('js/assetiq.js') ?>"></script>
<script src="<?= asset('js/portal.js') ?>"></script>
<?= $GLOBALS['page_scripts'] ?? '' ?>
</body></html>
