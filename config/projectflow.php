<?php

return [
    // Short-lived, per-user dashboard payload cache. Zero disables it.
    'dashboard_cache_seconds' => (int) env('PROJECTFLOW_DASHBOARD_CACHE_SECONDS', 20),
];
