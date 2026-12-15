الوثيقة المعمارية والتقنية
(Project Specification v1.0) (PHP MVC) (ERP + POS)

اسم المشروع: 7X Café Manager

نوع المشروع: نظام ويب متكامل لإدارة المقاهي والمطاعم الصغيرة والمتوسطة.

السوق المستهدف: المقاهي في المغرب، مع إمكانية التوسع لاحقاً.

الهدف: بناء نظام مركزي لإدارة جميع عمليات المقهى، ابتداءً من استقبال طلب الزبون وانتهاءً بالمبيعات والمخزون والمشتريات والمحاسبة والتقارير.

هذه الوثيقة ستكون المرجع الأساسي أثناء البرمجة. أي وحدة سنطورها يجب أن تحترم القرارات المعمارية وقواعد البيانات المحددة هنا.
القسم الأول: الرؤية والمتطلبات الوظيفية
1. المواصفات المعتمدة
الخاصية	القرار
طبيعة النشاط	مقهى + مطعم
حجم النشاط	متوسط
التشغيل	Local Server + LAN
الواجهة	موقع ويب
اللغات	العربية والفرنسية
اتجاه الواجهة	RTL / LTR
التصميم	Light Professional
Backend	PHP 8.3+
Architecture	Custom MVC
Database	MySQL / MariaDB
Frontend	HTML, CSS, JavaScript
Currency	MAD (DH)
Timezone	Africa/Casablanca
Responsive	Desktop + Tablet + Mobile
2. الهدف التشغيلي
النظام سيغطي دورة العمل كاملة:

الزبون

طلب مشروب أو وجبة أو حجز طاولة

POS — استقبال الطلب

اختيار المنتجات والإضافات والطاولة

Kitchen / Bar

إرسال الطلبات للتحضير

Stock Management

خصم المكونات وتسجيل حركة المخزون

Payments & Cash

تسجيل المدفوعات وإدارة الصندوق

Reports & Analytics

الإيرادات والتكاليف والأرباح والأداء
3. المستخدمون والصلاحيات
سنستخدم نظام RBAC (Role-Based Access Control).
الدور	الصلاحيات
Owner	جميع الصلاحيات والإعدادات
Manager	الإدارة والمراقبة والتقارير
Cashier	المبيعات والمدفوعات والصندوق
Waiter	الطاولات والطلبات
Barista	تحضير المشروبات
Chef	تحضير الأطعمة
Stock Manager	المخزون والمشتريات
Accountant	المصاريف والتقارير المالية
يجب أن تكون الصلاحيات قابلة للتخصيص، وليس مجرد أدوار ثابتة.

أمثلة:
- السماح للكاشير بالخصم حتى نسبة معينة.
- منع النادل من حذف الطلبات المدفوعة.
- منع الموظف من الاطلاع على الأرباح.
- السماح للمدير بمراجعة وإلغاء العمليات وفق ضوابط.
- تسجيل هوية المستخدم الذي نفذ كل عملية حساسة.
القسم الثاني: الوحدات الوظيفية
4. Dashboard — لوحة القيادة
تعرض المعلومات التالية:
- إجمالي مبيعات اليوم.
- عدد الطلبات.
- متوسط قيمة الطلب.
- الإيرادات حسب طريقة الدفع.
- المصاريف.
- الأرباح التقديرية.
- الطلبات قيد التحضير.
- الطاولات المشغولة والمتاحة.
- المنتجات الأكثر مبيعاً.
- المخزون الذي وصل إلى الحد الأدنى.
- أداء الموظفين.
- مقارنة المبيعات بين الفترات.
يجب أن تكون جميع المؤشرات مرتبطة بالبيانات الحقيقية من قاعدة البيانات، مع إمكانية تحديد الفترة الزمنية.
5. POS — نقطة البيع
هذه أهم وحدة في المشروع.

إدارة الطلبات:
- طلب داخل المقهى Dine-in.
- طلب خارجي Takeaway.
- طلب توصيل Delivery.
- ربط الطلب بطاولة.
- إضافة وحذف المنتجات قبل تأكيدها.
- تعديل الكمية.
- إضافة ملاحظات خاصة.
- تعليق الطلب واسترجاعه.
- دمج الطلبات.
- نقل الطلب من طاولة لأخرى.
- تقسيم الفاتورة.
- تقسيم الدفع بين عدة أشخاص.
- خصومات على المنتج أو الطلب.
- إلغاء الطلب مع تسجيل السبب والصلاحية.
إدارة الفواتير:
- رقم فريد لكل فاتورة.
- تاريخ ووقت البيع.
- الموظف المسؤول.
- المنتجات والكميات والأسعار.
- الخصومات والضرائب.
- المدفوع والمتبقي.
- طباعة الفاتورة.
- إعادة طباعة الفاتورة مع تسجيل العملية.
طرق الدفع:
- Cash.
- Card.
- Other configurable methods.
- Mixed Payment.
- Partial Payment.
يجب الفصل بين حالة الطلب وحالة الدفع. فقد يكون الطلب جاهزاً لكن لم يسدد بالكامل.
6. Tables Management
- إنشاء مناطق مثل Indoor وOutdoor وTerrace.
- إضافة الطاولات.
- تحديد سعة كل طاولة.
- حالة الطاولة.
- ربط الطلبات بالطاولات.
- مدة إشغال الطاولة.
- نقل الطلب بين الطاولات.
- دمج الطاولات.
- معرفة الطاولات المتاحة.
الحالات:

Available → Occupied → Reserved → Cleaning
7. Menu Management
إدارة قائمة المقهى:
- Categories.
- Products.
- Product Variants.
- Sizes.
- Add-ons.
- Extras.
- Product Images.
- Descriptions.
- Availability.
- Selling Prices.
- Tax Configuration.
مثال:
المنتج	الحجم	السعر
Cappuccino	Small	15 DH
Cappuccino	Medium	20 DH
Cappuccino	Large	25 DH
يمكن أن يكون للمنتج أكثر من حجم، ويمكن ربطه بوصفة مختلفة حسب الحجم.
8. Kitchen & Bar Management
تقسيم محطات التحضير:
- Coffee Bar.
- Cold Drinks.
- Kitchen.
- Desserts.
كل طلب يصل إلى المحطة المناسبة حسب المنتجات.

حالات التحضير:

Pending → Preparing → Ready → Served

الخصائص:
- شاشة خاصة بالمطبخ.
- شاشة خاصة بالبار.
- ترتيب الطلبات حسب وقت الاستلام.
- عرض وقت الانتظار.
- إشعار عند جاهزية الطلب.
- إلغاء أو إعادة فتح عنصر وفق الصلاحيات.
- طباعة تذكرة التحضير عند الحاجة.
9. Inventory Management
هذه الوحدة مسؤولة عن التحكم في جميع المواد.

أنواع المخزون:
- المواد الأولية: قهوة، حليب، سكر.
- المنتجات الجاهزة.
- المنتجات التي تباع مباشرة.
- مواد التعبئة والتغليف.
- مستلزمات التشغيل.
الخصائص:
- تعريف المواد.
- وحدات القياس.
- التحويل بين الوحدات.
- المخازن.
- أرصدة المخزون.
- الحد الأدنى.
- حركات المخزون.
- الجرد.
- التالف والهدر.
- تواريخ انتهاء الصلاحية.
- تتبع الدفعات.
- تسوية الفروقات.
يجب أن يكون المخزون قائماً على سجل حركات Stock Ledger، وليس مجرد رقم يتم تغييره مباشرة.
10. Recipes & Costing
مثال وصفة Cappuccino Medium:
المادة	الكمية
Coffee Beans	18 g
Milk	150 ml
Cup	1 Unit
عند بيع المنتج، تُحسب تكلفة المكونات وتُسجل حركات استهلاكها.

