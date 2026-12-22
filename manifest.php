<?php
return [
    'pluginVersion' => 'v1.0.3',
    'pluginName' => 'zenX Google Reviews',
    'pluginDescription' => 'Google Reviews in one place: homepage Google reviews section settings, testimonials, Google Customer Reviews shop widget badge, and checkout-success survey opt-in. Managed from Configuration > zenX Google Reviews.',
    'pluginAuthor' => 'zenX',
    'pluginId' => 0,
    'zcVersions' => ['v2.2.0', 'v2.2.1', 'v2.2.2'],
    'changelog' => 'v1.0.3 2026-12-21: admin page layout cleanup only (tabs, cards/badges, search, expand/collapse, sticky save with unsaved-changes warning, dark/light) — no settings, data or review behavior changes. v1.0.2 2026-12-17: installer migrates any legacy plugin registration, version history, admin page/profile access and stored set_function references, preserving configuration keys, tables, settings and all merchant data. v1.0.2 2026-12-17 — fallback own Google reviews badge (dismissible, cached rating) since Google shop widget does not render without Merchant Center store-quality eligibility; badge mode setting fallback/google/both.',
    'github_repo' => '',
    'pluginGroups' => [],
];
