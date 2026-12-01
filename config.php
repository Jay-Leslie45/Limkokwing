<?php
// ---------------------------------------------------------------
// Application configuration
// ---------------------------------------------------------------

// Supabase (find both in Project Settings > API)
// Keep the service role key in the server environment, never in source control.
define('SUPABASE_URL', getenv('SUPABASE_URL') ?: 'https://dypjfzpzwsqxnudzrcbm.supabase.co');
define('SUPABASE_SERVICE_KEY', getenv('SUPABASE_SERVICE_KEY') ?: '');
define('USERS_TABLE', 'web_users');

date_default_timezone_set('UTC');

// Site details
define('SITE_NAME', 'AJS Consultancy and Logistics');

// Footer details: (c) [First] [Last], [Program], [Semester], [ID], [Year]
define('FOOTER_FIRST_NAME', 'Leslie');
define('FOOTER_LAST_NAME', 'Sandy');
define('FOOTER_PROGRAM', 'BSEM');
define('FOOTER_SEMESTER', 'Semester 5');
define('FOOTER_STUDENT_ID', '905005945');
define('FOOTER_YEAR', '2026');

// Site logo
define('LOGO_PATH', 'assets/img/ajs-logo.jpeg');
