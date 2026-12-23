<?php

use App\Enums\SessionSource;
use App\Enums\SessionStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_sessions', function (Blueprint $table) {
            // Not named "sessions": that table belongs to Laravel's database session driver.
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('status', 20)->default(SessionStatus::SCHEDULED->value);
            // How the session came to exist: generated from the weekly slots, added by hand, or a makeup.
            $table->string('source', 20)->default(SessionSource::SCHEDULED->value);
            // A makeup points to the session it replaces (the one that became "moved").
            $table->foreignId('rescheduled_from_id')->nullable()->constrained('class_sessions')->nullOnDelete();
            $table->string('topic')->nullable();
            $table->text('homework')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'date']);
            $table->index(['organization_id', 'group_id', 'date']);
            $table->unique(['group_id', 'date', 'start_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_sessions');
    }
};
