<?php

namespace App\Services\Gestionale;

/**
 * Estimate of taxes and contributions of a year ("Contabilità > Tasse"), for the
 * regime forfettario with the INPS Gestione Separata. Works in cents.
 *
 * - Income: revenue collected in the year x coefficient. The costs do not count.
 * - INPS: rate on the income, up to the yearly cap.
 * - Imposta sostitutiva: rate on the income less the contributions paid in the year
 *   (whatever year they refer to), not the ones accrued.
 * - Advances of the next year (metodo storico): 100% of the tax in two halves (one payment
 *   up to 257,52 €, none up to 51,65 €); 80% of the INPS in two parts of 40%.
 * - To set aside: what the year costs; in the first year of activity (no advances paid yet)
 *   what falls due in June, balance and first advance together, which is more.
 */
class TaxEstimate
{
    public const NO_ADVANCE_UP_TO = 5165;

    public const SINGLE_ADVANCE_UP_TO = 25752;

    /**
     * @param  array{coefficient: mixed, substitute_rate: mixed, inps_rate: mixed, contributions_paid?: mixed, inps_advances?: mixed, tax_advances?: mixed}  $parameters
     * @return array<string, float>
     */
    public static function calculate(float $revenue, array $parameters, ?float $inpsIncomeCap = null): array
    {
        $revenue = max(0, self::cents($revenue));
        $income = (int) round($revenue * (float) $parameters['coefficient'] / 100);

        $inpsBase = $inpsIncomeCap !== null ? min($income, self::cents($inpsIncomeCap)) : $income;
        $inps = (int) round($inpsBase * (float) $parameters['inps_rate'] / 100);

        $contributionsPaid = self::cents((float) ($parameters['contributions_paid'] ?? 0));
        $deducted = min($income, $contributionsPaid);
        $taxable = $income - $deducted;
        $tax = (int) round($taxable * (float) $parameters['substitute_rate'] / 100);

        $inpsBalance = $inps - self::cents((float) ($parameters['inps_advances'] ?? 0));
        $taxBalance = $tax - self::cents((float) ($parameters['tax_advances'] ?? 0));

        [$taxFirst, $taxSecond] = match (true) {
            $tax <= self::NO_ADVANCE_UP_TO => [0, 0],
            $tax <= self::SINGLE_ADVANCE_UP_TO => [0, $tax],
            default => [intdiv($tax, 2), $tax - intdiv($tax, 2)],
        };
        $inpsInstalment = (int) round($inps * 0.4);

        $june = $inpsBalance + $taxBalance + $taxFirst + $inpsInstalment;
        $toSetAside = ! empty($parameters['first_year']) ? max($inps + $tax, $june) : $inps + $tax;

        return array_map(fn (int $cents) => $cents / 100.0, [
            'revenue' => $revenue,
            'income' => $income,
            'inps' => $inps,
            'deducted' => $deducted,
            'taxable' => $taxable,
            'tax' => $tax,
            'total' => $inps + $tax,
            'inps_balance' => $inpsBalance,
            'tax_balance' => $taxBalance,
            'tax_first_advance' => $taxFirst,
            'tax_second_advance' => $taxSecond,
            'inps_first_advance' => $inpsInstalment,
            'inps_second_advance' => $inpsInstalment,
            'june' => $june,
            'november' => $taxSecond + $inpsInstalment,
        ]) + [
            'share' => $revenue > 0 ? ($inps + $tax) / $revenue * 100 : 0.0,
            'set_aside_share' => $revenue > 0 ? $toSetAside / $revenue * 100 : 0.0,
        ];
    }

    /**
     * Revenue of a year that leaves `$net` after taxes and contributions, once the activity is
     * running: the contributions deducted are as much as those of the year.
     */
    public static function revenueForNet(float $net, array $parameters, ?float $inpsIncomeCap = null): float
    {
        $coefficient = (float) $parameters['coefficient'] / 100;
        $inps = (float) $parameters['inps_rate'] / 100;
        $tax = (float) $parameters['substitute_rate'] / 100;

        $kept = 1 - $coefficient * ($inps + $tax * (1 - $inps));
        $revenue = $kept > 0 ? $net / $kept : 0.0;

        // Over the cap the contributions stop growing.
        if ($inpsIncomeCap !== null && $revenue * $coefficient > $inpsIncomeCap && $coefficient * $tax < 1) {
            $revenue = ($net + $inpsIncomeCap * $inps * (1 - $tax)) / (1 - $coefficient * $tax);
        }

        return round($revenue, 2);
    }

    private static function cents(float $euros): int
    {
        return (int) round($euros * 100);
    }
}
