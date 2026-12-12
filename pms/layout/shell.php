<?php
/** Asset IQ app shell: section rail + page panel + top bar. Vars: $title, $subtitle, $actions, $content, $route, $me, $crumbs */
$nav = nav_for_user();
$section = $meta['section'] ?? 'home';
if (!isset($nav[$section])) $section = array_key_first($nav) ?? 'home';
$hour = (int)date('G');
?><!doctype html>
<html lang="en" class="h-full">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> — Asset IQ</title>
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>"><meta name="base-url" content="<?= e(root_path()) ?>">
  <meta name="theme-color" content="#000000">
  <link rel="icon" href="<?= asset('img/favicon.png') ?>">
  <script>(function(){var p=<?= json_encode($me['theme']) ?>;try{p=p!=='system'?p:(localStorage.getItem('ny-theme')||'system')}catch(e){}document.documentElement.classList.toggle('dark',p==='dark'||(p==='system'&&matchMedia('(prefers-color-scheme: dark)').matches));try{if(localStorage.getItem('ny-panel')==='0')document.documentElement.classList.add('panel-hidden')}catch(e){}})();</script>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600;700;800&family=Barlow:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <script src="https://cdn.tailwindcss.com/3.4.16"></script>
  <script>tailwind.config={darkMode:'class',theme:{extend:{fontFamily:{sans:['Barlow','system-ui','sans-serif'],display:['"Barlow Condensed"','Barlow','sans-serif']},colors:['canvas','surface','surface2','ink','inksoft','muted','line','accent','accentink','nav','navink'].reduce(function(o,k){o[k]='rgb(var(--ny-'+k+') / <alpha-value>)';return o},{}),boxShadow:{soft:'0 1px 0 rgb(17 17 17 / .04), 0 10px 26px -16px rgb(17 17 17 / .28)',lift:'0 22px 44px -22px rgb(17 17 17 / .45)'},borderRadius:{'4xl':'1.6rem'}}}};</script>
  <link rel="stylesheet" href="<?= asset('css/assetiq.css') ?>">
