# Onexus Turnstile

**Cloudflare Turnstile protection and login security for WordPress and popular form plugins.**

| | |
|---|---|
| Version | 3.1.0 |
| Requires WordPress | 6.0 or later |
| Requires PHP | 7.4 or later |
| License | GPLv2 or later |
| Author | Moursalin Islam (OnexusDev) |

## Contents

- [Description](#description)
- [How it works](#how-it-works)
- [Features](#features)
- [Installation](#installation)
- [Custom forms](#custom-forms)
- [WP-CLI](#wp-cli)
- [Developer hooks](#developer-hooks)
- [Recovery](#recovery)
- [External services and privacy](#external-services-and-privacy)
- [FAQ](#faq)
- [Release notes](#release-notes)
- [Developer contact](#developer-contact)

## Description

Onexus Turnstile adds Cloudflare Turnstile, a privacy-friendly CAPTCHA alternative, to your WordPress login, registration, password reset, comment, shop and contact forms. Visitors usually pass without solving a puzzle, while bots and spam submissions are stopped before they reach your site.

It is more than a CAPTCHA plugin. Alongside the Turnstile check you get a set of login security tools: lockout after failed logins, IP and country rules, a honeypot field, disposable email blocking, new-IP login alerts, a custom login address, and XML-RPC and REST user list hardening. A log and a dashboard widget show how many requests passed and how many were blocked.

Everything is managed from one settings screen at **Settings > Onexus Turnstile**, with a three-step setup wizard and a key tester so you can confirm the keys work before you log out. The plugin is translation ready and ships with a Bangla (bn_BD) translation.

## How it works

1. You create a Turnstile widget in your Cloudflare account and paste its Site Key and Secret Key into the plugin.
2. The plugin adds the Turnstile widget to every form you switched on. Whitelisted IPs and roles see no widget and are not checked.
3. When a visitor submits a form, the plugin first checks your own rules: blocked IPs, blocked countries and the hidden honeypot field.
4. It then sends the Turnstile token and the visitor's IP address to Cloudflare's siteverify endpoint. Cloudflare answers whether the visitor passed.
5. The plugin also checks that the token was issued for the same form it was submitted with, so a token from one form cannot be reused on another.
6. If the check passes, the form continues as normal. If it fails, the submission is stopped with your error message and the request is written to the log with the reason.
7. If Cloudflare cannot be reached, submissions are blocked by default. You can choose to allow them instead (less secure).

## Features

### Protected forms

- WordPress login, registration and lost password
- Comments (logged-in users can be skipped)
- WooCommerce login, registration, lost password, classic checkout and block checkout
- Contact Form 7
- Elementor Pro forms (automatic, plus an "Onexus Turnstile" form field)
- WPForms
- Gravity Forms
- Fluent Forms
- Forminator
- bbPress topics and replies
- BuddyPress registration
- Ultimate Member login, registration and password reset
- Any custom form, with a shortcode, a block and a PHP function

### Widget options

- Theme: auto, light or dark
- Size: normal, flexible or compact
- Appearance: always visible, or only when Cloudflare needs interaction
- Widget language: auto, Bangla, English or Arabic
- Your own error message

### Security

- Honeypot field that catches simple bots
- Login lockout after a chosen number of failed logins, for a chosen number of minutes
- Whitelisted IPs and CIDR ranges (IPv4 and IPv6) that skip the check
- Blocked IPs and CIDR ranges
- Blocked countries (needs the Cloudflare proxy)
- User roles that skip the check when logged in
- Disposable email blocking at registration, with a built-in list and your own extra domains
- Email alert to the user after a login from a new IP address
- Custom login URL that hides wp-login.php and wp-admin from logged-out visitors
- Disable XML-RPC
- Hide the REST API user list from visitors

### Log and statistics

- Log of blocked requests with time, form, IP address and reason
- Passed and blocked counts for today, 7 days and 30 days
- Dashboard widget with the same counts
- CSV export and one-click clear
- Automatic deletion of old entries after the number of days you choose

### Tools

- Three-step setup wizard
- Key tester that checks both keys against Cloudflare
- Settings export and import as JSON (the secret key is never exported)
- Network-wide keys on multisite, used by every site that has no keys of its own
- Keys can be set in wp-config.php
- WP-CLI commands
- Emergency off switch
- Clean uninstall: settings, log table and stored data are removed
- Translation ready, with Bangla (bn_BD) included

### Why a request was blocked

| Reason | Meaning |
|---|---|
| `blocked-ip` | The visitor's IP address is in your blocked list. |
| `blocked-country` | The visitor's country is in your blocked list. |
| `honeypot` | The hidden honeypot field was filled in, which only bots do. |
| `no-token` | The form was submitted without a Turnstile response. |
| `rejected` | Cloudflare did not accept the response. |
| `wrong-form` | The response was issued for a different form. |
| `unreachable` | Cloudflare could not be reached. |

## Installation

1. In WordPress, go to **Plugins > Add New > Upload Plugin**, choose the zip file and activate it.
2. Open **Settings > Onexus Turnstile > Setup wizard**.
3. Create a Turnstile widget in Cloudflare and paste the Site Key and Secret Key.
4. Choose the forms to protect and save.
5. Use **Test your keys** before you log out.

## Custom forms

Add the widget to your form with the shortcode or the Onexus Turnstile block:

```
[onexus_turnstile form="name"]
```

Then check the submission in PHP, using the same name:

```php
if ( ! onexus_turnstile_verify( 'name' ) ) {
	wp_die( 'Security check failed.' );
}
```

## WP-CLI

| Command | What it does |
|---|---|
| `wp onexus-turnstile status` | Show whether protection is active, the protected forms and the 30-day counts. |
| `wp onexus-turnstile disable` | Emergency switch: turn everything off. |
| `wp onexus-turnstile enable` | Turn protection and security features back on. |
| `wp onexus-turnstile set <key> <value>` | Change a setting, for example `theme` or `login_slug`. Use commas for `forms` and `allow_roles`. |
| `wp onexus-turnstile log` | Print the blocked-request log as CSV. |
| `wp onexus-turnstile export` | Print the settings as JSON, without the secret key. |

## Developer hooks

| Hook | Type | Details |
|---|---|---|
| `onexus_turnstile_bypass` | filter | `( bool $skip, string $form )` Return true to skip the widget and the check for this visitor. |
| `onexus_turnstile_result` | filter | `( bool $passed, string $form, string $reason )` Change the final result of a check. |
| `onexus_turnstile_checked` | action | `( bool $passed, string $form, string $reason )` Runs after every check. |

Keys can also be set in `wp-config.php`:

```php
define( 'ONEXUS_TURNSTILE_SITE_KEY', 'your-site-key' );
define( 'ONEXUS_TURNSTILE_SECRET_KEY', 'your-secret-key' );
```

## Recovery

If you cannot log in, add this line to `wp-config.php`:

```php
define( 'ONEXUS_TURNSTILE_DISABLE', true );
```

Or run `wp onexus-turnstile disable`. Both turn off the Turnstile check and every security feature.

## External services and privacy

This plugin relies on Cloudflare Turnstile. It loads a script from challenges.cloudflare.com on pages with a protected form, and sends the Turnstile token and the visitor's IP address to Cloudflare's siteverify endpoint (https://challenges.cloudflare.com/turnstile/v0/siteverify) to check each protected submission.

- Service: https://www.cloudflare.com/turnstile/
- Terms: https://www.cloudflare.com/website-terms/
- Privacy policy: https://www.cloudflare.com/privacypolicy/

The blocked-request log stores visitor IP addresses on your own site for the number of days you choose.

## FAQ

### Where do I get the Site Key and Secret Key?

In your Cloudflare dashboard, open Turnstile and add a widget for your domain. Cloudflare then shows both keys. The setup wizard has a button that opens that page.

### Do I need a Cloudflare account?

Yes. Turnstile is a Cloudflare service, so you need an account to create the keys. Your site does not have to use the Cloudflare proxy, except for country blocking.

### I am locked out of my site. What do I do?

Add this line to wp-config.php:

`define( 'ONEXUS_TURNSTILE_DISABLE', true );`

Or run `wp onexus-turnstile disable`. Both turn off the Turnstile check and every security feature, including the custom login URL, so you can log in at the normal address and fix the settings.

### I forgot my custom login address.

Use the emergency off switch from the previous answer. The normal wp-login.php address works again while the plugin is disabled.

### The widget does not show on a form.

Check that both keys are saved, that the form is switched on in the Forms tab, and that you are not whitelisted by IP or by role, because whitelisted visitors see no widget. For comments, logged-in users are skipped by default.

### How do I protect a custom form?

Put `[onexus_turnstile form="name"]` inside the form, or use the Onexus Turnstile block. When the form is submitted, call `onexus_turnstile_verify( 'name' )` in your PHP code and stop if it returns false. Use the same name in both places.

### Can I keep the keys out of the database?

Yes. Define `ONEXUS_TURNSTILE_SITE_KEY` and `ONEXUS_TURNSTILE_SECRET_KEY` in wp-config.php. The settings screen then shows the keys as set in wp-config.php.

### What happens if Cloudflare is down?

By default submissions are blocked, which is the safe choice. You can switch on "Allow submissions if Cloudflare cannot be reached" in the Security tab if you prefer availability.

### Why does country blocking not work?

Country blocking reads the country that the Cloudflare proxy sends with each request. Your site must be behind the Cloudflare proxy and the option "This site is behind the Cloudflare proxy" must be on.

### Does the login lockout count by user or by IP?

By IP address. After the number of failed logins you set, that IP cannot log in for the lockout time. Whitelisted IPs and roles are not locked out.

### When is the new-IP login email sent?

After a user logs in from an IP address that the plugin has not seen for that account before. The first login after you switch the option on is only remembered, not reported.

### Does it work on multisite?

Yes. Network admins can save one pair of keys under Network Admin > Settings > Onexus Turnstile. Each site can still enter its own keys, which take priority.

### What data does the plugin send and store?

It sends the Turnstile token and the visitor's IP address to Cloudflare to check each protected submission. On your own site it stores blocked requests (time, form, IP address, reason) for the number of days you choose, daily passed and blocked counts, and, if login alerts are on, the last 10 login IP addresses of each user.

### Does uninstalling remove everything?

Yes. Deleting the plugin removes its settings, the log table, the statistics and the stored login IP addresses, on every site of a multisite network.

## Release notes

### 3.1.0

- New professional design for the settings screens, log, setup wizard and dashboard widget.
- Branded header with the version and a Protected / Setup needed status.
- Tabs with icons, card layout, on/off switches and tile selection for forms.
- Show/hide button for the secret key.
- Summary cards for today, 7 days and 30 days on the log and the dashboard widget.
- Layout adapts to phone screens.
- Bangla translations for the new labels.
- No change to how forms are protected.

### 3.0.0

- New integrations, security features, log, setup wizard and Bangla translation.

### 2.0.0

- Rewrite fixing blocked and unvalidated forms.

## Developer contact

Moursalin Islam × OnexusDev

- Website: https://onexusdev.xyz/
- GitHub: https://github.com/moursalinislambd/
- Email: onexusdev@gmail.com
- WhatsApp: https://api.whatsapp.com/send/?phone=8801346752141&text&type=phone_number&app_absent=0
- Instagram: https://www.instagram.com/onexusdev/
- Phone: +880 1346-752141

## License

GPLv2 or later. See https://www.gnu.org/licenses/gpl-2.0.html
