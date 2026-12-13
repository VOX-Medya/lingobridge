# Security policy

## Supported versions

Security fixes are made for the latest release of Lingobridge 2.x.

## Reporting a vulnerability

Please do not open a public issue. Report it privately through GitHub's **Report a vulnerability** button on the repository's *Security* tab, or contact the author through [mehmetaksoy.dev](https://mehmetaksoy.dev/).

Include the version, a description, steps to reproduce and the impact you expect. You will get an answer within a few days; a fix and a coordinated release follow as soon as possible, and you are credited unless you prefer not to be.

## Scope notes

- API keys are stored encrypted (libsodium) with a key derived from the WordPress salts or `LINGOBRIDGE_ENCRYPTION_KEY`. Anyone with database and `wp-config.php` access can read them; use wp-config constants on shared hosting if that matters to you.
- Content is sent only to the translation service the site owner chose. Output from that service is treated as untrusted: markup it adds is rejected.
- All REST routes require `lingobridge_translate` or `manage_options`; single-page routes also check `edit_post`.
