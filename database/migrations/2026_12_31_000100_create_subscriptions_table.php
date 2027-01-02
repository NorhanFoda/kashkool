<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per monthly period: a trial is one row, every renewal is a new row that starts when the previous one ends.
     * Dates are whole days: the period covers starts_at up to, but not including, ends_at.
     */
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained();
            $table->string('status', 20); // trial, active, cancelled (expired is derived from ends_at)
            $table->unsignedBigInteger('price')->default(0); // piasters, copied from the plan when the period is created
            $table->unsignedTinyInteger('billing_day')->nullable(); // day of the month the first paid period started on; empty for a trial
            $table->foreignId('discount_id')->nullable()->constrained('plan_discounts'); // the discount this period was priced with
            $table->date('discount_ends_at')->nullable(); // a renewal that starts before this day keeps the discount price
            $table->date('starts_at');
            $table->date('ends_at');
            $table->timestamp('cancelled_at')->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status', 'ends_at']);
            $table->index(['organization_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
