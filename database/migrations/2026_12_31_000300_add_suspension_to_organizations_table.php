<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The super admin can stop a center's account by hand. The reason and the contact details are shown to the
     * center on the screen it is locked out to.
     */
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->timestamp('suspended_at')->nullable()->after('settings');
            $table->string('suspension_reason', 500)->nullable()->after('suspended_at');
            $table->string('suspension_contact', 255)->nullable()->after('suspension_reason');
        });
    }

    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->dropColumn(['suspended_at', 'suspension_reason', 'suspension_contact']);
        });
    }
};
