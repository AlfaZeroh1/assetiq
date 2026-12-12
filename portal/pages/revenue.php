<?php
$title = 'Earnings';
if (!is_landlord($pid)) { echo ui_empty('fa-chart-line', 'Revenue is for estate owners'); return; }
$owned = party_owned_units($pid);
$props = all("SELECT DISTINCT pr.id, pr.name FROM prpt_units u JOIN prpt_properties pr ON pr.id = u.property_id WHERE u.id IN (" . in_ints(array_keys($owned)) . ") ORDER BY pr.name");
$sel = (int)($_GET['property'] ?? 0); if ($sel && !in_array($sel, array_column($props, 'id'))) $sel = 0;
$period = (string)($_GET['period'] ?? 'ytd');
[$from, $to, $plabel] = match ($period) { 'month' => [date('Y-m-01'), date('Y-m-d'), 'This month'], 'last' => [date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('last day of last month')), 'Last month'], '12m' => [date('Y-m-01', strtotime('-11 months')), date('Y-m-d'), 'Last 12 months'], default => [date('Y-01-01'), date('Y-m-d'), 'This year'] };
$list = $sel ? array_values(array_filter($props, fn($p) => (int)$p['id'] === $sel)) : $props;
$G = ['gross' => 0, 'fee' => 0, 'fee_vat' => 0, 'expenses' => 0, 'withholding' => 0, 'net' => 0, 'remitted' => 0, 'unremitted' => 0]; $byBill = []; $pos = [];
foreach ($list as $p) { $x = landlord_position($pid, (int)$p['id'], $from, $to); $pos[$p['id']] = $x; foreach ($G as $k => $_) $G[$k] += $x[$k]; foreach ($x['lines'] as $l) $byBill[$l['bill']] = ($byBill[$l['bill']] ?? 0) + $l['owner_amount']; }
// monthly trend (last 6 months)
$trend = [];
for ($i = 5; $i >= 0; $i--) { $a = date('Y-m-01', strtotime("-$i months")); $b = date('Y-m-t', strtotime($a)); $g = 0; $n = 0; foreach ($list as $p) { $x = landlord_position($pid, (int)$p['id'], $a, min($b, date('Y-m-d'))); $g += $x['gross']; $n += $x['net']; } $trend[] = ['m' => date('M', strtotime($a)), 'g' => round($g), 'n' => round($n)]; }
$rem = all("SELECT r.*, pr.name AS property FROM fin_remittances r JOIN prpt_properties pr ON pr.id = r.property_id WHERE r.party_id = ? AND r.status <> 'cancelled'" . ($sel ? ' AND r.property_id = ' . $sel : '') . " ORDER BY r.period_end DESC LIMIT 24", [$pid]);
?>
<form method="get" class="flex flex-wrap gap-2 mb-5"><input type="hidden" name="p" value="revenue">
  <select name="property" class="ny-select !w-auto !py-2" onchange="this.form.submit()"><?= ui_options($props, 'id', 'name', $sel, 'All estates') ?></select>
  <select name="period" class="ny-select !w-auto !py-2" onchange="this.form.submit()"><?= ui_kv_options(['month' => 'This month', 'last' => 'Last month', 'ytd' => 'This year', '12m' => 'Last 12 months'], $period) ?></select>
  <a class="ny-btn-ghost !py-2 ml-auto text-sm" href="<?= e(portal_page('statements', ['type' => 'landlord', 'from' => $from, 'to' => $to])) ?>"><i class="fa-solid fa-file-lines"></i>Statement</a>
</form>
<section class="p-hero p-6 mb-5"><p class="text-xs uppercase tracking-widest text-slate-400"><?= e($plabel) ?> · your net earnings</p><p class="text-4xl font-extrabold tabular-nums mt-1"><?= money($G['net']) ?></p>
  <div class="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-3 text-sm"><div><p class="text-slate-400 text-xs">Collected (your share)</p><b><?= money($G['gross'], true, true) ?></b></div><div><p class="text-slate-400 text-xs">Fees + VAT</p><b>−<?= money($G['fee'] + $G['fee_vat'], true, true) ?></b></div><div><p class="text-slate-400 text-xs">Costs</p><b>−<?= money($G['expenses'], true, true) ?></b></div><div><p class="text-slate-400 text-xs">Paid out to you</p><b class="text-emerald-300"><?= money($G['remitted'], true, true) ?></b></div></div>
  <div class="mt-4 rounded-md bg-white/10 p-3 flex items-center gap-3"><i class="fa-solid fa-hourglass-half text-amber-300"></i><span class="flex-1 text-sm">Not yet paid out</span><b class="text-lg"><?= money(max(0, $G['unremitted'])) ?></b></div></section>
<div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-5">
  <div class="ny-panel p-5"><div class="r-section"><h3>Last 6 months</h3></div><div class="h-56"><canvas id="c-trend"></canvas></div></div>
  <div class="ny-panel p-5"><div class="r-section"><h3>Where the money went</h3></div><div class="h-56"><canvas id="c-dist"></canvas></div></div>
