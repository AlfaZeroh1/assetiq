<?php
$title = 'Message templates';
$subtitle = 'The wording Asset IQ uses for bills, receipts, reminders and invitations, plus your own. Drop in {{first_name}}, {{balance|money}}, {{unit_no}} and more.';
echo render_crud('templates', [], ['title' => 'Templates']);
