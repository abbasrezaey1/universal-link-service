<?php

/**
 * Copy this file to config.php on the server and edit values.
 * Use the same database name / user / password as in your hosting panel.
 */
return [
    'db_host' => 'localhost',
    'db_name' => 'smalink',
    'db_user' => 'smalink',
    'db_pass' => 'change-me',

    /**
     * If true: shows caught exceptions on screen, turns on PHP display_errors, and prints fatal errors
     * at shutdown (when possible). Set false in production. Does not fix parse errors inside config.php
     * itself — use hosting "Errors" log or run: php -l config.php
     */
    'debug' => false,

    /** No trailing slash. Must match how visitors open your site (http or https). */
    'site_url' => 'http://shorter.asindex.org',
    /** Host only, no scheme — used in the footer. */
    'site_host' => 'shorter.asindex.org',
];
