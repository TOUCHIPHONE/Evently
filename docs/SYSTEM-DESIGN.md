# Evently — التحليل والتصميم الأكاديمي

## مشكلة البحث
تشتّت عملية إعلان الفعاليات والتسجيل والحضور وإصدار الشهادات بين أوراق ونماذج متعددة يؤدي إلى ازدواجية التسجيل وصعوبة ضبط المقاعد واستخراج التقارير. يهدف Evently إلى توحيد هذه العمليات ضمن نظام واحد للجامعة أو المؤسسة.

## أهداف النظام
- اكتشاف ونشر الفعاليات والورش والدورات من مصدر واحد.
- منع الازدواجية والتسجيل فوق السعة، مع إلغاء آمن للحجز.
- التحقق من الحضور باستخدام QR فريد، وإصدار شهادة قابلة للتحقق.
- لوحات إدارة منظمة وتقارير تستند إلى سجلات قاعدة البيانات.

## المتطلبات الوظيفية
1. حسابات وأدوار: مدير ومنظّم ومشارك.
2. مدير يضيف ويعدّل وينشر أو يلغي الفعالية، يرفع صورة الغلاف، يحدد المقاعد والجلسات والتواريخ.
3. مشارك يبحث ويحجز ويُلغي خلال فترة مسموحة، يرى التذكرة والشهادة.
4. منظّم يرى الفعاليات المسندة فقط ويفحص رموز QR ويؤكد الحضور.
5. النظام يمنع ازدواج التسجيل والحضور، ويتحقق من استحقاق الشهادة.
6. مدير يرى إحصائيات حقيقية، يدير المستخدمين والتصنيفات والإشعارات ويصدّر CSV.

## المتطلبات غير الوظيفية
- دعم RTL، توافق الهاتف، قابلية الاستخدام، حماية CSRF، بيانات الإدخال المدققة، كلمات المرور المجلّدة hashing.
- الاستجابة في زمن مناسب لعدد مستخدمي مشروع التخرج؛ سياسة صلاحيات على الخادم.
- تخزين الأسرار في `.env`، وعزل المستندات الخاصة، ورمز QR غير قابل للتخمين.
- أوقات تخزين وعرض متسقة على توقيت Asia/Baghdad محليًا؛ يضبط ذلك من `.env`.

## Use Case Diagram
```mermaid
flowchart RL
 P[مشارك] --> A((التسجيل والدخول))
 P --> B((استكشاف الفعاليات))
 P --> C((حجز مقعد))
 P --> D((إظهار تذكرة QR))
 P --> E((طلب شهادة PDF))
 O[منظّم] --> F((مشاهدة الفعاليات المسندة))
 O --> G((التحقق من التذكرة وتسجيل الحضور))
 X[مدير النظام] --> H((إدارة الفعاليات والجلسات))
 X --> I((إدارة المستخدمين والتصنيفات))
 X --> J((التقارير والإشعارات))
 X --> G
```

## Entity Relationship Diagram
```mermaid
erDiagram
 ROLES ||--o{ USERS : assigns
 CATEGORIES ||--o{ EVENTS : classifies
 USERS ||--o{ EVENTS : creates
 USERS ||--o{ REGISTRATIONS : books
 EVENTS ||--o{ REGISTRATIONS : accepts
 EVENTS ||--|{ EVENT_SESSIONS : contains
 USERS ||--o{ EVENT_ORGANIZERS : manages
 EVENTS ||--o{ EVENT_ORGANIZERS : has
 REGISTRATIONS ||--o{ ATTENDANCES : generates
 EVENT_SESSIONS ||--o{ ATTENDANCES : checked_in_at
 REGISTRATIONS ||--o| CERTIFICATES : earns
 USERS ||--o{ NOTIFICATIONS : receives
 USERS ||--o{ AUDIT_LOGS : performs
 ROLES { bigint id PK string slug UK }
 USERS { bigint id PK bigint role_id FK string email UK string password }
 CATEGORIES { bigint id PK string slug UK }
 EVENTS { bigint id PK bigint category_id FK bigint created_by FK string slug UK string status integer capacity }
 EVENT_SESSIONS { bigint id PK bigint event_id FK datetime starts_at datetime ends_at }
 EVENT_ORGANIZERS { bigint event_id FK bigint user_id FK }
 REGISTRATIONS { bigint id PK bigint event_id FK bigint user_id FK string ticket_hash UK string status }
 ATTENDANCES { bigint registration_id FK bigint event_session_id FK timestamp checked_in_at }
 CERTIFICATES { bigint registration_id FK string number UK string verification_code UK }
 NOTIFICATIONS { bigint user_id FK string title timestamp read_at }
 AUDIT_LOGS { bigint user_id FK string action }
```

## Activity Diagram — رحلة الحجز والحضور
```mermaid
flowchart TD
 A[اكتشاف الفعالية] --> B[تسجيل الدخول]
 B --> C{التسجيل مفتوح؟}
 C -->|لا| D[إظهار رسالة إغلاق التسجيل]
 C -->|نعم| E{مقعد متاح ولا يوجد تسجيل مؤكّد؟}
 E -->|لا| F[رسالة: ممتلئ أو مسجّل مسبقًا]
 E -->|نعم| G[إنشاء تسجيل داخل معاملة محمية]
 G --> H[إصدار رمز QR فريد]
 H --> I[المشارك يحضر الجلسة]
 I --> J[المنظم يتحقق من الرمز والصلاحية]
 J --> K{الصلاحية والنافذة والحضور صحيحة؟}
 K -->|لا| L[رفض تسجيل الحضور]
 K -->|نعم| M[حفظ الحضور مرة واحدة]
 M --> N{انتهى النشاط ونسبة الحضور مستوفاة؟}
 N -->|لا| O[انتظار الاستحقاق]
 N -->|نعم| P[إصدار شهادة PDF ورمز تحقق]
```

## System Architecture
```mermaid
flowchart LR
 U[الزائر والمشارك والمنظم والمدير] --> V[Blade + CSS + JS RTL]
 V --> W[Laravel Routes + Middleware]
 W --> X[Controllers]
 X --> S[Registration & Certificate Services]
 X --> M[Eloquent Models]
 S --> M
 M --> D[(MySQL / MariaDB)]
 X --> F[Storage: uploaded covers]
 S --> Q[Endroid QR SVG / mPDF]
```

## السيناريو العملي للمناقشة
1. المدير يسجل دخولًا إلى `/admin` وينشئ ورشة مع صورة حقيقية وموعد وسعة 1 لتوضيح الحجز.
2. المشارك ينشئ حسابًا ويحجز المقعد، ثم يظهر منع تسجيله مرة أخرى.
3. حساب مشارك آخر يحاول الحجز فتظهر رسالة نفاد المقاعد.
4. يفتح المشارك صفحة التذكرة ويُظهر QR؛ ويؤكد المنظّم الحضور (خلال نافذة الجلسة المحددة).
5. يتكرر مسح الرمز وتظهر رسالة «تم تسجيل الحضور مسبقًا».
6. بعد انتهاء الفعالية تُنزّل الشهادة، وتعرض الصفحة العامة رقم تحققها وحالتها.
7. المدير يعرض تقرير الفعالية ويصدّر CSV.

## مراحل الإنجاز
1. تحليل المتطلبات وقاعدة البيانات والهوية البصرية.
2. بناء Laravel والنظام الإداري والأدوار.
3. تنفيذ الحجز والتذاكر وQR والحضور.
4. الشهادات والتقارير والإشعارات.
5. تشغيل واختبار على XAMPP، واختبارات صلاحيات وتزامن، ثم تجهيز العرض.
