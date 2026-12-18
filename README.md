# Speedwright Speed Doctor

Free, read-only WordPress plugin that finds what is slowing a site down: server, database, content and front end.

**Download:** [speedwright-speed-doctor.zip](./speedwright-speed-doctor.zip) (click the file, then "Download raw file"). Then in WordPress go to Plugins, Add New, Upload Plugin.

## What it checks

- PHP version, OPcache, memory, object cache, page cache
- Autoloaded options (and the biggest ones), database size, MyISAM tables, expired transients
- Post revisions, trash and spam, oversized images
- Plugin count and overdue WP-Cron events
- Home page response time, compression, cache headers, scripts and styles per plugin

## Safe by design

- Read-only: it never changes your site and stores nothing
- Runs only when an administrator presses the button (Tools, then the plugin's page)
- Every check is isolated, so one failing check cannot break the page
- Score from 0 to 100 plus a "Copy report" button to share with your developer or host

## Requirements

WordPress 5.8+, PHP 7.4+.

## Source

The plugin source is in this repository: main file, `includes/framework.php` (page, scoring, report) and `includes/checks.php` (the checks). License: GPLv2 or later.

Built by [Darshan Patel](https://itsdarshanpatel.com), WordPress developer.
