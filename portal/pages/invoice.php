<?php
$i = my_invoice($pid, (string)($_GET['id'] ?? ''));
if (!$i) { echo ui_empty('fa-file-invoice', 'Bill not found'); return; }
$lines = invoice_lines_with_balance((int)$i['id']);
$credits = all("SELECT * FROM bln_credit_notes WHERE invoice_id = ?", [$i['id']]);
if (!val("SELECT 1 FROM bln_invoice_events WHERE invoice_id = ? AND event = 'viewed' AND created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)", [$i['id']])) invoice_event((int)$i['id'], 'viewed', 'Viewed in the resident app');
if (!empty($_GET['print'])) {
    $layout = 'print'; $title = 'Bill ' . $i['invoice_no']; ?>
  <div class="grid2"><div><h1>INVOICE</h1><p class="muted"><?= e($i['invoice_no']) ?><?= $i['period_month'] ? ' · ' . month_label($i['period_month']) : '' ?></p><p><b><?= e($me['display_name']) ?></b><br><?= e($me['phone']) ?> <?= e($me['email']) ?></p></div>
    <div class="right"><p>Issued <b><?= fdate($i['issue_date']) ?></b><br>Due <b><?= fdate($i['due_date']) ?></b></p><p><?= e(($i['unit_no'] ? 'House ' . $i['unit_no'] . ' · ' : '') . $i['property']) ?></p><?= $i['status'] === 'paid' ? '<span class="stamp">PAID</span>' : '' ?></div></div>
  <table><thead><tr><th>Description</th><th class="num">Qty</th><th class="num">Rate</th><th class="num">Amount</th></tr></thead><tbody>
  <?php foreach ($lines as $l): ?><tr><td><?= e($l['description']) ?></td><td class="num"><?= num($l['quantity'], 2) ?></td><td class="num"><?= money($l['unit_price'], false) ?></td><td class="num"><?= money($l['amount'] + $l['tax_amount'], false) ?></td></tr><?php endforeach; ?>
  <tr class="tot"><td colspan="3">Total</td><td class="num"><?= money($i['total']) ?></td></tr><tr><td colspan="3">Paid</td><td class="num"><?= money($i['amount_paid']) ?></td></tr>
  <?php foreach ($credits as $c): ?><tr><td colspan="3">Credit note — <?= e($c['reason']) ?></td><td class="num">−<?= money($c['amount']) ?></td></tr><?php endforeach; ?>
  <tr class="tot"><td colspan="3">Balance</td><td class="num"><?= money($i['balance']) ?></td></tr></tbody></table>
  <div class="box">M-Pesa Paybill <b><?= e(setting('paybill_number')) ?></b>, account <b><?= e($i['unit_no'] ?: $i['invoice_no']) ?></b>. <?= e(setting('invoice_terms')) ?></div>
<?php return; }
$title = $i['period_month'] ? month_label($i['period_month']) : $i['invoice_no']; $back = portal_page('invoices');
$actions = '<a class="ny-icon-btn" target="_blank" href="' . e(portal_page('invoice', ['id' => $i['uuid'], 'print' => 1])) . '" aria-label="Print"><i class="fa-solid fa-print"></i></a>';
$events = all("SELECT * FROM bln_invoice_events WHERE invoice_id = ? AND event IN ('created','sent','payment','payment_reversed','credit_applied','penalty','voided','edited') ORDER BY created_at DESC", [$i['id']]);
if (!empty($_GET['paid'])) flash('success', 'Thank you — your card payment is being confirmed.');
$late = $i['balance'] > 0 && $i['due_date'] < date('Y-m-d');
?>
<div class="grid grid-cols-1 lg:grid-cols-[1fr_360px] gap-5 items-start">
  <div class="space-y-5">
    <div class="ny-panel p-5">
      <div class="flex items-start gap-3"><div class="flex-1"><p class="text-xs text-muted"><?= e($i['invoice_no']) ?> · <?= e(($i['unit_no'] ? $i['unit_no'] . ' · ' : '') . $i['property']) ?></p><p class="text-3xl font-extrabold tabular-nums mt-1"><?= money($i['balance'] > 0 ? $i['balance'] : $i['total']) ?></p>
        <p class="text-sm <?= $late ? 'text-rose-600 font-semibold' : 'text-muted' ?>"><?= $i['balance'] > 0 ? ($late ? 'Overdue — was due ' : 'Due ') . fdate($i['due_date']) : 'Paid in full' ?></p></div><?= pill($i['status']) ?></div>
      <?php if ($i['total'] > 0): $pct = min(100, round($i['amount_paid'] / $i['total'] * 100)); ?><div class="mt-4 h-2 rounded-full bg-surface2 overflow-hidden"><div class="h-full bg-emerald-500" style="width:<?= $pct ?>%"></div></div><p class="text-xs text-muted mt-1"><?= money($i['amount_paid']) ?> of <?= money($i['total']) ?> paid</p><?php endif; ?>
    </div>
    <div class="ny-panel overflow-hidden"><table class="ny-table"><tbody>
      <?php foreach ($lines as $l): ?><tr><td><b class="text-sm"><?= e($l['bill_type']) ?></b><span class="block text-xs text-muted"><?= e($l['description']) ?></span></td><td class="num"><b class="tabular-nums"><?= money($l['amount'] + $l['tax_amount'], false) ?></b><?= $l['balance'] > 0 && $l['amount_paid'] > 0 ? '<span class="block text-[11px] text-amber-600">' . money($l['balance'], false) . ' left</span>' : ($l['balance'] <= 0 ? '<span class="block text-[11px] text-emerald-600">paid</span>' : '') ?></td></tr><?php endforeach; ?>
      <?php foreach ($credits as $c): ?><tr><td class="text-sm text-violet-600">Credit: <?= e($c['reason']) ?></td><td class="num text-violet-600">−<?= money($c['amount'], false) ?></td></tr><?php endforeach; ?>
    </tbody><tfoot><tr class="font-extrabold"><td>Total</td><td class="num"><?= money($i['total']) ?></td></tr></tfoot></table></div>
    <div class="ny-panel p-5"><h3 class="font-bold mb-4">History</h3><?= ui_timeline(array_map(fn($ev) => [['created' => 'fa-file-circle-plus', 'sent' => 'fa-paper-plane', 'payment' => 'fa-money-bill', 'payment_reversed' => 'fa-rotate-left', 'credit_applied' => 'fa-piggy-bank', 'penalty' => 'fa-gavel', 'voided' => 'fa-ban', 'edited' => 'fa-pen'][$ev['event']] ?? 'fa-circle',
      ['payment' => 'green', 'credit_applied' => 'green', 'penalty' => 'red', 'voided' => 'red', 'payment_reversed' => 'red', 'edited' => 'amber'][$ev['event']] ?? 'blue', e(preg_replace('/^Payment (RCT-[\w-]+)/', 'Payment $1', $ev['description'])), $ev['amount'] !== null ? '<b>' . money(abs((float)$ev['amount'])) . '</b>' . ($ev['balance_after'] !== null ? ' · balance ' . money($ev['balance_after']) : '') : '', fdatetime($ev['created_at'])], $events)) ?></div>
  </div>
  <div class="lg:sticky lg:top-20"><?= pay_methods_html($i, $me) ?: '<div class="ny-panel p-6 text-center"><i class="fa-solid fa-circle-check text-4xl text-emerald-500"></i><p class="font-bold mt-2">Paid — thank you!</p><a class="text-sm text-accent font-semibold" href="' . e(portal_page('invoices', ['tab' => 'payments'])) . '">See receipts</a></div>' ?></div>
</div>
