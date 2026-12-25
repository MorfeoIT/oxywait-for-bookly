# OxyWait – Waiting List for Bookly

A waiting list for the customers Bookly has to turn away, shown at the moment
they cannot find a free slot and not before.

Free, with no paid edition. Part of the [OxyWP](https://oxywp.com/) plugin family:
the product page is
[oxywp.com/plugins/oxywait-for-bookly](https://oxywp.com/plugins/oxywait-for-bookly/).

![The requests in the dashboard, with who is still to be contacted](.github/requests.png)

Installable zip: [Releases](https://github.com/MorfeoIT/oxywait-for-bookly/releases/latest). WordPress 6.0+, Bookly, PHP 7.4+.

## Identity

Everything is prefixed, and the prefix is the same everywhere:

| Thing | Value |
| --- | --- |
| Slug, text domain | `oxywait-for-bookly` |
| Constants | `OXYWAIT_VERSION`, `OXYWAIT_FILE`, `OXYWAIT_DIR`, `OXYWAIT_URL`, `OXYWAIT_TABLE` |
| Classes | `OxyWait_DB`, `OxyWait_Bookly`, `OxyWait_Ajax`, `OxyWait_Shortcode`, `OxyWait_Mailer`, `OxyWait_Admin` |
| Table | `{prefix}oxywait_entries` |
| Options | `oxywait_notify_email`, `oxywait_email_subject`, `oxywait_inject_enabled`, `oxywait_intro_text`, `oxywait_button_label`, `oxywait_back_label`, `oxywait_time_selector` |
| Shortcode | `[oxywait_waitlist]` |
| AJAX actions | `oxywait_get_services`, `oxywait_get_staff`, `oxywait_submit` |
| Nonce | `oxywait_nonce` |
| JS globals | `OXYWAIT`, `OXYWAIT_INJECT` |
| CSS classes | `.oxywait-*` |
| Filters | `oxywait_email_recipients`, `oxywait_email_subject`, `oxywait_email_message`, `oxywait_email_headers` |
| Action | `oxywait_request_stored` |

## Layout

    oxywait-for-bookly.php        bootstrap, defaults, activation
    uninstall.php                 drops the table and EVERY option
    includes/
      class-oxywait-db.php        the table
      class-oxywait-bookly.php    read-only access to Bookly's tables
      class-oxywait-ajax.php      the three front-end endpoints
      class-oxywait-shortcode.php the form markup and the assets
      class-oxywait-mailer.php    the notification email
      class-oxywait-admin.php     the requests list and the settings
    assets/css/style.css
    assets/js/waitlist.js         category → service → staff, and submit
    assets/js/inject.js           puts the button on Bookly's time step
    languages/                    .pot, it_IT .po and compiled .mo
    readme.txt                    wordpress.org format — the SOURCE of the changelog

## Development

There is no build step and no Composer. Every PHP file must compile on every
version the header declares, from 7.4 up; CI checks that on each push:

```bash
find . -name '*.php' -print0 | xargs -0 -n1 php -l
```

`readme.txt` is the source of the changelog, and `Tested up to:` says the
WordPress version the plugin was really tried on, not the latest release.

## Licence

GPL-2.0-or-later.

OxyWait is not affiliated with, endorsed by or sponsored by Bookly or its
authors. "Bookly" is a trademark of its respective owner and is used only to
say which plugin this one works with.
