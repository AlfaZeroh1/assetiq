<?php
$u = my_unit($pid, (string)($_GET['id'] ?? ''));
if (!$u) { echo ui_empty('fa-house', 'House not found'); return; }
$uid = (int)$u['id']; $isOwner = in_array('owner', $u['rel'], true); $lives = (bool)array_intersect($u['rel'], ['tenant', 'resident']);
$title = $u['unit_no'] . ' · ' . $u['property']; $back = portal_page('units');
$tab = $_GET['tab'] ?? 'overview';
$leases = all("SELECT l.*, lp.role FROM bln_leases l JOIN bln_lease_parties lp ON lp.lease_id = l.id WHERE l.unit_id = ? AND lp.party_id = ? ORDER BY l.start_date DESC", [$uid, $pid]);
$lease = $leases[0] ?? null;
$tabs = ['overview' => ['Overview', 'fa-house'], 'bills' => ['Bills', 'fa-file-invoice'], 'meters' => ['Meters', 'fa-gauge'], 'lease' => ['Agreement', 'fa-file-signature'], 'facilities' => ['Parking & amenities', 'fa-square-parking'], 'journey' => ['Journey', 'fa-route']];
$q = ['id' => $u['uuid']];
echo '<div class="flex gap-1 overflow-x-auto no-scrollbar border-b border-line mb-5 -mx-4 px-4">';
foreach ($tabs as $k => [$l, $ic]) echo '<a href="' . e(portal_page('unit', $q + ['tab' => $k])) . '" class="ny-tab whitespace-nowrap ' . ($tab === $k ? 'is-active' : '') . '"><i class="fa-solid ' . $ic . '"></i>' . e($l) . '</a>';
echo '</div>';