يجب دعم:
- وصفات حسب الحجم.
- إضافات لها استهلاك إضافي.
- وصفات فرعية.
- تكلفة الوصفة.
- تغيير تكلفة المواد بمرور الوقت.
- مقارنة التكلفة بسعر البيع.
- حساب هامش الربح التقديري.
11. Purchases & Suppliers
- تعريف الموردين.
- بيانات الاتصال.
- طلبات الشراء.
- فواتير الموردين.
- استلام المشتريات.
- الدفعات للموردين.
- الديون المتبقية.
- مرتجعات المشتريات.
- سجل المعاملات.
- مقارنة أسعار الموردين.
12. Customers & Loyalty
- تسجيل الزبائن.
- الاسم ورقم الهاتف.
- سجل المشتريات.
- إجمالي المشتريات.
- النقاط.
- المكافآت.
- مستويات الولاء.
- الخصومات الخاصة.
- سجل الحجوزات.
- ملاحظات خدمة العملاء.
13. Reservations
- حجز طاولة.
- تاريخ ووقت الحجز.
- عدد الأشخاص.
- معلومات الزبون.
- مدة الحجز.
- تأكيد الحجز.
- الإلغاء.
- تسجيل الحضور.
- ربط الحجز بالطاولة.
14. Employees & Attendance
- بيانات الموظفين.
- الوظائف.
- تاريخ التوظيف.
- حسابات المستخدمين.
- تسجيل الحضور والانصراف.
- جداول العمل.
- الغياب والتأخير.
- تقارير ساعات العمل.
- سجل نشاط الموظف.
15. Cash Management
- فتح الصندوق.
- رصيد البداية.
- تسجيل المبيعات النقدية.
- المصاريف النقدية.
- السحوبات.
- الإيداعات.
- إغلاق الوردية.
- المبلغ المتوقع.
- المبلغ الفعلي.
- الفرق بينهما.
- تقرير الصندوق.
يجب أن يكون لكل موظف أو وردية جلسة صندوق مستقلة حسب إعدادات المقهى.
16. Expenses & Financial Reports
أنواع المصاريف:
- الإيجار.
- الكهرباء.
- الماء.
- الإنترنت.
- الأجور.
- الصيانة.
- المشتريات.
- النقل.
- مصاريف أخرى.
التقارير:
- المبيعات.
- المشتريات.
- المصاريف.
- الأرباح الإجمالية.
- هامش الربح.
- الأرباح التشغيلية التقديرية.
- الديون المستحقة.
- التدفقات النقدية.
ملاحظة محاسبية: تقارير الأرباح التشغيلية لا تعني تلقائياً وجود نظام محاسبة قانوني كامل. سنفصل لاحقاً بين تقارير الإدارة والمحاسبة ذات القيد المزدوج إذا تطلب النشاط ذلك.
17. Reports & Analytics
كل تقرير يجب أن يدعم:
- تحديد الفترة.
- الفلترة.
- البحث.
- الترتيب.
- Pagination.
- التصدير PDF.
- التصدير Excel.
- الطباعة.
18. Notifications & Audit Logs
الإشعارات:
- مخزون منخفض.
- منتج غير متوفر.
- انتهاء صلاحية مادة.
- فاتورة مورد غير مدفوعة.
- حجز قادم.
- فرق في الصندوق.
- إلغاء عملية حساسة.
Audit Logs:
- تسجيل الدخول والخروج.
- إنشاء الطلبات.
- تعديل الأسعار.
- الخصومات.
- إلغاء المبيعات.
- تعديل المخزون.
- عمليات الصندوق.
- تغيير الصلاحيات.
القسم الثالث: التصميم المعماري للنظام
19. البنية التقنية
سنعتمد معمارية MVC مخصصة باستخدام PHP، دون Laravel أو إطار عمل ثقيل.
مكونات النظام
الطبقة	المسؤولية
Presentation	عرض الصفحات والواجهات
Controllers	استقبال الطلبات وتوجيه العمليات
Services	منطق الأعمال والعمليات المعقدة
Models	التعامل مع قاعدة البيانات
Repositories	استعلامات البيانات المنظمة
Middleware	المصادقة والصلاحيات والحماية
Core	Router, Request, Response, Database
Database	تخزين البيانات والعلاقات
قرار معماري مهم: لن نضع منطق الأعمال داخل Controllers، ولن نكتب استعلامات SQL داخل ملفات Views.

مثال:

عند بيع Cappuccino:
POSController
     |
     v
OrderService
     |
     +---- OrderRepository
     |
     +---- InventoryService
     |
     +---- KitchenService
     |
     +---- PaymentService
     |
     v
Database Transaction

تُنفذ العمليات المترابطة داخل معاملة قاعدة بيانات واحدة عندما يلزم ذلك، لتجنب تسجيل بيع دون تسجيل حركة المخزون أو العكس.
20. بنية التشغيل عبر LAN
سيكون هناك حاسوب رئيسي يعمل كسيرفر داخل المقهى، وبقية الأجهزة تدخل إلى الموقع من المتصفح.

مثال افتراضي:
الجهاز	العنوان
Main Server	192.168.10.10
Cashier PC	192.168.10.11
Manager PC	192.168.10.12
Kitchen Tablet	192.168.10.13
Waiter Tablet	192.168.10.14
عنوان الموقع:

http://192.168.10.10/cafe

هذه عناوين مقترحة وليست عناوين مفروضة على الشبكة.
قواعد التشغيل
1. السيرفر يستضيف Apache وPHP وMySQL.
2. جميع الأجهزة تستخدم نفس قاعدة البيانات المركزية عبر الموقع.
3. لا نثبت قاعدة البيانات على أجهزة الموظفين.
4. لا نسمح بالوصول المباشر إلى MySQL من شبكة الموظفين.
5. نستخدم عنوان IP ثابتاً للسيرفر.
6. نخصص نسخاً احتياطية تلقائية.
7. نستخدم اتصالاً محلياً آمناً، مع HTTPS داخل الشبكة عند تجهيز الشهادات.
مهم: إذا تعطل السيرفر، سيتوقف النظام لدى جميع الأجهزة. لذلك سنضع خطة نسخ احتياطي واستعادة، ويمكن إضافة سيرفر احتياطي لاحقاً.
21. تحديث البيانات بين الأجهزة
مثال: عندما يسجل الكاشير طلباً جديداً، يجب أن يظهر فوراً على شاشة المطبخ.

لدينا خياران:
التقنية	الاستخدام
AJAX Polling	تحديث دوري كل عدة ثوانٍ
WebSocket	تحديث فوري دون طلب دوري مستمر
سنبدأ بـ AJAX Polling بتردد مناسب، ثم نضيف WebSocket عند الحاجة.

