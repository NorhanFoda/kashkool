<?php

use App\Enums\FeeType;
use App\Enums\GroupStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('subject');
            $table->string('level')->nullable();
            $table->string('fee_type', 20)->default(FeeType::MONTHLY->value);
            $table->unsignedInteger('fee_amount')->default(0); // piasters
            $table->unsignedTinyInteger('due_day')->nullable(); // day of month, monthly fees only
            $table->date('starts_on'); // first day of the term sessions are prepared for
            $table->unsignedTinyInteger('term_months'); // length of the term, in months
            $table->string('status', 20)->default(GroupStatus::ACTIVE->value);
            // The weekly times changed while nobody was told: every guardian is told when the group is back.
            $table->boolean('reschedule_pending')->default(false);
            $table->timestamps();

            $table->index(['organization_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('groups');
    }
};
