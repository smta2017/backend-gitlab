<?php

namespace Tests\Unit;

use Tests\TestCase;

class UserControllerTest extends TestCase
{
    public function test_contact_us_success()
    {
        $response = $this->postJson('/api/v1/contact-us', [

            "name" => "Ibrahim as user",
            "email" => "gust@gmail.com",
            "message" => "El-Sawaf message"

        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data',
            ]);
    }
}
