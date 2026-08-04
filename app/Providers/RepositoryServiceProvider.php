<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class  RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot()
    {
        //
    }

    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
        //        dd("dumping Repositry");
        $this->app->bind(\App\Repositories\UserRepository::class, \App\Repositories\UserRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\SystemAdminRepository::class, \App\Repositories\SystemAdminRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\MasterAssessorRepository::class, \App\Repositories\MasterAssessorRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\AssessorRepository::class, \App\Repositories\AssessorRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\EntityCoordinatorRepository::class, \App\Repositories\EntityCoordinatorRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\EntityUserRepository::class, \App\Repositories\EntityUserRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\AdvisorRepository::class, \App\Repositories\AdvisorRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\EntityRepository::class, \App\Repositories\EntityRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\LogRepository::class, \App\Repositories\LogRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\TrainingRepository::class, \App\Repositories\TrainingRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\AssessmentRepository::class, \App\Repositories\AssessmentRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\PillarRepository::class, \App\Repositories\PillarRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\EvidenceRepository::class, \App\Repositories\EvidenceRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\SectionRepository::class, \App\Repositories\SectionRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\QuestionRepository::class, \App\Repositories\QuestionRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\CampaignRepository::class, \App\Repositories\CampaignRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\EntityTranslationRepository::class, \App\Repositories\EntityTranslationRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\SectionTranslationRepository::class, \App\Repositories\SectionTranslationRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\QuestionTranslationRepository::class, \App\Repositories\QuestionTranslationRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\CampaignTranslationRepository::class, \App\Repositories\CampaignTranslationRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\AssessmentTranslationRepository::class, \App\Repositories\AssessmentTranslationRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\RoleRepository::class, \App\Repositories\RoleRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\RatingRepository::class, \App\Repositories\RatingRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\SubmittedCampaignsRepository::class, \App\Repositories\SubmittedCampaignsRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\EvidenceRepository::class, \App\Repositories\EvidenceRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\EvidencefileRepository::class, \App\Repositories\EvidencefileRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\EvidenceEntryRepository::class, \App\Repositories\EvidenceEntryRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\CommentSectionRepository::class, \App\Repositories\CommentSectionRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\TrainingRepository::class, \App\Repositories\TrainingRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\LogsRepository::class, \App\Repositories\LogsRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\LogsParametersRepository::class, \App\Repositories\LogsParametersRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\NotificationRepository::class, \App\Repositories\NotificationRepositoryEloquent::class);

        $this->app->bind(\App\Repositories\SurveyEntityAnswerRepository::class, \App\Repositories\SurveyEntityAnswerRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\SurveyEntityDetailsRepository::class, \App\Repositories\SurveyEntityDetailsRepositoryEloquent::class);
        $this->app->bind(\App\Repositories\EntityTypeRepository::class, \App\Repositories\EntityTypeRepositoryEloquent::class);


        //:end-bindings:
    }
}
