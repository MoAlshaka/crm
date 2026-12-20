# باتش 3 — روابط Livewire من فولدر جوه htdocs، صفحة الأدوار، الأزرار كلها، وحالة التحميل، وشاشة الدخول

> **باتش 3 بيفترض إن باتش 1 وباتش 2 متطبّقين.** هو بيعدّل ملفات الاتنين
> (`resources/css/app.css`، `resources/js/app.js`، `public/build`) وبيوسّع الميدلوير اللي باتش 1 ضافه.

## طريقة التركيب
فك الضغط ده **جوه فولدر المشروع** (`crm-wave2-f258bb76`) ووافق على الاستبدال، وبعدها:

```cmd
php artisan config:clear
php artisan view:clear
```

نفس ملاحظة باتش 2: أسماء ملفات البناء بتتغيّر، فامسح فولدر البناء القديم الأول:

```cmd
rmdir /s /q public\build
```

مفيش migrations جديدة، ومفيش `composer install`، ومفيش npm.

---

## 1) صفحة الأنشطة بترجع 404 من Apache — السبب الحقيقي
Livewire بيبعت **كل** تفاعل (أي زرار، أي فلتر، أي فورم) على مسار مكتوب من الجذر:
`data-update-uri="/livewire/update"`. لما المشروع جوه فولدر زي `/Me/crm-wave2-f258bb76/public`،
الطلب بيروح على `http://localhost/livewire/update` — بره المشروع — فيرجّع Apache صفحة
«Not Found» بتاعته. ده نفس نوع العيب اللي باتش 1 صلّحه في سطر السكربت، لكن ده المسار التاني
اللي Livewire بيولّده بنفس الطريقة.

**الإصلاح:** `app/Http/Middleware/ConfigureAssetUrls.php` بقى بعد ما يرجّع الصفحة بيحوّل
`data-update-uri` (وكذلك `uri` في إعداد السكربت لو موجود) للعنوان الكامل المبني على جذر الطلب.
على الجذر مفيش أي تغيير لأن القيمتين متطابقتين.

اتأكدت إن `data-update-uri` بقى `http://127.0.0.1:8090/Me/crm/public/livewire/update`، وإن
زرار «تعديل» في الأدوار بقى بيرجّع 200 من نفس الفولدر.

## 2) صفحة الأدوار 500 — `Attempt to read property 'id' on null`
`current_tenant()` كانت بترجع `null` على طلبات Livewire، لأن نقطة التحديث بتشتغل بمجموعة
`web` بس: ميدلوير `tenant` و`tenant.active` و`localize` مش بيشتغلوا عليها، فأي مكوّن بيستخدم
`current_tenant()` جوه `render()` أو أكشن كان بيقع. Livewire بيرجّع ميدلوير الصفحة الأصلية
لو كانت مسجّلة في «persistent middleware».

**الإصلاح:**
- `app/Providers/AppServiceProvider.php`: تسجيل `ResolveTenant` و`EnsureTenantIsActive`
  و`SetLocaleFromRoute` كـ persistent middleware (ده كمان بيرجّع لغة الصفحة الصح للكتالوج
  في التحديثات، فالمستخدم الإنجليزي مش هيشوف نصوص عربية بعد أي تفاعل).
- `app/Livewire/Settings/Roles.php`: استخدمت `tenantId()` اللي بتعمل `abort(403)` لو مفيش
  سياق شركة، فالصفحة مايطلعش منها 500 تاني حتى لو حصل خلل في السياق.

## 3) مسح كل الصفحات والأزرار (كل صفحة، كل مودال/فورم، كل زرار إجراء)
مشيت على كل صفحة في المتصفح وضغطت كل زرار إجراء فيها (عملاء محتملين، جهات اتصال، شركات،
فرص، أنشطة، عروض أسعار، فواتير، أوردرات، منتجات، الإنبوكس، إعدادات: الشركة/المستخدمين/الأدوار/
الفرق/الحقول المخصصة/مسارات البيع/الاستيراد والتصدير/سجل التدقيق/واتساب) وسجّلت كل خطأ JS،
وكل 500، وكل 404، وكل زرار مابيعملش حاجة.

اللي اتصلّح:
- كل أزرار الإجراءات كانت بتضرب 404 على تثبيت الفولدر (بند 1).
- كل الأكشنز اللي بتلمس `current_tenant()` كانت بتضرب 500 (بند 2).
- خطأ في الكونسول كان بيطلع بعد أي تفاعل: `The select2('destroy') method was called on an
  element that is not using Select2`. السبب إن Select2 بيحفظ نسخته في كاش خاص بيه مش في
  jQuery data، وبعد morph بيتغيّر العنصر. بقى الفحص على كلاس `select2-hidden-accessible`
  اللي Select2 بيحطه وبيشيله بنفسه، فمفيش نداء على نسخة قديمة.
