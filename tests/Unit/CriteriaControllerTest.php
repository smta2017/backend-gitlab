<?php

namespace Tests\Unit;

use Tests\TestCase;

class CriteriaControllerTest extends TestCase
{
    public function loginAsCoordinator()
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
        return $otpResponse->json('data.access_token');
    }

    public function test_criteria_index_returns_paginated_structure()
    {
        $token = $this->loginAsCoordinator();

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/criterias?per_page=5');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'criterias' => [
                        'current_page',
                        'data' => [
                            '*' => [
                                'id',
                                'criteria_id',
                                'assessment_type',
                                'question_id',
                                'criteria_cd',
                                'criteria_title_ar',
                                'criteria_instead',
                                'criteria_type',
                                'status',
                                'criteria_no',
                                'is_new',
                            ]
                        ],
                        'first_page_url',
                        'from',
                        'last_page',
                        'last_page_url',
                        'links',
                        'next_page_url',
                        'path',
                        'per_page',
                        'prev_page_url',
                        'to',
                        'total',
                    ]
                ]
            ]);
    }

    public function test_criteria_dropdown_returns_flat_list()
    {
        $token = $this->loginAsCoordinator();

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/criterias/dropdown');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'criterias' => [
                        '*' => [
                            'id',
                            'criteria_cd',
                            'CRITERIA_CD'
                        ]
                    ]
                ]
            ]);

        $criterias = $response->json('data.criterias');
        $this->assertIsArray($criterias);
        $this->assertNotEmpty($criterias);

        // Ensure there is no pagination structure at the root level of 'criterias'
        $this->assertArrayNotHasKey('current_page', $criterias);
        $this->assertArrayNotHasKey('first_page_url', $criterias);
    }
}
