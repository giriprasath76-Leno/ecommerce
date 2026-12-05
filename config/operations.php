<?php

return [
    'high_value_approval_threshold' => (string) env('HIGH_VALUE_DISPATCH_THRESHOLD', '50000.00'),
    'notification_max_attempts' => (int) env('NOTIFICATION_MAX_ATTEMPTS', 3),
    'simulate_notification_outage' => (bool) env('SIMULATE_NOTIFICATION_OUTAGE', false),
];