- أيقونة الموقع: المتصفح كان بيطلب `/favicon.ico` من جذر السيرفر ويرجّع 404 في كل الصفحات.
  ضفت favicon مضمّن (data URI) في التخطيطات الثلاثة.
- باقي الصفحات: مفيش أخطاء JS ولا 500 ولا 404.

## 4) حالة «جارٍ...» لكل زرار
في `resources/js/app.js` بقى فيه نظام عام (مش لكل شاشة لوحدها):
- أي ضغطة على زرار إجراء جوه Livewire: الزرار بيتقفل (`disabled`)، بيظهر spinner، والنص
  بيتغيّر لـ «جارٍ...» / «Processing...» لحد ما الرد يرجع، وبعدها بيرجع زي ما كان.
- الفورمات العادية (تسجيل الدخول والخروج) مغطّاة كمان عن طريق حدث `submit`.
- النص مترجَم وجاي من `data-processing-label` على `<html>` (مفتاح جديد `crm.common.processing`).
- لو الرد اتأخر أكتر من اللازم، الزرار بيفضل مقفول لحد ما الرد يوصل، فمستحيل يحصل ضغط مزدوج.

اتأكدت منه في المتصفح وأنا ببطّئ الشبكة (1.5 ثانية تأخير): الزرار بقى `disabled` و`aria-busy`
وفيه spinner ونصه «جارٍ...»، وبعد ما الرد وصل رجع لحالته (صفر عناصر لسه في حالة تحميل).

## 5) شاشة الدخول
- مبدّل اللغة بقى فوق الكارت في أعلى الصفحة (كان تحت الكارت)، وبيشتغل في العربي والإنجليزي.
- أيقونة عين جوه خانة كلمة المرور بتظهر/تخفي الكلمة، في شاشة دخول الشركة وشاشة دخول إدارة
  النظام، وبتشتغل صح في RTL و LTR (الخانة نفسها LTR والأيقونة على اليمين).

## الملفات المتغيرة
| الملف | السبب |
|---|---|
| `app/Http/Middleware/ConfigureAssetUrls.php` | تحويل `data-update-uri` لعنوان كامل (بند 1). |
| `app/Providers/AppServiceProvider.php` | تسجيل tenant/locale كـ persistent middleware (بند 2). |
| `app/Livewire/Settings/Roles.php` | `tenantId()` بـ 403 بدل 500 (بند 2). |
| `resources/js/app.js` | حالة التحميل العامة + مبدّل إظهار كلمة المرور + إصلاح فحص Select2 (بنود 3، 4، 5). |
| `resources/css/app.css` | ستايل الـ spinner وحالة التحميل وزر العين. |
| `resources/views/components/layouts/app.blade.php` | `data-processing-label` + favicon. |
| `resources/views/components/layouts/admin.blade.php` | نفس الشيء. |
| `resources/views/components/layouts/guest.blade.php` | مبدّل اللغة فوق + `data-processing-label` + favicon. |
| `resources/views/components/icon.blade.php` | أيقونتين `eye` و`eye-off`. |
| `resources/views/auth/login.blade.php` | زر إظهار كلمة المرور. |
| `resources/views/auth/admin-login.blade.php` | نفس الشيء. |
| `lang/ar/crm.php`, `lang/en/crm.php` | مفاتيح `processing`, `show_password`, `hide_password`, ومجموعة `permission_groups` بأسماء مجموعات الصلاحيات. |
| `resources/views/livewire/settings/roles.blade.php` | عناوين مجموعات الصلاحيات كانت بتطلع كنصوص خام (`CRM.ENTITIES.COMPANIE`) لأن `rtrim($group,'s')` بيقص الاسم غلط؛ بقت بتقرأ من `crm.permission_groups`. |
| `tests/Feature/PatchThreeTest.php` | **جديد.** تغطية: العنوان الكامل لنقطة التحديث، الـ persistent middleware، فتح صفحة الأدوار وأكشنزها (إنشاء/تعديل/حذف)، شاشة الدخول (المبدّل فوق + زر العين). |
| `public/build/` | بناء جديد. |

## الاختبارات
`php artisan test`: **97 اختبار ناجح** (1374 assertion) — 91 القديمة + 6 جديدة.

## ملاحظة
التجربة اتعملت على نسخة المشروع من فولدر جوه docroot بنفس شكل XAMPP، وبسيرفر PHP المدمج مع
router بيحاكي `.htaccess`. إعداد Apache/mod_rewrite الحقيقي عندك لسه مش متجرب.
