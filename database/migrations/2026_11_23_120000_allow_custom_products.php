<?php

declare(strict_types=1);

use App\Enums\ProductCode;
use App\Support\CmsSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            $version = strtolower((string) DB::selectOne('select version() as version')->version);

            if (str_contains($version, 'mariadb')) {
                DB::statement('ALTER TABLE products DROP CONSTRAINT products_code_check');
            } elseif (version_compare(strtok($version, '-'), '8.0.16', '>=')) {
                DB::statement('ALTER TABLE products DROP CHECK products_code_check');
            }
        } elseif ($driver === 'pgsql') {
            DB::statement('ALTER TABLE products DROP CONSTRAINT IF EXISTS products_code_check');
        }
    }

    public function down(): void
    {
        $hasCustomProducts = DB::table('products')
            ->whereNotIn('code', ProductCode::codes())
            ->exists();

        if (! $hasCustomProducts) {
            CmsSchema::checkIn('products', 'code', ProductCode::codes());
        }
    }
};
