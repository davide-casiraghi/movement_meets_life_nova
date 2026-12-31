<?php

namespace Tests\Unit;

use App\Services\Gestionale\TaxEstimate;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class TaxEstimateTest extends TestCase
{
    private const RATES = ['coefficient' => 78, 'substitute_rate' => 5, 'inps_rate' => 26.07];

    #[Test]
    public function firstYearHasNoDeductionAndJuneTakesBalanceAndFirstAdvance(): void
    {
        $e = TaxEstimate::calculate(30000, [...self::RATES, 'first_year' => true]);

        $this->assertSame(23400.0, $e['income']);
        $this->assertSame(6100.38, $e['inps']);
        $this->assertSame(1170.0, $e['tax']);
        $this->assertSame([585.0, 585.0], [$e['tax_first_advance'], $e['tax_second_advance']]);
        $this->assertSame([2440.15, 2440.15], [$e['inps_first_advance'], $e['inps_second_advance']]);
        $this->assertSame(10295.53, $e['june']); // 6100.38 + 1170 + 585 + 2440.15
        $this->assertSame(3025.15, $e['november']);
        $this->assertEqualsWithDelta(34.32, $e['set_aside_share'], 0.01);
        $this->assertEqualsWithDelta(24.23, $e['share'], 0.01);
    }

    #[Test]
    public function contributionsPaidAreDeductedAndAdvancesReduceTheBalance(): void
    {
        $e = TaxEstimate::calculate(30000, [...self::RATES, 'substitute_rate' => 15, 'contributions_paid' => 5000, 'inps_advances' => 3000, 'tax_advances' => 3000]);

        $this->assertSame(18400.0, $e['taxable']);
        $this->assertSame(2760.0, $e['tax']);
        $this->assertSame(-240.0, $e['tax_balance']);
        $this->assertSame(3100.38, $e['inps_balance']);
    }

    #[Test]
    public function smallTaxesHaveNoAdvanceOrOneOnly(): void
    {
        $advances = fn (float $revenue) => array_values(array_intersect_key(
            TaxEstimate::calculate($revenue, ['coefficient' => 100, 'substitute_rate' => 5, 'inps_rate' => 0]),
            ['tax_first_advance' => 1, 'tax_second_advance' => 1],
        ));

        $this->assertSame([0.0, 0.0], array_map('floatval', $advances(1033)));      // tax 51.65
        $this->assertSame([0.0, 51.66], array_map('floatval', $advances(1033.2)));  // tax 51.66
        $this->assertSame([0.0, 257.52], array_map('floatval', $advances(5150.4))); // tax 257.52
        $this->assertSame([128.76, 128.77], array_map('floatval', $advances(5150.6))); // tax 257.53
    }

    #[Test]
    public function inpsStopsAtTheCap(): void
    {
        $this->assertSame(2607.0, TaxEstimate::calculate(100000, self::RATES, 10000)['inps']);
        $this->assertSame(0.0, (float) TaxEstimate::calculate(0, self::RATES)['share']);
    }

    #[Test]
    public function revenueForNetLeavesTheNet(): void
    {
        foreach ([null, 10000.0] as $cap) {
            $revenue = TaxEstimate::revenueForNet(24000, self::RATES, $cap);
            $inps = TaxEstimate::calculate($revenue, self::RATES, $cap)['inps'];
            $year = TaxEstimate::calculate($revenue, [...self::RATES, 'contributions_paid' => $inps], $cap);

            $this->assertEqualsWithDelta(24000, $revenue - $year['total'], 0.02);
        }
    }
}
