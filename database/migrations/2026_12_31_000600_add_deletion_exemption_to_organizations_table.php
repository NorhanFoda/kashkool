<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            // The super admin keeps a trial-only center's data through this day (a plain day, no time).
            $table->date('deletion_exempt_until')->nullable()->after('suspension_contact');
        });
    }

    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->dropColumn('deletion_exempt_until');
        });
    }
};
