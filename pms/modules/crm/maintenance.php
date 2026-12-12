<?php
$title = 'Planned upkeep';
$subtitle = 'Jobs that come round on a schedule — lifts, pumps, fumigation, generators. Asset IQ opens the request on the day it falls due';
$due = (int)val("SELECT COUNT(*) FROM crm_maintenance_schedules WHERE is_active = 1 AND next_due_date <= CURDATE()");
$actions = '<button class="ny-btn-accent" data-action="' . e(url('api.php', ['r' => 'crm/run-maintenance'])) . '" data-confirm="Raise requests for every schedule that is due now?" data-icon="question"><i class="fa-solid fa-play"></i>Raise due requests' . ($due ? ' (' . $due . ')' : '') . '</button>';
echo render_crud('maintenance', [], ['title' => 'Schedules', 'empty' => 'Add schedules like "Lift service every 90 days".']);
