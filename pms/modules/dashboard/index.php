<?php
$title = 'Hello, ' . $me['first_name'];
$subtitle = 'Here is how your portfolio stands today — ' . date('l j F');
$sc = scope_sql('property_id');

/* ---- meter readers get a focused dashboard ---- */
if (!can('billing.invoices.view') && can('property.readings.capture')) {
    $tasks = all("SELECT a.*, p.name AS property, (SELECT COUNT(*) FROM prpt_reading_assignment_items i WHERE i.assignment_id = a.id) total,
                  (SELECT COUNT(*) FROM prpt_reading_assignment_items i WHERE i.assignment_id = a.id AND i.status <> 'pending') done
                  FROM prpt_reading_assignments a JOIN prpt_properties p ON p.id = a.property_id WHERE a.assigned_to = ? AND a.status IN ('assigned','in_progress') ORDER BY a.due_date", [$me['id']]); ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
      <?php foreach ($tasks as $t): $pct = $t['total'] ? round($t['done'] / $t['total'] * 100) : 0; ?>
        <a href="<?= e(page('property/field-reading', ['assignment' => $t['id']])) ?>" class="ny-panel p-5 hover:border-accent transition">
          <div class="flex items-center gap-2"><?= pill($t['status']) ?><span class="ml-auto text-xs text-muted">Due <?= fdate($t['due_date']) ?></span></div>
          <p class="mt-3 font-bold text-lg"><?= e($t['title']) ?></p><p class="text-sm text-muted"><?= e($t['property']) ?> · <?= $t['done'] ?>/<?= $t['total'] ?> meters</p>
          <div class="ny-kpi-bar mt-3"><span style="width:<?= $pct ?>%"></span></div>
          <span class="ny-btn-accent w-full mt-4"><i class="fa-solid fa-camera"></i>Start the round</span>
        </a>
      <?php endforeach; if (!$tasks) echo '<div class="ny-panel sm:col-span-3">' . ui_empty('fa-mug-hot', 'No rounds for you right now', 'When a reading round is handed to you it shows up here.') . '</div>'; ?>
    </div>
    <?php return;
}

$k = portfolio_kpis();
$months = []; for ($i = 11; $i >= 0; $i--) $months[] = date('Y-m', strtotime(date('Y-m-01') . " -$i months"));
$inv = []; foreach (all("SELECT DATE_FORMAT(issue_date, '%Y-%m') m, SUM(total) t FROM bln_invoices WHERE status NOT IN ('void','draft') AND issue_date >= ? AND $sc GROUP BY m", [$months[0] . '-01']) as $r) $inv[$r['m']] = (float)$r['t'];
$col = []; foreach (all("SELECT DATE_FORMAT(paid_at, '%Y-%m') m, SUM(amount) t FROM fin_payments WHERE status <> 'reversed' AND paid_at >= ? AND " . scope_sql('COALESCE(property_id, 0)') . " GROUP BY m", [$months[0] . '-01']) as $r) $col[$r['m']] = (float)$r['t'];
$recentPay = all("SELECT p.*, pt.display_name, a.name AS account FROM fin_payments p LEFT JOIN prpt_parties pt ON pt.id = p.party_id JOIN fin_accounts a ON a.id = p.account_id ORDER BY p.paid_at DESC LIMIT 7");
$debtors = arrears_query([], true);
$myTickets = all("SELECT t.*, c.name AS cat, c.icon FROM crm_tickets t JOIN crm_categories c ON c.id = t.category_id WHERE t.status NOT IN ('resolved','closed','cancelled') AND " . scope_sql('t.property_id') . " ORDER BY (t.assigned_to = ?) DESC, t.sla_due_at < NOW() DESC, FIELD(t.priority,'urgent','high','medium','low'), t.created_at LIMIT 6", [$me['id']]);
$props = all("SELECT p.*, (SELECT COUNT(*) FROM prpt_units u WHERE u.property_id = p.id AND u.deleted_at IS NULL) units,
    (SELECT COUNT(*) FROM prpt_units u WHERE u.property_id = p.id AND u.deleted_at IS NULL AND u.status IN ('occupied','owner_occupied')) occ,
    (SELECT COALESCE(SUM(balance),0) FROM bln_invoices i WHERE i.property_id = p.id AND i.status IN ('issued','partially_paid','overdue') AND i.due_date < CURDATE()) arrears
    FROM prpt_properties p WHERE p.deleted_at IS NULL AND " . scope_sql('p.id') . " ORDER BY p.name LIMIT 8");
$insights = array_slice(insights_rules($k), 0, 5);
$collPct = $k['invoiced_this_month'] > 0 ? min(100, round($k['collected_this_month'] / $k['invoiced_this_month'] * 100)) : 0;
$actions = '';
?>
<!-- money strip -->
<section class="ny-hero rounded-lg overflow-hidden mb-6">
  <div class="relative grid grid-cols-1 lg:grid-cols-[1.3fr_1fr_auto] gap-6 p-6 pb-8">
    <div>
      <p class="text-[11px] font-extrabold uppercase tracking-[.2em] text-[#FF7606]"><?= date('F') ?> so far</p>
      <p class="font-display text-[2.6rem] leading-none font-extrabold mt-2 tabular-nums"><?= money($k['collected_this_month'], true, true) ?></p>
      <p class="text-sm text-white/70 mt-1">collected of <b class="text-white"><?= money($k['invoiced_this_month'], true, true) ?></b> billed</p>
      <div class="mt-4 h-2.5 bg-white/15 rounded-sm overflow-hidden"><div class="h-full bg-[#0D98FF]" style="width:<?= $collPct ?>%"></div></div>
      <p class="text-xs text-white/60 mt-1.5"><?= $collPct ?>% in · last month closed at <?= $k['collection_rate_last_month'] ?? '—' ?>%</p>
    </div>
    <div class="grid grid-cols-3 lg:grid-cols-1 gap-3 text-sm">
      <a href="<?= e(page('billing/arrears')) ?>" class="flex items-center gap-3 rounded-md bg-white/[.06] hover:bg-white/10 px-3 py-2"><i class="fa-solid fa-scale-unbalanced text-[#FF9A45] w-4"></i><span class="hidden sm:inline flex-1 text-white/70">Overdue</span><b class="tabular-nums"><?= money($k['arrears_total'], true, true) ?></b></a>
      <a href="<?= e(page('finance/payments', ['status' => 'unallocated'])) ?>" class="flex items-center gap-3 rounded-md bg-white/[.06] hover:bg-white/10 px-3 py-2"><i class="fa-solid fa-shuffle text-red-300 w-4"></i><span class="hidden sm:inline flex-1 text-white/70">To apply (<?= (int)$k['unallocated_count'] ?>)</span><b class="tabular-nums"><?= money($k['unallocated_payments'], true, true) ?></b></a>
      <a href="<?= e(page('crm/tickets')) ?>" class="flex items-center gap-3 rounded-md bg-white/[.06] hover:bg-white/10 px-3 py-2"><i class="fa-solid fa-life-ring text-red-300 w-4"></i><span class="hidden sm:inline flex-1 text-white/70">Open requests</span><b><?= num($k['open_tickets']) ?><?= $k['sla_breached'] ? ' <span class="text-red-300 text-xs">(' . (int)$k['sla_breached'] . ' late)</span>' : '' ?></b></a>
    </div>
    <div class="flex lg:flex-col gap-2 flex-wrap">
      <a href="<?= e(page('finance/consume')) ?>" class="ny-btn-accent"><i class="fa-solid fa-shuffle"></i>Apply receipts</a>
      <a href="<?= e(page('billing/runs')) ?>" class="ny-btn bg-white text-[#111]"><i class="fa-solid fa-arrows-rotate"></i>This month's bills</a>
      <a href="<?= e(page('comms/compose')) ?>" class="ny-btn border border-white/25 text-white"><i class="fa-solid fa-feather"></i>Write a message</a>
    </div>
  </div>
</section>

<div class="grid grid-cols-1 xl:grid-cols-[1fr_1.6fr_1fr] gap-6">
  <!-- to-do -->
  <div class="ny-panel">
    <div class="flex items-center px-5 pt-5 pb-3"><h2 class="ny-section-title"><i class="fa-solid fa-list-check"></i>On your plate</h2><a href="<?= e(page('reports/insights')) ?>" class="ml-auto text-xs font-bold text-accent">Briefing →</a></div>
    <ol class="px-5 pb-5 space-y-3">
      <?php foreach ($insights as $n => $in): $c = ['critical' => 'bg-[#0D98FF] text-white', 'warning' => 'bg-[#111] text-white', 'info' => 'bg-surface2 text-ink', 'good' => 'bg-emerald-600 text-white'][$in['sev']]; ?>
        <li class="flex gap-3"><span class="grid h-6 w-6 shrink-0 place-items-center rounded text-[11px] font-extrabold <?= $c ?>"><?= $n + 1 ?></span>
          <div class="min-w-0"><p class="text-sm font-bold leading-snug"><?php if ($in['link']): ?><a href="<?= e($in['link']) ?>" class="hover:text-accent"><?= e($in['title']) ?></a><?php else: ?><?= e($in['title']) ?><?php endif; ?></p><p class="text-xs text-muted"><?= e($in['action']) ?></p></div></li>
      <?php endforeach; if (!$insights) echo '<li class="text-sm text-muted">Nothing pressing. Enjoy your chai.</li>'; ?>
    </ol>
    <div class="ny-dots ny-dots-thin"></div>
    <div class="grid grid-cols-4 text-center divide-x divide-line">
      <?php foreach ([['1–30', $k['aging_1_30']], ['31–60', $k['aging_31_60']], ['61–90', $k['aging_61_90']], ['90+', $k['aging_91_99999']]] as [$l, $v]): ?>
        <div class="py-3"><p class="text-[10px] font-extrabold uppercase tracking-wide text-muted"><?= $l ?>d</p><p class="text-sm font-extrabold tabular-nums"><?= money($v, false, true) ?></p></div>
      <?php endforeach; ?>
    </div>
  </div>
  <!-- trend -->
  <div class="ny-panel p-5">
    <div class="flex flex-wrap items-center gap-2 mb-4"><h2 class="ny-section-title"><i class="fa-solid fa-chart-line"></i>Billed and collected, 12 months</h2></div>
    <div class="h-72"><canvas id="ch-coll"></canvas></div>
  </div>
  <!-- houses -->
  <div class="ny-panel p-5">
    <h2 class="ny-section-title mb-2"><i class="fa-solid fa-house-chimney"></i>Houses</h2>
    <div class="relative h-44"><canvas id="ch-occ"></canvas><div class="absolute inset-0 grid place-items-center pointer-events-none"><div class="text-center"><p class="font-display text-3xl font-extrabold"><?= $k['occupancy_pct'] ?>%</p><p class="text-[10px] font-bold uppercase tracking-widest text-muted">lived in</p></div></div></div>
    <dl class="mt-4 grid grid-cols-3 text-center text-sm">
      <div><dt class="text-[10px] uppercase font-bold tracking-wide text-muted">All</dt><dd class="font-extrabold"><?= num($k['units']) ?></dd></div>
      <div><dt class="text-[10px] uppercase font-bold tracking-wide text-muted">Let</dt><dd class="font-extrabold"><?= num($k['occupied']) ?></dd></div>
      <div><dt class="text-[10px] uppercase font-bold tracking-wide text-muted">Empty</dt><dd class="font-extrabold text-accent"><?= num($k['vacant']) ?></dd></div>
    </dl>
    <a href="<?= e(page('property/units', ['status' => 'vacant'])) ?>" class="ny-btn-ghost w-full mt-4 !py-2 text-sm">See empty houses</a>
  </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-[1.4fr_1fr] gap-6 mt-6">
  <div class="ny-panel overflow-hidden">
    <div class="flex items-center px-5 py-4"><h2 class="ny-section-title"><i class="fa-solid fa-scale-unbalanced"></i>Who owes the most</h2><a href="<?= e(page('billing/arrears')) ?>" class="ml-auto text-xs font-bold text-accent">Balances owed →</a></div>
    <table class="ny-table"><thead><tr><th>Person</th><th>House</th><th>Owing since</th><th class="num">Overdue</th></tr></thead><tbody>
      <?php foreach (array_slice($debtors, 0, 6) as $d): ?>
        <tr data-href="<?= e(page('property/party', ['id' => $d['party_id']])) ?>"><td><div class="flex items-center gap-2.5"><?= ui_avatar($d['display_name'], 'h-8 w-8') ?><b class="text-sm"><?= e($d['display_name']) ?></b></div></td><td class="text-xs"><?= e(($d['unit_no'] ?? '—') . ' · ' . $d['property_name']) ?></td><td class="text-xs"><?= fdate($d['oldest_due'], 'j M Y') ?></td><td class="num font-extrabold text-accent"><?= money($d['arrears'], false) ?></td></tr>
      <?php endforeach; if (!$debtors) echo '<tr><td colspan="4">' . ui_empty('fa-face-smile', 'Nobody is behind') . '</td></tr>'; ?>
    </tbody></table>
  </div>
  <div class="ny-panel overflow-hidden">
    <div class="flex items-center px-5 py-4"><h2 class="ny-section-title"><i class="fa-solid fa-hand-holding-dollar"></i>Latest receipts</h2><a href="<?= e(page('finance/payments')) ?>" class="ml-auto text-xs font-bold text-accent">Money received →</a></div>
    <ul class="divide-y divide-line">
      <?php foreach ($recentPay as $p): ?>
        <li><a href="<?= e(page('finance/consume', ['payment' => $p['uuid']])) ?>" class="flex items-center gap-3 px-5 py-2.5 hover:bg-surface2/50"><span class="grid h-8 w-8 shrink-0 place-items-center rounded bg-surface2 text-xs"><i class="fa-solid <?= in_array($p['method'], ['mpesa', 'mpesa_stk'], true) ? 'fa-mobile-screen-button' : ($p['method'] === 'card' ? 'fa-credit-card' : 'fa-building-columns') ?>"></i></span>
          <span class="min-w-0 flex-1"><b class="block text-sm truncate"><?= e($p['display_name'] ?: ($p['payer_name'] ?: 'Not matched yet')) ?></b><span class="text-[11px] text-muted"><?= e($p['receipt_no']) ?> · <?= time_ago($p['paid_at']) ?></span></span>
          <span class="text-right"><b class="block text-sm tabular-nums"><?= money($p['amount'], false) ?></b><?= $p['status'] !== 'allocated' ? pill($p['status']) : '' ?></span></a></li>
      <?php endforeach; if (!$recentPay) echo '<li>' . ui_empty('fa-hand-holding-dollar', 'Nothing received yet') . '</li>'; ?>
    </ul>
  </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-6">
  <div class="ny-panel overflow-hidden">
    <div class="flex items-center px-5 py-4"><h2 class="ny-section-title"><i class="fa-solid fa-life-ring"></i>Requests waiting</h2><a href="<?= e(page('crm/tickets')) ?>" class="ml-auto text-xs font-bold text-accent">Care desk →</a></div>
    <ul class="divide-y divide-line">
      <?php foreach ($myTickets as $t): ?>
        <li><a href="<?= e(page('crm/ticket', ['id' => $t['id']])) ?>" class="flex items-center gap-3 px-5 py-3 hover:bg-surface2/50"><i class="fa-solid <?= e($t['icon']) ?> text-accent w-5 text-center"></i>
          <span class="min-w-0 flex-1"><span class="block font-bold text-sm truncate"><?= e($t['subject']) ?></span><span class="text-xs text-muted"><?= e($t['ticket_no']) ?> · opened <?= time_ago($t['created_at']) ?></span></span><?= pill($t['priority']) ?></a></li>
      <?php endforeach; if (!$myTickets) echo ui_empty('fa-mug-hot', 'All quiet on the care desk'); ?>
    </ul>
  </div>
  <div class="ny-panel overflow-hidden">
    <div class="flex items-center px-5 py-4"><h2 class="ny-section-title"><i class="fa-solid fa-tree-city"></i>Estates</h2><a href="<?= e(page('property/properties')) ?>" class="ml-auto text-xs font-bold text-accent">All estates →</a></div>
    <div class="grid grid-cols-1 sm:grid-cols-2 border-t border-line">
      <?php foreach ($props as $p): $occ = $p['units'] ? round($p['occ'] / $p['units'] * 100) : 0; ?>
        <a href="<?= e(page('property/property', ['id' => $p['id']])) ?>" class="p-4 flex items-center gap-3 border-b border-line sm:odd:border-r hover:bg-surface2/50">
          <span class="relative grid h-12 w-12 shrink-0 place-items-center rounded-full text-[11px] font-extrabold" style="background:conic-gradient(#0D98FF <?= $occ * 3.6 ?>deg, rgb(var(--ny-surface2)) 0)"><span class="absolute inset-[5px] rounded-full bg-surface grid place-items-center"><?= $occ ?>%</span></span>
          <span class="min-w-0"><b class="block text-sm truncate"><?= e($p['name']) ?></b><span class="text-xs text-muted"><?= $p['occ'] ?> of <?= $p['units'] ?> lived in</span><?php if ($p['arrears'] > 0): ?><span class="block text-[11px] font-bold text-accent"><?= money($p['arrears'], true, true) ?> overdue</span><?php endif; ?></span></a>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php ob_start(); ?>
<script>
NY.chart('ch-coll', { type: 'line', data: { labels: <?= json_encode(array_map(fn($m) => date('M', strtotime($m . '-01')), $months)) ?>, datasets: [
  { label: 'Billed', data: <?= json_encode(array_map(fn($m) => $inv[$m] ?? 0, $months)) ?>, borderColor: '#FF7606', backgroundColor: 'rgba(255,118,6,.06)', fill: true, tension: .35, pointRadius: 3, borderWidth: 2.5 },
  { label: 'Collected', data: <?= json_encode(array_map(fn($m) => $col[$m] ?? 0, $months)) ?>, borderColor: '#0D98FF', backgroundColor: 'rgba(13,152,255,.12)', fill: true, tension: .35, pointRadius: 3, borderWidth: 2.5 }] },
  options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, plugins: { legend: { position: 'top', align: 'end' } }, scales: { x: { grid: { display: false } }, y: { ticks: { callback: v => (v >= 1e6 ? (v / 1e6) + 'M' : v >= 1e3 ? (v / 1e3) + 'K' : v) } } } } });
NY.chart('ch-occ', { type: 'doughnut', data: { labels: ['Let', 'Empty', 'Other'], datasets: [{ data: [<?= $k['occupied'] ?>, <?= $k['vacant'] ?>, <?= max(0, $k['units'] - $k['occupied'] - $k['vacant']) ?>], backgroundColor: ['#0D98FF', '#FF7606', '#CBD5E1'], borderWidth: 0 }] }, options: { maintainAspectRatio: false, cutout: '76%', plugins: { legend: { display: false } } } });
</script>
<?php page_script(ob_get_clean()); ?>
