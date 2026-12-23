<?php

namespace Database\Factories;

use App\Enums\ReportPartSource;
use App\Enums\ReportPartType;
use App\Models\MonthlyReport;
use App\Models\ReportPart;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReportPart>
 */
class ReportPartFactory extends Factory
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
            'type' => ReportPartType::Payments,
            'source' => ReportPartSource::Uploaded,
            'original_filename' => 'KMG-LA03-202611.CSV',
            'user_id' => User::factory(),
        ];
    }
}
