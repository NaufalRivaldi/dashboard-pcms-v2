<?php

namespace App\Support\Reports\Parsers;

use App\Enums\PaymentType;
use App\Models\MonthlyReport;

/**
 * Reads LA03: one payment per line.
 */
final class PaymentsParser extends PartParser
{
    private const int ORDER_CODE = 0;

    private const int TYPE = 4;

    private const int AMOUNT = 10;

    private const int PAYER_NAME = 13;

    /** Branch, order type, year, month and number: KMG-OR/26/11/001. */
    private const string ORDER_CODE_PATTERN = '~^([A-Z0-9]+)-[A-Z0-9]+/(\d{2})/(\d{2})/\d+$~iD';

    private const int ORDER_CODE_LENGTH = 50;

    private const int PAYER_NAME_LENGTH = 255;

    /** At most ten digits. More decimals than two are accepted when they are zeros. */
    private const string AMOUNT_PATTERN = '/^(\d{1,10})(?:\.(\d{1,2})0*)?$/D';

    private const float MAXIMUM_TOTAL = 9_999_999_999_999;

    /** @var list<array{type: PaymentType, order_code: string, payer_name: string, amount: string}> */
    private array $payments = [];

    protected function start(): void
    {
        $this->payments = [];
    }

    protected function minimumColumns(): int
    {
        return self::PAYER_NAME + 1;
    }

    protected function parseLine(int $line, array $columns, MonthlyReport $report): void
    {
        $orderCode = $columns[self::ORDER_CODE];
        $payerName = $columns[self::PAYER_NAME];
        $type = PaymentType::fromFileCode($columns[self::TYPE]);
        $amount = $this->amount($columns[self::AMOUNT]);

        $this->checkOrderCode($line, $orderCode, $report);
        $this->checkPayerName($line, $payerName);

        if ($type === null) {
            $this->addLineError($line, __('payment type ":value" is not 1 (registration) or 2 (course).', ['value' => $columns[self::TYPE]]));
        }

        if ($amount === null) {
            $this->addLineError($line, __('":value" is not a valid amount.', ['value' => $columns[self::AMOUNT]]));
        }

        if ($type !== null && $amount !== null) {
            $this->payments[] = ['type' => $type, 'order_code' => $orderCode, 'payer_name' => $payerName, 'amount' => $amount];
        }
    }

    protected function finish(): void
    {
        if (array_sum(array_column($this->payments, 'amount')) > self::MAXIMUM_TOTAL) {
            $this->addError(__('The payments add up to more than can be stored.'));
        }
    }

    protected function rows(): array
    {
        return $this->payments;
    }

    protected function count(): int
    {
        return count($this->payments);
    }

    private function amount(string $value): ?string
    {
        if (preg_match(self::AMOUNT_PATTERN, $value, $matches) !== 1) {
            return null;
        }

        return $matches[1].'.'.str_pad($matches[2] ?? '', 2, '0');
    }

    private function checkOrderCode(int $line, string $orderCode, MonthlyReport $report): void
    {
        $expected = $report->branch->code;

        if (strlen($orderCode) > self::ORDER_CODE_LENGTH || preg_match(self::ORDER_CODE_PATTERN, $orderCode, $matches) !== 1) {
            $this->addLineError($line, __('order code ":code" is not valid, for example :example.', [
                'code' => $orderCode,
                'example' => "{$expected}-OR/{$report->period->format('y/m')}/001",
            ]));

            return;
        }

        [, $branchCode, $year, $month] = $matches;

        if (strtoupper($branchCode) !== $expected) {
            $this->addLineError($line, __('order code ":code" belongs to branch :branch, but this report is for :expected.', [
                'code' => $orderCode,
                'branch' => strtoupper($branchCode),
                'expected' => $expected,
            ]));
        }

        if ("{$year}/{$month}" !== $report->period->format('y/m')) {
            $this->addLineError($line, __('order code ":code" is for :period, but this report is for :expected.', [
                'code' => $orderCode,
                'period' => "{$month}-20{$year}",
                'expected' => $report->period->format('m-Y'),
            ]));
        }
    }

    private function checkPayerName(int $line, string $payerName): void
    {
        if ($payerName === '') {
            $this->addLineError($line, __('the payer name is empty.'));
        }

        if (mb_strlen($payerName) > self::PAYER_NAME_LENGTH) {
            $this->addLineError($line, __('the payer name is longer than :max characters.', ['max' => self::PAYER_NAME_LENGTH]));
        }
    }
}
