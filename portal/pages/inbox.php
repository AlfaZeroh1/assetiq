<?php
$title = 'Messages';
$tab = $_GET['tab'] ?? 'notifications';
$actions = $tab === 'notifications' ? '<button class="ny-btn-ghost !py-2 !px-3 text-xs" data-action="' . e(url('api.php', ['r' => 'read-notifications'])) . '"><i class="fa-solid fa-check-double"></i><span class="hidden sm:inline">Mark all read</span></button>' : '';
?>
<div class="flex gap-1 border-b border-line mb-4"><?php foreach (['notifications' => ['Notifications', 'fa-bell'], 'messages' => ['Messages', 'fa-envelope']] as $k => [$l, $ic]): ?><a href="<?= e(portal_page('inbox', ['tab' => $k])) ?>" class="ny-tab <?= $tab === $k ? 'is-active' : '' ?>"><i class="fa-solid <?= $ic ?>"></i><?= $l ?></a><?php endforeach; ?></div>
<?php if ($tab === 'notifications'):
  $rows = all("SELECT * FROM prt_notifications WHERE party_id = ? ORDER BY id DESC LIMIT 150", [$pid]); ?>
  <div class="ny-panel divide-y divide-line">
  <?php foreach ($rows as $n): ?><a href="<?= e($n['link_url'] ?: '#') ?>" data-nid="<?= $n['id'] ?>" class="notif flex gap-3 p-4 <?= $n['read_at'] ? '' : 'bg-accent/5' ?>"><span class="grid h-10 w-10 shrink-0 place-items-center rounded-md bg-accent/10 text-accent"><i class="fa-solid <?= e($n['icon'] ?: 'fa-bell') ?>"></i></span>
    <span class="flex-1 min-w-0"><b class="block text-sm"><?= e($n['title']) ?><?= $n['read_at'] ? '' : ' <span class="inline-block h-2 w-2 rounded-full bg-accent align-middle"></span>' ?></b><span class="text-sm text-muted"><?= e((string)$n['body']) ?></span><span class="block text-[11px] text-muted mt-0.5"><?= fdatetime($n['created_at']) ?></span></span></a><?php endforeach; ?>
  <?php if (!$rows) echo ui_empty('fa-bell', 'No notifications yet'); ?></div>
  <?php page_script('<script>$(".notif").on("click",function(){navigator.sendBeacon&&0;NY.api("read-notifications",{id:$(this).data("nid")},{silent:true})})</script>');
else:
  $rows = all("SELECT * FROM com_messages WHERE party_id = ? AND channel IN ('email','sms','portal','whatsapp') ORDER BY id DESC LIMIT 100", [$pid]); ?>
  <div class="space-y-3">
  <?php foreach ($rows as $m): ?><details class="ny-panel group"><summary class="flex items-center gap-3 p-4 cursor-pointer list-none"><i class="fa-solid <?= ['email' => 'fa-envelope', 'sms' => 'fa-comment-sms', 'portal' => 'fa-mobile-screen', 'whatsapp' => 'fa-comment'][$m['channel']] ?> text-accent w-5 text-center"></i>
    <span class="flex-1 min-w-0"><b class="block text-sm truncate"><?= e($m['subject'] ?: excerpt(strip_tags((string)$m['body']), 60)) ?></b><span class="text-xs text-muted"><?= e(strtoupper($m['channel'])) ?> · <?= fdatetime($m['created_at']) ?></span></span><i class="fa-solid fa-chevron-down text-xs text-muted group-open:rotate-180 transition"></i></summary>
    <div class="px-4 pb-4 text-sm overflow-x-auto"><?= $m['channel'] === 'sms' ? nl2br(e((string)$m['body'])) : sanitize_html((string)$m['body']) ?></div></details><?php endforeach; ?>
  <?php if (!$rows) echo '<div class="ny-panel">' . ui_empty('fa-envelope', 'No messages yet') . '</div>'; ?></div>
<?php endif;
