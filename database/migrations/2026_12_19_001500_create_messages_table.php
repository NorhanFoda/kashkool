<?php

use App\Enums\MessageStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guardian_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('class_session_id')->nullable()->constrained('class_sessions')->nullOnDelete();
            // The group a "the group stopped" or "the group is back" message is about (empty for other types).
            $table->foreignId('group_id')->nullable()->constrained('groups')->nullOnDelete();
            // The charge a payment reminder is about (empty for other types).
            $table->foreignId('charge_id')->nullable()->constrained('charges')->nullOnDelete();
            // The exam a grade message is about (empty for other types).
            $table->foreignId('exam_id')->nullable()->constrained('exams')->nullOnDelete();
            // The first day of the month a monthly report is about (empty for other types).
            $table->date('period')->nullable();
            $table->string('type', 30);
            // What changed, for messages about a changed session or group (empty for other types).
            $table->string('news', 30)->nullable();
            // Counts the news told to one guardian about the same session or group; 0 for every other type.
            $table->unsignedSmallInteger('revision')->default(0);
            $table->text('body');
            // True once the teacher rewrote this one message, so re-preparing never overwrites it.
            $table->boolean('body_edited')->default(false);
            $table->string('status', 20)->default(MessageStatus::PREPARED->value);
            $table->timestamp('scheduled_for')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status', 'scheduled_for']);
            $table->index(['organization_id', 'guardian_id']);
            $table->index(['organization_id', 'student_id']);
            $table->index(['organization_id', 'created_at']);
            $table->index(['organization_id', 'class_session_id']);
            // One absence or lateness message per guardian, student and session, and one change message per piece of news (NULLs of other types never clash).
            $table->unique(['organization_id', 'class_session_id', 'student_id', 'guardian_id', 'type', 'revision'], 'messages_session_unique');
            $table->unique(['organization_id', 'group_id', 'student_id', 'guardian_id', 'type', 'revision'], 'messages_group_unique');
            // One payment reminder per charge, guardian and day (NULLs of other types never clash).
            $table->unique(['organization_id', 'charge_id', 'guardian_id', 'type', 'scheduled_for'], 'messages_reminder_unique');
            $table->index(['organization_id', 'charge_id']);
            // One grade message per exam, student and guardian (NULLs of other types never clash).
            $table->unique(['organization_id', 'exam_id', 'student_id', 'guardian_id', 'type'], 'messages_grade_unique');
            // One monthly report per month, student and guardian (NULLs of other types never clash).
            $table->unique(['organization_id', 'period', 'student_id', 'guardian_id', 'type'], 'messages_report_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
