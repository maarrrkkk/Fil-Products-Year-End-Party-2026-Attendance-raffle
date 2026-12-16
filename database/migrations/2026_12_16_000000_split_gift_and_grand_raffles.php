<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hasPrizeType = Schema::hasColumn('prizes', 'raffle_type');
        $hasPrizeNumber = Schema::hasColumn('prizes', 'number');

        if (! $hasPrizeType || ! $hasPrizeNumber) {
            Schema::table('prizes', function (Blueprint $table) use ($hasPrizeType, $hasPrizeNumber) {
                if (! $hasPrizeType) {
                    $table->string('raffle_type', 20)->default('grand');
                }

                if (! $hasPrizeNumber) {
                    $table->unsignedInteger('number')->nullable();
                }
            });
        }

        DB::table('prizes')
            ->whereNull('number')
            ->orderBy('id')
            ->get(['id'])
            ->each(fn ($prize) => DB::table('prizes')
                ->where('id', $prize->id)
                ->update(['number' => $prize->id]));

        if (! Schema::hasIndex('prizes', ['raffle_type', 'number'], 'unique')) {
            Schema::table('prizes', function (Blueprint $table) {
                $table->unique(['raffle_type', 'number']);
            });
        }

        if (! Schema::hasColumn('winners', 'raffle_type')) {
            Schema::table('winners', function (Blueprint $table) {
                $table->string('raffle_type', 20)->default('grand');
            });
        }

        if (! Schema::hasIndex('winners', ['employee_id', 'raffle_type'], 'unique')) {
            Schema::table('winners', function (Blueprint $table) {
                $table->unique(['employee_id', 'raffle_type']);
            });
        }

        if (Schema::hasIndex('winners', ['employee_id'], 'unique')) {
            Schema::table('winners', function (Blueprint $table) {
                $table->dropUnique(['employee_id']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('winners', 'raffle_type')) {
            DB::table('winners')->where('raffle_type', 'gift')->delete();
        }

        if (Schema::hasColumn('prizes', 'raffle_type')) {
            DB::table('prizes')->where('raffle_type', 'gift')->delete();
        }

        if (! Schema::hasIndex('winners', ['employee_id'], 'unique')) {
            Schema::table('winners', function (Blueprint $table) {
                $table->unique('employee_id');
            });
        }

        if (Schema::hasIndex('winners', ['employee_id', 'raffle_type'], 'unique')) {
            Schema::table('winners', function (Blueprint $table) {
                $table->dropUnique(['employee_id', 'raffle_type']);
            });
        }

        if (Schema::hasColumn('winners', 'raffle_type')) {
            Schema::table('winners', function (Blueprint $table) {
                $table->dropColumn('raffle_type');
            });
        }

        if (Schema::hasIndex('prizes', ['raffle_type', 'number'], 'unique')) {
            Schema::table('prizes', function (Blueprint $table) {
                $table->dropUnique(['raffle_type', 'number']);
            });
        }

        $prizeColumns = array_values(array_filter(
            ['raffle_type', 'number'],
            fn (string $column) => Schema::hasColumn('prizes', $column)
        ));

        if ($prizeColumns !== []) {
            Schema::table('prizes', function (Blueprint $table) use ($prizeColumns) {
                $table->dropColumn($prizeColumns);
            });
        }
    }
};
