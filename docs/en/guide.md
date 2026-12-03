# VediSMM for MODX

VediSMM for MODX sends MODX resources to VediSMM as social media drafts. Editors can reuse resource titles, content and URLs, then publish through VediSMM.

## Requirements

- MODX 3.x.
- PHP 8.1 or newer.
- A VediSMM account and a personal access token with `posts:write`, `posts:publish`, `accounts:read`, and `groups:read` scopes.

## Installation

1. Build or download `vedismm-1.1.0-pl.transport.zip`.
2. Install the package through MODX Package Manager.
3. Set `vedismm.api_base_url` to `https://vedismm.ru/api/v1`.
4. Store the personal access token in `vedismm.api_token`.

Official marketplace: [MODX Extras](https://modx.com/extras/).

## Security notes

The submit processor requires the `save_document` policy. Its packaged custom
connector uses MODX's native `HTTP_MODAUTH` validation; no parallel session
token is created. The build metadata ships with an empty API-token setting.

## Tracking Links

The resource form contains native MODX **Shorten links** and **Add network
source** checkboxes. Both default to off. The source control is disabled and
cleared while shortening is off, and the server mapping repeats that dependency
check. Values are sent only under `options.tracking`; the extra neither rewrites
resource URLs nor stores generated-link state.

VediSMM creates a separate short link for each target network. With source
attribution enabled, if a non-empty `utm_source` is absent, VediSMM adds
`utm_source=<network>` and preserves an existing `utm_term`. If `utm_source`
exists, VediSMM preserves it and replaces every existing `utm_term` (or adds
one) with exactly one `utm_term=<network>`. Other query parameters, encoded
values, their order, and the fragment remain unchanged.

## Calendar readiness and CSV import

Use the [VediSMM calendar](https://vedismm.ru/app/calendar) to review which scheduled destinations may need attention. Use [CSV import](https://vedismm.ru/app/calendar/import) for full content plans. This integration continues to send individual CMS entries.

If VediSMM reports an inactive social account, open [Connected accounts](https://vedismm.ru/app/accounts), confirm the affected destination, and reconnect it if requested. Then recheck the calendar or recover only copies that VediSMM confirmed were skipped. An invalid integration API token or missing API scope is corrected in the CMS configuration, while a temporary social-network outage should be checked again later. The integration does not retry already delivered posts.

For a custom batch integration, use the [REST API reference](https://vedismm.ru/docs/api) to preview the calendar import and confirm the validated plan separately.
