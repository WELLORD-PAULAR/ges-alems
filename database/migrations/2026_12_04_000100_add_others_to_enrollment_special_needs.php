<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A place for "other" diagnoses and manifestations, matching the
     * medical_conditions_others and chronic_conditions_others columns, so the
     * checkbox lists can stay limited to the agreed choices.
     */
    public function up(): void
    {
        Schema::table('enrollment_special_needs', function (Blueprint $table) {
            $table->string('diagnosis_others', 100)->nullable()->after('diagnosis');
            $table->string('manifestations_others', 100)->nullable()->after('manifestations');
        });
    }

    public function down(): void
    {
        Schema::table('enrollment_special_needs', function (Blueprint $table) {
            $table->dropColumn(['diagnosis_others', 'manifestations_others']);
        });
    }
};
