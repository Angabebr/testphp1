# Настройка Yandex SmartCaptcha

Для работы системы авторизации необходимо настроить ключи Yandex SmartCaptcha:

## Получение ключей

1. Зарегистрируйтесь на [Yandex Cloud](https://cloud.yandex.ru/)
2. Создайте SmartCaptcha в консоли управления
3. Получите ключи сайта и секретный ключ

## Настройка

Замените в файле `login.php`:

### Строка 36:
```php
$captcha_secret = 'YOUR_YANDEX_CAPTCHA_SECRET_KEY';
```
Замените `YOUR_YANDEX_CAPTCHA_SECRET_KEY` на ваш секретный ключ.

### Строка 235:
```javascript
sitekey: 'YOUR_YANDEX_CAPTCHA_SITE_KEY',
```
Замените `YOUR_YANDEX_CAPTCHA_SITE_KEY` на ваш ключ сайта.

## Примеры ключей

- **Ключ сайта**: `ysc1_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx`
- **Секретный ключ**: `ysc2_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx`

⚠️ **Важно**: Не публикуйте реальные ключи в открытом доступе!
