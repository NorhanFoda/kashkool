<?php

namespace App\Models;

use App\Concerns\BelongsToOrganization;
use App\Concerns\HasFilter;
use App\Enums\ChangeNews;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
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
 * @property int|null $class_session_id The session an absence, lateness or session change message is about.
 * @property int|null $group_id The group a "stopped" or "back" message is about.
 * @property int|null $charge_id The charge a payment reminder is about.
 * @property int|null $exam_id The exam a grade message is about.
 * @property CarbonInterface|null $period The first day of the month a monthly report is about.
 * @property MessageType $type
 * @property ChangeNews|null $news What changed, for a session or group change message.
 * @property int $revision Counts the news told to one guardian about the same session or group.
 * @property string $body
 * @property bool $body_edited The teacher rewrote this message by hand.
 * @property MessageStatus $status
 * @property Carbon|null $scheduled_for
 * @property Carbon|null $sent_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['guardian_id', 'student_id', 'class_session_id', 'group_id', 'charge_id', 'exam_id', 'period', 'type', 'news', 'revision', 'body', 'body_edited', 'status', 'scheduled_for', 'sent_at'])]
class Message extends Model
{
    use BelongsToOrganization, HasFilter;

    /**
     * The filters of the message log; each name is a filter<Name> scope (search comes from HasFilter).
     *
     * @var list<string>
     */
    protected array $filters = ['status', 'type', 'from', 'to', 'search'];

    /**
     * The columns of the search filter: the guardian's name and phone and the student's name.
     *
     * @var list<string>
     */
    protected array $searchable = ['guardian.name', 'guardian.phone', 'student.name'];

    /**
     * Messages with this status; an unknown value leaves the list unfiltered.
     *
     * @param  Builder<Message>  $query
     */
    #[Scope]
    protected function filterStatus(Builder $query, MessageStatus|string $status): void
    {
        $status = $status instanceof MessageStatus ? $status : MessageStatus::tryFrom($status);

        if ($status !== null) {
            $query->where('status', $status);
        }
    }

    /**
     * Messages of this type; an unknown value leaves the list unfiltered.
     *
     * @param  Builder<Message>  $query
     */
    #[Scope]
    protected function filterType(Builder $query, MessageType|string $type): void
    {
        $type = $type instanceof MessageType ? $type : MessageType::tryFrom($type);

        if ($type !== null) {
            $query->where('type', $type);
        }
    }

    /**
     * Messages prepared on or after this date (Y-m-d).
     *
     * @param  Builder<Message>  $query
     */
    #[Scope]
    protected function filterFrom(Builder $query, string $date): void
    {
        $query->whereDate('created_at', '>=', $date);
    }

    /**
     * Messages prepared on or before this date (Y-m-d).
     *
     * @param  Builder<Message>  $query
     */
    #[Scope]
    protected function filterTo(Builder $query, string $date): void
    {
        $query->whereDate('created_at', '<=', $date);
    }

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
            'news' => ChangeNews::class,
            'revision' => 'integer',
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
     * @return BelongsTo<Group, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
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
