<?php
$r = one("SELECT r.*, pr.name AS property FROM fin_remittances r JOIN prpt_properties pr ON pr.id = r.property_id WHERE r.id = ? AND r.party_id = ? AND r.status <> 'cancelled'", [(int)($_GET['id'] ?? 0), $pid]);
if (!$r) { echo ui_empty('fa-hand-holding-dollar', 'Payout not found'); return; }
$b = json_decode((string)$r['breakdown'], true) ?: ['lines' => [], 'expenses' => [], 'fee_label' => ''];
$html = '<div class="grid2"><div><h1>OWNER REMITTANCE</h1><p class="muted">' . e($r['remittance_no']) . ' · ' . fdate($r['period_start']) . ' – ' . fdate($r['period_end']) . '</p><p><b>' . e($me['display_name']) . '</b></p></div><div class="right"><p><b>' . e($r['property']) . '</b></p><p><span class="badge">' . e(strtoupper($r['status'])) . '</span>' . ($r['paid_at'] ? '<br>Paid ' . fdate($r['paid_at']) . ' ' . e((string)$r['payment_ref']) : '') . '</p></div></div>'
  . '<table><thead><tr><th>House</th><th>Bill</th><th class="num">Collected</th><th class="num">Share</th><th class="num">Yours</th></tr></thead><tbody>';
foreach ($b['lines'] as $l) $html .= '<tr><td>' . e($l['unit']) . '</td><td>' . e($l['bill']) . '</td><td class="num">' . money($l['collected'], false) . '</td><td class="num">' . num($l['share_pct'], 1) . '%</td><td class="num">' . money($l['owner_amount'], false) . '</td></tr>';
$html .= '<tr class="tot"><td colspan="4">Gross</td><td class="num">' . money($r['gross_collected']) . '</td></tr><tr><td colspan="4">Management fee (' . e($b['fee_label']) . ')</td><td class="num">−' . money($r['mgmt_fee']) . '</td></tr><tr><td colspan="4">VAT on fee</td><td class="num">−' . money($r['mgmt_fee_vat']) . '</td></tr>';
foreach ($b['expenses'] as $x) $html .= '<tr><td colspan="4">Cost · ' . fdate($x['date']) . ' · ' . e($x['description']) . '</td><td class="num">−' . money($x['amount']) . '</td></tr>';
if ((float)$r['withholding_tax'] > 0) $html .= '<tr><td colspan="4">Withholding tax</td><td class="num">−' . money($r['withholding_tax']) . '</td></tr>';
if ((float)$r['adjustments'] != 0.0) $html .= '<tr><td colspan="4">Adjustments</td><td class="num">' . money($r['adjustments']) . '</td></tr>';
$html .= '<tr class="tot"><td colspan="4">Net paid to you</td><td class="num big">' . money($r['net_payable']) . '</td></tr></tbody></table>';
if (!empty($_GET['print'])) { $layout = 'print'; $title = 'Payout ' . $r['remittance_no']; echo $html; return; }
$title = $r['remittance_no']; $back = portal_page('revenue');
$actions = '<a class="ny-icon-btn" target="_blank" href="' . e(portal_page('remittance', ['id' => $r['id'], 'print' => 1])) . '"><i class="fa-solid fa-print"></i></a>';
echo '<div class="ny-doc border border-line overflow-x-auto max-w-3xl">' . $html . '</div>';
