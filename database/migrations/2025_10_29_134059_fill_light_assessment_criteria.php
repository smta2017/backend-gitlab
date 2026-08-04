<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $result =  \DB::select("INSERT INTO `CRITERIA` (`ASSESSMENT_TYPE`,`STATUS`,`CRITERIA_TYPE`,`CRITERIA_CD`, `CRITERIA_TITLE_AR`) VALUES
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','SM-1-1-1', 'يوجد مكتب لإدارة الاستراتيجية'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','SM-1-1-2', 'يوجد دليل لإدارة الاستراتيجية يتضمن بعض العمليات الرئيسية (التحليل الاستراتيجي، ترجمة الاستراتيجية، المواءمة والتعميم، مراجعة وتحديث الاستراتيجية)'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','SM-1-1-3', 'تم تحديد الأدوار والمسؤوليات (باستخدام جدول الصلاحيات (RACI) أو منهجية مماثلة) للأشخاص المسؤولين عن العمليات الرئيسية في دليل الإدارة الاستراتيجية'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','SM-2-1-1', 'تم تنفيذ عمليات التحليل الداخلية باستخدام أدوات التحليل المناسبة (مثل SWOT مع التركيز على نقاط القوة والضعف وتحليل سلسلة تطوير القيمة وما إلى ذلك)'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','SM-2-1-3', 'تم تنفيذ عمليات التحليل الخارجية باستخدام أدوات التحليل المناسبة (مثل SWOT مع التركيز على الفرص والتهديدات، وأداة تحليل بستيل PESTEL، والمقارنة المعيارية، وما إلى ذلك)'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','SM-2-1-4', 'تم إشراك أصحاب المصلحة الداخليين والخارجيين'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','SM-2-2-1', 'يمتلك الجهاز رسالة موجزة'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','SM-2-2-2', 'يمتلك الجهاز رؤية استراتيجية'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','SM-2-2-3', 'تم وصف القِيَم الرئيسية وشرح كل قيمة بشكل كامل'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','SM-3-1-1', 'تم تعريف الأهداف الاستراتيجية'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','SM-3-2-1', 'تم تحديد من مؤشرين  إلى ثلاثة مؤشرات أداء رئيسية لكل هدف استراتيجي'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','SM-3-3-1', 'تم وضع مستهدفات لمؤشرات الأداء الرئيسية'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','SM-3-3-2', 'تم وضع المستهدفات وفقاً لخطوط أساس مؤشرات الأداء الرئيسية'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','SM-3-3-3', 'تمتلك أغلب مؤشرات الأداء الرئيسية الفعالة عتبات للمستهدفات (أمثلة : أخضر> 99٪، أصفر 85٪ إلى 98٪، أحمر <84٪).'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','SM-3-4-1', 'تم ربط المبادرات بشكل وثيق بالأهداف الاستراتيجية و/أو مؤشرات الأداء الرئيسية'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','SM-3-4-2', 'تم اختيار المبادرات بناءً على أولويات واضحة وفقاً لمساهمتها في تحقيق الاستراتيجية'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','SM-4-1-1', 'تم التواصل بشأن الاستراتيجية مع الأجهزة الشقيقة أو الأجهزة الأخرى التي قد تشترك أدواره مع الجهاز للمواءمة على أحد الأهداف الاستراتيجية، مؤشرات استراتيجية أو مبادرات استراتيجية (محاضر اجتماعات، ورش عمل ..... )'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','SM-4-2-3', 'تم تعميم جميع (الأهداف أو المؤشرات) الاستراتيجية  إلى المستوى الأول (المستوى الأعلى) ضمن مستويات الجهاز'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','SM-4-3-1', 'خطة تنفيذ الاستراتيجية تتضمن الأهداف وخطط تنفيذ المبادرات'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','PM-1-1-1', 'يوجد مكتب مخصص لإدارة الأداء'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','PM-1-1-2', 'وجد دليل لإدارة الأداء متضمناَ بعض العمليات الرئيسية: (جمع بيانات المؤشرات، تحليل أداء المؤشرات، إصدار تقارير الأداء، مراجعة وتحسين الأداء)'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','PM-1-1-3', 'تم تحديد الأدوار والمسؤوليات (باستخدام جدول الصلاحيات (RACI) أو منهجية مماثلة) للأشخاص المسؤولين عن العمليات الرئيسية في دليل إدارة الأداء'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','PM-1-2-1', 'يوجد نظام تشغيلي قائم لجمع بيانات مؤشرات الأداء الاستراتيجة (مثل Excel)'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','PM-1-2-2', 'يتم تخزين بيانات الأداء في أنظمة تشغيلية'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','PM-2-1-1', 'يوجد مؤشرات أداء تشغيلية يتم قياسها'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','PM-2-2-1', 'تم قياس مؤشرات أداء الاستراتيجية'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','PM-3-1-1', 'يتم إصدار تقارير بنهاية كل دورة مراجعة أداء'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','PM-3-1-2', 'يتم مشاركة التقارير مع أصحاب المصلحة المعنيين'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','PM-3-2-1', 'تم القيام بتحليلات اتجاهات الأداء السابقة'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','PM-3-2-2', 'تم تحديد فجوات الأداء (الفرق بين القيم الفعلية والقيم المستهدفة للمؤشرات)'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','PM-4-1-1', 'يتم عقد اجتماعات لمراجعة الأداء'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','PM-4-2-1', 'تم تصميم خطط تحسين الأداء'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','IM-1-1-1', 'يوجد مكتب مخصص أو فريق عمل لإدارة المبادرات'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','IM-1-1-2', 'يوجد دليل لعمليات إدارة المبادرات يتضمن جزء من عمليات دورة حياة المبادرة'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','IM-1-1-3', 'تم تحديد الأدوار والمسؤوليات (باستخدام RACI أو أي منهجية مماثلة) للمسؤولين عن العمليات في دليل إدارة المبادرات'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','IM-2-1-1', 'وثائق بدء المشروع (الميثاق) يتضمن تفاصيل النطاق والمعالم الرئيسية للمبادرة'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','IM-2-2-1', 'توجد ممارسات مبسطة لتخطيط المبادرات'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','IM-2-3-1', 'تم تصنيف وإدارة بعض المبادرات وفقاَ لمحافظ'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','IM-3-1-1', 'يتم مراجعة قياس إنجاز المبادرة بشكل دوري (أمثلة المراجعة: أسباب التأخير، شرح أسباب الاختلاف في الميزانية، وغيرها)'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','IM-3-1-2', 'يوجد آلية لطلب التغيير تتضمن الأسباب والأثر المتوقع'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','IM-3-2-1', 'توجد خط للصرف تم ربطها بمعالم أو مخرجات المبادرة'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','IM-3-2-2', 'يتم متابعة التكاليف على مستوى المبادرات'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','IM-3-3-1', 'يتم إصدار تقرير أو وثيقة لإغلاق المبادرات'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','IM-4-1-1', 'تم تحديد أصحاب المصلحة الداخليين والخارجيين للمبادرات'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','IM-4-2-1', 'تم تصنيف المخاطر وفقاً لاحتمالية الحدوث وشدة التأثير'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','BEX-1-1-1', 'يوجد مكتب مختص لإدارة تجربة المستفيد'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','BEX-1-1-2', 'تم تعريف المستفيدين'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','BEX-1-1-3', 'تم تعريف الخدمات الرئيسية وقنوات تقديم الخدمة لها'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','BEX-1-2-1', 'يوجد نطاق واضح ومعرّف لقياس تجربة المستفيد يتضمن عناصر خطة القياس مثل الخدمات وأدوات القياس'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','BEX-1-3-1', 'تم تصميم استبيان رضا المستفيد باستخدام 5 مستويات للرضا'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','BEX-1-3-3', 'تم تصميم استبيان رضا المستفيد لتتضمن:  معلومات المستفيد الشخصية  (الديموغرافية) أو دوافع الرضا (الإجراءات، موظفي الخطوط الأمامية، قنوات تقديم الخدمة)'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','BEX-2-1-1', 'تم جمع التغذية الراجعة من المستفيدين من خلال نماذج موحدة'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','BEX-3-1-1', 'تم تحليل أنماط واتجاهات الأداء السابقة'),
                                (3,'Completed','QUESTION_CURRENT_CAPABLITIES','BEX-4-1-1', 'تم إصدار تقارير دورية لقياس تجربة المستفيد');");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
