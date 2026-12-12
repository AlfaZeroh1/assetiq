<?php
$title = 'Papers';
$leaseIds = array_map(fn($l) => (int)$l['id'], my_leases($pid));
$unitIds = array_keys(my_units($pid)); $props = my_property_ids($pid);
$w = ["d.party_id = $pid", "(d.owner_type = 'party' AND d.owner_id = $pid)"];
if ($leaseIds) $w[] = "(d.owner_type = 'lease' AND d.owner_id IN (" . in_ints($leaseIds) . "))";
if ($unitIds) $w[] = "(d.owner_type = 'unit' AND d.owner_id IN (" . in_ints($unitIds) . "))";
if (is_landlord($pid) && $props) $w[] = "(d.owner_type = 'property' AND d.owner_id IN (" . in_ints($props) . "))";
$docs = all("SELECT d.* FROM prpt_documents d WHERE d.visible_in_portal = 1 AND (" . implode(' OR ', $w) . ") ORDER BY d.created_at DESC LIMIT 200");
$docs = array_values(array_filter($docs, fn($d) => document_visible_to($d, $pid)));
$types = ['lease' => 'Agreements', 'mgmt_agreement' => 'Agreements', 'sale_agreement' => 'Agreements', 'title_deed' => 'Ownership', 'statement' => 'Statements', 'notice' => 'Notices', 'id_copy' => 'Personal', 'kra' => 'Personal', 'photo' => 'Photos'];
$by = []; foreach ($docs as $d) $by[$types[$d['doc_type']] ?? 'Other'][] = $d;
?>
<?php foreach ($by as $grp => $list): ?><h3 class="font-bold mb-2 mt-1"><?= e($grp) ?></h3><div class="ny-panel divide-y divide-line mb-5">
  <?php foreach ($list as $d): ?><a target="_blank" href="<?= e($d['file_path'] ? url('file.php', ['f' => $d['file_path']]) : portal_page('document', ['id' => $d['uuid']])) ?>" class="flex items-center gap-3 p-4">
    <span class="grid h-10 w-10 place-items-center rounded-md bg-accent/10 text-accent"><i class="fa-solid <?= $d['file_path'] ? (str_ends_with($d['file_path'], '.pdf') ? 'fa-file-pdf' : 'fa-file') : 'fa-file-signature' ?>"></i></span>
    <span class="flex-1 min-w-0"><b class="block text-sm truncate"><?= e($d['title']) ?></b><span class="text-xs text-muted"><?= fdate($d['created_at']) ?><?= $d['signed_at'] ? ' · signed' : '' ?></span></span><i class="fa-solid fa-arrow-up-right-from-square text-muted text-xs"></i></a><?php endforeach; ?></div>
<?php endforeach; if (!$docs) echo '<div class="ny-panel">' . ui_empty('fa-folder-open', 'No documents shared yet', 'Tenancy agreements, statements and notices shared with you appear here.') . '</div>';
