<?php
$title = 'Dropdown lists';
$tab = $_GET['tab'] ?? 'units';
echo ui_tabs(['units' => ['House types', 'fa-door-open'], 'expense' => ['Cost categories', 'fa-receipt'], 'tickets' => ['Request categories', 'fa-ticket'], 'stages' => ['Sales stages', 'fa-chart-simple']], $tab);
echo match ($tab) {
    'expense' => render_crud('expense_categories', [], ['title' => 'Cost categories']),
    'tickets' => render_crud('crm_categories', [], ['title' => 'Request categories']),
    'stages' => render_crud('sls_stages', [], ['title' => 'Pipeline stages']),
    default => render_crud('lookups', ['list_key' => 'unit_type'], ['title' => 'House types']),
};
