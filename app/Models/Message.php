<?php

namespace App\Models;

use App\Concerns\BelongsToOrganization;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * The log of every notification prepared for a guardian.
 *
 * @property int $id
 * @property int $organization_id
 * @property int $guardian_id
 * @property int|null $student_id
 * @property int|null $class_session_id The session an absence or lateness message is about.
 * @property int|null $charge_id The charge a payment reminder is about.
 * @property int|null $exam_id The exam a grade message is about.
 * @property CarbonInterface|null $period The first day of the month a monthly report is about.
 * @property MessageType $type
 * @property string $body
 * @property bool $body_edited The teacher rewrote this message by hand.
 * @property MessageStatus $status
 * @property Carbon|null $scheduled_for
 * @property Carbon|null $sent_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['guardian_id', 'student_id', 'class_session_id', 'charge_id', 'exam_id', 'period', 'type', 'body', 'body_edited', 'status', 'scheduled_for', 'sent_at'])]
class Message extends Model
{
    use BelongsToOrganization;

    /** The placeholders a message template may use, written {student} and so on. */
    public const PLACEHOLDERS = ['student', 'group', 'day', 'date', 'center'];

    /** The placeholders a payment reminder template may use. */
    public const REMINDER_PLACEHOLDERS = ['student', 'group', 'amount', 'due_date', 'center'];

    /**
     * Fills the {placeholders} of a template. Anything else in the text stays as it is.
     *
     * @param  array<string, string>  $values  Placeholder name => value.
     */
    public static function renderTemplate(string $template, array $values): string
    {
        $replacements = [];

        foreach ($values as $name => $value) {
            $replacements['{'.$name.'}'] = $value;
        }

        return strtr($template, $replacements);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => MessageType::class,
            'status' => MessageStatus::class,
            'body_edited' => 'boolean',
            'period' => 'date',
            'scheduled_for' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Guardian, $this>
     */
    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<ClassSession, $this>
     */
    public function classSession(): BelongsTo
    {
        return $this->belongsTo(ClassSession::class);
    }

    /**
     * @return BelongsTo<Charge, $this>
     */
    public function charge(): BelongsTo
    {
        return $this->belongsTo(Charge::class);
    }

    /**
     * @return BelongsTo<Exam, $this>
     */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    /**
     * The wa.me link that opens WhatsApp on the guardian's number with the text prefilled.
     * The guardian relation must be loaded.
     */
    public function whatsappUrl(): string
    {
        return 'https://wa.me/'.ltrim($this->guardian->phone, '+').'?text='.rawurlencode($this->body);
    }
}
