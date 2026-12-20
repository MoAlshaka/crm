# CRM Wave 2 — الواتساب + الأوردرات + الـ API

## 1) اللي اتضاف من مشروع الواتساب القديم

**قناة الواتساب (كاملة)**
- جداول: `channels`, `channel_credentials`, `webhook_events`, `conversations`, `messages`.
- الويب هوك: `GET/POST /api/v1/webhooks/whatsapp/{channel}` مع التحقق من توقيع `X-Hub-Signature-256` ومنع تكرار نفس الرسالة (idempotency على `provider_message_id`).
- `WhatsAppSignatureValidator`, `ProcessWhatsAppWebhookJob`, `ProcessIncomingWhatsAppMessageAction`, `ProcessMessageStatusUpdateAction`, `SendWhatsAppMessageAction`, `SendWhatsAppMessageJob`, `MessagingWindowService`, `MetaCloudWhatsAppProvider`.
- صفحة إنبوكس جديدة (`/ar/inbox`) بـ Livewire 3: قائمة المحادثات، الرسائل، الرد، الإسناد، الإغلاق، وكارت العميل مع آخر أوردراته.

**الأوردرات والمخزون**
- جداول: `orders`, `order_items`, `order_status_histories` + حقول مخزون على `products` (`barcode`, `track_stock`, `stock_quantity`, `reorder_level`).
- شاشة أوردر جديد تقبل **أكثر من بند** (القديم كان بند واحد بس)، شاشة أوردرات بفلاتر، وصفحة أوردر بتفاصيله وسجل الحالات.
- `InventoryService` (حجز/إرجاع/تسوية)، `OrderStatusTransitionService`, `ChangeOrderStatusAction`, `CancelOrderAction`, `CreateOrderAction`, `OrderCalculator`, `OrderNumberGenerator`.
- **ربط الأوردر بالمحادثة:** `orders.conversation_id` و `orders.message_id` — أي أوردر تعرف تتبعه للشات اللي جابه، وفي زر «أوردر من المحادثة» جوه الإنبوكس.

**REST API v1 (Sanctum)**
- أوردرات (عرض/إنشاء/تغيير حالة/إلغاء)، منتجات (عرض/تسوية مخزون)، جهات اتصال، محادثات ورسائل.
- كل التوكنات مربوطة بشركة، وكل استعلام محصور في نفس الشركة، ومعدل الطلبات 60/دقيقة.
- أمر جديد: `php artisan api:token email --name=...`.

## 2) اللي اتصلّح بدل ما ينقل زي ما هو
1. **كود الدولة من إعدادات الشركة** بدل `'EG'` المكتوب في الكود (`TenantSettings::countryCode()` + صفحة إعدادات واتساب).
2. **دعم قوالب الواتساب**: لو نافذة الـ24 ساعة قفلت، الإنبوكس بيعرض إرسال قالب معتمد بدل ما يمنع الرد خالص (`sendTemplateMessage`).
3. **إعدادات بتشتغل فعلاً**: `auto_create_contact`, `auto_create_lead`, `allow_negative_stock` — بتتحكم من صفحة إعدادات واتساب وبتأثر على الويب هوك وتأكيد الأوردر.
4. **فشل واضح لو الـ secret ناقص**: لو `WHATSAPP_ENABLED=true` والـ `WHATSAPP_APP_SECRET` فاضي، التطبيق بيرفض يقلع من الأول، والويب هوك بيرجع 500 برسالة واضحة بدل 403 صامت.
5. **مشكلة الـ queue والشركة (tenant):** في البيلد الجديد أي استعلام من غير شركة بيرجع صفر نتايج (fail-closed). فأي Job جديد بيحدد الشركة الأول من القناة/المحادثة، وبيرجّعها زي ما كانت بعد ما يخلص.

## 3) مشكلة الـ Select وحلّها
- اتفحص البيلد بمتصفح حقيقي: مفيش خطأ JavaScript، والـ selects **كانت شغالة وظيفياً** (التغيير بيبعت طلب Livewire وبيفلتر الجدول)، المشكلة كانت في **الشكل**: select عادي بتاع المتصفح، السهم بيتلخبط في RTL، ومفيش بحث في القوايم الطويلة.
- اتضاف **Select2** على كل الـ selects في المشروع، مع إعادة تهيئة بعد كل re-render من Livewire، وباتجاه RTL/LTR حسب لغة الصفحة، وبحث تلقائي في القوايم اللي فيها أكثر من 5 اختيارات.
- اتصلّح كمان **نقص قاعدة `[x-cloak]`** في الـ CSS (كانت مستخدمة في الـ layout من غير تعريف) — كانت بتخلي طبقة الموبايل الشفافة تظهر لحظة وتاكل أول ضغطة على الموبايل.
- **إعادة التهيئة بعد كل morph من Livewire:** كل select بيتبني من الأول بعد أي re-render (وبيتشال أي container قديم)، عشان مايتكررش الـ container وتفضل القيمة واللابل صح. اتأكدت بمتصفح حقيقي: فلتر شركة عن طريق البحث في Select2 → الجدول من 14 صف لصف واحد، وبعد morph تاني عدد الـ containers فضل 4 زي عدد الـ selects.
- **مفاتيح ترجمة ناقصة:** كانت `crm.inbox.crm_empty` (وبالتالي كانت بتظهر خام على الشاشة) و`crm.common.days` و`crm.admin.max_contacts` — اتضافوا في العربي والإنجليزي، واتضاف اختبار `TranslationCoverageTest` بيفشل لو أي مفتاح ثابت في الـ views أو الـ app مش موجود في أي لغة، أو لو الملفين مش متطابقين.

## 4) صفحات الأخطاء
- صفحات مخصصة `404`, `500`, `403`, `419`, `503` في `resources/views/errors/` بتصميم المشروع، عربي وإنجليزي، وفي كل واحدة زرارين: **«الرجوع إلى الرئيسية»** و **«رجوع»**.

## 5) تغييرات في ملفات المشروع
- `composer.json`: إضافة `laravel/sanctum`.
- `composer.json`: `config.platform.php = 8.2.0` و`composer.lock` اتولد من جديد — البيلد القديم كان بيطلب `symfony/clock v8.2` اللي محتاج PHP 8.4، فـ `composer install` كان هيفشل على XAMPP بـ PHP 8.2/8.3. دلوقتي بيثبت على 8.2.
- `package.json`: إضافة `jquery` و`select2`.
- `public/build`: اتبنى من جديد (فيه Select2 و`[x-cloak]`).
- `RoleProvisioner`: صلاحيات جديدة `inbox.*`, `orders.*`, `whatsapp.manage` وموزعة على الأدوار.
- `DemoSeeder`: قناة واتساب تجريبية + 3 محادثات + 3 أوردرات + كميات مخزون، عشان تفتح تلاقي حاجة تشوفها.

## 6) الاختبارات
- 88 اختبار شغالين (كانوا 42): ويب هوك (توقيع/تكرار/إنشاء عميل ومحادثة/إعدادات)، أوردرات (بنود متعددة/حجز وإرجاع مخزون/انتقالات)، API (عزل الشركات)، الإنبوكس (رد داخل وخارج النافذة + قالب)، إعدادات واتساب، وصفحات الأخطاء، وغطاء الترجمة (كل مفتاح في التطبيق لازم يترجم في اللغتين).
- أمر التشغيل: `php artisan test`.
