<?php

use App\Enums\SessionSource;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('class_sessions', function (Blueprint $table) {
            // How the session came to exist: generated from the weekly slots, added by hand, or a makeup.
            $table->string('source', 20)->default(SessionSource::SCHEDULED->value)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('class_sessions', function (Blueprint $table) {
            $table->dropColumn('source');
        });
    }
};
