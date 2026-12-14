<?php
return [
    // Research estimate workflow explicitly disclosed to student and driver.
    'enabled' => env('AI_PRICING_ENABLED', true),
    'quote_ttl_minutes' => 30,
    'maximum_period_days' => 366,
];
