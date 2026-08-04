<?php

namespace Database\Seeders;

use App\Entities\Role;
use App\Enums\Role as RoleEnum;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ExecutiveManagerRoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Ensure the ID 8 is available or handle existing
        $roleId = RoleEnum::EXECUTIVE_MANAGER;

        if (!Role::where('id', $roleId)->exists()) {
            // Using DB statement to allow inserting explicit ID if needed or just Role::create
            // But since it's translatable, we should use the model to handle translations
            $role = new Role();
            $role->id = $roleId;
            $role->save();

            $role->translateOrNew('en')->name = 'Executive Manager';
            $role->translateOrNew('ar')->name = 'مدير تنفيذي';
            $role->save();
        }

        // Also ensure QUALITY exists if it was missing or for consistency
        $qualityId = RoleEnum::QUALITY;
        if (!Role::where('id', $qualityId)->exists()) {
            $role = new Role();
            $role->id = $qualityId;
            $role->save();

            $role->translateOrNew('en')->name = 'Quality';
            $role->translateOrNew('ar')->name = 'جودة';
            $role->save();
        }
    }
}
