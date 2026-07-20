# VediSMM for MODX

VediSMM for MODX sends MODX resources to VediSMM as social media drafts. Editors can reuse resource titles, content and URLs, then publish through VediSMM.

## Requirements

- MODX 3.x.
- PHP 8.1 or newer.
- A VediSMM account and a personal access token with `posts:write`, `posts:publish`, `accounts:read`, and `groups:read` scopes.

## Installation

1. Build or download `vedismm-1.0.0-pl.transport.zip`.
2. Install the package through MODX Package Manager.
3. Set `vedismm.api_base_url` to `https://vedismm.ru/api/v1`.
4. Store the personal access token in `vedismm.api_token`.

Official marketplace: [MODX Extras](https://modx.com/extras/).

## Security notes

The submit processor requires the `save_document` policy and validates a CSRF token generated in the manager session. The build metadata ships with an empty token setting.
