<?php

/**
 * Magento's deployment configuration for the CI job without a database: only Magento's caches, switched on
 *
 * Without an app/etc/env.php, all of Magento's caches are off, so every scenario reads and merges the whole DI
 * configuration again: the application suite then takes minutes instead of seconds. The extension keeps the caches in
 * its cache folder, as files.
 */
return [
    'cache_types' => [
        'config' => 1,
        'layout' => 1,
        'block_html' => 1,
        'collections' => 1,
        'reflection' => 1,
        'db_ddl' => 1,
        'compiled_config' => 1,
        'eav' => 1,
        'customer_notification' => 1,
        'config_integration' => 1,
        'config_integration_api' => 1,
        'graphql_query_resolver_result' => 1,
        'full_page' => 1,
        'config_webservice' => 1,
        'translate' => 1,
    ],
];
