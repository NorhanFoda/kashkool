<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Every center must be subscribed, on a free trial or on a paid plan. Centers that existed before
     * subscriptions get a trial of the default plan that starts today. Does nothing when there is no default plan.
     */
    public function up(): void
    {
        $plan = DB::table('plans')->where('is_default', true)->first();

        if ($plan === null) {
            return;
        }

        $now = now();
        $startsAt = today()->toDateString();
        $endsAt = today()->addDays((int) $plan->trial_days)->toDateString();

        $centerIds = DB::table('organizations')
            ->whereNotExists(fn ($query) => $query
                ->selectRaw('1')
                ->from('subscriptions')
                ->whereColumn('subscriptions.organization_id', 'organizations.id'))
            ->pluck('id');

        foreach ($centerIds->chunk(500) as $chunk) {
            DB::table('subscriptions')->insert($chunk->map(fn (mixed $id): array => [
                'organization_id' => (int) $id,
                'plan_id' => $plan->id,
                'status' => 'trial',
                'price' => 0,
                'billing_day' => null,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all());
        }
    }

    /**
     * The trials stay: they are real subscription rows by now.
     */
    public function down(): void {}
};
