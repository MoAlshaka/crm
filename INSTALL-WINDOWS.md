# تركيب المشروع على ويندوز (XAMPP + MySQL)

المشروع Laravel 12 / PHP 8.2+ ومحتاج MySQL. الأوامر دي كلها في **CMD** من جوه فولدر المشروع.

## 1) قبل ما تبدأ
- XAMPP شغال (Apache + MySQL) من لوحة XAMPP Control Panel.
- PHP 8.2 أو أحدث على الـ PATH، أو استخدم `C:\xampp\php\php.exe` بدل `php` في الأوامر.
- Composer متثبت.

## 2) اعمل الداتابيز
افتح phpMyAdmin (`http://localhost/phpmyadmin`) واعمل داتابيز جديدة اسمها:

```
crm_wave2
```

(خليك على الترميز `utf8mb4_unicode_ci`.)

## 3) الأوامر بالترتيب

```cmd
composer install
copy .env.example .env
php artisan key:generate
```

افتح ملف `.env` وعدّل:

```
APP_URL=http://localhost:8000
DB_DATABASE=crm_wave2
DB_USERNAME=root
DB_PASSWORD=
WHATSAPP_ENABLED=false
WHATSAPP_APP_SECRET=
```

بعدها:

```cmd
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

افتح `http://localhost:8000` — هيتحوّلك على `/ar/login`.

> ملاحظة: لو بتشغّل من داخل `htdocs` عن طريق Apache بدل `php artisan serve`، خلي الـ DocumentRoot على فولدر `public`.

## 4) بيانات الدخول بعد الـ seed

| الدور | البريد | كلمة المرور |
|---|---|---|
| مدير الشركة (كل الصلاحيات) | `owner@demo.test` | `password` |
| مدير مبيعات | `manager@demo.test` | `password` |
| مندوب مبيعات | `sales1@demo.test` | `password` |
| خدمة العملاء | `support@demo.test` | `password` |
| محاسب | `accountant@demo.test` | `password` |
| مدير المنصة (لوحة /ar/admin) | `admin@crm.test` | `password` |

## 4.5) لو بتشغّل من فولدر جوه htdocs (مش `php artisan serve`)

لو حاطط المشروع في `htdocs\Me\crm-wave2-f258bb76`، الرابط هيبقى:

```
http://localhost/Me/crm-wave2-f258bb76/public/ar/login
```

وفي `.env` خلي:

```
APP_URL=http://localhost/Me/crm-wave2-f258bb76/public
```

- سيب `ASSET_URL` **فاضية**. ملفات الواجهة بقت بتتحسب من مسار الطلب نفسه، فشغالة من الجذر ومن أي فولدر جوه htdocs.
- لازم Apache يسمح بالـ `.htaccess`: في `C:\xampp\apache\conf\httpd.conf` خلي
  `<Directory "C:/xampp/htdocs">` فيها `AllowOverride All`، وبعدها ريستارت للأباتشي.
- بعد أي تعديل في `.env`:

```cmd
php artisan config:clear
php artisan view:clear
```

- لو الـ CSS/JS باين قديم في المتصفح: `Ctrl + F5`.

## 5) تشغيل الواتساب (اختياري)
1. ادخل بحساب المدير → **الإعدادات ← إعدادات واتساب**.
2. حط رقم الواتساب، الـ Phone number ID، والـ Access token، وغيّر الحالة لـ «متصلة»، واحفظ.
3. هتلاقي في نفس الصفحة **Callback URL** و **Verify token** — انسخهم في تطبيق Meta واختار حدث `messages`.
4. ضيف في `.env`:
```
WHATSAPP_ENABLED=true
WHATSAPP_APP_SECRET=الـ App Secret من Meta
```
   من غير الـ secret التطبيق بيرفض يشتغل لو `WHATSAPP_ENABLED=true` (ده مقصود، عشان مايقبلش ويب هوك مش موقّع).
5. شغّل الـ queue في تيرمنال تاني (مهم: معالجة الرسائل بتشتغل في الخلفية):
```cmd
php artisan queue:work
```

## 6) الـ API
```cmd
php artisan api:token owner@demo.test --name=postman
```
هيطلع لك توكن، استخدمه كـ `Authorization: Bearer <token>` على:

```
GET    /api/v1/orders
POST   /api/v1/orders
GET    /api/v1/orders/{id}
POST   /api/v1/orders/{id}/status
POST   /api/v1/orders/{id}/cancel
GET    /api/v1/products
POST   /api/v1/products/{id}/stock
GET    /api/v1/contacts
POST   /api/v1/contacts
GET    /api/v1/conversations
GET    /api/v1/conversations/{id}/messages
POST   /api/v1/conversations/{id}/messages
```

## 7) لو حصلت مشكلة
- **الصفحات من غير تنسيق:** اعمل `php artisan storage:link` وتأكد إن فولدر `public/build` موجود (الملفات مبنية وجاهزة).
- **خطأ 419:** امسح الكوكيز، أو `php artisan config:clear`.
- **الرسائل مش بتتبعت:** الـ queue مش شغال — شغّل `php artisan queue:work`.
- **الويب هوك بيرجع 500:** `WHATSAPP_APP_SECRET` فاضي.
