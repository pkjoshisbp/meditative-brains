<?php

return [
    'meta_pixel_id' => env('META_PIXEL_ID'),
    'ga4_measurement_id' => env('GA4_MEASUREMENT_ID'),
    'meta_capi_access_token' => env('META_CAPI_ACCESS_TOKEN'),
    'meta_graph_version' => env('META_GRAPH_VERSION', 'v26.0'),
    'meta_test_event_code' => env('META_TEST_EVENT_CODE'),
    'cookie_days' => (int) env('MARKETING_COOKIE_DAYS', 365),
];
