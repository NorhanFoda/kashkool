<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Discounts are global like the plans. Dates are whole days and both are part of the discount.
     */
    public function up(): void
    {
        Schema::create('plan_discounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('price'); // piasters per month
            $table->date('starts_at');
            $table->date('ends_at'); // the last day of the discount
            $table->unsignedTinyInteger('months'); // monthly periods the price stays for a subscriber
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['plan_id', 'is_active', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_discounts');
    }
};
