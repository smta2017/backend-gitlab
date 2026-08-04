<?php

namespace App\Policies;

use App\Entities\Campaign;
use App\Entities\Entity;
use App\Entities\User;
use \App\Entities\Assessment;
use Illuminate\Auth\Access\HandlesAuthorization;
use Log;

class AssessmentPolicy
{
    use HandlesAuthorization;

    /**
     * Can user view all assessment Endpoint
     * @param User $user
     */
    public function view_all(User $user){
        if($user->isAdmin() || $user->isMasterAssessor()){
            return true;
        }
        return false;
    }

    /**
     * Determine whether the user can view the assessment.
     *
     * @param  \App\Entities\User  $user
     * @param  \App\Assessment  $assessment
     * @return mixed
     */
    public function view(User $user, Assessment $assessment)
    {
        $can = true;
        return $can;
    }

    /**
     * Determine whether the user can view the assessment.
     *
     * @param  \App\Entities\User  $user
     * @param  \App\Assessment  $assessment
     * @return mixed
     */
    public function viewCampaignEntityAssessment(User $user, $assessment, $campaign, $entity)
    {
        $can = false;

        if(!$entity || !$campaign){
            return false;
        }

        //check if this entity is inside this campaign
        $campaign_entities = $campaign->entities($user)->get();
        if(!empty($campaign_entities)){
            $campaign_entities_ids = $campaign_entities->pluck('id');
            if(!$campaign_entities_ids->contains($entity->id)){
                return false;
            }
        }else{
            return false;
        }

        if($user->isEntityUser()){
            $user_entity = $user->EntityUserEntity->first();
            if(
                empty($user_entity) ||
                (
                    !empty($user_entity) && $user_entity->id != $entity->id
                )
            ){
                $can = false;
            }else{
                $can = true;
            }
        }else if($user->isEntityCoordinator()){
            $user_entity = $user->entity;
            if(
                empty($user_entity) ||
                (
                    !empty($user_entity) && $user_entity->id != $entity->id
                )
            ){
                $can = false;
            }else{
                $can = true;
            }
        }else if($user->isAssessor()){
            $campaign_users = $campaign->users;
            if(!empty($campaign_users)){
                $campaign_users_plucked = $campaign_users->pluck('id');
                if($campaign_users_plucked->contains($user->id)){
                    return true;
                }
            }
        }else if($user->isAdvisor()){
            if(!empty($entity->advisor) && $entity->advisor->id == $user->id){
                $can = true;
            }
        }else if($user->isMasterAssessor()){
            $can = true;
        }else if($user->isAdmin()){
            $can = true;
        }

        return $can;
    }

    /**
     * Determine whether the user can create assessments.
     *
     * @param  \App\Entities\User  $user
     * @return mixed
     */
    public function create(User $user)
    {
        return ($user->isMasterAssessor());
    }

    /**
     * Determine whether the user can update the assessment.
     *
     * @param  \App\Entities\User  $user
     * @param  \App\Assessment  $assessment
     * @return mixed
     */
    public function update(User $user, Assessment $assessment)
    {
        return ($user->isMasterAssessor());
    }

    /**
     * Determine whether the user can delete the assessment.
     *
     * @param  \App\Entities\User  $user
     * @param  \App\Assessment  $assessment
     * @return mixed
     */
    public function delete(User $user, Assessment $assessment)
    {
        return ($user->isMasterAssessor());
    }

    /**
     * Determine whether the user can restore the assessment.
     *
     * @param  \App\Entities\User  $user
     * @param  \App\Assessment  $assessment
     * @return mixed
     */
    public function restore(User $user, Assessment $assessment)
    {
        return ($user->isMasterAssessor());
    }

    /**
     * Determine whether the user can permanently delete the assessment.
     *
     * @param  \App\Entities\User  $user
     * @param  \App\Assessment  $assessment
     * @return mixed
     */
    public function forceDelete(User $user, Assessment $assessment)
    {
        return ($user->isMasterAssessor());
    }
}
