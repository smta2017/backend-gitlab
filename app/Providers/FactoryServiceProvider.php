<?php

namespace App\Providers;

use App\Factories\AssessmentFactory;
use App\Factories\AssessmentFactoryInterface;
use App\Factories\CampaignFactory;
use App\Factories\CampaignFactoryInterface;
use App\Factories\CommentSectionFactory;
use App\Factories\CommentSectionFactoryInterface;
use App\Factories\EntityFactory;
use App\Factories\EntityFactoryInterface;
use App\Factories\EvidenceEntryFactory;
use App\Factories\EvidenceEntryFactoryInterface;
use App\Factories\EvidenceFactory;
use App\Factories\EvidenceFactoryInterface;
use App\Factories\EvidencefileFactory;
use App\Factories\EvidencefileFactoryInterface;
use App\Factories\RatingFactory;
use App\Factories\RatingFactoryInterface;
use App\Factories\RoleFactory;
use App\Factories\RoleFactoryInterface;
use App\Factories\SubmittedCampaignsFactory;
use App\Factories\SubmittedCampaignsFactoryInterface;
use App\Factories\SurveyEntityAnswerFactory;
use App\Factories\SurveyEntityAnswerFactoryInterface;
use App\Factories\SurveyEntityDetailsFactory;
use App\Factories\SurveyEntityDetailsFactoryInterface;
use App\Factories\UserFactory;
use App\Factories\UserFactoryInterface;
use Illuminate\Support\ServiceProvider;

class FactoryServiceProvider extends ServiceProvider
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
        $this->app->bind(UserFactoryInterface::class, UserFactory::class);
       $this->app->bind(EntityFactoryInterface::class, EntityFactory::class);
	    $this->app->bind(RoleFactoryInterface::class, RoleFactory::class);
        $this->app->bind(AssessmentFactoryInterface::class, AssessmentFactory::class);
	    $this->app->bind(CampaignFactoryInterface::class, CampaignFactory::class);
	    $this->app->bind(RatingFactoryInterface::class, RatingFactory::class);
	    $this->app->bind(SubmittedCampaignsFactoryInterface::class, SubmittedCampaignsFactory::class);
        $this->app->bind(EvidenceFactoryInterface::class, EvidenceFactory::class);
	    $this->app->bind(EvidenceEntryFactoryInterface::class, EvidenceEntryFactory::class);
	    $this->app->bind(EvidencefileFactoryInterface::class, EvidencefileFactory::class);
	    $this->app->bind(CommentSectionFactoryInterface::class, CommentSectionFactory::class);
        $this->app->bind(SurveyEntityAnswerFactoryInterface::class, SurveyEntityAnswerFactory::class);
        $this->app->bind(SurveyEntityDetailsFactoryInterface::class, SurveyEntityDetailsFactory::class);

        //:end-bindings:
    }
}
