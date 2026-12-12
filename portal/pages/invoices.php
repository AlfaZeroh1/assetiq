<?php
$title = 'Pay & bills';
$tab = $_GET['tab'] ?? 'open';
$b = portal_balance_summary($pid);
?>
<div class="grid grid-cols-3 gap-3 mb-5">
  <div class="ny-panel p-4"><p class="text-xs text-muted">Due now</p><p class="text-xl font-extrabold <?= $b['due'] > 0 ? 'text-rose-600' : '' ?> tabular-nums"><?= money($b['due'], true, true) ?></p></div>
  <div class="ny-panel p-4"><p class="text-xs text-muted">Overdue</p><p class="text-xl font-extrabold tabular-nums"><?= money($b['overdue'], true, true) ?></p></div>
  <div class="ny-panel p-4"><p class="text-xs text-muted">Credit</p><p class="text-xl font-extrabold text-emerald-600 tabular-nums"><?= money($b['credit'], true, true) ?></p></div>
</div>
<div class="flex gap-1 border-b border-line mb-4 overflow-x-auto no-scrollbar">
  <?php foreach (['open' => 'To pay', 'all' => 'All bills', 'payments' => 'Payments'] as $k => $l): ?><a href="<?= e(portal_page('invoices', ['tab' => $k])) ?>" class="ny-tab <?= $tab === $k ? 'is-active' : '' ?>"><?= $l ?></a><?php endforeach; ?>
  <a href="<?= e(portal_page('statements')) ?>" class="ny-tab"><i class="fa-solid fa-file-lines"></i>Statements</a>
</div>
<?php if ($tab === 'payments'):
  $pays = all("SELECT pm.*, u.unit_no FROM fin_payments pm LEFT JOIN prpt_units u ON u.id = pm.unit_id WHERE pm.party_id = ? AND pm.status <> 'reversed' ORDER BY pm.paid_at DESC LIMIT 100", [$pid]); ?>
  <div class="ny-panel divide-y divide-line">
  <?php foreach ($pays as $p): $al = all("SELECT a.amount, i.invoice_no, bt.name FROM fin_allocations a JOIN bln_invoices i ON i.id = a.invoice_id JOIN cfg_bill_types bt ON bt.id = a.bill_type_id WHERE a.payment_id = ? AND a.reversed_at IS NULL", [$p['id']]); ?>
    <details class="group"><summary class="flex items-center gap-3 p-4 cursor-pointer list-none"><span class="grid h-10 w-10 place-items-center rounded-md bg-emerald-500/10 text-emerald-600"><i class="fa-solid <?= $p['method'] === 'mpesa' ? 'fa-mobile-screen' : ($p['method'] === 'card' ? 'fa-credit-card' : 'fa-building-columns') ?>"></i></span>
      <span class="flex-1 min-w-0"><b class="block text-sm"><?= money($p['amount']) ?></b><span class="text-xs text-muted"><?= fdatetime($p['paid_at']) ?> · <?= e(strtoupper(str_replace('_', ' ', $p['method']))) ?> <?= e($p['reference']) ?></span></span><span class="text-xs text-muted"><?= e($p['receipt_no']) ?></span><i class="fa-solid fa-chevron-down text-xs text-muted group-open:rotate-180 transition"></i></summary>
      <div class="px-4 pb-4 text-sm space-y-1"><?php foreach ($al as $a): ?><p class="flex justify-between"><span><?= e($a['name']) ?> · <?= e($a['invoice_no']) ?></span><b class="tabular-nums"><?= money($a['amount']) ?></b></p><?php endforeach; ?>
        <?php if ((float)$p['credit_amount'] > 0): ?><p class="flex justify-between text-violet-600"><span>Kept as credit for your next bill</span><b><?= money($p['credit_amount']) ?></b></p><?php endif; ?>
        <?php if ((float)$p['unallocated_amount'] > 0): ?><p class="flex justify-between text-amber-600"><span>Being processed</span><b><?= money($p['unallocated_amount']) ?></b></p><?php endif; ?></div></details>
  <?php endforeach; if (!$pays) echo ui_empty('fa-money-bill', 'No payments yet'); ?></div>
<?php else:
  $rows = all("SELECT i.*, u.unit_no, pr.name AS property FROM bln_invoices i LEFT JOIN prpt_units u ON u.id = i.unit_id JOIN prpt_properties pr ON pr.id = i.property_id WHERE i.party_id = ? AND i.status <> 'draft'" . ($tab === 'open' ? " AND i.status IN ('issued','partially_paid','overdue') AND i.balance > 0" : '') . " ORDER BY " . ($tab === 'open' ? 'i.due_date' : 'i.issue_date DESC, i.id DESC') . " LIMIT 200", [$pid]); ?>
  <div class="ny-panel divide-y divide-line">
  <?php foreach ($rows as $i): $late = $i['balance'] > 0 && $i['due_date'] < date('Y-m-d'); ?>
    <a href="<?= e(portal_page('invoice', ['id' => $i['uuid']])) ?>" class="flex items-center gap-3 p-4">
      <span class="grid h-10 w-10 place-items-center rounded-md <?= $i['status'] === 'paid' ? 'bg-emerald-500/10 text-emerald-600' : ($late ? 'bg-rose-500/10 text-rose-600' : 'bg-accent/10 text-accent') ?>"><i class="fa-solid <?= $i['status'] === 'paid' ? 'fa-check' : 'fa-file-invoice' ?>"></i></span>
      <span class="flex-1 min-w-0"><b class="block text-sm truncate"><?= $i['period_month'] ? month_label($i['period_month']) : e(ucfirst(str_replace('_', ' ', $i['source']))) ?><?= $i['unit_no'] ? ' · ' . e($i['unit_no']) : '' ?></b><span class="text-xs <?= $late ? 'text-rose-600 font-semibold' : 'text-muted' ?>"><?= e($i['invoice_no']) ?> · <?= $i['status'] === 'paid' ? 'paid' : ($late ? 'overdue since ' . fdate($i['due_date']) : 'due ' . fdate($i['due_date'])) ?></span></span>
      <span class="text-right"><b class="block tabular-nums"><?= money($tab === 'open' ? $i['balance'] : $i['total']) ?></b><?= $tab === 'open' ? '' : pill($i['status']) ?></span></a>
  <?php endforeach; if (!$rows) echo ui_empty($tab === 'open' ? 'fa-face-smile' : 'fa-file-invoice', $tab === 'open' ? 'Nothing to pay — you\'re all set' : 'No bills yet'); ?></div>
<?php endif;