لا نحتاج إلى تعقيد البنية منذ اليوم الأول.
22. معايير الأداء والجودة
هذه أهداف هندسية أولية للاختبار، وليست ضمانات أداء مسبقة.
- تحميل الصفحات المعتادة خلال أقل من ثانيتين على الشبكة المحلية.
- تنفيذ عمليات POS بسرعة عالية.
- دعم عدة مستخدمين في الوقت نفسه.
- استخدام Pagination للجداول الكبيرة.
- إضافة Indexes للاستعلامات المتكررة.
- عدم تكرار الفواتير بسبب النقر المزدوج.
- استخدام Transactions للعمليات المالية والمخزنية.
- الاحتفاظ بسجل التغييرات.
- معالجة الأخطاء دون كشف معلومات قاعدة البيانات.
القسم الرابع: تصميم قاعدة البيانات Database Design
(MySQL / InnoDB)
23. المبادئ الأساسية لقاعدة البيانات
قبل تحديد الجداول، هناك قرارات يجب تثبيتها:
1. جميع الجداول الأساسية تستخدم Primary Key.
2. العلاقات تستخدم Foreign Keys.
3. تخزين الأموال باستخدام DECIMAL وليس FLOAT.
4. تخزين التاريخ والوقت بشكل موحد، مع ضبط عرض الوقت على توقيت المغرب.
5. عدم حذف الفواتير والدفعات نهائياً بعد اعتمادها.
6. استخدام Status بدلاً من حذف السجلات التاريخية.
7. كل حركة مخزون يجب أن تكون موثقة.
8. كل عملية مالية يجب أن ترتبط بمستخدم.
9. حفظ سعر المنتج وقت البيع، حتى لو تغير سعره لاحقاً.
10. استخدام utf8mb4 لدعم العربية والفرنسية.
24. مخطط العلاقات ERD
هذا هو التصور العام للعلاقات الرئيسية:
#chatgpt-mermaid-_r_t6_{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,"Segoe UI",Helvetica,"Apple Color Emoji",Arial,sans-serif,"Segoe UI Emoji","Segoe UI Symbol";font-size:16px;fill:rgb(237, 237, 237);}@keyframes edge-animation-frame{from{stroke-dashoffset:0;}}@keyframes dash{to{stroke-dashoffset:0;}}#chatgpt-mermaid-_r_t6_ .edge-animation-slow{stroke-dasharray:9,5!important;stroke-dashoffset:900;animation:dash 50s linear infinite;stroke-linecap:round;}#chatgpt-mermaid-_r_t6_ .edge-animation-fast{stroke-dasharray:9,5!important;stroke-dashoffset:900;animation:dash 20s linear infinite;stroke-linecap:round;}#chatgpt-mermaid-_r_t6_ .error-icon{fill:rgb(48, 48, 48);}#chatgpt-mermaid-_r_t6_ .error-text{fill:rgb(237, 237, 237);stroke:rgb(237, 237, 237);}#chatgpt-mermaid-_r_t6_ .edge-thickness-normal{stroke-width:1px;}#chatgpt-mermaid-_r_t6_ .edge-thickness-thick{stroke-width:3.5px;}#chatgpt-mermaid-_r_t6_ .edge-pattern-solid{stroke-dasharray:0;}#chatgpt-mermaid-_r_t6_ .edge-thickness-invisible{stroke-width:0;fill:none;}#chatgpt-mermaid-_r_t6_ .edge-pattern-dashed{stroke-dasharray:3;}#chatgpt-mermaid-_r_t6_ .edge-pattern-dotted{stroke-dasharray:2;}#chatgpt-mermaid-_r_t6_ .marker{fill:rgb(175, 175, 175);stroke:rgb(175, 175, 175);}#chatgpt-mermaid-_r_t6_ .marker.cross{stroke:rgb(175, 175, 175);}#chatgpt-mermaid-_r_t6_ svg{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,"Segoe UI",Helvetica,"Apple Color Emoji",Arial,sans-serif,"Segoe UI Emoji","Segoe UI Symbol";font-size:16px;}#chatgpt-mermaid-_r_t6_ p{margin:0;}#chatgpt-mermaid-_r_t6_ .entityBox{fill:rgb(9, 23, 44);stroke:rgb(31, 78, 148);}#chatgpt-mermaid-_r_t6_ .relationshipLabelBox{fill:rgb(48, 48, 48);opacity:0.7;background-color:rgb(48, 48, 48);}#chatgpt-mermaid-_r_t6_ .relationshipLabelBox rect{opacity:0.5;}#chatgpt-mermaid-_r_t6_ .labelBkg{background-color:rgba(48, 48, 48, 0.5);}#chatgpt-mermaid-_r_t6_ .edgeLabel{background-color:rgb(0, 0, 0);}#chatgpt-mermaid-_r_t6_ .edgeLabel .label rect{fill:rgb(0, 0, 0);}#chatgpt-mermaid-_r_t6_ .edgeLabel .label text{fill:rgb(237, 237, 237);}#chatgpt-mermaid-_r_t6_ .edgeLabel .label{fill:rgb(31, 78, 148);font-size:14px;}#chatgpt-mermaid-_r_t6_ .label{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,"Segoe UI",Helvetica,"Apple Color Emoji",Arial,sans-serif,"Segoe UI Emoji","Segoe UI Symbol";color:rgb(237, 237, 237);}#chatgpt-mermaid-_r_t6_ .edge-pattern-dashed{stroke-dasharray:8,8;}#chatgpt-mermaid-_r_t6_ .node rect,#chatgpt-mermaid-_r_t6_ .node circle,#chatgpt-mermaid-_r_t6_ .node ellipse,#chatgpt-mermaid-_r_t6_ .node polygon{fill:rgb(9, 23, 44);stroke:rgb(31, 78, 148);stroke-width:1px;}#chatgpt-mermaid-_r_t6_ .relationshipLine{stroke:rgb(175, 175, 175);stroke-width:1px;fill:none;}#chatgpt-mermaid-_r_t6_ .marker{fill:none!important;stroke:rgb(175, 175, 175)!important;stroke-width:1;}#chatgpt-mermaid-_r_t6_ [data-look=neo].labelBkg{background-color:rgba(48, 48, 48, 0.5);}#chatgpt-mermaid-_r_t6_ .node .neo-node{stroke:rgb(31, 78, 148);}#chatgpt-mermaid-_r_t6_ [data-look="neo"].node rect,#chatgpt-mermaid-_r_t6_ [data-look="neo"].cluster rect,#chatgpt-mermaid-_r_t6_ [data-look="neo"].node polygon{stroke:url(#chatgpt-mermaid-_r_t6_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-_r_t6_ [data-look="neo"].swimlane.cluster rect{filter:none;}#chatgpt-mermaid-_r_t6_ [data-look="neo"].node path{stroke:url(#chatgpt-mermaid-_r_t6_-gradient);stroke-width:1px;}#chatgpt-mermaid-_r_t6_ [data-look="neo"].node .outer-path{filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-_r_t6_ [data-look="neo"].node .neo-line path{stroke:rgb(31, 78, 148);filter:none;}#chatgpt-mermaid-_r_t6_ [data-look="neo"].node circle{stroke:url(#chatgpt-mermaid-_r_t6_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-_r_t6_ [data-look="neo"].node circle .state-start{fill:#000000;}#chatgpt-mermaid-_r_t6_ [data-look="neo"].icon-shape .icon{fill:url(#chatgpt-mermaid-_r_t6_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-_r_t6_ [data-look="neo"].icon-shape .icon-neo path{stroke:url(#chatgpt-mermaid-_r_t6_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-_r_t6_ :root{--mermaid-font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,"Segoe UI",Helvetica,"Apple Color Emoji",Arial,sans-serif,"Segoe UI Emoji","Segoe UI Symbol";}USERSORDERSCUSTOMERSDINING_TABLESORDER_ITEMSPRODUCTSPRODUCT_VARIANTSORDER_ITEM_ADDONSPAYMENTSCASH_SESSIONSCASH_MOVEMENTSCATEGORIESRECIPESRECIPE_ITEMSINVENTORY_ITEMSSTOCK_MOVEMENTSSTOCK_LOCATIONSSTOCK_BALANCESSUPPLIERSPURCHASE_ORDERSPURCHASE_ORDER_ITEMSAUDIT_LOGSKITCHEN_STATIONSKITCHEN_TICKETSRESERVATIONScreatesplacesassignedcontainssold_asvariantincludesreceivesopenscontainsgroupshascontainsingredienttrackedstoresbalancessuppliescontainsperformsreceivesgeneratesreserved




