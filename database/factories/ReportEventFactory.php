<?php

namespace Database\Factories;

use App\Enums\ReportStep;
use App\Models\MonthlyReport;
use App\Models\ReportEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReportEvent>
 */
class ReportEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'monthly_report_id' => MonthlyReport::factory(),
            'step' => ReportStep::Submit,
            'user_id' => User::factory(),
            'note' => null,
        ];
    }
}