if ($tab === 'overview'):
    $bal = $lease ? (float)val("SELECT COALESCE(SUM(balance),0) FROM bln_invoices WHERE lease_id = ? AND party_id = ? AND status IN ('issued','partially_paid','overdue')", [$lease['id'], $pid]) : 0;
    $charges = $lease ? all("SELECT c.*, bt.name, bt.unit_label, p.display_name AS payer FROM bln_lease_charges c JOIN cfg_bill_types bt ON bt.id = c.bill_type_id JOIN prpt_parties p ON p.id = c.bill_to_party_id WHERE c.lease_id = ? AND c.is_active = 1", [$lease['id']]) : [];
    $owners = unit_owners($uid); ?>
  <div class="grid grid-cols-1 lg:grid-cols-[1fr_340px] gap-5">
    <div class="space-y-5">
      <div class="ny-panel p-5 grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm">
        <?php foreach ([['Type', ucwords(str_replace('_', ' ', $u['unit_type']))], ['Bedrooms', $u['bedrooms'] ?: '—'], ['Size', $u['size_sqm'] ? num($u['size_sqm']) . ' m²' : '—'], ['Floor', ($u['block_code'] ? 'Block ' . $u['block_code'] . ' · ' : '') . ($u['floor_name'] ?: '—')], ['Use', ucfirst($u['usage_class'])], ['Status', ucwords(str_replace('_', ' ', $u['status']))], ['Furnishing', ucwords(str_replace('_', ' ', (string)$u['furnishing'])) ?: '—'], ['Service charge', $u['service_charge'] ? money($u['service_charge']) . '/mo' : '—']] as [$k, $v]): ?>
          <div><p class="text-xs text-muted"><?= $k ?></p><p class="font-bold"><?= e((string)$v) ?></p></div><?php endforeach; ?>
      </div>
      <?php if ($charges): ?><div class="ny-panel overflow-hidden"><div class="px-5 py-3.5 border-b border-line font-bold">Bills on this home</div>
        <table class="ny-table"><tbody><?php foreach ($charges as $c): ?><tr><td><b><?= e($c['name']) ?></b><span class="block text-xs text-muted"><?= e(str_replace('_', ' ', $c['frequency'])) ?> · billed to <?= (int)$c['bill_to_party_id'] === $pid ? 'you' : e($c['payer']) ?></span></td><td class="num font-semibold"><?= $c['billing_method'] === 'metered' ? 'by meter · ' . money($c['unit_rate']) . '/' . e($c['unit_label'] ?: 'unit') : money($c['amount']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
    </div>
    <aside class="space-y-4">
      <?php if ($lease): ?><div class="ny-panel p-5"><p class="text-xs text-muted">Account <?= e($lease['lease_no']) ?></p><p class="text-2xl font-extrabold <?= $bal > 0 ? 'text-rose-600' : 'text-emerald-600' ?>"><?= $bal > 0 ? money($bal) . ' due' : 'Paid up' ?></p>
        <p class="text-xs text-muted mt-1"><?= fdate($lease['start_date']) ?> → <?= $lease['end_date'] ? fdate($lease['end_date']) : 'ongoing' ?> · <?= pill($lease['status']) ?></p>
        <div class="mt-4 flex gap-2"><a class="ny-btn-accent !py-2 flex-1 justify-center text-sm" href="<?= e(portal_page('invoices')) ?>">Bills</a><a class="ny-btn-ghost !py-2 flex-1 justify-center text-sm" href="<?= e(portal_page('statements', ['unit' => $u['uuid']])) ?>">Statement</a></div></div><?php endif; ?>
      <?php if ($owners && $isOwner): ?><div class="ny-panel p-5"><h3 class="font-bold text-sm mb-2">Ownership</h3><?php foreach ($owners as $o): ?><p class="flex justify-between text-sm"><span><?= (int)$o['party_id'] === $pid ? '<b>You</b>' : e($o['display_name']) ?></span><span><?= num($o['share_pct'], 1) ?>% · <?= e($o['scope']) ?></span></p><?php endforeach; ?>
        <a class="mt-3 block text-sm font-semibold text-accent" href="<?= e(portal_page('revenue')) ?>">See revenue & payouts →</a></div><?php endif; ?>
      <a href="<?= e(portal_page('new-ticket', ['unit' => $u['uuid']])) ?>" class="ny-panel p-4 flex items-center gap-3 p-card-link"><span class="grid h-10 w-10 place-items-center rounded-md bg-accent/10 text-accent"><i class="fa-solid fa-screwdriver-wrench"></i></span><span class="flex-1"><b class="block text-sm">Report an issue</b><span class="text-xs text-muted">Repairs, complaints, questions</span></span><i class="fa-solid fa-chevron-right text-muted"></i></a>
    </aside>
  </div>
<?php elseif ($tab === 'bills'):
    $inv = all("SELECT * FROM bln_invoices WHERE unit_id = ? AND party_id = ? AND status <> 'draft' ORDER BY issue_date DESC, id DESC LIMIT 60", [$uid, $pid]);
    $pays = all("SELECT * FROM fin_payments WHERE party_id = ? AND (unit_id = ? OR unit_id IS NULL) AND status <> 'reversed' ORDER BY paid_at DESC LIMIT 30", [$pid, $uid]); ?>
  <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    <div><div class="r-section"><h3>Bills</h3></div><div class="ny-panel divide-y divide-line"><?php foreach ($inv as $i): ?><a href="<?= e(portal_page('invoice', ['id' => $i['uuid']])) ?>" class="flex items-center gap-3 p-4"><span class="flex-1"><b class="text-sm block"><?= $i['period_month'] ? month_label($i['period_month']) : e($i['invoice_no']) ?></b><span class="text-xs text-muted"><?= e($i['invoice_no']) ?> · due <?= fdate($i['due_date']) ?></span></span><span class="text-right"><b class="block tabular-nums"><?= money($i['total']) ?></b><?= pill($i['status']) ?></span></a><?php endforeach; ?>
      <?php if (!$inv) echo '<p class="p-5 text-sm text-muted">No bills billed to you for this home.</p>'; ?></div></div>
    <div><div class="r-section"><h3>Payments</h3></div><div class="ny-panel divide-y divide-line"><?php foreach ($pays as $p): ?><div class="flex items-center gap-3 p-4"><i class="fa-solid fa-circle-check text-emerald-500"></i><span class="flex-1"><b class="text-sm block"><?= e($p['receipt_no']) ?></b><span class="text-xs text-muted"><?= fdatetime($p['paid_at']) ?> · <?= e(strtoupper(str_replace('_', ' ', $p['method']))) ?> <?= e($p['reference']) ?></span></span><b class="tabular-nums"><?= money($p['amount']) ?></b></div><?php endforeach; ?>
      <?php if (!$pays) echo '<p class="p-5 text-sm text-muted">No payments yet.</p>'; ?></div></div>
  </div>
<?php elseif ($tab === 'meters'):
    $meters = all("SELECT m.*, bt.name AS bt, bt.unit_label FROM prpt_meters m JOIN cfg_bill_types bt ON bt.id = m.bill_type_id WHERE m.unit_id = ? AND m.status = 'active'", [$uid]);
    foreach ($meters as $m):
      $rd = all("SELECT * FROM prpt_meter_readings WHERE meter_id = ? AND status <> 'rejected' ORDER BY reading_date DESC LIMIT 12", [$m['id']]); $last = $rd[0] ?? null; $avg = $rd ? array_sum(array_column($rd, 'consumption')) / count($rd) : 0; ?>
    <div class="ny-panel p-5 mb-5">
      <div class="flex flex-wrap items-center gap-3"><span class="grid h-11 w-11 place-items-center rounded-md bg-sky-500/10 text-sky-600"><i class="fa-solid <?= str_contains(strtolower($m['bt']), 'elec') ? 'fa-bolt' : 'fa-droplet' ?>"></i></span><div><b><?= e($m['bt']) ?> meter</b><p class="text-xs text-muted"><?= e($m['serial_no']) ?></p></div>
        <div class="ml-auto text-right"><p class="text-xs text-muted">Last reading</p><b><?= $last ? num($last['current_reading'], 2) : num($m['initial_reading'], 2) ?></b> <span class="text-xs text-muted"><?= $last ? fdate($last['reading_date']) : '' ?></span></div></div>
      <div class="grid grid-cols-3 gap-3 mt-4 text-center"><div class="rounded-md bg-surface2/60 p-3"><p class="text-xs text-muted">Last month</p><b><?= $last ? num($last['consumption'], 1) : '—' ?> <?= e($m['unit_label']) ?></b></div><div class="rounded-md bg-surface2/60 p-3"><p class="text-xs text-muted">Average</p><b><?= num($avg, 1) ?> <?= e($m['unit_label']) ?></b></div><div class="rounded-md bg-surface2/60 p-3"><p class="text-xs text-muted">Readings</p><b><?= count($rd) ?></b></div></div>
      <?php if ($rd): ?><div class="h-48 mt-4"><canvas id="mc-<?= $m['id'] ?>"></canvas></div>
        <?php page_script('<script>NY.chart("mc-' . $m['id'] . '",{type:"bar",data:{labels:' . json_encode(array_map(fn($r) => fdate($r['reading_date'], 'M y'), array_reverse($rd))) . ',datasets:[{label:' . json_encode($m['unit_label']) . ',data:' . json_encode(array_map(fn($r) => (float)$r['consumption'], array_reverse($rd))) . ',backgroundColor:"#111111",borderRadius:6}]},options:{maintainAspectRatio:false,plugins:{legend:{display:false}}}})</script>'); ?>
        <table class="ny-table mt-4 text-sm"><thead><tr><th>Date</th><th class="num">Reading</th><th class="num">Used</th><th>Status</th></tr></thead><tbody><?php foreach ($rd as $r): ?><tr><td><?= fdate($r['reading_date']) ?></td><td class="num"><?= num($r['current_reading'], 2) ?></td><td class="num font-bold"><?= num($r['consumption'], 2) ?></td><td><?= pill($r['status'] === 'billed' ? 'paid' : $r['status'], ucfirst($r['status'])) ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>
      <?php if ($lives): ?><form class="self-read mt-4 rounded-lg border border-dashed border-line p-4 space-y-3" data-meter="<?= $m['id'] ?>"><p class="font-bold text-sm"><i class="fa-solid fa-camera text-accent mr-1"></i>Submit your own reading</p>
        <div class="grid grid-cols-[1fr_auto] gap-2"><input name="reading" inputmode="decimal" class="ny-input" placeholder="Reading on the meter" required><label class="ny-btn-ghost cursor-pointer"><i class="fa-solid fa-camera"></i><span class="ph-l">Photo</span><input type="file" accept="image/*" capture="environment" class="hidden ph-in"></label></div>
        <input type="hidden" name="photo_data"><button class="ny-btn-dark w-full justify-center !py-2.5">Send reading</button><p class="text-[11px] text-muted">The office verifies resident readings before billing.</p></form><?php endif; ?>
    </div>
  <?php endforeach; if (!$meters) echo '<div class="ny-panel">' . ui_empty('fa-gauge', 'No meters on this home') . '</div>';
  ob_start(); ?><script>
  $('.ph-in').on('change', function () { const f = this.files[0], $f = $(this).closest('form'); if (!f) return; const img = new Image(), rd = new FileReader();
    rd.onload = e => { img.onload = () => { const s = Math.min(1, 1280 / Math.max(img.width, img.height)), c = document.createElement('canvas'); c.width = img.width * s; c.height = img.height * s; c.getContext('2d').drawImage(img, 0, 0, c.width, c.height); $f.find('[name=photo_data]').val(c.toDataURL('image/jpeg', .8)); $f.find('.ph-l').text('Photo ✓'); }; img.src = e.target.result; }; rd.readAsDataURL(f); });
  $('.self-read').on('submit', function (e) { e.preventDefault(); const $f = $(this); NY.api('submit-reading', $f.serialize() + '&meter_id=' + $f.data('meter')).then(r => { NY.toast(r.message); setTimeout(() => location.reload(), 700); }).catch(j => NY.showErrors($f, (j || {}).errors)); });
  </script><?php page_script(ob_get_clean());
elseif ($tab === 'lease'):
    $docs = $lease ? all("SELECT * FROM prpt_documents WHERE owner_type = 'lease' AND owner_id = ? AND visible_in_portal = 1 ORDER BY created_at DESC", [$lease['id']]) : [];
    $own = $isOwner ? all("SELECT * FROM prpt_documents WHERE party_id = ? AND doc_type IN ('title_deed','sale_agreement','mgmt_agreement') AND visible_in_portal = 1", [$pid]) : []; ?>
  <?php if ($lease): ?><div class="ny-panel p-5 mb-5 grid grid-cols-1 sm:grid-cols-4 gap-4 text-sm"><?php foreach ([['Account', $lease['lease_no']], ['Started', fdate($lease['start_date'])], ['Ends', $lease['end_date'] ? fdate($lease['end_date']) : 'Periodic'], ['Notice', $lease['notice_period_days'] . ' days'], ['Rent', $lease['rent_amount'] > 0 ? money($lease['rent_amount']) : '—'], ['Due by', ordinal((int)$lease['due_day']) . ' of the month'], ['Escalation', $lease['escalation_pct'] ? num($lease['escalation_pct'], 1) . '% / ' . $lease['escalation_every_months'] . ' months' : 'None'], ['Status', ucfirst($lease['status'])]] as [$k, $v]): ?><div><p class="text-xs text-muted"><?= $k ?></p><p class="font-bold"><?= e((string)$v) ?></p></div><?php endforeach; ?></div><?php endif; ?>
  <div class="ny-panel divide-y divide-line">
  <?php foreach (array_merge($docs, $own) as $d): ?><a target="_blank" href="<?= e($d['file_path'] ? url('file.php', ['f' => $d['file_path']]) : portal_page('document', ['id' => $d['uuid']])) ?>" class="flex items-center gap-3 p-4"><span class="grid h-10 w-10 place-items-center rounded-md bg-accent/10 text-accent"><i class="fa-solid fa-file-signature"></i></span><span class="flex-1"><b class="block text-sm"><?= e($d['title']) ?></b><span class="text-xs text-muted"><?= fdate($d['created_at']) ?><?= $d['signed_at'] ? ' · signed ' . fdate($d['signed_at']) : '' ?></span></span><i class="fa-solid fa-arrow-up-right-from-square text-muted"></i></a><?php endforeach; ?>
  <?php if (!$docs && !$own) echo '<p class="p-5 text-sm text-muted">No agreement shared yet.</p>'; ?></div>
<?php elseif ($tab === 'facilities'):
    $park = all("SELECT * FROM prpt_parking_slots WHERE unit_id = ? OR party_id = ?", [$uid, $pid]);
    $amen = all("SELECT * FROM prpt_amenities WHERE property_id = ?", [$u['pid']]);
    $rules = all("SELECT * FROM prpt_notices WHERE property_id = ? AND (ends_at IS NULL OR ends_at > NOW()) AND (audience = 'all' OR audience = ?) ORDER BY is_pinned DESC, kind, created_at DESC", [$u['pid'], $isOwner ? 'owners' : 'tenants']); ?>
  <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    <div class="space-y-5">
      <div><div class="r-section"><h3>Your parking</h3></div><div class="grid grid-cols-2 gap-3"><?php foreach ($park as $s): ?><div class="ny-panel p-4"><i class="fa-solid fa-square-parking text-accent text-xl"></i><p class="font-extrabold text-lg mt-1"><?= e($s['code']) ?></p><p class="text-xs text-muted"><?= e(ucfirst($s['slot_type'])) ?><?= $s['vehicle_reg'] ? ' · ' . e($s['vehicle_reg']) : '' ?><?= $s['monthly_fee'] ? ' · ' . money($s['monthly_fee']) . '/mo' : '' ?></p></div><?php endforeach; ?>
        <?php if (!$park) echo '<p class="text-sm text-muted">No parking allocated.</p>'; ?></div></div>
      <div><div class="r-section"><h3>Amenities</h3></div><div class="ny-panel divide-y divide-line"><?php foreach ($amen as $a): ?><div class="flex items-center gap-3 p-4"><span class="grid h-10 w-10 place-items-center rounded-md bg-accent/10 text-accent"><i class="fa-solid <?= e($a['icon'] ?: 'fa-star') ?>"></i></span><span class="flex-1"><b class="block text-sm"><?= e($a['name']) ?></b><span class="text-xs text-muted"><?= e($a['schedule'] ?: '') ?><?= $a['fee'] ? ' · ' . money($a['fee']) : '' ?></span></span>
        <?php if (in_array($a['access'], ['booking_required', 'paid'], true)): ?><a class="ny-btn-ghost !py-1.5 text-xs" href="<?= e(portal_page('new-ticket', ['unit' => $u['uuid'], 'subject' => 'Booking: ' . $a['name']])) ?>">Book</a><?php else: ?><span class="p-chip"><?= e(['all' => 'Open', 'owners' => 'Owners', 'tenants' => 'Tenants'][$a['access']] ?? $a['access']) ?></span><?php endif; ?></div><?php endforeach; ?>
        <?php if (!$amen) echo '<p class="p-5 text-sm text-muted">No amenities listed.</p>'; ?></div></div>
    </div>
    <div><div class="r-section"><h3>Rules, schedules & notices</h3></div><div class="space-y-3"><?php foreach ($rules as $n): ?><div class="ny-panel p-4"><div class="flex items-center gap-2"><span class="p-chip"><?= e(ucfirst($n['kind'])) ?></span><?= $n['is_pinned'] ? '<i class="fa-solid fa-thumbtack text-accent text-xs"></i>' : '' ?></div><p class="font-bold mt-2"><?= e($n['title']) ?></p><p class="text-sm text-muted"><?= nl2br(e($n['body'])) ?></p></div><?php endforeach; ?>
      <?php if (!$rules) echo '<p class="text-sm text-muted">Nothing posted.</p>'; ?></div></div>
  </div>
<?php else:
    $items = [];
    foreach (all("SELECT * FROM prpt_ownerships WHERE party_id = ? AND (unit_id = ? OR (scope = 'block' AND block_id = ?) OR (scope = 'property' AND property_id = ?))", [$pid, $uid, $u['block_id'] ?? 0, $u['pid']]) as $o) $items[] = [$o['start_date'], ['fa-key', 'violet', 'You became an owner (' . num($o['share_pct'], 0) . '%)', e(ucfirst($o['acquisition'])) . ($o['title_ref'] ? ' · title ' . e($o['title_ref']) : ''), fdate($o['start_date'])]];
    foreach ($leases as $l) {
        $items[] = [$l['start_date'], ['fa-file-signature', 'amber', 'Account ' . e($l['lease_no']) . ' opened', e(str_replace('_', ' ', $l['occupancy_type'])), fdate($l['start_date'])]];
        if ($dep = one("SELECT * FROM bln_deposits WHERE lease_id = ? AND status <> 'pending'", [$l['id']])) $items[] = [$l['start_date'], ['fa-vault', 'blue', 'Deposit ' . money($dep['amount_held']) . ' held', '', fdate($l['start_date'])]];
        foreach (all("SELECT period_month, SUM(total) t, SUM(amount_paid) p, MAX(issue_date) d FROM bln_invoices WHERE lease_id = ? AND party_id = ? AND period_month IS NOT NULL GROUP BY period_month", [$l['id'], $pid]) as $m)
            $items[] = [$m['d'], [(float)$m['p'] >= (float)$m['t'] ? 'fa-circle-check' : 'fa-file-invoice', (float)$m['p'] >= (float)$m['t'] ? 'green' : 'red', month_label($m['period_month']) . ': billed ' . money($m['t']), 'Paid ' . money($m['p']), fdate($m['d'])]];
        if ($l['status'] === 'notice') $items[] = [$l['end_date'], ['fa-door-open', 'amber', 'Notice to vacate — moving out ' . fdate($l['end_date']), '', fdate($l['end_date'])]];
        if (in_array($l['status'], ['ended', 'terminated'], true)) $items[] = [$l['end_date'], ['fa-flag-checkered', 'slate', 'Account closed', e((string)$l['termination_reason']), fdate($l['end_date'])]];
    }
    foreach (all("SELECT * FROM crm_tickets WHERE unit_id = ? AND party_id = ?", [$uid, $pid]) as $t) $items[] = [$t['created_at'], ['fa-ticket', 'violet', 'Request: ' . e($t['subject']), pill($t['status'], TICKET_STATUSES[$t['status']]), fdatetime($t['created_at'])]];
    usort($items, fn($a, $b) => strcmp((string)$b[0], (string)$a[0])); ?>
  <div class="ny-panel p-6"><?= $items ? ui_timeline(array_column($items, 1)) : ui_empty('fa-route', 'Your journey starts here') ?></div>
<?php endif;
