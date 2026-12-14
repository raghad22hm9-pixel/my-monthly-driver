document.addEventListener('DOMContentLoaded', () => {
    if (!document.body.classList.contains('admin-page')) return;

    const labels = {
        'Dashboard':'لوحة التحكم','Admin Dashboard':'لوحة تحكم المسؤول','Students':'الطلاب','Drivers':'السائقون','Verification':'التحقق','Driver Verification':'التحقق من السائقين','Review Driver':'مراجعة السائق','Subscriptions':'الاشتراكات','Ratings & Reviews':'التقييمات والمراجعات','Emergency':'الطوارئ','Emergency Replacements':'السائقون البدلاء للطوارئ','Reports':'التقارير','Admin':'المسؤول','Logout':'تسجيل الخروج',
        'Platform Overview':'نظرة عامة على المنصة','My Monthly Driver · Najran University':'سائقي الشهري · جامعة نجران','Total Students':'إجمالي الطلاب','Total Drivers':'إجمالي السائقين','Verified Drivers':'السائقون المعتمدون','Active Subscriptions':'الاشتراكات النشطة','Pending Verification':'بانتظار التحقق','Emergency Cases':'حالات الطوارئ','Platform KPIs':'مؤشرات أداء المنصة','Recent Subscriptions':'الاشتراكات الأخيرة','Pending Verifications':'طلبات التحقق المعلقة',
        'Student':'الطالب','Driver':'السائق','Email':'البريد الإلكتروني','Phone':'الهاتف','Location':'الموقع','Subscription':'الاشتراك','Status':'الحالة','Action':'الإجراء','Search':'بحث','Search students…':'ابحث عن طالب…','students':'طلاب','View':'عرض','Student Details':'تفاصيل الطالب','Driver Details':'تفاصيل السائق','Vehicle':'المركبة','Service Area':'منطقة الخدمة','Monthly Price':'السعر الشهري','Availability':'التوفر','Available':'متاح','Unavailable':'غير متاح','Rating':'التقييم','Subs':'الاشتراكات',
        'Submitted':'مُقدّم','Submitted on':'قُدّم في','Ref:':'المرجع:','Submitted Documents':'المستندات المقدمة','Pending Review':'قيد المراجعة','Uploaded':'تم الرفع','Rejection Note':'سبب الرفض','Required only if rejecting this application.':'مطلوب فقط عند رفض هذا الطلب.','All required documents must be uploaded before approval.':'يجب رفع جميع المستندات المطلوبة قبل الموافقة.','ID Status':'حالة الهوية','License Status':'حالة الرخصة','Review':'مراجعة','ID Document':'وثيقة الهوية','Driving License':'رخصة القيادة','Not uploaded':'لم يتم الرفع','Missing':'غير متوفر','Verified':'موثّق','Admin Note (required if rejecting)':'ملاحظة المسؤول (مطلوبة عند الرفض)','Reject':'رفض','Approve':'موافقة','Previous note:':'ملاحظة سابقة:',
        'All Statuses':'كل الحالات','Month':'الشهر','Filter':'تصفية','ID':'الرقم','Period':'الفترة','Price':'السعر','Payment':'الدفع','Subscription Details':'تفاصيل الاشتراك','Close':'إغلاق','SAR':'ر.س','None':'لا يوجد','Pending':'معلق','Accepted':'مقبول','Active':'نشط','Completed':'مكتمل','Cancelled':'ملغى','Rejected':'مرفوض','Paid':'مدفوع','Unpaid':'غير مدفوع',
        'Platform Average':'متوسط المنصة','Total Reviews':'إجمالي التقييمات','Positive (4–5★)':'إيجابي (٤–٥ نجوم)','Needs Attention (< 4★)':'يحتاج اهتمامًا (أقل من ٤ نجوم)','Reviewed by:':'بواسطة:','Reviewed by':'بواسطة','No reviews yet.':'لا توجد تقييمات بعد.',
        'Under Review':'قيد المراجعة','Original Driver (Unavailable)':'السائق الأصلي (غير متاح)','Backup Driver':'السائق البديل','No backup found':'لم يُعثر على بديل','Select available backup driver':'اختر سائقًا بديلًا متاحًا','Assign Backup':'تعيين بديل','Assigned':'تم التعيين','Not Found':'لم يُعثر عليه',
        'Booking Success Rate':'معدل نجاح الحجوزات','Cancellation Rate':'معدل الإلغاء','Avg Driver Response Time':'متوسط وقت استجابة السائق','User Satisfaction Rate':'معدل رضا المستخدمين','Emergency Replacement Success':'نجاح تعيين السائق البديل','AI Pricing Acceptance':'قبول التسعير الذكي','vs last month':'مقارنة بالشهر الماضي','No students found.':'لم يُعثر على طلاب.','No drivers found.':'لم يُعثر على سائقين.','No subscriptions found.':'لم يُعثر على اشتراكات.','No emergency cases found.':'لا توجد حالات طوارئ.','No pending verifications.':'لا توجد طلبات تحقق معلقة.','No subscriptions yet.':'لا توجد اشتراكات بعد.'
    };
    const originals = new WeakMap();
    const translate = (text, language) => {
        if (language === 'en') return text;
        const trimmed = text.trim();
        if (!trimmed) return text;
        const englishDate = /\b(Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)\s+(\d{1,2}),?\s+(\d{4})\b/g;
        const localizedDates = trimmed.replace(englishDate, (_match, month, day, year) => {
            const date = new Date(`${month} ${day}, ${year} 12:00:00`);
            return Number.isNaN(date.getTime()) ? _match : new Intl.DateTimeFormat('ar-SA-u-ca-gregory', { year:'numeric', month:'short', day:'numeric' }).format(date);
        });
        const translated = labels[trimmed]
            || (trimmed.endsWith(' students') ? trimmed.replace(' students', ' طلاب') : null)
            || (trimmed.startsWith('Emergency Case #') ? trimmed.replace('Emergency Case #', 'حالة طوارئ #') : null)
            || (trimmed.startsWith('Submitted on ') ? trimmed.replace('Submitted on ', 'قُدّم في ') : null)
            || (trimmed.startsWith('Ref: ') ? trimmed.replace('Ref: ', 'المرجع: ') : null)
            || (trimmed.startsWith('Submitted ') ? trimmed.replace('Submitted ', 'مُقدّم ') : null)
            || (trimmed.startsWith('Message for ') ? trimmed.replace('Message for ', 'رسالة إلى ') : null)
            || (trimmed.endsWith(' vs last month') ? trimmed.replace(' vs last month', ' مقارنة بالشهر الماضي') : null)
            || (localizedDates !== trimmed ? localizedDates : null);
        return translated ? text.replace(trimmed, translated) : text;
    };
    const render = language => {
        const brandRole = document.querySelector('.brand-copy small');
        if (brandRole) brandRole.textContent = language === 'ar' ? 'المسؤول' : 'Admin';
        const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
        const nodes = [];
        while (walker.nextNode()) nodes.push(walker.currentNode);
        nodes.forEach(node => {
            if (node.parentElement?.closest('[data-ar][data-en], script, style, textarea')) return;
            if (!originals.has(node)) originals.set(node, node.nodeValue);
            node.nodeValue = translate(originals.get(node), language);
        });
        document.title = (document.querySelector('.topbar strong')?.textContent.trim() || 'Admin') + ' - ' + (language === 'ar' ? 'سائقي الشهري' : 'My Monthly Driver');
        document.querySelectorAll('[placeholder]').forEach(input => {
            if (input.hasAttribute('data-placeholder-ar')) return;
            if (!input.dataset.adminOriginalPlaceholder) input.dataset.adminOriginalPlaceholder = input.placeholder;
            input.placeholder = translate(input.dataset.adminOriginalPlaceholder, language);
        });
        document.querySelectorAll('[data-admin-date]').forEach(element => {
            element.textContent = new Intl.DateTimeFormat(language === 'ar' ? 'ar-SA-u-ca-gregory' : 'en-US', { year:'numeric', month:'short', day:'numeric' }).format(new Date(element.dataset.adminDate + 'T12:00:00'));
        });
        document.querySelectorAll('[data-admin-range]').forEach(element => {
            const [from,to] = element.dataset.adminRange.split('|');
            const fmt = date => new Intl.DateTimeFormat(language === 'ar' ? 'ar-SA-u-ca-gregory' : 'en-US', { year:'numeric', month:'short', day:'numeric' }).format(new Date(date + 'T12:00:00'));
            element.textContent = fmt(from) + ' – ' + fmt(to);
        });
    };
    render(document.documentElement.lang);
    window.addEventListener('app:language-change', event => render(event.detail.language));
});