25. تقسيم قاعدة البيانات إلى مجموعات
سنقسمها منطقياً إلى 10 مجموعات.
المجموعة	الجداول
Core & Security	users, roles, permissions, settings
Restaurant	dining_areas, dining_tables, reservations
Menu	categories, products, product_variants, addons
Sales	orders, order_items, payments
Kitchen	kitchen_stations, kitchen_tickets, kitchen_ticket_items
Inventory	inventory_items, recipes, recipe_items, stock_movements
Purchasing	suppliers, purchase_orders, purchase_order_items
Finance	cash_sessions, cash_movements, expenses
HR & CRM	employees, attendance, customers
System	audit_logs, notifications, backups
26. قاموس الجداول Database Dictionary
فيما يلي التصميم المقترح للجداول وحقولها الرئيسية.
A. Core & Security
الجدول	الحقول الأساسية
branches	id, name, address, phone, is_active
users	id, username, password_hash, employee_id, is_active
roles	id, name, description
permissions	id, permission_key, description
user_roles	user_id, role_id
role_permissions	role_id, permission_id
settings	id, setting_key, setting_value, type
audit_logs	id, user_id, action, entity_type, entity_id, old_values, new_values, created_at
notifications	id, user_id, title, message, type, is_read, created_at
B. Employees & Customers
الجدول	الحقول الأساسية
employees	id, branch_id, full_name, phone, job_title, hire_date, status
attendance	id, employee_id, check_in, check_out, status
customers	id, name, phone, email, loyalty_points, notes
C. Restaurant & Reservations
الجدول	الحقول الأساسية
dining_areas	id, branch_id, name
dining_tables	id, area_id, table_number, capacity, status
reservations	id, customer_id, table_id, reservation_date, guests_count, status, notes
D. Menu
الجدول	الحقول الأساسية
categories	id, parent_id, name_ar, name_fr, sort_order, is_active
products	id, category_id, name_ar, name_fr, description_ar, description_fr, image, type, is_active
product_variants	id, product_id, name_ar, name_fr, sku, price, cost_price, is_active
addon_groups	id, name_ar, name_fr, min_select, max_select
addons	id, name_ar, name_fr, price, is_active
product_addon_groups	product_id, addon_group_id
product_addon_items	addon_group_id, addon_id
E. Sales & POS
الجدول	الحقول الأساسية
orders	id, order_number, branch_id, customer_id, table_id, user_id, order_type, status, subtotal, discount, tax, total, created_at
order_items	id, order_id, product_id, variant_id, quantity, unit_price, discount, tax, total, notes, status
order_item_addons	id, order_item_id, addon_id, addon_name_snapshot, price, quantity
payments	id, order_id, payment_method, amount, status, reference, paid_at
F. Kitchen
الجدول	الحقول الأساسية
kitchen_stations	id, branch_id, name, is_active
kitchen_tickets	id, order_id, station_id, status, created_at
kitchen_ticket_items	id, ticket_id, order_item_id, status, started_at, ready_at
G. Inventory & Recipes
الجدول	الحقول الأساسية
units	id, name, symbol, unit_type
inventory_items	id, name_ar, name_fr, sku, unit_id, minimum_stock, is_active
stock_locations	id, branch_id, name
stock_balances	id, item_id, location_id, quantity
stock_movements	id, item_id, location_id, movement_type, quantity, unit_cost, reference_type, reference_id, user_id, created_at
recipes	id, product_id, variant_id, name
recipe_items	id, recipe_id, inventory_item_id, quantity, unit_id
H. Purchasing
الجدول	الحقول الأساسية
suppliers	id, name, phone, email, address
purchase_orders	id, supplier_id, order_number, status, subtotal, tax, total, paid_amount, created_at
purchase_order_items	id, purchase_order_id, inventory_item_id, quantity, unit_cost, total
I. Finance & Cash
الجدول	الحقول الأساسية
cash_sessions	id, user_id, opening_balance, closing_balance, expected_balance, status, opened_at, closed_at
cash_movements	id, session_id, movement_type, amount, reason, reference_type, reference_id
expense_categories	id, name_ar, name_fr
expenses	id, category_id, user_id, amount, payment_method, description, expense_date
J. System & Operations
الجدول	الحقول الأساسية
backup_logs	id, filename, backup_type, status, created_at
activity_logs	يمكن دمجها مع audit_logs لتجنب التكرار
app_translations	id, translation_key, locale, translation_value
ملاحظة: بعض الجداول ستحتاج إلى حقول إضافية مثل branch_id و`created_at` و`updated_at` و`deleted_at` وفق طبيعة البيانات. كما سنضيف قيود التفرد والفهارس والمفاتيح الخارجية في ملفات migrations.
27. قواعد البيانات المهمة التي يجب ألا نخطئ فيها
هناك مجموعة من القواعد التجارية التي تؤثر مباشرة على تصميم الجداول.

