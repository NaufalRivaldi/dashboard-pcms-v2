<?php

namespace Database\Factories;

use App\Enums\PaymentType;
use App\Models\MonthlyReport;
use App\Models\ReportPayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReportPayment>
 */
class ReportPaymentFactory extends Factory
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
            'type' => PaymentType::Course,
            'order_code' => fake()->unique()->numerify('KMG-OR/26/11/####'),
            'payer_name' => fake()->name(),
            'amount' => '150000.00',
        ];
    }
}
