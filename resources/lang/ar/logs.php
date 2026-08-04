<?php 
return [
    "actions" => [
        "create_new_entity" => [
            "message" => "تم إضافة الجهاز :entity_name_ar",
            "label" => "إضافة جهاز جديد"
        ],
        "edit_entity" => [
            "message" => "تم تعديل الجهاز :entity_name_ar",
            "label" => "تعديل الجهاز"
        ],
        "delete_entity" => [
            "message" => "تم حذف الجهاز :entity_name_ar",
            "label" => "حذف الجهاز"
        ],
        "create_new_campaign" => [
            "message" => "تم إضافة الحملة :campaign_name_ar",
            "label" => "إضافة حملة جديدة"
        ],
        "remove_entity_from_campaign" => [
            "message" => "تم حذف الجهاز :entity_name_ar من الحملة :campaign_name_en",
            "label" => "حذف الجهاز من الحملة",
        ],
        "user_logged_out" => [
            "message" => "تم تسجيل الخروج",
            "label" => "تسجيل الخروج"
        ],
        "user_logged_in" => [
            "message" => "تم تسجيل الدخول",
            "label" => "تسجيل الدخول"
        ],
        "invite_new_user" => [
            "message" => "تم دعوة :role_name_ar :user_name",
            "label" => "إضافة مستخدم جديد"
        ],
        "create_new_assessment" => [
            "message" => "تم انشاء التقييم :assessment_name_ar",
            "label" => "إضافة تقييم جديد"
        ],
        "submit_assessment" => [
            "message" => "تم إرسال التقييم :assessment_name_ar",
            "label" => "إرسال التقييم"
        ],
        "submit_assessment_finished" => [
            "message" => "حقق :entity_name_ar  :campaign_last_score في :type_ar  في :campaign_name_ar",
            "label" => "إرسال التقييم"
        ],
        "save_assessment" => [
            "message" => "تم حفظ التقييم :assessment_name_ar",
            "label" => "حفظ التقييم"
        ],
        "edit_assessment" =>[
            "message" => "تم تعديل التقييم :assessment_name_ar",
            "label" => "تعديل التقييم"
        ],
        "assign_user_to_pillar" => [
            "message" => "تم تعيين مجالات للمستخدم :user_name",
            "label" => "تعيين مجالات للمستخدم"
        ],
        "deassign_user_to_pillar" => [
            "message" => "تم حذف المجالات من المستخدم :user_name",
            "label" => "حذف مستخدم الجهاز من المجال"
        ],
        "change_password" => [
            "message" => "تم تغيير كلمة المرور",
            "label" => "تغير كلمة المرور"
        ],
        "active_email" => [
            "message" => "قام المستخدم بتفعيل بريده الإلكترونى",
            "label" => "تفعيل البريد الإلكترونى"
        ],
        "skipAdvisor" => [
            "message" => "تم تخطي مستشار الحملة من الحملة :campaign_name_ar من الجهاز :entity_name_ar",
            "label" => "تخطي مستشار الحملة"
        ],
        "send_reminder_to_entity_user" => [
            "message" => "تم إرسال تذكير إلى مستخدم الجهاز :user_name",
            "label" => "إرسال تذكير إلى المستخدم"
        ],
        "extend_self_duration" => [
            "message" => "تم تمديد فترة التقييم الذاتى للجهاز :entity_name_ar إلى :self_assessment_end_date",
            "label" => "تمديد فترة التقييم الذاتى"
        ],
        "export_campaign_report" => [
            "message" => "تم إصدار تقرير الحملة :campaign_name_ar",
            "label" => "إصدار تقرير الحملة"
        ],
        "create_new_training" => [
            "message" => "تم إضافة تدريب فى الجهاز :entity_name_ar",
            "label" => "إضافة التدريب فى الجهاز"
        ],
        "delete_training" =>[
            "message" => "تم حذف التدريب من الجهاز :entity_name_ar",
            "label" => "حذف التدريب من الحملة"
        ],
        "create_Induction_meeting" =>[
            "message" => "تم إضافة لقاء تعريفي إلى الجهاز :entity_name_ar إلى الحملة :campaign_name_ar",
            "label" => "إضافة اللقاء التعريفى"
        ],
        "assign_campaign_assessor" =>[
            "message" => "تم تعيين المقيم :user_name للمجالات ( :pillar_name_ar ) فى الحملة :campaign_name_ar للحملة :entity_name_ar",
            "label" => "تعيين المقيم"
        ],
        "assign_entity_advisor" => [
            "message" => "تم تعيين المستشار :user_name للأجهزة :entity_name_ar",
            "label" => "تعيين مستشار للجهاز"

        ],
        "change_EC_email" => [
            "message" => "تم استبدال حساب :old_user_email منسق الجهاز :entity_name_ar بالحساب :new_user_email" ,
            "label" => "استبدال حساب منسق الجهاز",
        ],
        "change_entity_code" => [
            "message" => "تم استبدال كود الجهاز :entity_name_ar :old_entity_code بالكود :new_entity_code" ,
            "label" => "استبدال كود الجهاز",
        ],
        "assign_entity_to_campaign" => [
            "message" => "تم تعيين الجهاز :entity_name_ar للحملة :campaign_name_ar",
            "label" => "تعيين الجهاز للحمله",
        ],
        "revoke_user" => [
            "message" => "تم حذف المستخدم :user_name من الجهاز",
            "label" => "حذف المستخدم"
        ],
        "change_EA_email" => [
            "message" => "تم استبدال حساب :old_user_email مستشار الجهاز :entity_name_ar بالحساب :new_user_email" ,
            "label" => "استبدال مستشار الجهاز",
        ],
        "delete_EA_email" => [
            "message" => "تم إالغاء تعيين مستشار الجهاز :old_user_email من الجهاز :entity_name_ar",
            "label" => "إالغاء تعيين مستشار الجهاز",
        ],
    ],

    
    'listing' => [
		'success' => '',
        'failed' => '',
        'actions' => ''
	],
];

?>