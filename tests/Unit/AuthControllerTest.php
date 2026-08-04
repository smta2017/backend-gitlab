<?php

namespace Tests\Unit\API\V1;

use App\Entities\User;
use Illuminate\Foundation\Testing\RefreshDatabase; // Changed to RefreshDatabase
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthControllerTest extends TestCase
{
    use  WithFaker;

    public function test_login()
    {
        \Notification::fake();

     
        // Send login request
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'Salhejab@adaa.gov.sa',
            'password' => '123456'
        ]);

        // Assert response
        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data',
            ]);
      
      
            // Send login request
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'Salhejab@adaa.gov.sa',
            'password' => '123456',
            'otp_code' => '2022',
        ]);

        // Assert response
        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'access_token',
                    'token_type',
                    'expires_at',
                    'user_details',
                ],
        ]);





    }
}