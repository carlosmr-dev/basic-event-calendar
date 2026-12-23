=== Basic Event Calendar ===
Contributors: carlosmr96
Donate link: https://www.paypal.me/carlosmr96/5
Tags: events, calendar, agenda
Requires at least: 6.0
Tested up to: 7.2
Stable tag: 1.0.1
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show upcoming events or a monthly calendar with registration links.

== Description ==

Use [cmr_events view="month"] for a Monday-first month grid. Default is upcoming sessions. One entry per session, in site time. Change status to draft to remove a date. Duplicate via the row action. No ticketing. Use [cmr_events] on a page. Optional topic (taxonomy slug) and limit (1–50, default 12).

== Installation ==

1. Upload the individual ZIP under Plugins > Add New on a staging site.
2. Activate the plugin. See Description for usage.

== Frequently Asked Questions ==

= What happens when I deactivate the plugin? =

Your content and settings are retained. Remove any shortcodes from published pages before deactivation.

= Can I use this on a multisite network? =

This version is intended for individual sites. Network-wide activation is not supported.

== Changelog ==

= 1.0.1 =
* Use native translation discovery on WordPress 6.8 and later.
* Validate public filters through WordPress and avoid full result counts for pagination.
* Share the date filter and sort clause for agenda and calendar views.

= 1.0.0 =
* First release. Includes English and Spanish interface strings.
