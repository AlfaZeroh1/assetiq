<?php
$units = my_units($pid);
$landlord = is_landlord($pid);
$title = $landlord ? 'My houses' : 'My house';
$by = []; foreach ($units as $u) $by[$u['property']][] = $u;
$thisMonth = date('Y-m');
?>
<?php foreach ($by as $prop => $list): $p0 = $list[0]; ?>
  <section class="mb-6">
    <div class="flex items-end mb-3"><div><h2 class="font-display text-xl font-bold"><?= e($prop) ?></h2><p class="text-xs text-muted"><i class="fa-solid fa-location-dot"></i> <?= e(trim($p0['address'] . ', ' . $p0['area'], ', ')) ?></p></div>
      <span class="ml-auto text-xs text-muted"><?= count($list) ?> house<?= count($list) > 1 ? 's' : '' ?></span></div>
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
    <?php foreach ($list as $u):
      $isOwner = in_array('owner', $u['rel'], true);
      $occ = $isOwner ? one("SELECT l.occupancy_type, l.lease_no, (SELECT p.first_name FROM bln_lease_parties lp JOIN prpt_parties p ON p.id = lp.party_id WHERE lp.lease_id = l.id AND lp.role IN ('tenant','occupant') LIMIT 1) AS tenant,
          (SELECT COALESCE(SUM(i.total),0) FROM bln_invoices i JOIN bln_invoice_lines x ON x.invoice_id = i.id JOIN cfg_bill_types bt ON bt.id = x.bill_type_id WHERE i.lease_id = l.id AND bt.code = 'RENT' AND i.period_month = ?) AS rent_billed,
          (SELECT COALESCE(SUM(x.amount_paid),0) FROM bln_invoices i JOIN bln_invoice_lines x ON x.invoice_id = i.id JOIN cfg_bill_types bt ON bt.id = x.bill_type_id WHERE i.lease_id = l.id AND bt.code = 'RENT' AND i.period_month = ?) AS rent_paid
          FROM bln_leases l WHERE l.unit_id = ? AND l.status IN ('active','notice') LIMIT 1", [$thisMonth, $thisMonth, $u['id']]) : null; ?>
      <a href="<?= e(portal_page('unit', ['id' => $u['uuid']])) ?>" class="ny-panel p-5 block p-card-link">
        <div class="flex items-start gap-3"><span class="grid h-12 w-12 place-items-center rounded-lg bg-accent/10 text-accent text-lg"><i class="fa-solid <?= $u['usage_class'] === 'commercial' ? 'fa-briefcase' : 'fa-house' ?>"></i></span>
          <div class="flex-1"><b class="text-lg"><?= e($u['unit_no']) ?></b><p class="text-xs text-muted"><?= e(ucwords(str_replace('_', ' ', $u['unit_type']))) ?><?= $u['bedrooms'] ? ' · ' . (int)$u['bedrooms'] . ' bed' : '' ?><?= $u['floor_name'] ? ' · ' . e($u['floor_name']) : '' ?></p></div><?= pill($u['status']) ?></div>
        <div class="mt-3 flex flex-wrap gap-1.5"><?php foreach ($u['rel'] as $r) echo '<span class="p-chip">' . ['owner' => '<i class="fa-solid fa-key"></i> Owner' . ($u['share'] && $u['share'] < 100 ? ' · ' . num($u['share'], 0) . '%' : ''), 'tenant' => '<i class="fa-solid fa-file-contract"></i> Tenant', 'resident' => '<i class="fa-solid fa-house-user"></i> Resident'][$r] . '</span>'; ?></div>
        <?php if ($occ): ?><div class="mt-3 rounded-md bg-surface2/60 p-3 text-xs">
          <?php if (in_array($occ['occupancy_type'], ['tenant_managed', 'company_let'], true)): $pct = $occ['rent_billed'] > 0 ? min(100, round($occ['rent_paid'] / $occ['rent_billed'] * 100)) : 0; ?>
            <div class="flex justify-between"><span>Let to <b><?= e($occ['tenant'] ?: 'tenant') ?></b></span><span><?= month_label($thisMonth) ?> rent <?= $pct >= 100 ? '<b class="text-emerald-600">paid</b>' : ($pct > 0 ? '<b class="text-amber-600">' . $pct . '% paid</b>' : '<b class="text-rose-600">unpaid</b>') ?></span></div>
            <div class="mt-2 h-1.5 rounded-full bg-line overflow-hidden"><div class="h-full bg-emerald-500" style="width:<?= $pct ?>%"></div></div>
          <?php else: ?><?= e(['tenant_owner_managed' => 'Let — you collect the rent', 'owner_occupied' => 'You live here', 'owner_vacant' => 'Not occupied', 'anonymous' => 'Occupied', 'short_stay' => 'Short-stay rental'][$occ['occupancy_type']] ?? '') ?><?php endif; ?>
        </div><?php elseif ($isOwner): ?><p class="mt-3 text-xs text-muted">Vacant<?= $u['purpose'] === 'short_stay' ? ' · short-stay listing' : '' ?></p><?php endif; ?>
      </a>
    <?php endforeach; ?>
    </div>
  </section>
<?php endforeach; if (!$units) echo '<div class="ny-panel">' . ui_empty('fa-house', 'No homes linked yet') . '</div>';
