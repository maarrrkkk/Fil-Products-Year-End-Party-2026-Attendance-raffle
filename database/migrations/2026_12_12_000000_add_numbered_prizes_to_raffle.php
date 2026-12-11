<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('prizes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->timestamps();
        });

        Schema::table('winners', function (Blueprint $table) {
            $table->foreignId('prize_id')->nullable()->unique()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('winners', function (Blueprint $table) {
            $table->dropForeign(['prize_id']);
            $table->dropUnique(['prize_id']);
            $table->dropColumn('prize_id');
        });

        Schema::dropIfExists('prizes');
    }
};
