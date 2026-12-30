<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Plans are global (no organization_id): the product owner sells them to every center.
     */
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('description', 500)->nullable();
            $table->unsignedBigInteger('price')->default(0); // piasters per month
            $table->unsignedSmallInteger('trial_days')->default(0);
            $table->unsignedInteger('student_limit')->nullable(); // empty = unlimited
            $table->unsignedInteger('group_limit')->nullable(); // empty = unlimited
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['sort_order', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
