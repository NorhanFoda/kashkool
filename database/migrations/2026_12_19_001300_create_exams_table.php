<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->date('date');
            $table->unsignedSmallInteger('max_score');
            $table->timestamps();

            $table->index(['organization_id', 'group_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exams');
    }
};
