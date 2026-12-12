<?php
/** Asset IQ self-service portal — front controller: ?p=page → pages/<page>.php */
define('NY_APP', 'portal');
require __DIR__ . '/core/bootstrap.php';
require __DIR__ . '/layout/ui.php';
require __DIR__ . '/lib/portal.php';

$me = require_portal();
$pid = (int)$me['id'];
$p = preg_replace('/[^a-z0-9-]/', '', strtolower((string)($_GET['p'] ?? 'home'))) ?: 'home';
$file = __DIR__ . '/pages/' . $p . '.php';
$title = 'Home'; $back = null; $actions = ''; $layout = 'app';
if (!is_file($file) || str_starts_with($p, '_')) { http_response_code(404); $content = ui_empty('fa-map-signs', 'Page not found'); $title = 'Not found'; }
else {
    ob_start();
    try { include $file; }
    catch (ValidationError $e) { echo '<div class="ny-alert-error">' . e(implode(' ', $e->errors)) . '</div>'; }
    catch (RuntimeException $e) { if ($e instanceof PDOException) throw $e; echo '<div class="ny-alert-error">' . e($e->getMessage()) . '</div>'; }
    $content = ob_get_clean();
}
if ($layout === 'print') { include __DIR__ . '/layout/print.php'; exit; }
include __DIR__ . '/layout/shell.php';
