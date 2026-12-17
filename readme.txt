=== WP Site Speed Doctor ===
Contributors: itsdarshanpatel
Tags: performance, speed, optimization, database, site health
Requires at least: 5.8
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Free, read-only speed and health check for WordPress: PHP, caching, database bloat, images, plugins, cron and front end assets, with a score and clear fixes.

== Description ==

A read-only check of the server, database, content and front end for speed problems. It changes nothing on your site.

Open **Tools &rarr; Speed Doctor** and press "Run the scan". You get a score from 0 to 100, every finding in plain language, and a short fix for each problem. Use "Copy report" to share the result with your developer or host.

* Read-only: nothing is changed, nothing is stored.
* No tracking, no external service for scoring, no upsells.
* Runs only when an administrator presses the button.

Built by [Darshan Patel](https://itsdarshanpatel.com), WordPress developer.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`, or install the zip from Plugins &rarr; Add New &rarr; Upload.
2. Activate the plugin.
3. Go to Tools &rarr; Speed Doctor and run the scan.

== Frequently Asked Questions ==

= Does it change my site? =
No. Every check only reads information.

= Does it send data anywhere? =
No scan results leave your site. The security scanner compares core files with checksums fetched from api.wordpress.org; the other plugins only request your own pages from your own server.

= Who can run it? =
Administrators (the manage_options capability).

== Changelog ==

= 1.0.0 =
* First release.
