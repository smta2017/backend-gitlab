<?php

namespace Database\Seeders;

use App\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $services = [
            [
                'name' => 'IT Support',
                'unit_id' => 1,
                'description' => 'IT helpdesk and infrastructure support',
                'type' => 'text',
                'is_active' => true,
            ],
            [
                'name' => 'Customer Care',
                'unit_id' => 1,
                'description' => 'Customer support and care services',
                'type' => 'text',
                'is_active' => true,
            ],
            [
                'name' => 'Age',
                'unit_id' => 1,
                'description' => 'Numeric age field',
                'type' => 'number',
                'is_active' => true,
            ],
            [
                'name' => 'Phone',
                'unit_id' => 1,
                'description' => 'Phone field',
                'type' => 'text',
                'is_active' => true,
            ],
            [
                'name' => 'Customer ID',
                'unit_id' => 1,
                'description' => 'Identifier for customers',
                'type' => 'number',
                'is_active' => false,
            ],
        ];

        foreach ($services as $serviceData) {
            Service::updateOrCreate(
                ['name' => $serviceData['name']],
                $serviceData
            );
        }
    }
}


