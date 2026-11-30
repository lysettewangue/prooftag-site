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
        Schema::table('products', function (Blueprint $table): void {
            $table->dropUnique('products_sort_order_unique');
            $table->index('sort_order', 'products_sort_order_index');
        });
    }

    public function down(): void
    {
        $hasDuplicates = DB::table('products')
            ->select('sort_order')
            ->groupBy('sort_order')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicates) {
            return;
        }

        Schema::table('products', function (Blueprint $table): void {
            $table->dropIndex('products_sort_order_index');
            $table->unique('sort_order');
        });
    }
};
