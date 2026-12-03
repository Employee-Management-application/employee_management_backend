<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The server generates employee_code from the new row's id
 * (EMP-%04d), so the row is inserted first and the code set right after, in
 * the same transaction. The column stays unique; it is never null once the
 * transaction commits.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('employee_code', 20)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('employee_code', 20)->nullable(false)->change();
        });
    }
};
