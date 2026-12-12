<?php
/** Portal-only data helpers (the shared engines live in /core, identical to the PMS). */

/** Billing accounts I am on (tenant, co-tenant, occupant, payer, owner of an owner-occupied home…) */
function my_leases(int $pid, bool $liveOnly = false): array {
    return all("SELECT l.*, lp.role, lp.is_primary, u.unit_no, u.uuid AS unit_uuid, u.unit_type, u.bedrooms, pr.name AS property, pr.id AS pid, b.code AS block_code
        FROM bln_lease_parties lp JOIN bln_leases l ON l.id = lp.lease_id JOIN prpt_units u ON u.id = l.unit_id JOIN prpt_properties pr ON pr.id = l.property_id LEFT JOIN prpt_blocks b ON b.id = u.block_id
        WHERE lp.party_id = ?" . ($liveOnly ? " AND l.status IN ('active','notice')" : '') . " ORDER BY l.status IN ('active','notice') DESC, l.start_date DESC", [$pid]);
}
/** Every unit I own or live in / rent, keyed by unit id, with my relationship(s). */
function my_units(int $pid): array {
    $out = [];
    foreach (party_owned_units($pid) as $uid => $share) $out[$uid] = ['rel' => ['owner'], 'share' => $share];
    foreach (my_leases($pid, true) as $l) {
        if ($l['role'] === 'owner' && !in_array($l['occupancy_type'], ['owner_occupied', 'owner_vacant'], true)) continue;
        $out[$l['unit_id']]['rel'][] = in_array($l['role'], ['tenant', 'co_tenant', 'occupant', 'payer'], true) ? 'tenant' : 'resident';
        $out[$l['unit_id']]['lease'] = $l;
    }
    if (!$out) return [];
    $rows = all("SELECT u.*, pr.name AS property, pr.id AS pid, pr.area, pr.address, b.code AS block_code, f.name AS floor_name FROM prpt_units u JOIN prpt_properties pr ON pr.id = u.property_id
        LEFT JOIN prpt_blocks b ON b.id = u.block_id LEFT JOIN prpt_floors f ON f.id = u.floor_id WHERE u.id IN (" . in_ints(array_keys($out)) . ") ORDER BY pr.name, u.unit_no");
    $res = [];
    foreach ($rows as $r) $res[$r['id']] = $r + ['rel' => array_values(array_unique($out[$r['id']]['rel'] ?? [])), 'share' => $out[$r['id']]['share'] ?? null, 'lease' => $out[$r['id']]['lease'] ?? null];
    return $res;
}
function is_landlord(int $pid): bool { return (bool)party_owned_units($pid); }
function my_property_ids(int $pid): array { return array_values(array_unique(array_map(fn($u) => (int)$u['pid'], my_units($pid)))); }
/** The unit (by uuid) if I'm related to it, else null. */
function my_unit(int $pid, string $uuid): ?array { foreach (my_units($pid) as $u) if ($u['uuid'] === $uuid) return $u; return null; }
function my_invoice(int $pid, string $uuid): ?array {
    return one("SELECT i.*, u.unit_no, pr.name AS property, l.lease_no FROM bln_invoices i LEFT JOIN prpt_units u ON u.id = i.unit_id JOIN prpt_properties pr ON pr.id = i.property_id LEFT JOIN bln_leases l ON l.id = i.lease_id
        WHERE i.uuid = ? AND i.party_id = ? AND i.status <> 'draft'", [$uuid, $pid]);
}
function portal_unread(int $pid): int { return (int)val("SELECT COUNT(*) FROM prt_notifications WHERE party_id = ? AND read_at IS NULL", [$pid]); }
function portal_balance_summary(int $pid): array {
    return one("SELECT COALESCE(SUM(balance),0) due, COALESCE(SUM(CASE WHEN due_date < CURDATE() THEN balance END),0) overdue, MIN(CASE WHEN balance > 0 THEN due_date END) next_due, COUNT(CASE WHEN balance > 0 THEN 1 END) open
        FROM bln_invoices WHERE party_id = ? AND status IN ('issued','partially_paid','overdue')", [$pid]) + ['credit' => (float)val("SELECT COALESCE(SUM(remaining),0) FROM fin_credits WHERE party_id = ? AND status = 'open'", [$pid])];
}
function p_money_big($v): string { return '<span class="tabular-nums">' . money($v) . '</span>'; }
function pay_methods_html(array $inv, array $me): string {
    $bal = (float)$inv['balance']; if ($bal <= 0) return '';
    $h = '<div class="ny-panel p-5 space-y-4" id="pay"><h3 class="font-bold"><i class="fa-solid fa-wallet text-accent mr-2"></i>Pay ' . money($bal) . '</h3>';
    if (setting('portal_allow_stk', true)) $h .= '<form class="pay-stk space-y-3"><input type="hidden" name="invoice" value="' . e($inv['uuid']) . '"><div class="grid grid-cols-[1fr_auto] gap-2"><input name="phone" class="ny-input" inputmode="tel" value="' . e(ltrim((string)$me['phone'], '+')) . '" placeholder="07XX XXX XXX" required>'
        . '<input name="amount" type="number" step="1" min="10" max="' . ceil($bal) . '" value="' . ceil($bal) . '" class="ny-input !w-32 text-right font-bold"></div><button class="ny-btn-accent w-full justify-center"><i class="fa-solid fa-mobile-screen-button"></i>Pay with M-Pesa</button>'
        . '<p class="text-xs text-muted">You\'ll get a prompt on your phone — enter your M-Pesa PIN to complete.</p></form>';
    if (setting('portal_allow_card', true)) $h .= '<button class="ny-btn-ghost w-full justify-center pay-card" data-invoice="' . e($inv['uuid']) . '"><i class="fa-regular fa-credit-card"></i>Pay by card</button>';
    $h .= '<div class="rounded-md bg-surface2/70 p-3 text-xs"><b>Or pay via Paybill:</b> Business no. <b>' . e(setting('paybill_number', '')) . '</b> · Account <b>' . e($inv['unit_no'] ?: $inv['invoice_no']) . '</b><br><span class="text-muted">Payments reflect automatically within a minute.</span></div></div>';
    return $h;
}
