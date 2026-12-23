<?php

return [
    'open' => 'تصميم بطاقة الولاء',
    'title' => 'بطاقة الولاء: :name',
    'purpose' => 'اختر شكل بطاقة الولاء لهذا المحل على هاتف الزبون.',
    'locked' => 'بطاقة الولاء ليست ضمن خطة هذا المحل بعد. يمكنك تجهيز التصميم الآن، ويراه الزبائن عند تفعيل الخطة.',
    'which' => 'أي بطاقة يرى الزبائن؟', 'mode_ready' => 'البطاقة الجاهزة', 'mode_custom' => 'تصميمي HTML',
    'no_file' => 'ارفع ملف HTML أو ZIP أولاً.',
    'logo' => 'الشعار', 'logo_site' => 'شعار الموقع', 'logo_own' => 'شعار آخر', 'logo_none' => 'الاسم فقط', 'logo_file' => 'شعار آخر للبطاقة (PNG أو JPG أو WebP)',
    'logo_missing' => 'اختر صورة الشعار أولاً.', 'no_site_logo' => 'لا يوجد شعار في الموقع المنشور بعد، لذلك تعرض البطاقة الاسم فقط.',
    'colors' => 'الألوان', 'preset' => ['noir' => 'أسود وذهبي', 'emerald' => 'أخضر', 'ocean' => 'كحلي', 'rose' => 'وردي', 'ruby' => 'خمري', 'ivory' => 'أبيض'],
    'color' => ['background' => 'البطاقة', 'text' => 'النص', 'accent' => 'الاسم والإطار', 'stamp' => 'الختم', 'mark' => 'الرمز على الختم'],
    'contrast_text' => 'النص صعب القراءة على لون البطاقة. اختر لوناً أفتح أو أغمق.',
    'contrast_accent' => 'الاسم والإطار غير واضحين على لون البطاقة.',
    'contrast_mark' => 'الرمز غير واضح على لون الختم.',
    'stamp' => 'الختم', 'shape' => ['square' => 'مربّع', 'round' => 'دائري'], 'frame' => 'إطار رفيع حول البطاقة',
    'icon' => ['tick' => 'علامة صح', 'cup' => 'قهوة', 'fork' => 'مطعم', 'scissors' => 'حلاقة', 'flower' => 'تجميل', 'car' => 'سيارة', 'bed' => 'فندق', 'bag' => 'متجر', 'heart' => 'قلب', 'star' => 'نجمة'],
    'texts' => 'النصوص', 'name' => 'الاسم على البطاقة', 'subtitle' => 'سطر صغير تحت الاسم (اختياري)',
    'save' => 'حفظ البطاقة', 'saved' => 'تم حفظ البطاقة، والزبائن يرونها الآن.',
    'own' => 'تصميمي الخاص', 'own_text' => 'صمّم البطاقة بنفسك بخلفيتك وحركتك، ثم ارفعها. ASTREA تضع زيارات الزبون عليها.',
    'drop' => 'أفلت ملف HTML أو ZIP هنا، أو اضغط لاختياره', 'drop_types' => 'HTML حتى 2 ميغابايت، وZIP حتى 25 ميغابايت', 'current_file' => 'الملف الحالي: :file',
    'file_type' => 'اختر ملف .html أو .zip.',
    'upload' => 'رفع الملف', 'uploaded' => 'تم رفع الملف. راجعه هنا، ثم اضغط «حفظ البطاقة» ليراه الزبائن.',
    'download' => 'تنزيل هذه البطاقة HTML', 'how' => 'كيف تقرأ ASTREA ملفي؟',
    'how_list' => [
        'أسهل طريقة: نزّل هذه البطاقة، وعدّل ما تريد، ثم ارفعها من جديد.',
        'ضع على مربّع كل يوم العلامة data-astrea-day="1" حتى data-astrea-day="7". اليوم المكتمل يأخذ الصنف is-on، والأحدث يأخذ أيضاً is-new.',
        'للنصوص استعمل data-astrea="count" أو "left" أو "name" أو "business" أو "message". وعلى الصورة data-astrea="logo" تعرض الشعار.',
        'من دون علامات، تبحث ASTREA عن مربّعات مكتوب عليها Day 1 حتى Day 7، أو عن سبعة أختام متتالية.',
        'في ملف ZIP يجب أن يكون اسم الملف الرئيسي index.html.',
    ],
    'read' => ['marks' => 'قرأت ASTREA ملفك: :n من 7 أيام.', 'words' => 'وجدت ASTREA الأيام من Day 1 إلى Day 7 في ملفك.', 'row' => 'وجدت ASTREA سبعة أختام متتالية في ملفك.', 'none' => 'لم تجد ASTREA الأيام السبعة في هذا الملف، لذلك لن تظهر الزيارات عليه. راجع «كيف تقرأ ASTREA ملفي؟».'],
    'missing' => 'هذه الملفات ناقصة أو لم تُقبل: :files',
    'add_visit' => 'أضف زيارة', 'empty_card' => 'بطاقة فارغة', 'preview_note' => 'معاينة فقط، ولا تغيّر نقاط أي زبون.', 'sample_name' => 'رنا',
    'file_help' => 'ASTREA loyalty card. Change anything you like and upload this file again.
data-astrea-day="1" to "7": the day boxes. A collected day gets the class is-on, the newest one also is-new.
data-astrea="count", "left", "name", "business", "message": texts filled by ASTREA. data-astrea="logo": the logo image.',
];
