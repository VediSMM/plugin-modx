# VediSMM for MODX 1.3.0

The resource editor creates a draft from the last saved title, text and resource URL. Saving in MODX does not send anything. Choose networks and publication time in your VediSMM workspace.

## Connect

Create a token with `posts:write` in your [VediSMM account](https://vedismm.ru/app/api). Have your server administrator set `VEDISMM_API_TOKEN` in the PHP web process environment. Restart PHP if needed. Keep the token out of source files and editor fields.

1. MODX Revolution 3.x needs PHP 8.1+ with HTTPS and `allow_url_fopen` enabled. Upload `vedismm-1.3.0-pl.transport.zip` in Package Manager and click Install. This registers the plugin for `OnDocFormPrerender`.
2. Open a saved resource with view and edit access, including `save_document`. The VediSMM panel is in the right column.

Select link options and click **Create draft in VediSMM**. Once confirmed, click **Open draft**. Check the text and URL before publishing.

[Guide and troubleshooting](docs/en/guide.md) · [Русский](README.ru.md)

## Local checks

```sh
composer install
composer test
php tests/ApiProblemTest.php
composer phpstan
bash scripts/package.sh --check
```
