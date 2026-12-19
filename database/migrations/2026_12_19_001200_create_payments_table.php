<?php

use App\Enums\PaymentMethod;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('charge_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount'); // piasters
            $table->unsignedInteger('discount')->default(0); // piasters
            $table->string('method', 20)->default(PaymentMethod::CASH->value);
            $table->string('receipt_no', 30);
            $table->timestamp('paid_at');
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['organization_id', 'receipt_no']);
            $table->index(['organization_id', 'paid_at']);
            $table->index(['organization_id', 'charge_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
