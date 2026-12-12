<?php
$title = 'Help desk';
$st = (string)($_GET['s'] ?? 'open');
$rows = all("SELECT t.*, c.name AS cat, c.icon, u.unit_no, (SELECT COUNT(*) FROM crm_ticket_updates x WHERE x.ticket_id = t.id AND x.is_internal = 0) AS updates FROM crm_tickets t JOIN crm_categories c ON c.id = t.category_id LEFT JOIN prpt_units u ON u.id = t.unit_id
    WHERE t.party_id = ?" . ($st === 'open' ? " AND t.status NOT IN ('closed','cancelled')" : '') . " ORDER BY t.updated_at DESC LIMIT 100", [$pid]);
$actions = '<a href="' . e(portal_page('new-ticket')) . '" class="ny-btn-accent !py-2 !px-3 text-sm"><i class="fa-solid fa-plus"></i><span class="hidden sm:inline">New request</span></a>';
?>
<div class="flex gap-2 mb-4"><?php foreach (['open' => 'Active', 'all' => 'All'] as $k => $l): ?><a href="<?= e(portal_page('tickets', ['s' => $k])) ?>" class="ny-chip <?= $st === $k ? '!border-accent !bg-accent/10' : '' ?>"><?= $l ?></a><?php endforeach; ?></div>
<div class="space-y-3">
<?php foreach ($rows as $t): $steps = ['open' => 1, 'assigned' => 2, 'in_progress' => 3, 'awaiting_customer' => 3, 'on_hold' => 3, 'resolved' => 4, 'closed' => 4, 'cancelled' => 4]; $s = $steps[$t['status']]; ?>
  <a href="<?= e(portal_page('ticket', ['id' => $t['uuid']])) ?>" class="ny-panel p-4 block p-card-link">
    <div class="flex items-start gap-3"><span class="grid h-10 w-10 place-items-center rounded-md bg-accent/10 text-accent"><i class="fa-solid <?= e($t['icon'] ?: 'fa-ticket') ?>"></i></span>
      <div class="flex-1 min-w-0"><b class="block truncate"><?= e($t['subject']) ?></b><p class="text-xs text-muted"><?= e($t['ticket_no']) ?> · <?= e($t['cat']) ?><?= $t['unit_no'] ? ' · ' . e($t['unit_no']) : '' ?> · <?= time_ago($t['updated_at']) ?></p></div><?= pill($t['status'], TICKET_STATUSES[$t['status']]) ?></div>
    <div class="mt-3 grid grid-cols-4 gap-1"><?php for ($k = 1; $k <= 4; $k++) echo '<span class="h-1.5 rounded-full ' . ($k <= $s ? ($t['status'] === 'cancelled' ? 'bg-slate-400' : 'bg-accent') : 'bg-line') . '"></span>'; ?></div>
    <div class="mt-1 grid grid-cols-4 text-[10px] text-muted"><span>Received</span><span>Assigned</span><span>In progress</span><span>Done</span></div>
    <?php if ($t['status'] === 'awaiting_customer'): ?><p class="mt-2 text-xs font-bold text-amber-600"><i class="fa-solid fa-reply"></i> We need your reply</p><?php endif; ?>
  </a>
<?php endforeach; if (!$rows) echo '<div class="ny-panel">' . ui_empty('fa-headset', 'No requests', 'Report repairs, complaints or ask anything — and track it here until it\'s done.', '<a class="ny-btn-accent" href="' . e(portal_page('new-ticket')) . '">Raise a request</a>') . '</div>'; ?>
</div>
