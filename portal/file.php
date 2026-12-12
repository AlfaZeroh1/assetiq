<?php
/** Serves uploaded files and generated documents to the signed-in owner / tenant — only what they are allowed to see. */
define('NY_APP', 'portal');
require __DIR__ . '/core/bootstrap.php';
$me = require_portal(); $pid = (int)$me['id'];
$rel = (string)($_GET['f'] ?? '');
if (!preg_match('#^[a-z]+/\d{4}/\d{2}/[a-f0-9]+\.[a-z0-9]+$#', $rel)) { http_response_code(404); exit('Not found'); }
$ok = false;
if ($d = one("SELECT * FROM prpt_documents WHERE file_path = ?", [$rel])) $ok = document_visible_to($d, $pid);
elseif (val("SELECT 1 FROM crm_ticket_updates u JOIN crm_tickets t ON t.id = u.ticket_id WHERE u.attachment_path = ? AND t.party_id = ? AND u.is_internal = 0", [$rel, $pid])) $ok = true;
elseif (val("SELECT 1 FROM prpt_meter_readings r JOIN bln_leases l ON l.unit_id = r.unit_id JOIN bln_lease_parties lp ON lp.lease_id = l.id WHERE r.photo_path = ? AND lp.party_id = ?", [$rel, $pid])) $ok = true;
$abs = upload_abs($rel);
if (!$ok || !is_file($abs)) { http_response_code(404); exit('Not found'); }
header('Content-Type: ' . (mime_content_type($abs) ?: 'application/octet-stream')); header('Content-Length: ' . filesize($abs));
header('Cache-Control: private, max-age=86400'); header('X-Content-Type-Options: nosniff'); readfile($abs);
