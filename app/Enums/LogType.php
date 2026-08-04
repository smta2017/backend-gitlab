<?php

namespace App\Enums;

/**
 * Class RatingType.
 *
 * @package namespace App\Enums;
 */
abstract class LogType extends Enum
{
    const
        actions = [
            "create_new_entity" => 'create_new_entity',
            "edit_entity" => 'edit_entity',
            "delete_entity" => 'delete_entity',
            "create_new_campaign" => "create_new_campaign",
            "remove_entity_from_campaign" => "remove_entity_from_campaign",
            "cancel_campaign" => "cancel_campaign",
            "user_logged_out" => "user_logged_out",
            "user_logged_in" => "user_logged_in",
            "invite_new_user" => "invite_new_user",
            "create_new_assessment" => "create_new_assessment",
            "submit_assessment" => "submit_assessment",
            "save_assessment" => "save_assessment",
            "assign_user_to_pillar" => "assign_user_to_pillar",
            "deassign_user_to_pillar" => "deassign_user_to_pillar",
            "change_password" => "change_password",
            "active_email" => "active_email",
            "skipAdvisor" => "skipAdvisor",
            "send_reminder_to_entity_user" => "send_reminder_to_entity_user",
            "extend_self_duration" => "extend_self_duration",
            "export_campaign_report" => "export_campaign_report",
            "create_new_training" => "create_new_training",
            "delete_training" => "delete_training",
            "create_Induction_meeting" => "create_Induction_meeting",
            "assign_campaign_assessor" => "assign_campaign_assessor",
            "assign_entity_advisor" => "assign_entity_advisor",
            "change_EC_email" => "change_EC_email",
            "change_entity_code" => "change_entity_code",
            "assign_entity_to_campaign" => "assign_entity_to_campaign",
            "revoke_user" => "revoke_user",
            "edit_assessment" => "edit_assessment",
            "evidence_upload" => "evidence_upload",
            "evidence_download" => "evidence_download",
            "change_EA_email" => "change_EA_email",
            "delete_EA_email" => "delete_EA_email",
        ],

        entity_id = "entity_id",
        entity_name_en = "entity_name_en",
        entity_name_ar = "entity_name_ar",
        user_name = "user_name",
        user_id = "user_id",
        user_email = "user_email",
        assessment_id = "assessment_id",
        Pillar_id = "Pillar_id",
        campaign_id = "campaign_id",
        campaign_name_en = "campaign_name_en",
        campaign_name_ar = "campaign_name_ar",
        assessment_name_en = "assessment_name_en",
        self_assessment_end_date = "self_assessment_end_date",
        assessment_name_ar = "assessment_name_ar",
        pillar_id = "pillar_id",
        pillar_name_ar = "pillar_name_ar",
        pillar_name_en = "pillar_name_en",
        role_id = "role_id",
        role_name_en = "role_name_en",
        role_name_ar = "role_name_ar",
        campaign_at_last = "campaign_at_last",
        campaign_last_score = "campaign_last_score",
        new_user_email = "new_user_email",
        old_user_email = "old_user_email",
        old_entity_code = "old_entity_code",
        new_entity_code = "new_entity_code",
        type_en = "type_en",
        type_ar = "type_ar",
        revoked_email = 'revoked_email',
        evidence_name_ar = 'evidence_name_ar',
        evidence_name_en = 'evidence_name_en';
}
