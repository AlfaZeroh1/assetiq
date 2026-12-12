<?php
$title = 'Home';
$units = my_units($pid);
$b = portal_balance_summary($pid);
$landlord = is_landlord($pid);
$open = all("SELECT i.*, u.unit_no FROM bln_invoices i LEFT JOIN prpt_units u ON u.id = i.unit_id WHERE i.party_id = ? AND i.status IN ('issued','partially_paid','overdue') AND i.balance > 0 ORDER BY i.due_date LIMIT 4", [$pid]);
$tickets = all("SELECT t.*, c.icon FROM crm_tickets t JOIN crm_categories c ON c.id = t.category_id WHERE t.party_id = ? AND t.status NOT IN ('closed','cancelled') ORDER BY t.updated_at DESC LIMIT 3", [$pid]);
$notif = all("SELECT * FROM prt_notifications WHERE party_id = ? ORDER BY id DESC LIMIT 5", [$pid]);
$props = array_unique(array_map(fn($u) => (int)$u['pid'], $units));
$notices = $props ? all("SELECT n.*, p.name AS property FROM prpt_notices n JOIN prpt_properties p ON p.id = n.property_id WHERE n.property_id IN (" . in_ints($props) . ") AND n.kind IN ('notice','emergency') AND (n.ends_at IS NULL OR n.ends_at > NOW()) AND (n.starts_at IS NULL OR n.starts_at <= NOW()) ORDER BY n.kind = 'emergency' DESC, n.created_at DESC LIMIT 3") : [];
$lastPay = one("SELECT * FROM fin_payments WHERE party_id = ? AND status <> 'reversed' ORDER BY paid_at DESC LIMIT 1", [$pid]);
$hour = (int)date('G'); $greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$due = (float)$b['due'] > 0;
?>
<div class="flex items-end gap-3 mb-4">
  <div class="min-w-0"><p class="text-sm font-semibold text-muted"><?= $greet ?>,</p><h2 class="font-display text-[1.9rem] leading-tight font-extrabold truncate"><?= e($me['first_name'] ?: $me['display_name']) ?></h2></div>
  <span class="ml-auto shrink-0 rounded bg-[#111] text-white text-[11px] font-bold px-2.5 py-1"><?= date('D j M') ?></span>
