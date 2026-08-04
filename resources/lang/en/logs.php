<?php
return [
    "actions" => [
        "create_new_entity" => [
            "message" => "entity :entity_name_en created",
            "label" => "Create entity"
        ],
        "edit_entity" => [
            "message" => "entity :entity_name_en  has been edited",
            "label" => "Edit entity"
        ],
        "delete_entity" => [
            "message" => "entity :entity_name_en deleted",
            "label" => "Delete entity"
        ],
        "create_new_campaign" => [
            "message" => "campaign :campaign_name_en created",
            "label" => "Create new campaign"
        ],
        "remove_entity_from_campaign" => [
            "message" => ":entity_name_en removed from :campaign_name_en",
            "label" => "Remove entity from campaign",
        ],
        "cancel_campaign" => [
            "message" => ":campaign_name_en was canceled",
            "label" => "Cancel campaign",
        ],
        "user_logged_out" => [
            "message" => "logged out",
            "label" => "Log out"
        ],
        "user_logged_in" => [
            "message" => "logged in",
            "label" => "Log in"
        ],
        "invite_new_user" => [
            "message" => ":role_name_en :user_name invited",
            "label" => "Invite new user"
        ],
        "create_new_assessment" => [
            "message" => "assessment :assessment_name_en has been created",
            "label" => "Create new assessment"
        ],
        "submit_assessment" => [
            "message" => "Assessment submitted",
            "label" => "Submit assessment"
        ],
        "submit_assessment_finished" => [
            "message" => ":entity_name_en scored :campaign_last_score in :type_en in :campaign_name_en",
            "label" => "Submit assessment"
        ],
        "save_assessment" => [
            "message" => ":role_name_en has been saved assessment :assessment_name_en",
            "label" => "Save assessment"
        ],
        "edit_assessment" =>[
            "message" => "assessment :assessment_name_en has been edited",
            "label" => "Edit assessment"
        ],
        "assign_user_to_pillar" => [
            "message" => ":user_name has been assigned to pillar",
            "label" => "Assign user to pillar"
        ],
        "deassign_user_to_pillar" => [
            "message" => ":user_name has been deassigned to pillar",
            "label" => "Deassign user to pillar"
        ],
        "change_password" => [
            "message" => "password changed",
            "label" => "Change password"
        ],
        "active_email" => [
            "message" => "user activate his email",
            "label" => "activate email"
        ],
        "skipAdvisor" => [
            "message" => "Advisor has been skipped from campaign :campaign_name_en for entity :entity_name_en",
            "label" => "Skip advisor"
        ],
        "send_reminder_to_entity_user" => [
            "message" => "reminder has been sent to entity user :user_name",
            "label" => "Send reminder to entity user"
        ],
        "extend_self_duration" => [
            "message" => "self assessment duration for entity :entity_name_en has been extended to :self_assessment_end_date",
            "label" => "Extend self Duration"
        ],
        "export_campaign_report" => [
            "message" => "report for campaign :campaign_name_en has been exported",
            "label" => "Export campaign Report"
        ],

        "create_new_training" => [
            "message" => "create training to entity :entity_name_en",
            "label" => "Create training"
        ],
        "delete_training" =>[
            "message" => "training deleted from entity :entity_name_en",
            "label" => "Delete training"
        ],
        "create_Induction_meeting" =>[
            "message" => "induction meeting details had been submitted for entity :entity_name_en for campaign :campaign_name_en",
            "label" => "Create induction meeting"
        ],
        "assign_campaign_assessor" =>[

            "message" => "Assessor :user_name has been assigned to pillars ( :pillar_name_en ) in campaign :campaign_name_en for entity :entity_name_en",
            "label" => "Assign assessors"
        ],
        "assign_entity_advisor" => [
            "message" => "advisor :user_name has been assigned to entities :entity_name_en",
            "label" => "Assign entity advisors"
        ],
        "change_EC_email" => [
            "message" => "Entity coordinator Email of entity :entity_name_en has been changed from :old_user_email to new_user_email" ,
            "label" => "Change entity coordinator Email",
        ],
        "change_entity_code" => [
            "message" => "Entity :entity_name_en code :old_entity_code changed to :new_entity_code" ,
            "label" => "Change entity code",
        ],
        "assign_entity_to_campaign" => [
            "message" => "entity :entity_name_en has been assigned to campaign :campaign_name_en",
            "label" => "Assign entity to campaign",
        ],
        "revoke_user" => [
            "message" => ":user_name has been revoked",
            "label" => "Revoke user"
        ],
        "change_EA_email" => [
            "message" => "Entity Advisor of entity :entity_name_en has been changed from :old_user_email to new_user_email" ,
            "label" => "Change entity Advisor",
        ],
        "delete_EA_email" => [
            "message" => "Entity Advisor Email :old_user_email of entity :entity_name_en has been deassigned",
            "label" => "Deassigned entity advisor email",

        ],

    ],
    'listing' => [
		'success' => 'List of Logs',
        'failed' => 'Error occurred listing logs',
        'actions' => "List of Logs actions"
	],

];
