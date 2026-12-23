# VediSMM for MODX 1.5.1

The resource editor creates a draft from the last saved title, text and resource URL. Saving in MODX does not send anything. Choose networks and publication time in your VediSMM workspace.

## Connect

Create a token with `posts:write` in your [VediSMM account](https://vedismm.ru/app/api). Have your server administrator set `VEDISMM_API_TOKEN` in the PHP web process environment. Restart PHP if needed. Keep the token out of source files and editor fields.

1. MODX Revolution 3.x needs PHP 8.1+ with HTTPS and `allow_url_fopen` enabled. Upload `vedismm-1.5.1-pl.transport.zip` in Package Manager and click Install. This registers the plugin for `OnDocFormPrerender`.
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

## VK “Message community” button

Opt in when creating a draft. Choose a VK ID community with messages enabled and add 1–10 photos to the draft in VediSMM. The button opens the chat of the publishing community. The top-level `vk_message_button` flag is off by default and independent of link tracking. Check the VK preview before publishing.

## Request limits

Authenticated requests send `plugin-modx` in `X-VediSMM-Client`. API, MCP, SDK and plugin requests share a per-user quota. On HTTP 429, wait for the number of seconds in `Retry-After`. Check usage in the [dashboard](https://vedismm.ru/app/api).

## Audience

Choose “View audience report” in the VediSMM panel and sign in to your [workspace](https://vedismm.ru/app/audience). Review followers or members by network and account, 1/7/30-day changes, history and Excel export. Opening the link requires no token changes.

For server integrations, use `getAudienceReport` with `days` (7, 30 or 90), optional `accountId` and `page` (starting at 1). `GET /api/v1/analytics/audience-report` requires `analytics:read`. Keep the token on the server and restrict report access to the workspace owner. Request the next page when `has_more` is true. `null` means a measurement is unavailable.
