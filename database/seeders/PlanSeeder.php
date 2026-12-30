<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    /**
     * The starter plan every new center begins with (BRD: 200 EGP a month for up to 50 students).
     * Safe to run in production and more than once.
     */
    public function run(): void
    {
        if (Plan::query()->exists()) {
            return;
        }

        Plan::query()->create([
            'name' => 'الباقة الأساسية',
            'description' => 'لحد 50 طالب',
            'price' => 20000,
            'trial_days' => 14,
            'student_limit' => 50,
            'group_limit' => null,
            'is_active' => true,
            'is_default' => true,
            'sort_order' => 1,
        ]);
    }
}
