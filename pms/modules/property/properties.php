<?php
$title = 'Estates & blocks';
$rows = all("SELECT p.*, CONCAT(u.first_name, ' ', COALESCE(u.last_name,'')) AS manager,
    (SELECT COUNT(*) FROM prpt_units x WHERE x.property_id = p.id AND x.deleted_at IS NULL) units,
    (SELECT COUNT(*) FROM prpt_units x WHERE x.property_id = p.id AND x.deleted_at IS NULL AND x.status IN ('occupied','owner_occupied')) occ,
    (SELECT COUNT(*) FROM prpt_blocks b WHERE b.property_id = p.id) blocks,
    (SELECT COUNT(DISTINCT o.party_id) FROM prpt_ownerships o WHERE o.property_id = p.id AND (o.end_date IS NULL OR o.end_date >= CURDATE())) owners,
    (SELECT COALESCE(SUM(i.balance),0) FROM bln_invoices i WHERE i.property_id = p.id AND i.status IN ('issued','partially_paid','overdue') AND i.due_date < CURDATE()) arrears,
    (SELECT COALESCE(SUM(pm.amount),0) FROM fin_payments pm WHERE pm.property_id = p.id AND pm.status <> 'reversed' AND pm.paid_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')) collected
    FROM prpt_properties p LEFT JOIN sys_users u ON u.id = p.manager_user_id WHERE p.deleted_at IS NULL AND " . scope_sql('p.id') . " ORDER BY p.name");
if (can('property.properties.manage')) $actions = '<button class="ny-btn-accent" data-modal-open="#m-prop"><i class="fa-solid fa-plus"></i>New estate</button>';
$typeIcon = ['residential' => 'fa-house-chimney', 'commercial' => 'fa-building', 'mixed_use' => 'fa-city', 'land' => 'fa-mountain-sun', 'short_stay' => 'fa-bed'];
?>
<?php if (!$rows): echo '<div class="ny-panel">' . ui_empty('fa-building', 'No estates yet', 'Register your first estate, then generate its blocks, floors and houses in one click.', can('property.properties.manage') ? '<button class="ny-btn-accent" data-modal-open="#m-prop"><i class="fa-solid fa-plus"></i>New estate</button>' : '') . '</div>'; endif; ?>
<?php if ($rows): $tu = array_sum(array_column($rows, 'units')); $to = array_sum(array_column($rows, 'occ')); ?>
<div class="flex flex-wrap gap-x-8 gap-y-2 mb-5 text-sm"><span><b class="font-display text-xl"><?= count($rows) ?></b> <span class="text-muted">estates</span></span><span><b class="font-display text-xl"><?= num($tu) ?></b> <span class="text-muted">houses</span></span><span><b class="font-display text-xl"><?= $tu ? round($to / $tu * 100) : 0 ?>%</b> <span class="text-muted">lived in</span></span><span><b class="font-display text-xl text-accent"><?= money(array_sum(array_column($rows, 'arrears')), true, true) ?></b> <span class="text-muted">overdue</span></span></div>
<?php endif; ?>
<div class="space-y-3">
  <?php foreach ($rows as $p): $occ = $p['units'] ? round($p['occ'] / $p['units'] * 100) : 0; ?>
    <a href="<?= e(page('property/property', ['id' => $p['id']])) ?>" class="ny-panel flex items-stretch overflow-hidden hover:border-ink/40 transition group">
      <span class="w-2.5 shrink-0 ny-brandpanel"></span>
      <div class="flex-1 grid grid-cols-1 md:grid-cols-[minmax(0,1.6fr)_auto_minmax(0,1fr)_auto] items-center gap-4 p-4">
        <div class="flex items-center gap-3 min-w-0">
          <span class="grid h-12 w-14 shrink-0 place-items-center rounded bg-[#111] text-white font-display font-extrabold text-sm tracking-wide shadow-[inset_0_-3px_0_#0D98FF]"><?= e($p['code']) ?></span>
          <div class="min-w-0"><p class="font-display text-lg font-extrabold truncate group-hover:text-accent"><?= e($p['name']) ?></p>
            <p class="text-xs text-muted truncate"><i class="fa-solid <?= $typeIcon[$p['property_type']] ?? 'fa-building' ?> mr-1"></i><?= e(ucwords(str_replace('_', ' ', $p['property_type']))) ?> · <?= e(trim(($p['area'] ?? '') . ', ' . ($p['county'] ?? ''), ', ')) ?></p></div>
        </div>
        <div class="flex items-center gap-5 text-center">
          <span class="relative grid h-14 w-14 place-items-center rounded-full" style="background:conic-gradient(#0D98FF <?= $occ * 3.6 ?>deg, rgb(var(--ny-surface2)) 0)"><span class="absolute inset-[6px] rounded-full bg-surface grid place-items-center text-xs font-extrabold"><?= $occ ?>%</span></span>
          <div><p class="font-extrabold"><?= $p['units'] ?></p><p class="text-[10px] uppercase font-bold tracking-wide text-muted">Houses</p></div>
          <div><p class="font-extrabold"><?= $p['blocks'] ?: '—' ?></p><p class="text-[10px] uppercase font-bold tracking-wide text-muted">Blocks</p></div>
          <div><p class="font-extrabold"><?= $p['owners'] ?></p><p class="text-[10px] uppercase font-bold tracking-wide text-muted">Owners</p></div>
        </div>
        <div class="text-sm md:text-right">
          <p><span class="text-muted text-xs">In this month</span> <b class="tabular-nums"><?= money($p['collected'], true, true) ?></b></p>
          <p class="<?= $p['arrears'] > 0 ? 'text-accent font-bold' : 'text-muted' ?>"><span class="text-xs font-normal <?= $p['arrears'] > 0 ? '' : 'text-muted' ?>">Overdue</span> <b class="tabular-nums"><?= money($p['arrears'], true, true) ?></b></p>
          <p class="text-[11px] text-muted mt-0.5"><?= e(trim($p['manager'] ?? '') ?: 'No manager yet') ?> · <?= e(ucwords(str_replace('_', ' ', $p['management_type']))) ?></p>
        </div>
        <div class="hidden md:flex items-center gap-3"><?= pill($p['status']) ?><i class="fa-solid fa-arrow-right-long text-muted group-hover:text-accent"></i></div>
      </div>
    </a>
  <?php endforeach; ?>
</div>
<?php
$body = '<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">'
  . ui_field('Estate name *', ui_input('name', '', 'text', 'required')) . ui_field('Code * <span class="text-muted font-normal">(short, e.g. KRV)</span>', ui_input('code', '', 'text', 'maxlength="20" required'))
  . ui_field('Type', ui_select('property_type', ui_kv_options(['residential' => 'Residential', 'commercial' => 'Commercial', 'mixed_use' => 'Mixed use', 'land' => 'Land', 'short_stay' => 'Short stay'])))
  . ui_field('What we manage', ui_select('management_type', ui_kv_options(['full' => 'Full management', 'rent_collection' => 'Rent collection only', 'service_charge_only' => 'Service charge only (owners\' association)', 'sales_only' => 'Sales only', 'short_stay' => 'Short-stay operations'])))
  . ui_field('County', ui_input('county', 'Nairobi')) . ui_field('Area / estate', ui_input('area')) . '<div class="sm:col-span-2">' . ui_field('Street address', ui_input('address')) . '</div>'
  . ui_field('LR / title number', ui_input('lr_number')) . ui_field('Year built', ui_input('year_built', '', 'number'))
  . ui_field('Auto-invoice on day', ui_input('invoice_day', 1, 'number', 'min="1" max="28"')) . ui_field('Bills due on day', ui_input('due_day', 5, 'number', 'min="1" max="28"'))
  . ui_field('Estate manager', ui_select('manager_user_id', ui_options(staff_for_select(), 'id', 'name', null, '—'))) . ui_field('Caretaker name', ui_input('caretaker_name'))
  . ui_field('Caretaker phone', ui_input('caretaker_phone')) . ui_field('Status', ui_select('status', ui_kv_options(['active' => 'Active', 'onboarding' => 'Onboarding', 'inactive' => 'Inactive'])))
  . '</div>';
if (can('property.properties.manage')) echo ui_modal('m-prop', 'New estate', $body, url('api.php', ['r' => 'property/save-property']), 'Create estate', 'max-w-3xl', 'fa-building');
