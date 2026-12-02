<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Boost Master Switch
    |--------------------------------------------------------------------------
    */

    'enabled' => env('BOOST_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Boost Project Rules
    |--------------------------------------------------------------------------
    */

    'rules' => [
        'enabled' => env('BOOST_RULES_ENABLED', true),
        'scoped_guidelines' => env('BOOST_RULES_SCOPED_GUIDELINES', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Excluded Guidelines & Skills
    |--------------------------------------------------------------------------
    */

    'guidelines' => [
        'exclude' => [],
    ],

    'skills' => [
        'exclude' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Boost Executables Paths (delegated to ./apprun wrapper)
    |--------------------------------------------------------------------------
    */

    'executable_paths' => [
        'php' => env('BOOST_PHP_EXECUTABLE_PATH', './apprun php'),
        'composer' => env('BOOST_COMPOSER_EXECUTABLE_PATH', './apprun composer'),
        'npm' => env('BOOST_NPM_EXECUTABLE_PATH', './apprun npm'),
        'vendor_bin' => env('BOOST_VENDOR_BIN_EXECUTABLE_PATH', './apprun bin '),
        'current_directory' => env('BOOST_CURRENT_DIRECTORY_EXECUTABLE_PATH'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Boost Browser Logs Watcher
    |--------------------------------------------------------------------------
    */

    'browser_logs_watcher' => env('BOOST_BROWSER_LOGS_WATCHER', true),

    'browser_logs_middleware_groups' => [
        'web',
    ],

    'browser_log_levels' => explode(',', (string) env('BOOST_BROWSER_LOG_LEVELS', 'error,warning,info,debug')),

];