</div>
<div class="grid grid-cols-1 lg:grid-cols-[1.1fr_1fr] gap-5 items-start">
<div class="space-y-5">
  <section class="r-ticket">
    <div class="r-ticket-head">
      <p class="text-[11px] font-extrabold uppercase tracking-[.2em] text-white/80"><?= $due ? 'To pay now' : 'Your account' ?></p>
      <?php if ($due): ?>
        <p class="font-display text-[2.6rem] leading-none font-extrabold mt-2 tabular-nums drop-shadow"><?= money($b['due']) ?></p>
        <p class="text-sm mt-2 text-white/90"><?= (float)$b['overdue'] > 0 ? '<b>' . money($b['overdue']) . ' is overdue</b>' . ($b['next_due'] ? ' · ' : '') : '' ?><?= $b['next_due'] ? 'next date ' . fdate($b['next_due']) : '' ?></p>
      <?php else: ?>
        <p class="font-display text-3xl font-extrabold mt-2"><i class="fa-solid fa-circle-check"></i> All settled</p>
        <p class="text-sm mt-1 text-white/90"><?= (float)$b['credit'] > 0 ? money($b['credit']) . ' credit will go to your next bill.' : ($lastPay ? 'Last paid ' . money($lastPay['amount']) . ' on ' . fdate($lastPay['paid_at']) : 'Nothing to pay right now.') ?></p>
      <?php endif; ?>
    </div>
    <div class="p-4 pt-5 flex gap-2">
      <?php if ($due && $open): ?><a href="<?= e(portal_page('invoice', ['id' => $open[0]['uuid']])) ?>#pay" class="ny-btn-dark flex-1 !py-3.5"><i class="fa-solid fa-mobile-screen-button"></i>Pay with M-Pesa</a><?php endif; ?>
      <a href="<?= e(portal_page('invoices')) ?>" class="ny-btn-ghost <?= $due ? '' : 'flex-1' ?> !py-3.5"><?= $due ? 'Bills' : 'See my bills & receipts' ?></a>
    </div>
  </section>
  <?php if (!$me['app_installed_at']): ?><button type="button" data-install class="hidden w-full ny-panel p-4 flex items-center gap-3 text-left"><img src="<?= asset('img/icon-192.png') ?>" class="h-10 w-10 rounded-md" alt=""><span class="flex-1"><b class="block text-sm">Put Asset IQ on your phone</b><span class="text-xs text-muted">One tap to your house, bills and help desk</span></span><i class="fa-solid fa-mobile-screen-button text-accent"></i></button>
  <button type="button" data-install data-install-ios class="hidden w-full ny-panel p-4 flex items-center gap-3 text-left"><img src="<?= asset('img/icon-192.png') ?>" class="h-10 w-10 rounded-md" alt=""><span class="flex-1"><b class="block text-sm">Add Asset IQ to your Home Screen</b><span class="text-xs text-muted">Tap to see the three quick steps</span></span><i class="fa-solid fa-arrow-up-from-bracket text-accent"></i></button><?php endif; ?>
  <div class="grid grid-cols-4 gap-2">
    <?php foreach ([['invoices', 'fa-wallet', 'Pay'], ['new-ticket', 'fa-hand', 'Get help'], ['statements', 'fa-book', 'Statement'], [$landlord ? 'revenue' : 'documents', $landlord ? 'fa-sack-dollar' : 'fa-scroll', $landlord ? 'Earnings' : 'Papers']] as [$k, $ic, $l]): ?>
      <a href="<?= e(portal_page($k)) ?>" class="r-tile p-card-link"><i class="fa-solid <?= $ic ?>"></i><?= $l ?></a>
    <?php endforeach; ?>
  </div>
  <?php foreach ($notices as $n): $em = $n['kind'] === 'emergency'; ?><div class="ny-panel overflow-hidden flex"><span class="w-2 shrink-0 <?= $em ? 'ny-brandpanel' : 'bg-[#111]' ?>"></span><div class="p-4 flex gap-3"><i class="fa-solid <?= $em ? 'fa-triangle-exclamation text-accent' : 'fa-bullhorn' ?> mt-1"></i><div><p class="text-[10px] font-extrabold uppercase tracking-widest <?= $em ? 'text-accent' : 'text-muted' ?>"><?= $em ? 'Urgent notice' : 'Notice' ?> · <?= e($n['property']) ?></p><b class="block mt-0.5"><?= e($n['title']) ?></b><p class="text-sm text-muted"><?= e(excerpt($n['body'], 170)) ?></p></div></div></div><?php endforeach; ?>
  <section>
    <div class="r-section"><h3>Help requests</h3><a href="<?= e(portal_page('new-ticket')) ?>" class="ml-auto ny-btn-ghost !py-1.5 !px-3 text-xs"><i class="fa-solid fa-plus"></i>New</a></div>
    <div class="ny-panel divide-y divide-line">
    <?php foreach ($tickets as $t): ?><a href="<?= e(portal_page('ticket', ['id' => $t['uuid']])) ?>" class="flex items-center gap-3 p-4"><span class="grid h-9 w-9 shrink-0 place-items-center rounded bg-surface2"><i class="fa-solid <?= e($t['icon'] ?: 'fa-life-ring') ?> text-accent"></i></span><span class="flex-1 min-w-0"><b class="block text-sm truncate"><?= e($t['subject']) ?></b><span class="text-xs text-muted"><?= e($t['ticket_no']) ?> · <?= time_ago($t['updated_at']) ?></span></span><?= pill($t['status'], TICKET_STATUSES[$t['status']]) ?></a><?php endforeach; ?>
    <?php if (!$tickets) echo '<p class="p-5 text-sm text-muted">A leaking tap, a question about a bill? Ask here and follow every reply — no phone calls needed.</p>'; ?>
    </div>
  </section>
