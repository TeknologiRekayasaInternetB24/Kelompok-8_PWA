<?php

return [
    // Short cache for menu data displayed on the public homepage.
    'daily_menu_ttl_seconds' => (int) env('MENU_DAILY_CACHE_TTL', 180),
    'categories_ttl_seconds' => (int) env('MENU_CATEGORIES_CACHE_TTL', 600),
];