</head>
<body class="h-full bg-canvas text-ink font-sans antialiased">
<div class="flex min-h-full">
  <!-- ========== NAVIGATION: rail (sections) + panel (pages) ========== -->
  <aside id="sidebar" class="ny-nav" aria-label="Main">
    <div class="ny-rail">
      <a href="<?= e(page('dashboard/index')) ?>" class="ny-rail-logo" title="Asset IQ — Today"><img src="<?= asset('img/logo-mark-dark.svg') ?>" alt="Asset IQ"></a>
      <nav class="flex-1 w-full flex flex-col items-center gap-1 py-3 overflow-y-auto no-scrollbar">
        <?php foreach ($nav as $key => $s): ?>
          <button type="button" class="ny-rail-btn <?= $key === $section ? 'is-active' : '' ?>" data-nav-sec="<?= e($key) ?>" aria-label="<?= e($s['label']) ?>"><i class="fa-solid <?= $s['icon'] ?>"></i><span class="ny-rail-tip"><?= e($s['label']) ?></span></button>
        <?php endforeach; ?>
      </nav>
      <div class="flex flex-col items-center gap-1 pb-3">
        <button type="button" class="ny-rail-btn" data-theme-toggle aria-label="Light or dark"><i class="fa-solid fa-moon dark:hidden"></i><i class="fa-solid fa-sun hidden dark:inline"></i><span class="ny-rail-tip">Light / dark</span></button>
        <a href="<?= e(page('dashboard/profile')) ?>" class="ny-rail-me" title="<?= e(staff_name($me)) ?>"><?= e(mb_strtoupper(mb_substr((string)$me['first_name'], 0, 1) . mb_substr((string)$me['last_name'], 0, 1))) ?></a>
      </div>
    </div>
    <div class="ny-pages">
      <?php foreach ($nav as $key => $s): ?>
        <div class="ny-pane" data-pane="<?= e($key) ?>" <?= $key === $section ? '' : 'hidden' ?>>
          <div class="px-5 pt-5 pb-4">
            <p class="text-[10px] font-extrabold uppercase tracking-[.22em]"><span class="text-[#FF7606]">A</span><span class="text-[#0D98FF]">sset IQ</span></p>
            <h2 class="font-display text-[1.35rem] font-extrabold leading-tight mt-0.5"><?= e($s['label']) ?></h2>
            <p class="text-xs text-muted mt-1"><?= e($s['hint']) ?></p>
          </div>
          <div class="ny-dots mx-5 mb-3"></div>
          <div class="px-3 space-y-0.5">
            <?php foreach ($s['items'] as $r => [$label, $icon, $perm]): ?>
              <a href="<?= e(page($r)) ?>" class="ny-page-link <?= $route === $r ? 'is-active' : '' ?>"><i class="fa-solid <?= $icon ?>"></i><span><?= e($label) ?></span></a>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>
      <div class="ny-pages-foot">
        <div class="ny-skyline" aria-hidden="true"></div>
        <p class="px-5 pb-4 text-[11px] text-muted leading-snug"><b class="text-ink"><?= e(setting('company_name', 'Asset IQ')) ?></b><br><?= e($me['role_name']) ?></p>
      </div>
    </div>
  </aside>
  <div id="sb-overlay" class="fixed inset-0 z-30 bg-black/55 hidden lg:hidden" data-sb-close></div>

  <!-- ========== MAIN ========== -->
  <div class="flex-1 min-w-0 flex flex-col">
    <header class="ny-top sticky top-0 z-20">
      <div class="ny-signal"></div>
      <div class="h-[60px] flex items-center gap-2 px-3 sm:px-6">
        <button type="button" class="ny-icon-btn" data-sb-toggle aria-label="Show or hide menu"><i class="fa-solid fa-table-columns"></i></button>
        <a href="<?= e(page('dashboard/search')) ?>" class="ny-icon-btn sm:hidden" aria-label="Find"><i class="fa-solid fa-magnifying-glass"></i></a>
        <form action="<?= e(root_path() . '/') ?>" class="relative flex-1 max-w-lg hidden sm:block" role="search">
          <input type="hidden" name="r" value="dashboard/search">
          <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-muted text-sm"></i>
          <input name="q" value="<?= e($route === 'dashboard/search' ? ($_GET['q'] ?? '') : '') ?>" class="ny-search" placeholder="Find a house, person, bill or receipt…" id="global-search" autocomplete="off">
          <kbd class="hidden md:block absolute right-3 top-1/2 -translate-y-1/2 rounded border border-line px-1.5 text-[10px] text-muted">/</kbd>
        </form>
        <div class="ml-auto flex items-center gap-1.5">
          <div class="relative" data-dd>
            <button type="button" class="ny-btn-accent !py-2 !px-3.5 text-sm" data-dd-toggle><i class="fa-solid fa-circle-plus"></i><span class="hidden sm:inline">Add</span></button>
            <div class="ny-dd-menu right-0 w-64" data-dd-menu>
              <p class="px-3 pt-2 pb-1 text-[10px] font-extrabold uppercase tracking-[.18em] text-muted">Quick add</p>
              <?php foreach ([['finance/payments', 'fa-hand-holding-dollar', 'Money received', 'finance.payments.create', 'new=1'], ['billing/lease-new', 'fa-key', 'New tenancy', 'billing.leases.manage'],
                              ['billing/invoice-edit', 'fa-file-lines', 'One-off bill', 'billing.invoices.create'], ['property/parties', 'fa-user-plus', 'Person (tenant or owner)', 'property.parties.manage', 'new=1'],
                              ['crm/tickets', 'fa-life-ring', 'Service request', 'crm.tickets.manage', 'new=1'], ['finance/expenses', 'fa-cart-shopping', 'Spending', 'finance.expenses.manage', 'new=1'],
                              ['shortstay/bookings', 'fa-bell-concierge', 'Reservation', 'shortstay.manage', 'new=1'], ['sales/leads', 'fa-user-tag', 'Prospect', 'sales.leads.manage', 'new=1']] as $q):
                if (!can($q[3])) continue; parse_str($q[4] ?? '', $qq); ?>
                <a href="<?= e(page($q[0], $qq)) ?>" class="ny-dd-item"><i class="fa-solid <?= $q[1] ?> w-5 text-accent"></i><?= e($q[2]) ?></a>
              <?php endforeach; ?>
            </div>
          </div>
          <?php if (can('admin.online.view')): ?><a href="<?= e(page('admin/online')) ?>" class="ny-icon-btn" title="Online now"><i class="fa-solid fa-circle-dot"></i><span class="ny-dot-badge !bg-emerald-600" data-count="online" hidden></span></a><?php endif; ?>
          <a href="<?= e(page('dashboard/notifications')) ?>" class="ny-icon-btn" title="Alerts"><i class="fa-regular fa-bell"></i><span class="ny-dot-badge" data-count="notif" hidden></span></a>
          <div class="relative" data-dd>
            <button type="button" class="flex items-center gap-2 rounded-lg pl-1 pr-2 py-1 hover:bg-surface2" data-dd-toggle aria-label="Account"><?= ui_avatar(staff_name($me), 'h-8 w-8 text-xs') ?><i class="fa-solid fa-chevron-down text-[10px] text-muted hidden sm:inline"></i></button>
            <div class="ny-dd-menu right-0 w-60" data-dd-menu>
              <div class="px-3 py-2.5 border-b border-line mb-1"><p class="font-bold text-sm"><?= e(staff_name($me)) ?></p><p class="text-xs text-muted"><?= e($me['email']) ?></p></div>
              <a href="<?= e(page('dashboard/profile')) ?>" class="ny-dd-item"><i class="fa-solid fa-id-card w-5"></i>My account</a>
              <a href="<?= e(rtrim((string)config('app.portal_url'), '/')) ?>" target="_blank" class="ny-dd-item"><i class="fa-solid fa-mobile-screen-button w-5"></i>Open the resident app</a>
              <form method="post" action="<?= e(url('logout.php')) ?>"><?= csrf_field() ?><button class="ny-dd-item w-full text-accent"><i class="fa-solid fa-door-open w-5"></i>Sign out</button></form>
            </div>
          </div>
        </div>
      </div>
    </header>

    <main class="flex-1 px-3 sm:px-7 py-5 sm:py-7 max-w-[1560px] w-full mx-auto">
      <?php if ($title && $layout !== 'bare'): ?>
      <div class="ny-page-head">
        <div class="min-w-0">
          <?php if ($crumbs): ?><nav class="ny-crumbs"><?php foreach ($crumbs as [$cl, $ch]): ?><a href="<?= e($ch) ?>"><?= e($cl) ?></a><span>/</span><?php endforeach; ?></nav><?php endif; ?>
          <h1 class="ny-page-title"><?= e($title) ?></h1>
          <?php if ($subtitle): ?><p class="text-sm text-muted mt-1"><?= $subtitle ?></p><?php endif; ?>
        </div>
        <?php if ($actions): ?><div class="ml-auto flex flex-wrap items-center gap-2"><?= $actions ?></div><?php endif; ?>
      </div>
      <?php endif; ?>
      <?php foreach (take_flashes() as $f): ?><div class="ny-flash" data-type="<?= e($f['type']) ?>" data-msg="<?= e($f['msg']) ?>" hidden></div><?php endforeach; ?>
      <?= $content ?>
    </main>
    <footer class="ny-foot">
      <div class="ny-dots ny-dots-thin"></div>
      <div class="px-6 py-3.5 text-xs text-muted flex flex-wrap gap-2 justify-between"><span>© <?= date('Y') ?> <?= e(setting('company_name', 'Asset IQ')) ?> · <b class="text-ink"><span class="text-[#FF7606]">A</span><span class="text-[#0D98FF]">sset IQ</span></b> property management · by Battle Cloud</span><span><?= $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening') ?> · <?= date('D j M Y, H:i') ?></span></div>
    </footer>
  </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert2/11.10.8/sweetalert2.all.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script src="<?= asset('js/assetiq.js') ?>"></script>
<?= $GLOBALS['page_scripts'] ?? '' ?>
</body>
</html>
