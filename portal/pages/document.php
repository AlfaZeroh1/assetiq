<?php
$d = one("SELECT * FROM prpt_documents WHERE uuid = ?", [(string)($_GET['id'] ?? '')]);
if (!$d || !document_visible_to($d, $pid)) { echo ui_empty('fa-file', 'Document not found'); return; }
if ($d['file_path']) redirect(url('file.php', ['f' => $d['file_path']]));
$layout = 'print'; $title = $d['title'];
echo '<div class="doc-body">' . $d['body_html'] . '</div>';
if ($d['signed_at']) echo '<p class="muted" style="margin-top:24px">Signed by ' . e($d['signed_by_name']) . ' on ' . fdate($d['signed_at']) . '</p>';
