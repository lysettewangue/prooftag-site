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
        Schema::table('resources', function (Blueprint $table): void {
            $table->unsignedInteger('sort_order')->default(0)->after('relates_to_ct');
        });

        DB::table('resources')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->pluck('id')
            ->values()
            ->each(function (mixed $id, int $index): void {
                DB::table('resources')->where('id', (int) $id)->update(['sort_order' => $index + 1]);
            });
    }

    public function down(): void
    {
        Schema::table('resources', function (Blueprint $table): void {
            $table->dropColumn('sort_order');
        });
    }
};