</div>
<div class="r-section"><h3>Estate status</h3></div>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
<?php foreach ($list as $p): $x = $pos[$p['id']]; $ids = array_keys($x['units']); $st = $ids ? one("SELECT COUNT(*) n, SUM(status IN ('occupied','owner_occupied')) occ, SUM(status = 'vacant') vac FROM prpt_units WHERE id IN (" . in_ints($ids) . ")") : ['n' => 0, 'occ' => 0, 'vac' => 0];
  $arr = $ids ? (float)val("SELECT COALESCE(SUM(i.balance),0) FROM bln_invoices i JOIN bln_invoice_lines l ON l.invoice_id = i.id JOIN cfg_bill_types bt ON bt.id = l.bill_type_id WHERE i.unit_id IN (" . in_ints($ids) . ") AND bt.remit_to = 'owner' AND i.status IN ('issued','partially_paid','overdue') AND i.due_date < CURDATE()") : 0; ?>
  <div class="ny-panel p-5"><div class="flex items-center"><b><?= e($p['name']) ?></b><span class="ml-auto text-xs text-muted"><?= (int)$st['n'] ?> house(s)</span></div>
    <div class="mt-3 grid grid-cols-3 gap-2 text-center text-xs"><div class="rounded-md bg-surface2/60 p-2"><b class="block text-lg"><?= $st['n'] ? round($st['occ'] / $st['n'] * 100) : 0 ?>%</b>occupied</div><div class="rounded-md bg-surface2/60 p-2"><b class="block text-lg"><?= (int)$st['vac'] ?></b>vacant</div><div class="rounded-md bg-surface2/60 p-2"><b class="block text-lg <?= $arr > 0 ? 'text-rose-600' : '' ?>"><?= money($arr, false, true) ?></b>tenant arrears</div></div>
    <dl class="mt-3 text-sm space-y-1"><div class="flex justify-between"><dt class="text-muted">Collected</dt><dd class="font-semibold"><?= money($x['gross']) ?></dd></div><div class="flex justify-between"><dt class="text-muted">Management fee <span class="text-[11px]">(<?= e($x['fee_label']) ?>)</span></dt><dd>−<?= money($x['fee'] + $x['fee_vat']) ?></dd></div><div class="flex justify-between"><dt class="text-muted">Costs</dt><dd>−<?= money($x['expenses']) ?></dd></div><div class="flex justify-between font-bold border-t border-line pt-1"><dt>Net</dt><dd><?= money($x['net']) ?></dd></div></dl></div>
<?php endforeach; ?>
</div>
<div class="r-section"><h3>Payouts</h3></div>
<div class="ny-panel divide-y divide-line">
<?php foreach ($rem as $r): ?><a href="<?= e(portal_page('remittance', ['id' => $r['id']])) ?>" class="flex items-center gap-3 p-4"><span class="grid h-10 w-10 place-items-center rounded-md <?= $r['status'] === 'paid' ? 'bg-emerald-500/10 text-emerald-600' : 'bg-amber-500/10 text-amber-600' ?>"><i class="fa-solid fa-hand-holding-dollar"></i></span>
  <span class="flex-1 min-w-0"><b class="block text-sm"><?= fdate($r['period_start'], 'M Y') ?> · <?= e($r['property']) ?></b><span class="text-xs text-muted"><?= e($r['remittance_no']) ?> · <?= $r['status'] === 'paid' ? 'paid ' . fdate($r['paid_at']) . ($r['payment_ref'] ? ' · ' . e($r['payment_ref']) : '') : 'being prepared' ?></span></span><b class="tabular-nums"><?= money($r['net_payable']) ?></b></a><?php endforeach; ?>
<?php if (!$rem) echo '<p class="p-5 text-sm text-muted">No payouts yet.</p>'; ?></div>
<?php arsort($byBill); $dist = $byBill; if ($G['fee'] + $G['fee_vat'] > 0) $dist['Management fee'] = $G['fee'] + $G['fee_vat']; if ($G['expenses'] > 0) $dist['Costs'] = $G['expenses'];
page_script('<script>NY.chart("c-trend",{type:"bar",data:{labels:' . json_encode(array_column($trend, 'm')) . ',datasets:[{label:"Collected",data:' . json_encode(array_column($trend, 'g')) . ',backgroundColor:"#D6CFC5",borderRadius:6},{label:"Net to you",data:' . json_encode(array_column($trend, 'n')) . ',backgroundColor:"#0D98FF",borderRadius:6}]},options:{maintainAspectRatio:false,plugins:{legend:{position:"bottom"}}}});NY.chart("c-dist",{type:"doughnut",data:{labels:' . json_encode(array_keys($dist)) . ',datasets:[{data:' . json_encode(array_map(fn($v) => round($v), array_values($dist))) . ',backgroundColor:["#0D98FF","#111111","#94A3B8","#E8A0AA","#5B5550","#D6CFC5"]}]},options:{maintainAspectRatio:false,cutout:"62%",plugins:{legend:{position:"bottom"}}}})</script>');
