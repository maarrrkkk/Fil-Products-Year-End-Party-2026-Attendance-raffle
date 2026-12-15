<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        DB::table('winners')
            ->where('prize', 'Pending')
            ->whereNotNull('prize_id')
            ->orderBy('id')
            ->get(['id', 'prize_id'])
            ->each(fn ($winner) => DB::table('winners')
                ->where('id', $winner->id)
                ->update(['prize' => '#'.$winner->prize_id]));

        Schema::table('prizes', function (Blueprint $table) {
            $table->dropColumn('name');
        });
    }

    public function down(): void
    {
        Schema::table('prizes', function (Blueprint $table) {
            $table->string('name', 100)->default('');
        });
    }
};
