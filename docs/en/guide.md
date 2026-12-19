# VediSMM for MODX 1.4.1

The resource editor creates a draft from the last saved title, text and resource URL. Saving in MODX does not send anything. Choose networks and publication time in your VediSMM workspace.

## Connect

Create a token with `posts:write` in your [VediSMM account](https://vedismm.ru/app/api). Have your server administrator set `VEDISMM_API_TOKEN` in the PHP web process environment. Restart PHP if needed. Keep the token out of source files and editor fields.

1. MODX Revolution 3.x needs PHP 8.1+ with HTTPS and `allow_url_fopen` enabled. Upload `vedismm-1.4.1-pl.transport.zip` in Package Manager and click Install. This registers the plugin for `OnDocFormPrerender`.
2. Open a saved resource with view and edit access, including `save_document`. The VediSMM panel is in the right column.

Select link options and click **Create draft in VediSMM**. Once confirmed, click **Open draft**. Check the text and URL before publishing.

## Links

Both checkboxes start off. **Shorten links** creates a separate URL per network. **Add network source** requires shortening and resets when shortening is disabled. The original content is unchanged.

If `utm_source` is absent or empty, VediSMM adds `utm_source=<network>` and preserves `utm_term`. Otherwise it keeps the existing source and replaces every existing `utm_term` with a single `utm_term=<network>`, adding one if needed. Other parameters, their order, encoding and the fragment stay intact.

## Troubleshooting

Check that the PHP web process can access the environment variable. If access is denied, check the token expiry and `posts:write` permission. To rotate it, update the environment and revoke the previous token. If a response was lost, check the [calendar](https://vedismm.ru/app/calendar) before retrying. Requests to `https://vedismm.ru/api/v1/posts` include an idempotency key for the saved version.

[Connected accounts](https://vedismm.ru/app/accounts) · [CSV import](https://vedismm.ru/app/calendar/import) · [API reference](https://vedismm.ru/docs/api)

[MODX Extras](https://modx.com/extras/)

## VK “Message community” button

Opt in when creating a draft. Choose a VK ID community with messages enabled and add 1–10 photos to the draft in VediSMM. The button opens the chat of the publishing community. The top-level `vk_message_button` flag is off by default and independent of link tracking. Check the VK preview before publishing.
