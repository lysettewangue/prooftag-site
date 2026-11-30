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
        Schema::table('inspection_centre_translations', function (Blueprint $table): void {
            $table->text('internal_notes')->nullable()->after('body');
        });

        DB::table('inspection_centre_translations')
            ->where(function ($query): void {
                $query
                    ->where('body', 'like', 'Import www %')
                    ->orWhere('body', 'like', 'Imported from www %')
                    ->orWhere('body', 'like', 'Sous-ensemble local.%')
                    ->orWhere('body', 'like', 'Local subset.%')
                    ->orWhere('body', 'like', '%VER-03%');
            })
            ->update([
                'internal_notes' => DB::raw('body'),
                'body' => null,
            ]);
    }

    public function down(): void
    {
        DB::table('inspection_centre_translations')
            ->whereNull('body')
            ->whereNotNull('internal_notes')
            ->update(['body' => DB::raw('internal_notes')]);

        Schema::table('inspection_centre_translations', function (Blueprint $table): void {
            $table->dropColumn('internal_notes');
        });
    }
};