</div>
<div class="space-y-5">
  <section>
    <div class="r-section"><h3>Bills to settle</h3><a href="<?= e(portal_page('invoices')) ?>" class="ml-auto text-xs font-extrabold uppercase tracking-wide text-accent">All bills</a></div>
    <div class="ny-panel divide-y divide-line">
    <?php foreach ($open as $i): $late = $i['due_date'] < date('Y-m-d'); ?>
      <a href="<?= e(portal_page('invoice', ['id' => $i['uuid']])) ?>" class="flex items-center gap-3 p-4"><span class="w-1.5 self-stretch rounded-sm <?= $late ? 'bg-[#0D98FF]' : 'bg-[#111] dark:bg-slate-500' ?>"></span>
        <span class="flex-1 min-w-0"><b class="block text-sm"><?= $i['period_month'] ? month_label($i['period_month']) : e($i['invoice_no']) ?><?= $i['unit_no'] ? ' · ' . e($i['unit_no']) : '' ?></b><span class="text-xs <?= $late ? 'text-accent font-bold' : 'text-muted' ?>"><?= $late ? 'Late since ' : 'Due ' ?><?= fdate($i['due_date']) ?></span></span><b class="tabular-nums"><?= money($i['balance']) ?></b><i class="fa-solid fa-chevron-right text-xs text-muted"></i></a>
    <?php endforeach; if (!$open) echo '<p class="p-5 text-sm text-muted"><i class="fa-solid fa-circle-check text-emerald-600 mr-1"></i>Nothing waiting to be paid.</p>'; ?>
    </div>
  </section>
  <section>
    <div class="r-section"><h3><?= $landlord && count($units) > 1 ? 'My houses' : 'My house' ?></h3><a href="<?= e(portal_page('units')) ?>" class="ml-auto text-xs font-extrabold uppercase tracking-wide text-accent">Open</a></div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-3">
    <?php foreach (array_slice($units, 0, 4) as $u): ?>
      <a href="<?= e(portal_page('unit', ['id' => $u['uuid']])) ?>" class="ny-panel p-4 flex items-center gap-3 p-card-link">
        <span class="grid h-12 w-12 shrink-0 place-items-center rounded bg-[#111] text-white font-display font-extrabold text-xs shadow-[inset_0_-3px_0_#0D98FF]"><?= e($u['unit_no']) ?></span>
        <span class="flex-1 min-w-0"><b class="block truncate"><?= e($u['property']) ?></b><span class="text-xs text-muted"><?= e(implode(' · ', array_map(fn($r) => ['owner' => 'You own it' . ($u['share'] && $u['share'] < 100 ? ' (' . num($u['share'], 0) . '%)' : ''), 'tenant' => 'You rent it', 'resident' => 'You live here'][$r], $u['rel']))) ?></span></span>
        <?= pill($u['status']) ?></a>
    <?php endforeach; if (!$units) echo '<div class="ny-panel">' . ui_empty('fa-key', 'No house linked yet', 'The office will link your house to this account.') . '</div>'; ?>
    </div>
  </section>
  <section>
    <div class="r-section"><h3>News for you</h3><a href="<?= e(portal_page('inbox')) ?>" class="ml-auto text-xs font-extrabold uppercase tracking-wide text-accent">Messages</a></div>
    <div class="ny-panel divide-y divide-line">
    <?php foreach ($notif as $n): ?><a href="<?= e($n['link_url'] ?: portal_page('inbox')) ?>" class="flex gap-3 p-4 <?= $n['read_at'] ? '' : 'bg-accent/[.04]' ?>"><i class="fa-solid <?= e($n['icon'] ?: 'fa-envelope') ?> <?= $n['read_at'] ? 'text-muted' : 'text-accent' ?> mt-1 w-5 text-center"></i><span class="flex-1 min-w-0"><b class="block text-sm"><?= e($n['title']) ?></b><span class="text-xs text-muted line-clamp-2"><?= e((string)$n['body']) ?></span></span><span class="text-[11px] text-muted whitespace-nowrap"><?= time_ago($n['created_at']) ?></span></a><?php endforeach; ?>
    <?php if (!$notif) echo '<p class="p-5 text-sm text-muted">Nothing new. Tutaonana!</p>'; ?>
    </div>
  </section>
</div>
</div>
