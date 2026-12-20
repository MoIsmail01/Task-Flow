# تقرير مراجعة النسخة النهائية من TaskFlow

## التعديلات التي تم تنفيذها
- إضافة جدول `remember_tokens` إلى `database/taskflow.sql` حتى تعمل خاصية Remember Me في التثبيت الجديد دون خطوة SQL منفصلة.
- الإبقاء على `database/2026_auth_features.sql` كترقية آمنة لقواعد البيانات القديمة التي لا تحتوي على جدول Remember Me.
- الحفاظ على Forgot Password بوضع Demo فقط: لا يتم إرسال بريد، ولا إنشاء reset token، ولا تغيير كلمة المرور.
- إزالة التنسيقات المكتوبة داخل عناصر HTML من نموذج تسجيل الدخول، ونقلها إلى `assets/css/auth.css`.
- نقل قيم أشرطة التقدم إلى `data-width` وتطبيقها بواسطة JavaScript.
- إضافة حركة دخول خفيفة لمحتوى الصفحات، مع احترام إعداد `prefers-reduced-motion`.
- ضبط المنطقة الزمنية للتطبيق على `Africa/Cairo`.
- تحديث README ليتوافق مع وضع Forgot Password التجريبي وإعدادات التشغيل.

## نتائج الفحص الآلي
- فحص جميع ملفات PHP باستخدام `php -l`: لا توجد أخطاء Syntax.
- فحص ملفات JavaScript باستخدام `node --check`: لا توجد أخطاء Syntax.
- ملفات CSS تتضمن Keyframe Animations وTransitions، منها حركة صفحة التطبيق وحركة بطاقة تسجيل الدخول والتنبيهات.
- لا توجد خصائص `style=` ثابتة متبقية في صفحات PHP بعد التعديل؛ القيم الديناميكية لأشرطة التقدم تُمرر كـ data attributes.

## حدود المراجعة
هذه مراجعة للكود وفحص Syntax، وليست اختبار تشغيل متكامل. لم يتم تشغيل Apache/MySQL أو اختبار جميع الأدوار والسيناريوهات داخل متصفح فعلي. لذلك يجب تجربة تسجيل الدخول، Remember Me، إنشاء مشروع ومهمة، Kanban، الإشعارات، والصلاحيات بعد الاستيراد.

## التشغيل المحلي
1. فك الضغط وانسخ مجلد `TaskFlow` إلى `C:\\xampp\\htdocs\\`.
2. شغّل Apache وMySQL.
3. أنشئ قاعدة بيانات باسم `taskflow` أو استخدم Import لاستيراد `database/taskflow.sql` في phpMyAdmin.
4. راجع `config/database.php` و`config/app.php`.
5. افتح `http://localhost/TaskFlow/database/seed.php` لإنشاء حسابات الاختبار، ثم احذف `database/seed.php` بعد ذلك.
6. افتح `http://localhost/TaskFlow/`.

كلمة مرور حسابات الاختبار: `Password123`.

## الاستضافة
ملفات الإعداد المرفقة افتراضية لـ XAMPP. قبل الرفع إلى InfinityFree أو أي استضافة أخرى، يجب ضبط `DB_HOST` و`DB_NAME` و`DB_USER` و`DB_PASS` و`BASE_URL` حسب بيانات الاستضافة. لا تستورد `taskflow.sql` فوق قاعدة بيانات تحتوي بالفعل على بيانات؛ استخدم ملفات الترقية المناسبة فقط.
