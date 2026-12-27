# Security Policy

Thank you for helping keep **Onexus Turnstile** and its users safe. We take security vulnerabilities seriously and appreciate responsible disclosure.

## Supported Versions

Only the latest release receives active security patches and updates:

| Version | Supported |
| :--- | :---: |
| `3.1.x` | :white_check_mark: Yes |
| `3.0.x` | :x: No (please upgrade to `3.1.0`) |
| `2.x.x` | :x: No (please upgrade to `3.1.0`) |
| `< 2.0.0` | :x: No |

## Minimum Environment Requirements

To remain in a supported and secure state, please run:

- **WordPress:** `6.0` or later
- **PHP:** `7.4` or later (PHP `8.1+` recommended)

## Reporting a Vulnerability

**Please do not report security vulnerabilities through public GitHub issues, discussions, or pull requests.**

Instead, report them privately via email:

- **Email:** [onexusdev@gmail.com](mailto:onexusdev@gmail.com)
- **Subject Line:** `[SECURITY] Onexus Turnstile — <brief summary>`
- **Urgent Contact:** [+880 1346-752141](https://api.whatsapp.com/send/?phone=8801346752141&text&type=phone_number&app_absent=0) (WhatsApp)

### What to Include in Your Report

To help us investigate and patch the issue quickly, please include:

- Affected plugin version, WordPress version, and PHP version
- Description of the vulnerability and potential impact
- Step-by-step instructions or proof-of-concept (PoC) to reproduce
- Any relevant form integration involved (e.g., WooCommerce, CF7, Elementor Pro)
- Suggested fix or mitigation, if you have one

### Response Timeline

| Stage | Target Timeframe |
| :--- | :--- |
| Initial acknowledgment | Within **48 hours** |
| Triage & severity assessment | Within **5 business days** |
| Patch & coordinated disclosure | Depends on severity (typically **14–30 days**) |

We will keep you updated as we verify the report and prepare a fix.

## Scope & Best Practices

### In Scope
- Authentication, lockout, or custom login URL bypasses
- Turnstile token verification bypasses or cross-form replay issues
- Privilege escalation, CSRF, XSS, SQL injection, or unauthorized settings changes
- Exposure of secret keys or sensitive log data

### Out of Scope
- Vulnerabilities in Cloudflare's own Turnstile service or API (`challenges.cloudflare.com`)
- Issues caused by outdated WordPress core, PHP, themes, or third-party form plugins
- Site lockouts resulting from misconfigured IP/country rules or forgotten custom login slugs *(use the recovery switch below)*

## Emergency Recovery

If a security rule locks you out of your WordPress dashboard, add the following line to `wp-config.php`:

```php
define( 'ONEXUS_TURNSTILE_DISABLE', true );
