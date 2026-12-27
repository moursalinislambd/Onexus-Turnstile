<div align="center">

<img src="https://i.ibb.co.com/Z1Y4Pfq7/onexus-turnstail.jpg" alt="Onexus Turnstile Banner" width="100%" />

<br />
<br />

# Onexus Turnstile

**Enterprise-grade Cloudflare Turnstile protection and login security for WordPress, WooCommerce, and major form plugins.**

[![Version](https://img.shields.io/badge/version-3.1.0-0A66C2?style=for-the-badge)](https://github.com/moursalinislambd/)
[![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-21759B?style=for-the-badge&logo=wordpress&logoColor=white)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![Cloudflare Turnstile](https://img.shields.io/badge/Cloudflare-Turnstile-F38020?style=for-the-badge&logo=cloudflare&logoColor=white)](https://www.cloudflare.com/turnstile/)
[![License](https://img.shields.io/badge/license-GPLv2%20or%20later-2EA043?style=for-the-badge)](https://www.gnu.org/licenses/gpl-2.0.html)
[![i18n](https://img.shields.io/badge/i18n-bn__BD%20Included-006A4E?style=for-the-badge)](#features)

[Overview](#overview) &nbsp;•&nbsp; [Screenshots](#screenshots) &nbsp;•&nbsp; [Architecture](#how-it-works) &nbsp;•&nbsp; [Features](#features) &nbsp;•&nbsp; [Installation](#installation) &nbsp;•&nbsp; [Custom Forms](#custom-forms) &nbsp;•&nbsp; [License](#license)

</div>

---

## Overview

| Specification | Details |
| :--- | :--- |
| **Plugin** | Onexus Turnstile |
| **Version** | `3.1.0` |
| **WordPress Requirement** | `6.0` or later |
| **PHP Requirement** | `7.4` or later |
| **License** | GPLv2 or later |
| **Author** | Moursalin Islam × OnexusDev |

## Table of Contents

- [Overview](#overview)
- [Description](#description)
- [Screenshots](#screenshots)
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
- [License](#license)

---

## Description

**Onexus Turnstile** integrates [Cloudflare Turnstile](https://www.cloudflare.com/turnstile/)—a privacy-first CAPTCHA alternative—across WordPress authentication, comment, e-commerce, and form workflows. Legitimate visitors pass silently without friction, while automated bots and spam submissions are stopped before they hit your database.

Beyond Turnstile verification, it packs essential perimeter and login hardening: failed-login lockouts, IP and CIDR rules, country blocking, honeypot traps, disposable email filtering, new-IP login alerts, custom login URLs, XML-RPC disabling, and REST API user enumeration protection. Built-in audit logs and a dashboard widget give you clear visibility into passed and blocked traffic at a glance.

All settings are organized under **Settings > Onexus Turnstile**, featuring a three-step setup wizard and a live key tester so you can verify credentials before logging out. The plugin is fully translation-ready and ships with **Bangla (`bn_BD`)** support.

---

## Screenshots

<table>
  <tr>
    <td width="50%" align="center">
      <a href="https://i.ibb.co.com/fGL18KNh/1.png" target="_blank">
        <img src="https://i.ibb.co.com/fGL18KNh/1.png" alt="Onexus Turnstile Screen 1" width="100%" />
      </a>
    </td>
    <td width="50%" align="center">
      <a href="https://i.ibb.co.com/bMFFCP7y/2.png" target="_blank">
        <img src="https://i.ibb.co.com/bMFFCP7y/2.png" alt="Onexus Turnstile Screen 2" width="100%" />
      </a>
    </td>
  </tr>
  <tr>
    <td width="50%" align="center">
      <a href="https://i.ibb.co.com/h1KPVmFk/3.png" target="_blank">
        <img src="https://i.ibb.co.com/h1KPVmFk/3.png" alt="Onexus Turnstile Screen 3" width="100%" />
      </a>
    </td>
    <td width="50%" align="center">
      <a href="https://i.ibb.co.com/V0s9cVzq/4.png" target="_blank">
        <img src="https://i.ibb.co.com/V0s9cVzq/4.png" alt="Onexus Turnstile Screen 4" width="100%" />
      </a>
    </td>
  </tr>
  <tr>
    <td width="50%" align="center">
      <a href="https://i.ibb.co.com/mZtPt3t/5.png" target="_blank">
        <img src="https://i.ibb.co.com/mZtPt3t/5.png" alt="Onexus Turnstile Screen 5" width="100%" />
      </a>
    </td>
    <td width="50%" align="center">
      <a href="https://i.ibb.co.com/1twgBSVx/6.png" target="_blank">
        <img src="https://i.ibb.co.com/1twgBSVx/6.png" alt="Onexus Turnstile Screen 6" width="100%" />
      </a>
    </td>
  </tr>
  <tr>
    <td colspan="2" align="center">
      <a href="https://i.ibb.co.com/PzZ79xMx/7.png" target="_blank">
        <img src="https://i.ibb.co.com/PzZ79xMx/7.png" alt="Onexus Turnstile Screen 7" width="85%" />
      </a>
    </td>
  </tr>
</table>

---

## How It Works

1. Create a Turnstile widget in your Cloudflare dashboard and save the **Site Key** and **Secret Key** in the plugin.
2. Enable Turnstile on your target forms. Whitelisted IPs and roles bypass both widget rendering and verification.
3. On form submission, local rules run first: blocked IPs, blocked countries, and honeypot checks.
4. The plugin sends the Turnstile token and visitor IP to Cloudflare's `siteverify` endpoint (`https://challenges.cloudflare.com/turnstile/v0/siteverify`).
5. Form-context binding verifies the token was issued for the same form it was submitted with, preventing cross-form token reuse.
6. Passing submissions proceed normally; failed submissions are rejected with your configured error message and logged with a reason code.
7. If Cloudflare is unreachable, submissions are blocked by default (with an optional fail-open toggle in Security settings if you explicitly prioritize availability).

---

## Features

### Protected Forms

| Category | Supported Integrations |
| :--- | :--- |
| **WordPress Core** | Login, registration, and lost password |
| **Comments** | Comment forms (logged-in users can be skipped) |
| **WooCommerce** | Login, registration, lost password, classic checkout, and block checkout |
| **Form Builders** | Contact Form 7, Elementor Pro forms (automatic + **Onexus Turnstile** field), WPForms, Gravity Forms, Fluent Forms, and Forminator |
| **Communities & Membership** | bbPress topics/replies, BuddyPress registration, and Ultimate Member login/registration/password reset |
| **Custom Integrations** | Shortcode, Gutenberg/block support, and PHP verification helper |

### Widget Options

- **Theme:** `auto`, `light`, or `dark`
- **Size:** `normal`, `flexible`, or `compact`
- **Appearance:** Always visible, or interaction-only when required by Cloudflare
- **Language:** `auto`, Bangla, English, or Arabic
- **Messaging:** Customizable validation and error text

### Security Hardening

- Honeypot trap for automated bot submissions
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

| Reason Code | Description |
| :--- | :--- |
| `blocked-ip` | Visitor IP matches a blocked IP or CIDR range. |
| `blocked-country` | Visitor country matches the blocked country list. |
| `honeypot` | Hidden honeypot field was populated. |
| `no-token` | Request arrived without a Turnstile token. |
| `rejected` | Cloudflare rejected the verification response. |
| `wrong-form` | Token belonged to a different form context. |
| `unreachable` | Cloudflare's verification endpoint could not be reached. |

---

## Installation

1. In WordPress, navigate to **Plugins > Add New > Upload Plugin**, upload the plugin ZIP, and activate it.
2. Open **Settings > Onexus Turnstile > Setup wizard**.
3. Generate a Turnstile widget in Cloudflare and enter your **Site Key** and **Secret Key**.
4. Select the forms you want to protect and save changes.
5. Run **Test your keys** before ending your session.

---

## Custom Forms

Embed the widget anywhere using the shortcode or the **Onexus Turnstile** Gutenberg block:

```text
[onexus_turnstile form="name"]
