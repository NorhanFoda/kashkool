<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);
            $table->date('period')->nullable(); // first day of the month, monthly charges only
            $table->foreignId('class_session_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount'); // piasters
            $table->date('due_date');
            $table->timestamps();

            $table->index(['organization_id', 'due_date']);
            $table->index(['organization_id', 'enrollment_id']);
            // NULLs are distinct, so each unique only guards its own kind of charge.
            $table->unique(['enrollment_id', 'period']);
            $table->unique(['enrollment_id', 'class_session_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('charges');
    }
};