أولاً: المبيعات
- الطلب يمكن أن يحتوي عدة منتجات.
- المنتج يمكن أن يحتوي عدة إضافات.
- الفاتورة يمكن أن تحتوي عدة دفعات.
- لا يمكن اعتماد فاتورة بدون عناصر.
- يجب حفظ Snapshot للسعر والاسم والضريبة وقت البيع.
- لا تتغير الفاتورة القديمة عند تغيير سعر المنتج.
ثانياً: المخزون
- الشراء يزيد المخزون عند الاستلام الفعلي.
- البيع يخصم المواد وفق الوصفة.
- الإلغاء يعكس حركات المخزون التي سبق تسجيلها.
- لا يجوز تعديل رصيد المخزون مباشرة دون حركة موثقة.
- لا يجوز أن تؤدي عملية متزامنة إلى خصم الكمية مرتين.
ثالثاً: الصندوق
- كل جلسة لها رصيد افتتاحي.
- كل حركة مالية مرتبطة بجلسة أو مرجع واضح.
- لا يمكن إغلاق جلسة مفتوحة مرتين.
- الفرق بين الرصيد المتوقع والفعلي يجب تسجيله.
- لا يمكن تغيير عملية مالية معتمدة دون عملية تصحيح موثقة.
رابعاً: الدقة المالية
- الأسعار والمبالغ تستخدم DECIMAL(12,2).
- الكميات المخزنية يمكن أن تستخدم DECIMAL(14,3).
- تُخزن الضرائب كنسب قابلة للضبط.
- تُحفظ طريقة احتساب الضريبة مع المعاملة.
- لا نثبت نسبة ضريبية واحدة داخل الكود.
القسم الخامس: قواعد العمل Business Logic
28. دورة حياة الطلب
#chatgpt-mermaid-_r_sv_{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,"Segoe UI",Helvetica,"Apple Color Emoji",Arial,sans-serif,"Segoe UI Emoji","Segoe UI Symbol";font-size:16px;fill:rgb(237, 237, 237);}@keyframes edge-animation-frame{from{stroke-dashoffset:0;}}@keyframes dash{to{stroke-dashoffset:0;}}#chatgpt-mermaid-_r_sv_ .edge-animation-slow{stroke-dasharray:9,5!important;stroke-dashoffset:900;animation:dash 50s linear infinite;stroke-linecap:round;}#chatgpt-mermaid-_r_sv_ .edge-animation-fast{stroke-dasharray:9,5!important;stroke-dashoffset:900;animation:dash 20s linear infinite;stroke-linecap:round;}#chatgpt-mermaid-_r_sv_ .error-icon{fill:rgb(48, 48, 48);}#chatgpt-mermaid-_r_sv_ .error-text{fill:rgb(237, 237, 237);stroke:rgb(237, 237, 237);}#chatgpt-mermaid-_r_sv_ .edge-thickness-normal{stroke-width:1px;}#chatgpt-mermaid-_r_sv_ .edge-thickness-thick{stroke-width:3.5px;}#chatgpt-mermaid-_r_sv_ .edge-pattern-solid{stroke-dasharray:0;}#chatgpt-mermaid-_r_sv_ .edge-thickness-invisible{stroke-width:0;fill:none;}#chatgpt-mermaid-_r_sv_ .edge-pattern-dashed{stroke-dasharray:3;}#chatgpt-mermaid-_r_sv_ .edge-pattern-dotted{stroke-dasharray:2;}#chatgpt-mermaid-_r_sv_ .marker{fill:rgb(175, 175, 175);stroke:rgb(175, 175, 175);}#chatgpt-mermaid-_r_sv_ .marker.cross{stroke:rgb(175, 175, 175);}#chatgpt-mermaid-_r_sv_ svg{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,"Segoe UI",Helvetica,"Apple Color Emoji",Arial,sans-serif,"Segoe UI Emoji","Segoe UI Symbol";font-size:16px;}#chatgpt-mermaid-_r_sv_ p{margin:0;}#chatgpt-mermaid-_r_sv_ .label{font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,"Segoe UI",Helvetica,"Apple Color Emoji",Arial,sans-serif,"Segoe UI Emoji","Segoe UI Symbol";color:rgb(237, 237, 237);}#chatgpt-mermaid-_r_sv_ .cluster-label text{fill:rgb(237, 237, 237);}#chatgpt-mermaid-_r_sv_ .cluster-label span{color:rgb(237, 237, 237);}#chatgpt-mermaid-_r_sv_ .cluster-label span p{background-color:transparent;}#chatgpt-mermaid-_r_sv_ .label text,#chatgpt-mermaid-_r_sv_ span{fill:rgb(237, 237, 237);color:rgb(237, 237, 237);}#chatgpt-mermaid-_r_sv_ .node rect,#chatgpt-mermaid-_r_sv_ .node circle,#chatgpt-mermaid-_r_sv_ .node ellipse,#chatgpt-mermaid-_r_sv_ .node polygon,#chatgpt-mermaid-_r_sv_ .node path{fill:rgb(9, 23, 44);stroke:rgb(31, 78, 148);stroke-width:1px;}#chatgpt-mermaid-_r_sv_ .rough-node .label text,#chatgpt-mermaid-_r_sv_ .node .label text,#chatgpt-mermaid-_r_sv_ .image-shape .label,#chatgpt-mermaid-_r_sv_ .icon-shape .label{text-anchor:middle;}#chatgpt-mermaid-_r_sv_ .node .katex path{fill:#000;stroke:#000;stroke-width:1px;}#chatgpt-mermaid-_r_sv_ .rough-node .label,#chatgpt-mermaid-_r_sv_ .node .label,#chatgpt-mermaid-_r_sv_ .image-shape .label,#chatgpt-mermaid-_r_sv_ .icon-shape .label{text-align:center;}#chatgpt-mermaid-_r_sv_ .node.clickable{cursor:pointer;}#chatgpt-mermaid-_r_sv_ .root .anchor path{fill:rgb(175, 175, 175)!important;stroke-width:0;stroke:rgb(175, 175, 175);}#chatgpt-mermaid-_r_sv_ .arrowheadPath{fill:rgb(175, 175, 175);}#chatgpt-mermaid-_r_sv_ .edgePath .path{stroke:rgb(175, 175, 175);stroke-width:1px;}#chatgpt-mermaid-_r_sv_ .flowchart-link{stroke:rgb(175, 175, 175);fill:none;}#chatgpt-mermaid-_r_sv_ .edgeLabel{background-color:rgb(0, 0, 0);text-align:center;}#chatgpt-mermaid-_r_sv_ .edgeLabel p{background-color:rgb(0, 0, 0);}#chatgpt-mermaid-_r_sv_ .edgeLabel rect{opacity:0.5;background-color:rgb(0, 0, 0);fill:rgb(0, 0, 0);}#chatgpt-mermaid-_r_sv_ .labelBkg{background-color:rgba(0, 0, 0, 0.5);}#chatgpt-mermaid-_r_sv_ .cluster rect{fill:rgb(48, 48, 48);stroke:rgba(255, 255, 255, 0.15);stroke-width:1px;}#chatgpt-mermaid-_r_sv_ .cluster text{fill:rgb(237, 237, 237);}#chatgpt-mermaid-_r_sv_ .cluster span{color:rgb(237, 237, 237);}#chatgpt-mermaid-_r_sv_ div.mermaidTooltip{position:absolute;text-align:center;max-width:200px;padding:2px;font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,"Segoe UI",Helvetica,"Apple Color Emoji",Arial,sans-serif,"Segoe UI Emoji","Segoe UI Symbol";font-size:12px;background:rgb(48, 48, 48);border:1px solid rgba(255, 255, 255, 0.15);border-radius:2px;pointer-events:none;z-index:100;}#chatgpt-mermaid-_r_sv_ .flowchartTitleText{text-anchor:middle;font-size:18px;fill:rgb(237, 237, 237);}#chatgpt-mermaid-_r_sv_ rect.text{fill:none;stroke-width:0;}#chatgpt-mermaid-_r_sv_ .icon-shape,#chatgpt-mermaid-_r_sv_ .image-shape{background-color:rgb(0, 0, 0);text-align:center;}#chatgpt-mermaid-_r_sv_ .icon-shape p,#chatgpt-mermaid-_r_sv_ .image-shape p{background-color:rgb(0, 0, 0);padding:2px;}#chatgpt-mermaid-_r_sv_ .icon-shape .label rect,#chatgpt-mermaid-_r_sv_ .image-shape .label rect{opacity:0.5;background-color:rgb(0, 0, 0);fill:rgb(0, 0, 0);}#chatgpt-mermaid-_r_sv_ .label-icon{display:inline-block;height:1em;overflow:visible;vertical-align:-0.125em;}#chatgpt-mermaid-_r_sv_ .node .label-icon path{fill:currentColor;stroke:revert;stroke-width:revert;}#chatgpt-mermaid-_r_sv_ .node .neo-node{stroke:rgb(31, 78, 148);}#chatgpt-mermaid-_r_sv_ [data-look="neo"].node rect,#chatgpt-mermaid-_r_sv_ [data-look="neo"].cluster rect,#chatgpt-mermaid-_r_sv_ [data-look="neo"].node polygon{stroke:url(#chatgpt-mermaid-_r_sv_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-_r_sv_ [data-look="neo"].swimlane.cluster rect{filter:none;}#chatgpt-mermaid-_r_sv_ [data-look="neo"].node path{stroke:url(#chatgpt-mermaid-_r_sv_-gradient);stroke-width:1px;}#chatgpt-mermaid-_r_sv_ [data-look="neo"].node .outer-path{filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-_r_sv_ [data-look="neo"].node .neo-line path{stroke:rgb(31, 78, 148);filter:none;}#chatgpt-mermaid-_r_sv_ [data-look="neo"].node circle{stroke:url(#chatgpt-mermaid-_r_sv_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-_r_sv_ [data-look="neo"].node circle .state-start{fill:#000000;}#chatgpt-mermaid-_r_sv_ [data-look="neo"].icon-shape .icon{fill:url(#chatgpt-mermaid-_r_sv_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-_r_sv_ [data-look="neo"].icon-shape .icon-neo path{stroke:url(#chatgpt-mermaid-_r_sv_-gradient);filter:drop-shadow( 1px 2px 2px rgba(185,185,185,1));}#chatgpt-mermaid-_r_sv_ .node text{font-size:14px;font-weight:600;letter-spacing:normal;fill:rgb(153, 206, 255);}#chatgpt-mermaid-_r_sv_ .edgeLabels text{font-size:13px;font-weight:600;letter-spacing:-0.08px;fill:rgb(153, 206, 255);}#chatgpt-mermaid-_r_sv_ .node tspan[font-weight="normal"],#chatgpt-mermaid-_r_sv_ .edgeLabels tspan[font-weight="normal"]{font-weight:600;}#chatgpt-mermaid-_r_sv_ .edgeLabel .label rect{opacity:1;rx:13px;ry:13px;fill:rgb(0, 14, 26);stroke:rgb(26, 62, 95);stroke-width:1px;}#chatgpt-mermaid-_r_sv_ .node rect,#chatgpt-mermaid-_r_sv_ .node circle,#chatgpt-mermaid-_r_sv_ .node ellipse,#chatgpt-mermaid-_r_sv_ .node polygon,#chatgpt-mermaid-_r_sv_ .node path{fill:rgb(0, 40, 77);stroke:rgba(255, 255, 255, 0.1);stroke-width:1px;}#chatgpt-mermaid-_r_sv_ .node rect{rx:16px;ry:16px;}#chatgpt-mermaid-_r_sv_ .mermaid-decision .label-container{fill:rgb(0, 14, 26);stroke:rgb(26, 62, 95);stroke-dasharray:2,2;}#chatgpt-mermaid-_r_sv_ .edgePaths .flowchart-link{stroke:rgb(175, 175, 175);stroke-width:1px;stroke-linecap:round;stroke-linejoin:round;}#chatgpt-mermaid-_r_sv_ .marker{fill:rgb(175, 175, 175);stroke:rgb(175, 175, 175);}#chatgpt-mermaid-_r_sv_ :root{--mermaid-font-family:-apple-system-body,ui-sans-serif,-apple-system,system-ui,"Segoe UI",Helvetica,"Apple Color Emoji",Arial,sans-serif,"Segoe UI Emoji","Segoe UI Symbol";}Create OrderAdd ProductsCalculate Prices and TaxesConfirm OrderSend to Kitchen or BarPreparingReadyServedPaymentFully Paid?Remaining BalanceCompletedNoYes




