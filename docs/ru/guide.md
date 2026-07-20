# VediSMM для MODX

VediSMM для MODX отправляет ресурсы MODX в VediSMM как черновики постов. Редакторы могут переиспользовать заголовки, контент и URL ресурсов, а затем публиковать через VediSMM.

## Требования

- MODX 3.x.
- PHP 8.1 или новее.
- Аккаунт VediSMM и персональный токен со scope `posts:write`, `posts:publish`, `accounts:read`, `groups:read`.

## Установка

1. Соберите или скачайте `vedismm-1.0.0-pl.transport.zip`.
2. Установите пакет через MODX Package Manager.
3. Укажите `vedismm.api_base_url` как `https://vedismm.ru/api/v1`.
4. Сохраните персональный токен в `vedismm.api_token`.

Официальный маркетплейс: [MODX Extras](https://modx.com/extras/).

## Безопасность

Processor отправки требует policy `save_document` и проверяет CSRF-токен из manager session. Build metadata поставляется с пустым значением токена.
