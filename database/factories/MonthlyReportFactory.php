<?php

namespace Database\Factories;

use App\Enums\ReportPartType;
use App\Enums\ReportStatus;
use App\Models\Branch;
use App\Models\MonthlyReport;
use App\Models\ReportPart;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MonthlyReport>
 */
class MonthlyReportFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'period' => '2026-11-01',
            'status' => ReportStatus::Draft,
        ];
    }

    public function submitted(): static
    {
        return $this->state([
            'status' => ReportStatus::Submitted,
            'submitted_by' => User::factory(),
            'submitted_at' => now(),
        ]);
    }

    public function approved(): static
    {
        return $this->submitted()->state([
            'status' => ReportStatus::Approved,
            'approved_by' => User::factory()->approver(),
            'approved_at' => now(),
        ]);
    }

    public function withPart(ReportPartType $type): static
    {
        return $this->has(ReportPart::factory()->state(['type' => $type]), 'parts');
    }
}