يمكن أن يتم الدفع قبل التحضير أو بعده، لذلك يجب أن تكون حالة الدفع مستقلة عن حالة التحضير.
29. دورة المخزون
مثال عملي:

لديك 10 كيلوغرامات من القهوة.
- استلام مشتريات: +10 kg.
- بيع Cappuccino: استهلاك 18 g.
- بيع Espresso: استهلاك حسب وصفته.
- تسجيل الهدر: حركة مستقلة.
- الجرد: مقارنة الرصيد النظري بالرصيد الفعلي.
المعادلة:
\[
\text{Current Stock} =
\text{Opening Stock} + \text{Incoming}
- \text{Outgoing} + \text{Adjustments}
\]
30. احتساب الأرباح
يجب التمييز بين الإيرادات والأرباح.
\[
\text{Gross Profit} =
\text{Net Sales} - \text{COGS}
\]
\[
\text{Operating Profit} =
\text{Gross Profit} - \text{Operating Expenses}
\]
حيث COGS هي تكلفة المنتجات المباعة.

يجب أن نتجنب احتساب المشتريات مرة ثانية كمصاريف تشغيلية إذا سبق احتساب تكلفة المواد عند استهلاكها، حتى لا يحدث ازدواج في المصروفات.
القسم السادس: التصميم التنفيذي لقاعدة البيانات
31. SQL — الهيكل الأساسي
سنستخدم InnoDB لضمان دعم العلاقات والمعاملات، مع utf8mb4 لدعم اللغتين.

هذا نموذج من Migration الأساسي الذي يثبت طريقة بناء الجداول، وليس ملف قاعدة البيانات النهائي الذي سيضم جميع الجداول السابقة.

CREATE DATABASE cafe_manager
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE cafe_manager;

-- 1. Branches
CREATE TABLE branches (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    address VARCHAR(255),
    phone VARCHAR(30),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Roles
CREATE TABLE roles (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL UNIQUE,
    description VARCHAR(255)
) ENGINE=InnoDB;

-- 3. Users
CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    branch_id BIGINT UNSIGNED NOT NULL,
    username VARCHAR(80) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    last_login DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (branch_id) REFERENCES branches(id)
) ENGINE=InnoDB;

-- 4. User Roles
CREATE TABLE user_roles (
    user_id BIGINT UNSIGNED NOT NULL,
    role_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (user_id, role_id),
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB;

-- 5. Customers
CREATE TABLE customers (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150),
    phone VARCHAR(30),
    email VARCHAR(150),
    loyalty_points INT DEFAULT 0,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 6. Dining Areas
CREATE TABLE dining_areas (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    branch_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    FOREIGN KEY (branch_id) REFERENCES branches(id)
) ENGINE=InnoDB;

-- 7. Dining Tables
CREATE TABLE dining_tables (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    area_id BIGINT UNSIGNED NOT NULL,
    table_number VARCHAR(30) NOT NULL,
    capacity SMALLINT UNSIGNED DEFAULT 2,
    status VARCHAR(20) DEFAULT 'available',
    FOREIGN KEY (area_id) REFERENCES dining_areas(id),
    UNIQUE (area_id, table_number)
) ENGINE=InnoDB;

-- 8. Categories
CREATE TABLE categories (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    parent_id BIGINT UNSIGNED NULL,
    name_ar VARCHAR(120) NOT NULL,
    name_fr VARCHAR(120),
    sort_order INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (parent_id) REFERENCES categories(id)
) ENGINE=InnoDB;

-- 9. Products
CREATE TABLE products (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id BIGINT UNSIGNED NOT NULL,
    name_ar VARCHAR(150) NOT NULL,
    name_fr VARCHAR(150),
    description_ar TEXT,
    description_fr TEXT,
    product_type VARCHAR(30) NOT NULL,
    image VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB;

-- 10. Product Variants
CREATE TABLE product_variants (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id BIGINT UNSIGNED NOT NULL,
    name_ar VARCHAR(100) NOT NULL,
    name_fr VARCHAR(100),
    sku VARCHAR(80) UNIQUE,
    price DECIMAL(12,2) NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

-- 11. Orders
CREATE TABLE orders (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(50) NOT NULL UNIQUE,
    branch_id BIGINT UNSIGNED NOT NULL,
    customer_id BIGINT UNSIGNED NULL,
    table_id BIGINT UNSIGNED NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    order_type VARCHAR(30) NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'open',
    payment_status VARCHAR(30) NOT NULL DEFAULT 'unpaid',
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
    discount DECIMAL(12,2) NOT NULL DEFAULT 0,
    tax_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
    total DECIMAL(12,2) NOT NULL DEFAULT 0,
    notes TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (branch_id) REFERENCES branches(id),
    FOREIGN KEY (customer_id) REFERENCES customers(id),
    FOREIGN KEY (table_id) REFERENCES dining_tables(id),
    FOREIGN KEY (user_id) REFERENCES users(id),
    INDEX idx_orders_date (created_at),
    INDEX idx_orders_status (status)
) ENGINE=InnoDB;

-- 12. Order Items
CREATE TABLE order_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    variant_id BIGINT UNSIGNED NOT NULL,
    product_name_snapshot VARCHAR(150) NOT NULL,
    variant_name_snapshot VARCHAR(100),
    quantity DECIMAL(12,3) NOT NULL,
    unit_price DECIMAL(12,2) NOT NULL,
    discount DECIMAL(12,2) DEFAULT 0,
    tax_amount DECIMAL(12,2) DEFAULT 0,
    total DECIMAL(12,2) NOT NULL,
    notes TEXT,
    status VARCHAR(30) DEFAULT 'pending',
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (variant_id) REFERENCES product_variants(id),
    INDEX idx_order_items_order (order_id)
) ENGINE=InnoDB;

-- 13. Payments
CREATE TABLE payments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    payment_method VARCHAR(30) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    status VARCHAR(30) DEFAULT 'completed',
    reference VARCHAR(120),
    paid_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id),
    INDEX idx_payments_order (order_id)
) ENGINE=InnoDB;

