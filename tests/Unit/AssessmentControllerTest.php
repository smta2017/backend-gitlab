<?php

namespace Tests\Unit;

use App\Entities\Campaign;
use App\Entities\Entity;
use App\Entities\User;
use App\Enums\AssessmentType;
use App\Enums\Role;
use App\Http\Requests\API\V1\Assessment\SaveRatingRequestEC;
use App\Services\CampaignService;
use App\Services\RatingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Mockery;
use Tests\TestCase;

class AssessmentControllerTest extends TestCase
{

    public function loginAsCordinator()
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'Salhejab@adaa.gov.sa',
            'password' => '123456'
        ]);

        $otpResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'Salhejab@adaa.gov.sa',
            'password' => '123456',
            'otp_code' => '2022',
        ]);
        $token = $otpResponse->json('data.access_token'); 
        return $token;
    }

    public function test_entity_coordinator_save_rating_successfully()
    {

        $token = $this->loginAsCordinator();  

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,  
        ])->postJson('/api/v1/assessments/ecsaveRating', [
            "campaign_id" => 1,
            "entity_id" => 1,
            "ratings" => [
                "1703" => [
                    "SM-1-1-1",
                    "SM-1-1-2",
                    "SM-1-1-3"
                ],
                "1740" => [
                    "CM-2-1-3",
                    "CM-2-1-4",
                    "CM-2-1-5"
                ]
            ]
        ]);
        
        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data',
            ]);
    }
}
