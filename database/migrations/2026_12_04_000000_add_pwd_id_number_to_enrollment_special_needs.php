<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The PWD ID number replaces the yes/no toggle as the thing people fill in.
     * has_pwd_id stays, now derived from the number, so legacy rows and the
     * PDF and masterlist keep working.
     */
    public function up(): void
    {
        Schema::table('enrollment_special_needs', function (Blueprint $table) {
            // RR-PPMM-BBB-NNNNNNN is 19 characters.
            $table->string('pwd_id_number', 19)->nullable()->after('manifestations');
        });
    }

    public function down(): void
    {
        Schema::table('enrollment_special_needs', function (Blueprint $table) {
            $table->dropColumn('pwd_id_number');
        });
    }
};