-- 14. Suppliers
CREATE TABLE suppliers (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    phone VARCHAR(30),
    email VARCHAR(150),
    address TEXT,
    is_active BOOLEAN DEFAULT TRUE
) ENGINE=InnoDB;

-- 15. Expenses
CREATE TABLE expenses (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    branch_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    payment_method VARCHAR(30) NOT NULL,
    description TEXT,
    expense_date DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (branch_id) REFERENCES branches(id),
    FOREIGN KEY (user_id) REFERENCES users(id),
    INDEX idx_expenses_date (expense_date)
) ENGINE=InnoDB;

32. ملاحظات ضرورية قبل اعتماد SQL النهائي
هذا الهيكل يوضح الجداول الأساسية. قبل تشغيله في الإنتاج سنضيف:
- جميع جداول المخزون والوصفات والمشتريات والمطبخ والصندوق.
- جدول الصلاحيات التفصيلية.
- الضرائب وقواعد احتسابها.
- أرشفة عمليات الإلغاء والاسترجاع.
- حقول التتبع والتعديل.
- قيود الكميات والمبالغ.
- العلاقات والفهارس الإضافية.
- حماية من تكرار الطلبات عند الإرسال المتزامن.
وسنقسم SQL إلى ملفات Migration مستقلة، بدلاً من وضع جميع الجداول في ملف واحد يصعب صيانته.
33. قواعد تسمية البيانات
للحفاظ على الاتساق:
العنصر	الأسلوب
Tables	snake_case
Columns	snake_case
Primary Keys	id
Foreign Keys	entity_id
Controllers	PascalCase
Models	PascalCase
Services	PascalCase
Methods	camelCase
Constants	UPPER_SNAKE_CASE
أمثلة:
OrderController.php
InventoryService.php
PaymentService.php
ProductRepository.php

orders
order_items
stock_movements
purchase_orders

القسم السابع: هيكل الملفات النهائي
34. Project Structure
هذا هو الهيكل الذي سنعتمده، مع فصل كل وحدة عن الأخرى:
7X-CAFE-MANAGER/
│
├── app/
│   ├── Controllers/
│   │   ├── AuthController.php
│   │   ├── DashboardController.php
│   │   ├── POSController.php
│   │   ├── OrderController.php
│   │   ├── TableController.php
│   │   ├── ProductController.php
│   │   ├── KitchenController.php
│   │   ├── InventoryController.php
│   │   ├── PurchaseController.php
│   │   ├── SupplierController.php
│   │   ├── CustomerController.php
│   │   ├── ReservationController.php
│   │   ├── EmployeeController.php
│   │   ├── CashController.php
│   │   ├── ExpenseController.php
│   │   ├── ReportController.php
│   │   └── SettingsController.php
│   │
│   ├── Models/
│   ├── Repositories/
│   ├── Services/
│   ├── Middleware/
│   ├── Validators/
│   ├── Helpers/
│   │
│   └── Views/
│       ├── layouts/
│       ├── components/
│       ├── auth/
│       ├── dashboard/
│       ├── pos/
│       ├── orders/
│       ├── tables/
│       ├── menu/
│       ├── kitchen/
│       ├── inventory/
│       ├── purchases/
│       ├── suppliers/
│       ├── customers/
│       ├── reservations/
│       ├── employees/
│       ├── cash/
│       ├── expenses/
│       ├── reports/
│       └── settings/
│
├── config/
│   ├── app.php
│   ├── database.php
│   ├── security.php
│   └── permissions.php
│
├── core/
│   ├── Application.php
│   ├── Router.php
│   ├── Controller.php
│   ├── Model.php
│   ├── Database.php
│   ├── Request.php
│   ├── Response.php
│   ├── Session.php
│   ├── Auth.php
│   └── Validator.php
│
├── database/
│   ├── migrations/
│   ├── seeders/
│   └── factories/
│
├── lang/
│   ├── ar/
│   └── fr/
│
├── public/
│   ├── index.php
│   ├── assets/
│   │   ├── css/
│   │   ├── js/
│   │   ├── images/
│   │   └── fonts/
│   └── uploads/
│
├── routes/
│   ├── web.php
│   └── api.php
│
├── storage/
│   ├── logs/
│   ├── backups/
│   ├── invoices/
│   └── exports/
│
├── tests/
│   ├── Unit/
│   ├── Integration/
│   └── Feature/
│
├── vendor/
├── .env
├── .env.example
├── .gitignore
├── composer.json
└── README.md

القسم الثامن: خطة التنفيذ
35. مراحل التطوير
لن نطور 18 وحدة في وقت واحد. سنبني النظام تدريجياً، وكل مرحلة يجب أن تكون قابلة للاختبار قبل الانتقال إلى المرحلة التالية.
1. المرحلة 0 — Project Foundation
   (الأساس)
   - إعداد بيئة PHP.
   - إنشاء Custom MVC.
   - إعداد Router.
   - إعداد PDO.
   - إنشاء نظام Migrations.
   - إنشاء نظام المصادقة.
   - إعداد اللغتين.
   - إعداد الواجهة الرئيسية.
2. المرحلة 1 — Core Management
   - المستخدمون.
   - الأدوار والصلاحيات.
   - الفروع والإعدادات.
   - الموظفون.
   - سجل النشاط.
3. المرحلة 2 — Menu & Restaurant
   - التصنيفات.
   - المنتجات.
   - الأحجام.
   - الإضافات.
   - الطاولات.
   - المناطق.
   - الحجوزات.
4. المرحلة 3 — POS & Orders
   (أهم مرحلة تشغيلية)
   - واجهة POS.
   - إدارة الطلبات.
   - حساب الفواتير.
   - الخصومات.
   - المدفوعات.
   - الطباعة.
   - تقسيم الفواتير.
5. المرحلة 4 — Kitchen & Bar
   - محطات التحضير.
   - شاشة المطبخ.
   - شاشة البار.
   - حالات الطلبات.
   - التحديث المباشر.
6. المرحلة 5 — Inventory & Recipes
   - المواد الأولية.
   - وحدات القياس.
   - الوصفات.
   - حركات المخزون.
   - الجرد.
   - الهدر.
   - حساب التكلفة.
7. المرحلة 6 — Purchasing
   - الموردون.
   - أوامر الشراء.
   - الاستلام.
   - فواتير الموردين.
   - المدفوعات والديون.
