<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The in-app notifications of the super admin. Global: there is no tenant scope, because the reader is the
     * platform owner. The row outlives its center (organization_id becomes empty, organization_name stays).
     */
    public function up(): void
    {
        Schema::create('admin_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->constrained()->nullOnDelete();
            $table->string('organization_name');
            $table->string('type', 30); // trial_started, trial_ended, center_deleted
            $table->json('data')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            // A center produces each of trial_started and trial_ended once. Empty organization ids never collide.
            $table->unique(['organization_id', 'type']);
            $table->index(['read_at', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_notifications');
    }
};
