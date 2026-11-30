<?php

declare(strict_types=1);

use App\Enums\ExpertiseCode;
use App\Support\CmsSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            $version = strtolower((string) DB::selectOne('select version() as version')->version);

            if (str_contains($version, 'mariadb')) {
                DB::statement('ALTER TABLE expertises DROP CONSTRAINT expertises_code_check');
            } elseif (version_compare(strtok($version, '-'), '8.0.16', '>=')) {
                DB::statement('ALTER TABLE expertises DROP CHECK expertises_code_check');
            }
        } elseif ($driver === 'pgsql') {
            DB::statement('ALTER TABLE expertises DROP CONSTRAINT IF EXISTS expertises_code_check');
        }

        Schema::table('expertises', function (Blueprint $table): void {
            $table->dropUnique('expertises_sort_order_unique');
            $table->index('sort_order', 'expertises_sort_order_index');
        });
    }

    public function down(): void
    {
        $hasCustom = DB::table('expertises')->whereNotIn('code', ExpertiseCode::codes())->exists();
        $hasDuplicates = DB::table('expertises')->select('sort_order')->groupBy('sort_order')->havingRaw('COUNT(*) > 1')->exists();

        if (! $hasDuplicates) {
            Schema::table('expertises', function (Blueprint $table): void {
                $table->dropIndex('expertises_sort_order_index');
                $table->unique('sort_order');
            });
        }

        if (! $hasCustom) {
            CmsSchema::checkIn('expertises', 'code', ExpertiseCode::codes());
        }
    }
};
