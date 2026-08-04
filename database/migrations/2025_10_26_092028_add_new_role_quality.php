<?php

use App\Entities\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        \DB::statement("ALTER TABLE roles AUTO_INCREMENT =  1");
        $newRole = Role::create(['id' => 7, 'name_ar' => 'جودة', 'name_an' => 'quality']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Role::destroy(7);
    }
};
