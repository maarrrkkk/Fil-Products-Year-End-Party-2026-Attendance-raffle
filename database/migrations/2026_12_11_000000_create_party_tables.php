<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('users', fn (Blueprint $t) => $t->string('role')->default('staff'));
        Schema::create('employees', function (Blueprint $t) {
            $t->id(); $t->string('employee_no'); $t->string('name'); $t->string('branch'); $t->timestamps();
            $t->unique(['employee_no', 'branch']);
        });
        Schema::create('tickets', function (Blueprint $t) {
            $t->id(); $t->foreignId('employee_id')->unique()->constrained();
            $t->string('token')->unique(); $t->string('pin', 6)->unique(); $t->timestamps();
        });
        Schema::create('attendances', function (Blueprint $t) {
            $t->id(); $t->foreignId('employee_id')->unique()->constrained();
            $t->foreignId('scanned_by')->constrained('users'); $t->string('method'); $t->timestamps();
        });
        Schema::create('winners', function (Blueprint $t) {
            $t->id(); $t->foreignId('employee_id')->unique()->constrained();
            $t->string('prize'); $t->timestamps();
        });
    }
    public function down(): void {
        foreach (['winners', 'attendances', 'tickets', 'employees'] as $n) Schema::dropIfExists($n);
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('role'));
    }
};
