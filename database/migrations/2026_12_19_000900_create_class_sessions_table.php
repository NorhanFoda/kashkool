<?php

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
