<?php

use App\Entities\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (env('APP_ENV') === 'staging') {
          $users=  User::where('email', 'not like', '%@adaa.gov.sa')
                ->where('email', 'not like', '%@tools-solutions.com')
                ->update(['email' => DB::raw("CONCAT(email, '_skipped')")]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (env('APP_ENV') === 'staging') {
            User::where('email', 'like', '%_skipped')
                ->update(['email' => DB::raw("REPLACE(email, '_skipped', '')")]);
        }
    }
};
