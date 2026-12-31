=== OxyWait – Waiting List for Bookly ===
Contributors: oxysoft
Tags: bookly, waiting list, waitlist, appointments, booking
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A waiting list for the customers Bookly has to turn away. Shown at the moment they cannot find a free slot, not before.

== Description ==

Every booking site loses the same customers: the ones who open the calendar, find nothing that suits them, and close the tab. Bookly never hears from them again, and neither do you.

OxyWait catches exactly those people. When Bookly reaches the date and time screen, a button appears under its **Back** button — and only there. Click it and a short form opens: category, service and staff member are read live from Bookly, plus a name and a phone number. The request is stored on your site and emailed to the staff member the customer picked.

= Only where it makes sense =

The timing is the whole point. Somebody who has just landed on your booking page has not failed to find a date yet; offering them a waiting list at that moment is noise, and it makes the booking form look broken.

So the offer appears on the time step and nowhere else — including the case where Bookly says there is nothing available at all, which is precisely the situation a waiting list exists for. Leave that step and everything disappears again.

= The email goes to the right person =

Not to a shared inbox nobody owns. It goes to the staff member the customer chose, because that is the person who knows when they will next have a slot free. If Bookly holds no email address for them, the request falls back to an address you set — a request nobody receives is the same as no request at all.

= What it does not do =

* It never writes into Bookly. It reads categories, services and staff, and that is all. Installing it on a site that is already taking real appointments changes nothing about the bookings you have.
* It sends your data nowhere. No telemetry: the requests are rows in your own database. The one request the plugin makes is to oxywp.com, to ask whether a newer version exists ("External services" below says what is asked and how to switch it off).
* It does not schedule anything by itself. OxyWait collects the people who are waiting and tells the right person about them — deciding who gets the slot that just opened stays with a human being.

= Where it came from =

This plugin was written for a medical centre near Ferrara, Italy, and has been running on their live Bookly booking site since June 2026. It is published here because the problem is not theirs alone.

OxyWait is not affiliated with, endorsed by or sponsored by Bookly or its authors. "Bookly" is used only to say which plugin this one works with.

== Installation ==

1. Install and activate the plugin. The waiting list table is created on activation.
2. Put the shortcode `[oxywait_waitlist]` on the page that holds your Bookly form. An Elementor Shortcode widget or a block both work.
3. Go to **Waiting List → Settings** and check the fallback email address.

Your Bookly form can be the classic one or the modern search form; the shortcode goes on the same page either way.

= Settings worth a look =

* **Fallback email address** — used only when the chosen staff member has no email in Bookly.
* **Button text** and **Intro sentence** — the wording your customers read.
* **Bookly's "Back" button text** — set it to match the language your Bookly form is in, so the new button lands in the right place.
* **Time slot CSS selector** — advanced, and the one thing to change if the button never appears. See the FAQ.

== Frequently Asked Questions ==

= Does it need Bookly? =

Yes. OxyWait reads Bookly's categories, services and staff. Without Bookly there is nothing to build a waiting list for, and the shortcode says so to administrators only — visitors see nothing.

= Does it modify my bookings? =

No. It only reads from Bookly, and writes to a table of its own.

= The button does not appear on the time step. =

Bookly's markup changes between versions and themes, so OxyWait recognises the time slots with a CSS selector you can change. Open your booking form, get to the time step, right-click a time slot and inspect it, then put its class into **Waiting List → Settings → Time slot CSS selector**. Several selectors can be separated by commas.

If the button appears but in an odd place, the **Back** button wording is what positions it: set that setting to the exact text Bookly shows on your site.

= My site is not in English. =

The plugin ships with an Italian translation and is ready for any other language. Two settings hold text your customers read — the button and the intro sentence — and both are yours to write in your own words.

= No email arrives. =

OxyWait sends with WordPress's own `wp_mail()`. Plenty of hosts do not deliver it reliably: install an SMTP plugin and the problem goes away. The request itself is stored before the email is attempted, so nothing is ever lost because mail failed.

= Can I export the requests? =

Not yet — today you read them in **Waiting List** and phone people from there. It is the most requested next step and it is on the roadmap.

= What happens if I delete the plugin? =

Deleting it from the Plugins screen drops the table and every request in it, permanently. Updating the plugin by overwriting its files does not touch your data.

== Screenshots ==

1. The button on Bookly's time step, under **Back** — the only place the waiting list is offered.
2. The form: category, service and staff member come from Bookly.
3. The requests in the dashboard, with who is still to be contacted.
4. The settings screen.

== External services ==

This plugin is not in the WordPress.org directory, so it asks the site it is distributed from, oxywp.com, whether a newer version exists.

* What is requested: one small file, https://oxywp.com/downloads/oxywait-for-bookly.json, when WordPress checks for updates (about twice a day) and when you open the Updates screen. When you choose to update, the new package is downloaded from the same site and compared with its published checksum before it is installed.
* What is sent: the plugin's name and version, in the User-Agent of the request. Nothing about your site: no address, no email, no usage data. As with any request, the server sees the IP address it comes from.
* How to switch it off: add `define( 'OXYWP_DISABLE_UPDATE_CHECKS', true );` to wp-config.php. The plugin then asks nothing at all, and new versions are installed by hand.

oxywp.com is run by Oxysoft. Privacy policy: https://oxywp.com/privacy.html

== Changelog ==

= 1.0.1 =
* Updates arrive on their own. This plugin is not in the WordPress.org directory, so until now a site was never told that a new version existed: from this one on WordPress shows it on the Plugins screen like any other update, and the package is checked against its published checksum before it is installed. "External services" below says exactly what is asked and how to switch it off.
* The public form accepts at most ten requests in ten minutes from the same address. The form is open to anybody and every request is an email to a member of staff; the number can be changed, or the ceiling switched off, with the `oxywait_submit_limit` filter. The address itself is never stored.
* When Bookly says that no time is available, the button now appears whatever the language of the site. That case was recognised by Bookly's sentence, which had to match word for word, and the English one did not; it is now recognised by the box Bookly draws.
* Tested with WordPress 7.2 and Bookly 29.3.

= 1.0.0 =
* First public release.
* Waiting list form with category, service and staff member read live from Bookly.
* Shown only on Bookly's time step, including when Bookly reports no availability.
* Email to the chosen staff member, with a fallback address when Bookly holds none.
* Dashboard list of requests with a to-contact / contacted status.
* Settings for the button text, the intro sentence, the time slot selector and the "Back" button wording.
* Italian translation included.

== Upgrade Notice ==

= 1.0.0 =
First public release.
