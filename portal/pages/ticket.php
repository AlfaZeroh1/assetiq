<?php
$t = one("SELECT t.*, c.name AS cat, c.icon, u.unit_no, pr.name AS property, CONCAT(su.first_name, ' ', LEFT(COALESCE(su.last_name,''),1), '.') AS agent FROM crm_tickets t JOIN crm_categories c ON c.id = t.category_id LEFT JOIN prpt_units u ON u.id = t.unit_id JOIN prpt_properties pr ON pr.id = t.property_id LEFT JOIN sys_users su ON su.id = t.assigned_to WHERE t.uuid = ? AND t.party_id = ?", [(string)($_GET['id'] ?? ''), $pid]);
if (!$t) { echo ui_empty('fa-ticket', 'Request not found'); return; }
$title = $t['ticket_no']; $back = portal_page('tickets');
$ups = all("SELECT * FROM crm_ticket_updates WHERE ticket_id = ? AND is_internal = 0 ORDER BY created_at, id", [$t['id']]);
$closed = in_array($t['status'], ['closed', 'cancelled'], true);
?>
<div class="max-w-3xl">
  <div class="ny-panel p-5 mb-4">
    <div class="flex items-start gap-3"><span class="grid h-11 w-11 place-items-center rounded-md bg-accent/10 text-accent"><i class="fa-solid <?= e($t['icon'] ?: 'fa-ticket') ?>"></i></span><div class="flex-1"><h2 class="font-bold text-lg"><?= e($t['subject']) ?></h2><p class="text-xs text-muted"><?= e($t['cat']) ?> · <?= e(($t['unit_no'] ? $t['unit_no'] . ' · ' : '') . $t['property']) ?> · <?= fdatetime($t['created_at']) ?></p></div><?= pill($t['status'], TICKET_STATUSES[$t['status']]) ?></div>
    <p class="mt-3 text-sm whitespace-pre-line"><?= e($t['description']) ?></p>
    <div class="mt-4 grid grid-cols-2 gap-3 text-xs"><div class="rounded-md bg-surface2/60 p-3"><p class="text-muted">Handled by</p><b><?= e($t['agent'] ?: 'Being assigned') ?></b></div><div class="rounded-md bg-surface2/60 p-3"><p class="text-muted">Target</p><b><?= in_array($t['status'], ['resolved', 'closed'], true) ? 'Resolved ' . fdate($t['resolved_at']) : fdatetime($t['sla_due_at']) ?></b></div></div>
  </div>
  <div class="space-y-3 mb-4">
  <?php foreach ($ups as $u): $mine = $u['author_type'] === 'portal'; ?>
    <div class="flex <?= $mine ? 'justify-end' : '' ?>"><div class="max-w-[85%] rounded-lg p-3.5 text-sm <?= $mine ? 'bg-accent text-accentink rounded-br-md' : 'ny-panel rounded-bl-md' ?>">
      <p class="text-[11px] mb-1 <?= $mine ? 'opacity-80' : 'text-muted' ?>"><b><?= $mine ? 'You' : e($u['author_type'] === 'system' ? 'Asset IQ' : $u['author_name']) ?></b> · <?= fdatetime($u['created_at']) ?></p>
      <?php if ($u['status_to']): ?><p class="text-xs font-bold mb-1"><i class="fa-solid fa-arrow-right"></i> <?= e(TICKET_STATUSES[$u['status_to']] ?? '') ?></p><?php endif; ?>
      <div class="whitespace-pre-line"><?= e($u['body']) ?></div><?php if ($u['attachment_path']): ?><a target="_blank" class="mt-1 inline-block underline text-xs font-semibold" href="<?= e(url('file.php', ['f' => $u['attachment_path']])) ?>"><i class="fa-solid fa-paperclip"></i> Attachment</a><?php endif; ?>
    </div></div>
  <?php endforeach; ?>
  </div>
  <?php if ($t['status'] === 'resolved' && !$t['rating']): ?>
  <form data-ajax="<?= e(url('api.php', ['r' => 'ticket-rate'])) ?>" class="ny-panel p-5 mb-4 space-y-3"><input type="hidden" name="ticket" value="<?= e($t['uuid']) ?>"><p class="font-bold">Was this resolved to your satisfaction?</p>
    <div class="flex gap-2 text-3xl" id="stars"><?php for ($k = 1; $k <= 5; $k++) echo '<label class="cursor-pointer"><input type="radio" name="rating" value="' . $k . '" class="sr-only"><i class="fa-regular fa-star text-sky-400"></i></label>'; ?></div>
    <input name="comment" class="ny-input" placeholder="Anything to add? (optional)"><button class="ny-btn-accent">Rate &amp; close</button></form>
  <?php page_script('<script>$("#stars input").on("change",function(){const v=+this.value;$("#stars i").each((i,x)=>$(x).toggleClass("fa-solid",i<v).toggleClass("fa-regular",i>=v))})</script>'); endif; ?>
  <?php if ($t['rating']): ?><p class="text-sm text-muted mb-4">You rated this <span class="text-amber-500"><?= str_repeat('★', (int)$t['rating']) ?></span></p><?php endif; ?>
  <?php if (!$closed): ?>
  <form data-ajax="<?= e(url('api.php', ['r' => 'ticket-reply'])) ?>" enctype="multipart/form-data" class="ny-panel p-4 space-y-3 sticky bottom-20 lg:bottom-4"><input type="hidden" name="ticket" value="<?= e($t['uuid']) ?>">
    <textarea name="body" rows="2" class="ny-textarea" placeholder="Write a message…" required></textarea>
    <div class="flex items-center gap-2"><label class="ny-btn-ghost !py-2 cursor-pointer text-sm"><i class="fa-solid fa-camera"></i><input type="file" name="photo" accept="image/*,application/pdf" class="hidden"></label>
      <?php if ($t['status'] === 'resolved'): ?><label class="text-xs flex items-center gap-1"><input type="checkbox" name="reopen" value="1" class="accent-red-700">Still not fixed — reopen</label><?php endif; ?>
      <button class="ml-auto ny-btn-accent !py-2"><i class="fa-solid fa-paper-plane"></i>Send</button></div></form>
  <?php else: ?><p class="text-sm text-muted text-center">This request is closed. <a class="text-accent font-semibold" href="<?= e(portal_page('new-ticket')) ?>">Raise a new one</a></p><?php endif; ?>
</div>
