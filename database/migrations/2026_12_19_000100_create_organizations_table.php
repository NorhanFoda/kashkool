<?php

use App\Enums\OrganizationType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type', 20)->default(OrganizationType::CENTER->value);
            $table->string('phone', 20)->nullable();
            $table->string('plan', 30)->default('basic');
            $table->json('settings')->nullable();
            // The super admin keeps a trial-only center's data through this day (a plain day, no time).
            $table->date('deletion_exempt_until')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organizations');
    }
};
