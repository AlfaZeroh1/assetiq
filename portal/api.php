<?php
/** Portal AJAX endpoint: api.php?r=action — every action is scoped to the signed-in owner / tenant. */
define('NY_APP', 'portal');
require __DIR__ . '/core/bootstrap.php';
require __DIR__ . '/lib/portal.php';
set_exception_handler(function (Throwable $e) {
    if ($e instanceof ValidationError) json_fail($e->getMessage(), 422, $e->errors);
    if ($e instanceof RuntimeException && !($e instanceof PDOException)) json_fail($e->getMessage(), 400);
    error_log('[resident app api] ' . $e);
    json_fail(config('app.env') === 'production' ? 'Something went wrong — please try again.' : $e->getMessage(), 500);
});
$me = require_portal(); $pid = (int)$me['id'];
if (is_post()) verify_csrf();
$r = preg_replace('#[^a-z0-9/_-]#', '', strtolower((string)($_GET['r'] ?? '')));

$A = [
    'dashboard/theme' => function () use ($me) { $t = in_array(input('theme'), ['light', 'dark', 'system'], true) ? input('theme') : 'system'; q("UPDATE prt_accounts SET theme = ? WHERE id = ?", [$t, $me['account_id']]); json_ok(); },
    'dashboard/counts' => fn() => json_ok(['notifications' => portal_unread($GLOBALS['pid']), 'online' => 0]),
    'install-mark' => function () use ($me) { if (!$me['app_installed_at']) { q("UPDATE prt_accounts SET app_installed_at = NOW() WHERE id = ?", [$me['account_id']]); audit('portal', 'install', 'party', $me['id'], 'Installed the resident app as an app (' . input('mode') . ')'); } json_ok(); },
    'read-notifications' => function () use ($pid) {
        if ($id = input_int('id')) q("UPDATE prt_notifications SET read_at = NOW() WHERE id = ? AND party_id = ?", [$id, $pid]);
        else q("UPDATE prt_notifications SET read_at = NOW() WHERE party_id = ? AND read_at IS NULL", [$pid]);
        json_ok([], 'Marked as read.');
    },
    /* ---------- payments ---------- */
    'invoice-status' => function () use ($pid) { $i = my_invoice($pid, (string)input('invoice')); if (!$i) json_fail('Not found', 404); $k = 'paid_' . $i['id']; $prev = $_SESSION[$k] ?? (float)$i['amount_paid']; $_SESSION[$k] = $prev; json_ok(['balance' => (float)$i['balance'], 'paid_more' => (float)$i['amount_paid'] > $prev + 0.004]); },
    'pay-stk' => function () use ($pid, $me) {
        if (!setting('portal_allow_stk', true)) json_fail('M-Pesa payments are switched off.');
        $inv = my_invoice($pid, (string)input('invoice')); if (!$inv || (float)$inv['balance'] <= 0) json_fail('This bill has nothing to pay.');
        $phone = normalize_phone((string)input('phone')); if (!$phone || !preg_match('/^\+2547\d{8}$|^\+2541\d{8}$/', $phone)) throw new ValidationError(['phone' => 'Enter a Safaricom number, e.g. 0712 345 678.']);
        $amt = (float)input_num('amount', (float)$inv['balance']); if ($amt < 1 || $amt > (float)$inv['balance'] + 0.5) throw new ValidationError(['amount' => 'Amount must be between 1 and ' . money($inv['balance']) . '.']);
        if (!rate_limit('stk:' . $pid, 5, 300)) json_fail('Too many payment prompts — wait a few minutes.');
        $_SESSION['paid_' . $inv['id']] = (float)$inv['amount_paid'];
        $ref = $inv['unit_no'] ?: $inv['invoice_no'];
        $r = mpesa_stk_push($phone, $amt, $ref, 'Inv ' . $inv['invoice_no']);
        invoice_event((int)$inv['id'], 'reminder', 'M-Pesa prompt sent to ' . $phone . ' from the resident app for ' . money($amt));
        if (!empty($r['simulated'])) {
            $res = ingest_gateway_txn('mpesa', ['transaction_id' => 'S' . strtoupper(random_code(9, 'ABCDEFGHJKLMNPQRSTUVWXYZ0123456789')), 'transaction_type' => 'STK (simulated)', 'amount' => $amt, 'payer_name' => strtoupper($me['display_name']), 'payer_phone' => $phone,
                'bill_ref' => $inv['lease_no'] ?: $ref, 'account_id' => (int)val("SELECT id FROM fin_accounts WHERE integration_code = 'mpesa_main' LIMIT 1") ?: null, 'simulated' => 1]);
            // make sure it lands on this bill first
            $p = $res['payment'] ?? null;
            if ($p && (float)$p['unallocated_amount'] > 0) payment_auto_allocate((int)$p['id']);
            json_ok(['simulated' => true, 'phone' => $phone], 'Simulated M-Pesa payment of ' . money($amt) . ' received — receipt ' . ($p['receipt_no'] ?? '') . '.');
        }
        json_ok(['simulated' => false, 'phone' => $phone, 'checkout' => $r['CheckoutRequestID'] ?? null], 'Prompt sent.');
    },
    'pay-card' => function () use ($pid, $me) {
        if (!setting('portal_allow_card', true)) json_fail('Card payments are switched off.');
        $inv = my_invoice($pid, (string)input('invoice')); if (!$inv || (float)$inv['balance'] <= 0) json_fail('This bill has nothing to pay.');
        $back = rtrim((string)config('app.portal_url'), '/') . '/?p=invoice&id=' . $inv['uuid'];
        $s = stripe_checkout_for_invoice($inv, $back . '&paid=1', $back);
        if (!empty($s['simulated'])) {
            ingest_gateway_txn('stripe', ['transaction_id' => 'pi_sim_' . strtolower(random_code(16, 'abcdefghijklmnopqrstuvwxyz0123456789')), 'transaction_type' => 'checkout.session.completed', 'amount' => (float)$inv['balance'], 'payer_name' => $me['display_name'],
                'bill_ref' => $inv['lease_no'] ?: $inv['unit_no'], 'account_id' => (int)val("SELECT id FROM fin_accounts WHERE integration_code = 'stripe_main' LIMIT 1") ?: null, 'simulated' => 1]);
            json_ok([], 'Card payment of ' . money($inv['balance']) . ' received (simulated).');
        }
        json_ok(['url' => $s['url']]);
    },
    /* ---------- requests (tickets) ---------- */
    'ticket-create' => function () use ($pid, $me) {
        $d = validate($_POST, ['category_id' => 'required', 'subject' => 'required|min:4', 'description' => 'required|min:5']);
        $units = my_units($pid); $unitId = input_int('unit_id');
        if ($unitId && !isset($units[$unitId])) json_fail('Choose one of your houses.');
        if (!rate_limit('ticket:' . $pid, 10, 3600)) json_fail('You have raised many requests in the last hour — please wait.');
        $propId = $unitId ? (int)$units[$unitId]['pid'] : (my_property_ids($pid)[0] ?? null);
        $att = save_upload('photo', 'tickets', ['image/jpeg', 'image/png', 'image/webp', 'application/pdf']) ?? save_data_url((string)input('photo_data', ''), 'tickets');
        $t = ticket_create(['category_id' => (int)$d['category_id'], 'subject' => $d['subject'], 'description' => $d['description'], 'party_id' => $pid, 'unit_id' => $unitId, 'property_id' => $propId,
            'priority' => in_array(input('priority'), ['low', 'medium', 'high', 'urgent'], true) ? input('priority') : 'medium', 'source' => 'portal', 'access_permission' => in_array(input('access_permission'), ['anytime', 'with_notice', 'accompanied'], true) ? input('access_permission') : 'with_notice',
            'preferred_time' => input('preferred_time'), 'attachment_path' => $att], 'portal', $pid);
        json_ok(['redirect' => portal_page('ticket', ['id' => $t['uuid']])], 'Request ' . $t['ticket_no'] . ' sent — we\'ll keep you posted here.');
    },
    'ticket-reply' => function () use ($pid) {
        $t = one("SELECT * FROM crm_tickets WHERE uuid = ? AND party_id = ?", [(string)input('ticket'), $pid]); if (!$t) json_fail('Not found', 404);
        if (in_array($t['status'], ['closed', 'cancelled'], true)) json_fail('This request is closed — raise a new one if you need more help.');
        $att = save_upload('photo', 'tickets', ['image/jpeg', 'image/png', 'image/webp', 'application/pdf']);
        $status = input('reopen') && $t['status'] === 'resolved' ? 'in_progress' : null;
        ticket_add_update((int)$t['id'], trim((string)input('body', '')), false, $status, 'portal', $pid, $att);
        json_ok([], 'Sent.');
    },
    'ticket-rate' => function () use ($pid) {
        $t = one("SELECT * FROM crm_tickets WHERE uuid = ? AND party_id = ?", [(string)input('ticket'), $pid]); if (!$t) json_fail('Not found', 404);
        $r = (int)input_int('rating'); if ($r < 1 || $r > 5) throw new ValidationError(['rating' => 'Choose 1–5 stars.']);
        update('crm_tickets', ['rating' => $r, 'rating_comment' => mb_substr((string)input('comment', ''), 0, 255) ?: null, 'status' => $t['status'] === 'resolved' ? 'closed' : $t['status'], 'closed_at' => $t['status'] === 'resolved' ? date('Y-m-d H:i:s') : $t['closed_at']], 'id = :id', ['id' => $t['id']]);
        ticket_add_update((int)$t['id'], 'Customer rated the service ' . $r . '/5' . (input('comment') ? ': ' . input('comment') : ''), true, null, 'portal', $pid);
        json_ok([], 'Thank you for your feedback!');
    },
    /* ---------- self meter reading ---------- */
    'submit-reading' => function () use ($pid) {
        $m = one("SELECT * FROM prpt_meters WHERE id = ? AND status = 'active'", [input_int('meter_id')]); if (!$m) json_fail('Meter not found.');
        $units = my_units($pid); if (!isset($units[$m['unit_id']]) || !array_intersect($units[$m['unit_id']]['rel'], ['tenant', 'resident'])) json_fail('You can only read meters in a home you live in.');
        $v = input_num('reading'); if ($v === null) throw new ValidationError(['reading' => 'Enter the reading.']);
        $prev = meter_last_reading((int)$m['id']); if ($v < $prev) throw new ValidationError(['reading' => 'Lower than the last reading (' . num($prev, 2) . ').']);
        $photo = save_data_url((string)input('photo_data', ''), 'readings') ?? save_upload('photo', 'readings', ['image/jpeg', 'image/png', 'image/webp']);
        if (!$photo) throw new ValidationError(['photo' => 'Add a photo of the meter.']);
        insert('prpt_meter_readings', ['meter_id' => $m['id'], 'unit_id' => $m['unit_id'], 'reading_date' => date('Y-m-d'), 'previous_reading' => $prev, 'current_reading' => $v, 'consumption' => round(($v - $prev) * (float)$m['multiplier'], 3), 'photo_path' => $photo, 'source' => 'portal', 'status' => 'pending', 'notes' => 'Submitted by resident']);
        staff_notify_perm('property.readings.approve', 'reading', 'Resident submitted a meter reading', $units[$m['unit_id']]['unit_no'] . ' · ' . num($v, 2), 'fa-gauge', page('property/readings', ['tab' => 'pending']));
        audit('portal', 'reading', 'meter', $m['id'], 'Resident reading ' . num($v, 2));
        json_ok([], 'Thanks! Your reading was sent for verification.');
    },
    /* ---------- profile ---------- */
    'profile' => function () use ($pid, $me) {
        $email = strtolower(trim((string)input('email', $me['email'])));
        if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new ValidationError(['email' => 'Enter a valid email.']);
        if ($email && val("SELECT 1 FROM prpt_parties WHERE email = ? AND id <> ? AND deleted_at IS NULL", [$email, $pid])) throw new ValidationError(['email' => 'This email is used by another account.']);
        $row = ['email' => $email ?: null, 'phone' => normalize_phone(input('phone')) ?? nullable(input('phone')), 'alt_phone' => nullable(input('alt_phone')), 'preferred_channel' => in_array(input('preferred_channel'), ['email', 'sms', 'whatsapp', 'portal'], true) ? input('preferred_channel') : 'email',
            'postal_address' => nullable(input('postal_address')), 'occupation' => nullable(input('occupation')), 'employer' => nullable(input('employer')), 'next_of_kin_name' => nullable(input('next_of_kin_name')), 'next_of_kin_phone' => nullable(input('next_of_kin_phone')), 'next_of_kin_relation' => nullable(input('next_of_kin_relation'))];
        $old = one("SELECT * FROM prpt_parties WHERE id = ?", [$pid]); update('prpt_parties', $row, 'id = :id', ['id' => $pid]);
        audit('portal', 'update', 'party', $pid, 'Updated own contact details in the portal', $old, $row);
        json_ok([], 'Profile saved.');
    },
    'password' => function () use ($me) {
        $a = one("SELECT * FROM prt_accounts WHERE id = ?", [$me['account_id']]);
        if (!password_verify((string)($_POST['current'] ?? ''), (string)$a['password_hash'])) throw new ValidationError(['current' => 'Current password is wrong.']);
        $pw = (string)($_POST['password'] ?? ''); if (strlen($pw) < 8 || !preg_match('/\d/', $pw)) throw new ValidationError(['password' => 'At least 8 characters including a number.']);
        if ($pw !== ($_POST['password2'] ?? '')) throw new ValidationError(['password2' => 'Passwords do not match.']);
        q("UPDATE prt_accounts SET password_hash = ? WHERE id = ?", [password_hash($pw, PASSWORD_DEFAULT), $a['id']]); audit('portal', 'password', 'party', $me['id'], 'Changed resident app password');
        json_ok([], 'Password changed.');
    },
];
if (!isset($A[$r])) json_fail('Unknown action.', 404);
$A[$r]();
json_ok();
