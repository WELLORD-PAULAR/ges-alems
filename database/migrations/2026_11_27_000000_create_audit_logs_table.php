<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who changed what, and when. Added in Slice 4 (agreed with Lane A) because
 * the verification workflow must record every status change.
 *
 * The user and enrollment links are nullable and set to null on delete, so a
 * log entry outlives a deleted account or enrollment. The entry's `meta` keeps
 * the actor's and the student's names for exactly that reason.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('enrollment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event', 50);
            $table->string('old_value', 100)->nullable();
            $table->string('new_value', 100)->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['enrollment_id', 'created_at']);
            $table->index('event');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