8. المرحلة 7 — Cash & Finance
   - الورديات.
   - فتح وإغلاق الصندوق.
   - المصاريف.
   - التقارير المالية.
   - حساب الأرباح.
9. المرحلة 8 — CRM & HR
   - الزبائن.
   - الولاء.
   - الموظفون.
   - الحضور.
   - جداول العمل.
10. المرحلة 9 — Reports & Analytics
    - لوحة القيادة النهائية.
    - التقارير.
    - الرسوم البيانية.
    - PDF وExcel.
11. المرحلة 10 — Security & Deployment
    - اختبار الصلاحيات.
    - اختبار الضغط والتزامن.
    - النسخ الاحتياطي.
    - الاستعادة.
    - اختبار الشبكة المحلية.
    - التوثيق والتسليم.
36. الاختبارات المطلوبة
لا نعتبر أي وحدة مكتملة بمجرد ظهور واجهتها.
الاختبار	مثال
Unit Testing	حساب مجموع الفاتورة
Integration Testing	البيع وخصم المخزون
Security Testing	منع الوصول دون صلاحية
Concurrency Testing	طلبان متزامنان من جهازين
Database Testing	سلامة العلاقات
UI Testing	العربية والفرنسية
LAN Testing	اتصال جميع الأجهزة
Recovery Testing	استعادة نسخة احتياطية
37. معايير قبول المشروع النهائي
يعتبر النظام جاهزاً للتشغيل التجريبي عندما يستطيع تنفيذ السيناريو التالي دون تدخل يدوي في قاعدة البيانات:
1. تسجيل دخول الكاشير.
2. فتح وردية الصندوق.
3. استقبال طلب من زبون.
4. اختيار طاولة.
5. إضافة مشروبات وأطعمة وإضافات.
6. إرسال الطلب إلى المطبخ والبار.
7. تغيير حالات التحضير.
8. تسجيل الدفع الكامل أو الجزئي.
9. طباعة الفاتورة.
10. خصم المكونات من المخزون.
11. تحديث رصيد الصندوق.
12. ظهور العملية في تقارير المبيعات.
13. احتساب تكلفة المنتجات والأرباح.
14. ظهور العملية في سجل النشاط.
القسم التاسع: الأمان والاستقرار
38. Security Architecture
يجب أن نعتمد هذه الإجراءات منذ بداية المشروع، وليس بعد الانتهاء منه.
المجال	الإجراء
Passwords	PHP password_hash / password_verify
SQL Injection	PDO Prepared Statements
CSRF	CSRF Tokens
XSS	Output Escaping
Authentication	Secure Sessions
Authorization	RBAC Middleware
Session	Regenerate Session ID
Database	Least Privilege
Audit	تسجيل العمليات الحساسة
Uploads	التحقق من الملفات والامتدادات
Backups	نسخ احتياطية دورية
LAN	تقييد الوصول إلى السيرفر
39. النسخ الاحتياطي
سننفذ نظاماً لإدارة النسخ الاحتياطية يتضمن:
- نسخة تلقائية يومية لقاعدة البيانات.
- نسخة أسبوعية إضافية.
- الاحتفاظ بعدد محدد من النسخ.
- إمكانية إنشاء نسخة يدوية.
- إمكانية استعادة نسخة سابقة.
- التحقق من سلامة النسخة.
- تسجيل تاريخ كل عملية.
تنبيه مهم: النسخ الموجودة على نفس حاسوب السيرفر لا تحمي من تلف القرص أو فقدان الجهاز. لذلك يجب توفير نسخة إضافية على قرص خارجي أو جهاز آخر.
40. حدود النسخة الأولى
حتى لا نخلط بين الخصائص الأساسية والخصائص التي تحتاج إلى بنية إضافية، سنعتمد التصنيف التالي:
الخاصية	النسخة الأولى
POS	كاملة
Kitchen & Bar	كاملة
Inventory	كاملة
Recipes	كاملة
Purchasing	كاملة
Cash Management	كاملة
Expenses	كاملة
Reservations	كاملة
CRM	أساسية مع الولاء
HR	إدارة وحضور أساسي
Accounting	تقارير تشغيلية
LAN	كاملة
Arabic / French	كاملة
Multi-branch	بنية قابلة للتوسع
Cloud Synchronization	خارج النطاق الحالي
Online Ordering	قابل للإضافة لاحقاً
Customer Mobile App	خارج النطاق الحالي
القسم العاشر: القرارات التقنية النهائية
41. قرارات لا نريد تغييرها أثناء التطوير دون سبب
Architecture (معتمد)

Custom MVC + Service Layer + Repository Pattern
Database (معتمد)

MySQL / MariaDB + InnoDB
Frontend (معتمد)

HTML + Tailwind CSS + Vanilla JavaScript
Communication (معتمد)

Fetch API + AJAX Polling
Interface (معتمد)

Light Professional + Arabic / French
Deployment (معتمد)

Local Apache Server + LAN
42. الهوية البصرية
أقترح اعتماد الهوية التالية:
العنصر	اللون
Main Background	#F7F8FA
Cards	#FFFFFF
Primary	#2563EB
Text	#172033
Secondary Text	#64748B
Borders	#E5E7EB
Success	#16A34A
Warning	#D97706
Danger	#DC2626
الأسلوب:
- تصميم نظيف واحترافي.
- Sidebar ثابت.
- Topbar بسيط.
- بطاقات إحصائية.
- جداول احترافية.
- Modals مخصصة.
- أزرار واضحة.
- مساحات بيضاء مريحة.
- دعم RTL وLTR.
- تصميم متجاوب.
القسم الحادي عشر: ترتيب بدء التنفيذ
أقترح ألا نبدأ بتصميم Dashboard مباشرة.

الترتيب الصحيح هو:
Development Roadmap
1. Database ERD النهائي
   تثبيت الجداول والعلاقات والقيود والفهارس.
2. Database Migrations
   إنشاء قاعدة البيانات بطريقة منظمة وقابلة للتحديث.
3. PHP Core MVC
   Router, Database, Controller, Model, Request, Response.
4. Authentication & Permissions
   تسجيل الدخول والصلاحيات والأدوار.
5. Design System
   بناء Sidebar وNavbar وComponents والنماذج والجداول.
6. Business Modules
   تطوير الوحدات وربطها ببعضها.
7. Testing & Deployment
   الاختبارات والتشغيل على الشبكة المحلية.
43. الملفات والوثائق التي يجب أن ينتجها المشروع
في النهاية، لا نريد فقط ملفات PHP، بل مشروعاً منظماً وقابلاً للصيانة:
- PROJECT_SPECIFICATION.md — وثيقة المتطلبات.
- ARCHITECTURE.md — المعمارية.
- DATABASE_ERD.md — العلاقات.
- DATABASE_SCHEMA.sql — مخطط قاعدة البيانات.
- API_DOCUMENTATION.md — توثيق الواجهات.
- INSTALLATION.md — دليل التثبيت.
- USER_MANUAL.md — دليل المستخدم.
- CHANGELOG.md — سجل التحديثات.
- TESTING.md — نتائج الاختبارات.
النتيجة المستهدفة

7X Café Manager سيكون موقعاً مركزياً يدير المقهى بالكامل: من الطلب والطاولة والمطبخ، إلى المخزون والموردين والصندوق والمصاريف والتقارير.

لن نعتمد على واجهات شكلية أو بيانات تجريبية في الوظائف النهائية؛ كل عملية يجب أن تكون مرتبطة بمنطق أعمال وقاعدة بيانات واختبارات.