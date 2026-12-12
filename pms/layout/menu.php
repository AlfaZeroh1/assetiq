<?php
/**
 * Asset IQ navigation: the black rail shows SECTIONS, the side panel shows the section's PAGES.
 * NAV = [section key, section label, rail icon, short hint, [route => [label, icon, permission]]]
 */
const NAV = [
    ['home', 'Today', 'fa-compass', 'Your day at a glance', [
        'dashboard/index' => ['Today', 'fa-sun', 'dashboard.view'],
        'dashboard/notifications' => ['Alerts', 'fa-bell', 'dashboard.view'],
    ]],
    ['estates', 'Estates', 'fa-tree-city', 'Buildings, houses and the people in them', [
        'property/properties' => ['Estates & blocks', 'fa-tree-city', 'property.properties.view'],
        'property/units'      => ['Houses', 'fa-house-chimney', 'property.properties.view'],
        'property/parties'    => ['People', 'fa-people-roof', 'property.parties.view'],
        'property/documents'  => ['Agreements', 'fa-scroll', 'property.documents.manage'],
        'property/templates'  => ['Agreement templates', 'fa-stamp', 'property.templates.manage'],
    ]],
    ['meters', 'Meters', 'fa-droplet', 'Water, power and gas readings', [
        'property/readings'      => ['Readings', 'fa-droplet', 'property.readings.capture'],
        'property/assignments'   => ['Reading rounds', 'fa-route', 'property.readings.capture'],
        'property/field-reading' => ['Field reader', 'fa-camera', 'property.readings.capture'],
    ]],
    ['rent', 'Rent & bills', 'fa-receipt', 'Tenancies, bills and what is owed', [
        'billing/leases'   => ['Tenancies', 'fa-key', 'billing.leases.view'],
        'billing/invoices' => ['Bills', 'fa-file-lines', 'billing.invoices.view'],
        'billing/runs'     => ['Bill runs', 'fa-arrows-rotate', 'billing.runs.execute'],
        'billing/arrears'  => ['Balances owed', 'fa-scale-unbalanced', 'billing.arrears.view'],
        'billing/deposits' => ['Deposits held', 'fa-piggy-bank', 'billing.deposits.manage'],
    ]],
    ['money', 'Money', 'fa-coins', 'Money in, money out, payouts', [
        'finance/consume'     => ['Apply a receipt', 'fa-shuffle', 'finance.allocate'],
        'finance/payments'    => ['Money received', 'fa-hand-holding-dollar', 'finance.payments.view'],
        'finance/gateways'    => ['Payment channels', 'fa-satellite-dish', 'finance.gateways.view'],
        'finance/remittances' => ['Owner payouts', 'fa-money-check-dollar', 'finance.remittances.manage'],
        'finance/expenses'    => ['Spending', 'fa-cart-shopping', 'finance.expenses.manage'],
        'finance/statements'  => ['Statements', 'fa-book', 'finance.statements.view'],
        'finance/accounts'    => ['Bank & till accounts', 'fa-landmark', 'finance.accounts.manage'],
        'finance/quickbooks'  => ['Accounting export', 'fa-file-csv', 'finance.qb.export'],
    ]],
    ['care', 'Care desk', 'fa-life-ring', 'Requests, repairs and inspections', [
        'crm/tickets'     => ['Service requests', 'fa-life-ring', 'crm.tickets.view'],
        'crm/maintenance' => ['Planned upkeep', 'fa-calendar-check', 'crm.maintenance.manage'],
        'crm/inspections' => ['Inspections', 'fa-magnifying-glass-location', 'crm.maintenance.manage'],
        'crm/vendors'     => ['Fundis & vendors', 'fa-toolbox', 'crm.maintenance.manage'],
    ]],
    ['messages', 'Messaging', 'fa-comments', 'SMS, email and automatic nudges', [
        'comms/compose'   => ['Write a message', 'fa-feather', 'comms.send'],
        'comms/campaigns' => ['Broadcasts', 'fa-tower-cell', 'comms.send'],
        'comms/reminders' => ['Automatic nudges', 'fa-clock', 'comms.templates.manage'],
        'comms/templates' => ['Message templates', 'fa-copy', 'comms.templates.manage'],
        'comms/log'       => ['Delivery log', 'fa-inbox', 'comms.log.view'],
    ]],
    ['sales', 'Sales', 'fa-sign-hanging', 'Prospects, offers and closed deals', [
        'sales/pipeline' => ['Deal board', 'fa-table-columns', 'sales.leads.manage'],
        'sales/leads'    => ['Prospects', 'fa-user-tag', 'sales.leads.manage'],
        'sales/deals'    => ['Closed deals & commission', 'fa-trophy', 'sales.deals.manage'],
    ]],
    ['stays', 'Stays', 'fa-bed', 'Furnished short-stay rentals', [
        'shortstay/calendar'     => ['Stay calendar', 'fa-calendar-week', 'shortstay.view'],
        'shortstay/bookings'     => ['Reservations', 'fa-bell-concierge', 'shortstay.view'],
        'shortstay/listings'     => ['Listings & nightly rates', 'fa-hotel', 'shortstay.manage'],
        'shortstay/housekeeping' => ['Turnovers', 'fa-spray-can-sparkles', 'shortstay.view'],
    ]],
    ['insights', 'Insights', 'fa-chart-line', 'Reports and the smart briefing', [
        'reports/insights' => ['Smart briefing', 'fa-lightbulb', 'reports.view'],
        'reports/index'    => ['Reports library', 'fa-layer-group', 'reports.view'],
    ]],
    ['team', 'Team', 'fa-shield-halved', 'People, rights and activity', [
        'admin/users'  => ['Team members', 'fa-id-badge', 'admin.users.view'],
        'admin/roles'  => ['Roles & rights', 'fa-user-lock', 'admin.roles.manage'],
        'admin/online' => ['Online now', 'fa-circle-dot', 'admin.online.view'],
        'admin/audit'  => ['Activity log', 'fa-timeline', 'admin.audit.view'],
    ]],
    ['setup', 'Setup', 'fa-gears', 'Company, charges and connections', [
        'config/settings'     => ['Company settings', 'fa-sliders', 'config.settings.manage'],
        'config/bill-types'   => ['Charges & tariffs', 'fa-tag', 'config.billtypes.manage'],
        'config/lists'        => ['Dropdown lists', 'fa-list-ul', 'config.lookups.manage'],
        'config/integrations' => ['Connections', 'fa-link', 'config.integrations.manage'],
    ]],
];
/** Detail pages (not in the panel) => [section key, permission] */
const NAV_DETAIL = [
    'property/property' => ['estates', 'property.properties.view'], 'property/unit' => ['estates', 'property.properties.view'], 'property/party' => ['estates', 'property.parties.view'],
    'property/document' => ['estates', 'property.properties.view'],
    'billing/lease' => ['rent', 'billing.leases.view'], 'billing/lease-new' => ['rent', 'billing.leases.manage'], 'billing/invoice' => ['rent', 'billing.invoices.view'], 'billing/invoice-edit' => ['rent', 'billing.invoices.create'],
    'finance/remittance' => ['money', 'finance.remittances.manage'], 'finance/statement' => ['money', 'finance.statements.view'], 'finance/payment' => ['money', 'finance.payments.view'],
    'crm/ticket' => ['care', 'crm.tickets.view'], 'sales/lead' => ['sales', 'sales.leads.manage'], 'shortstay/booking' => ['stays', 'shortstay.view'], 'shortstay/listing' => ['stays', 'shortstay.manage'],
    'reports/view' => ['insights', 'reports.view'], 'comms/campaign' => ['messages', 'comms.send'], 'dashboard/profile' => ['home', 'dashboard.view'], 'dashboard/search' => ['home', 'dashboard.view'],
    'admin/user' => ['team', 'admin.users.manage'],
];
function route_meta(string $r): ?array {
    foreach (NAV as [$key, $label, $icon, $hint, $items]) if (isset($items[$r])) return ['label' => $items[$r][0], 'icon' => $items[$r][1], 'perm' => $items[$r][2], 'section' => $key];
    return isset(NAV_DETAIL[$r]) ? ['label' => null, 'icon' => null, 'perm' => NAV_DETAIL[$r][1], 'section' => NAV_DETAIL[$r][0]] : null;
}
/** Sections the signed-in user can see, with their visible pages. */
function nav_for_user(): array {
    $out = [];
    foreach (NAV as [$key, $label, $icon, $hint, $items]) {
        $vis = array_filter($items, fn($it) => can($it[2]));
        if ($vis) $out[$key] = ['label' => $label, 'icon' => $icon, 'hint' => $hint, 'items' => $vis];
    }
    return $out;
}
