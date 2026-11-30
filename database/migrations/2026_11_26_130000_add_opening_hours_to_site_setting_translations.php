<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_setting_translations', function (Blueprint $table): void {
            $table->string('opening_hours')->nullable()->after('tagline');
        });

        DB::table('site_setting_translations')->where('locale', 'fr')->update([
            'opening_hours' => 'Du lundi au samedi, 24 h/24',
        ]);
        DB::table('site_setting_translations')->where('locale', 'en')->update([
            'opening_hours' => 'Monday to Saturday, 24 hours a day',
        ]);
    }

    public function down(): void
    {
        Schema::table('site_setting_translations', function (Blueprint $table): void {
            $table->dropColumn('opening_hours');
        });
    }
};
