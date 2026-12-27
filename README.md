<div align="center">

# Onexus Turnstile

**Cloudflare Turnstile protection and login security for WordPress and popular form plugins.**

[![Version](https://img.shields.io/badge/version-3.1.0-0A66C2?style=for-the-badge)](https://github.com/moursalinislambd/)
[![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-21759B?style=for-the-badge&logo=wordpress&logoColor=white)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![Cloudflare Turnstile](https://img.shields.io/badge/Cloudflare-Turnstile-F38020?style=for-the-badge&logo=cloudflare&logoColor=white)](https://www.cloudflare.com/turnstile/)
[![License](https://img.shields.io/badge/license-GPLv2%20or%20later-2EA043?style=for-the-badge)](https://www.gnu.org/licenses/gpl-2.0.html)
[![i18n](https://img.shields.io/badge/i18n-bn__BD%20Included-006A4E?style=for-the-badge)](#features)

[Description](#description) • [How It Works](#how-it-works) • [Features](#features) • [Installation](#installation) • [Developers](#developer-hooks) • [FAQ](#faq) • [Contact](#developer-contact)

</div>

---

## Overview

| Metadata | Details |
| :--- | :--- |
| **Plugin** | Onexus Turnstile |
| **Version** | `3.1.0` |
| **Requires WordPress** | `6.0` or later |
| **Requires PHP** | `7.4` or later |
| **License** | GPLv2 or later |
| **Author** | Moursalin Islam × OnexusDev |

## Contents

- [Overview](#overview)
- [Description](#description)
- [How It Works](#how-it-works)
- [Features](#features)
  - [Protected Forms](#protected-forms)
  - [Widget Options](#widget-options)
  - [Security Hardening](#security-hardening)
  - [Logs & Statistics](#logs--statistics)
  - [Tools & Multisite](#tools--multisite)
  - [Block Reasons](#block-reasons)
- [Installation](#installation)
- [Custom Forms](#custom-forms)
- [WP-CLI](#wp-cli)
- [Developer Hooks](#developer-hooks)
- [Recovery](#recovery)
- [External Services & Privacy](#external-services--privacy)
- [FAQ](#faq)
- [Release Notes](#release-notes)
- [Developer Contact](#developer-contact)
- [License](#license)

## Description

**Onexus Turnstile** integrates [Cloudflare Turnstile](https://www.cloudflare.com/turnstile/)—a privacy-friendly CAPTCHA alternative—across WordPress authentication, comment, e-commerce, and form workflows. Legitimate visitors typically pass frictionlessly, while automated bots and spam submissions are stopped before reaching your site.

Beyond Turnstile verification, it bundles practical login and perimeter hardening: failed-login lockouts, IP and CIDR rules, country blocking, honeypot protection, disposable email blocking, new-IP login alerts, custom login URLs, XML-RPC disabling, and REST API user enumeration protection. Built-in logs and a dashboard widget track passed vs. blocked traffic at a glance.

All settings live under **Settings > Onexus Turnstile**, complete with a three-step setup wizard and a live key tester so you can verify credentials before logging out. The plugin is translation-ready and includes a **Bangla (`bn_BD`)** translation.

## How It Works

1. Create a Turnstile widget in your Cloudflare dashboard and save the **Site Key** and **Secret Key** in the plugin.
2. Enable Turnstile on your target forms. Whitelisted IPs and roles bypass both widget rendering and verification.
3. On form submission, local rules run first: blocked IPs, blocked countries, and honeypot checks.
4. The plugin sends the Turnstile token and visitor IP to Cloudflare's `siteverify` endpoint (`https://challenges.cloudflare.com/turnstile/v0/siteverify`).
5. Form-context binding verifies the token was issued for the same form it was submitted with, preventing cross-form token reuse.
6. Passing submissions proceed normally; failed submissions are rejected with your configured error message and logged with a reason code.
7. If Cloudflare is unreachable, submissions are blocked by default (with an optional fail-open toggle in Security settings if you explicitly prioritize availability).

## Features

### Protected Forms

- **WordPress Core:** Login, registration, and lost password
- **Comments:** Comment forms (logged-in users can be skipped)
- **WooCommerce:** Login, registration, lost password, classic checkout, and block checkout
- **Form Builders:** Contact Form 7, Elementor Pro forms (automatic + **Onexus Turnstile** field), WPForms, Gravity Forms, Fluent Forms, and Forminator
- **Communities & Membership:** bbPress topics/replies, BuddyPress registration, and Ultimate Member login/registration/password reset
- **Custom Integrations:** Shortcode, Gutenberg/block support, and PHP verification helper

### Widget Options

- **Theme:** `auto`, `light`, or `dark`
- **Size:** `normal`, `flexible`, or `compact`
- **Appearance:** Always visible, or interaction-only when required by Cloudflare
- **Language:** `auto`, Bangla, English, or Arabic
- **Messaging:** Customizable validation/error text

### Security Hardening

- Honeypot trap for simple automated bots
- Configurable IP-based login lockout (failed attempt threshold + lockout duration)
- IPv4/IPv6 CIDR allowlists and blocklists
- Country blocking (requires Cloudflare proxy headers)
- Role-based bypass for authenticated users
- Disposable email blocking at registration (built-in list + custom domains)
- Email notifications when a user logs in from a previously unseen IP
- Custom login slug to obscure `wp-login.php` and `wp-admin` from unauthenticated visitors
- XML-RPC disable toggle
- REST API user list hardening

### Logs & Statistics

- Blocked-request audit log (timestamp, form, IP address, and block reason)
- Passed and blocked counters for **Today**, **7 days**, and **30 days**
- WordPress dashboard widget mirroring summary metrics
- CSV export, one-click log clear, and automated retention cleanup

### Tools & Multisite

- Three-step setup wizard and credential tester
- JSON settings export/import (secret keys are never exported)
- Multisite network-wide fallback keys (per-site keys take precedence)
- `wp-config.php` constant overrides
- WP-CLI management commands
- Emergency disable switch
- Clean uninstall removing settings, log tables, stats, and stored login IPs across multisite networks
- Translation-ready with bundled Bangla (`bn_BD`)

### Block Reasons

| Reason | Meaning |
| :--- | :--- |
| `blocked-ip` | Visitor IP matches a blocked IP or CIDR range. |
| `blocked-country` | Visitor country matches the blocked country list. |
| `honeypot` | Hidden honeypot field was populated. |
| `no-token` | Request arrived without a Turnstile token. |
| `rejected` | Cloudflare rejected the verification response. |
| `wrong-form` | Token belonged to a different form context. |
| `unreachable` | Cloudflare's verification endpoint could not be reached. |

## Installation

1. In WordPress, navigate to **Plugins > Add New > Upload Plugin**, upload the plugin ZIP, and activate it.
2. Open **Settings > Onexus Turnstile > Setup wizard**.
3. Generate a Turnstile widget in Cloudflare and enter your **Site Key** and **Secret Key**.
4. Select the forms you want to protect and save changes.
5. Run **Test your keys** before ending your session.

## Custom Forms

Embed the widget via shortcode or the **Onexus Turnstile** block:

```text
[onexus_turnstile form="name"]
