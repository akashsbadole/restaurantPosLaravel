<?php

namespace App\Services\Tax;

use App\Models\Restaurant;

class TaxCalculator
{
    /**
     * Calculate GST/VAT breakdown for an order.
     *
     * @param  int  $subtotalPaise  Subtotal amount in paise (tax-exclusive)
     * @param  int  $taxRatePercent  Tax rate percentage (e.g., 18 for 18%)
     * @param  string  $taxRegime  One of: 'gst_intra', 'gst_inter', 'vat', 'none'
     * @return array ['cgst' => int, 'sgst' => int, 'igst' => int, 'vat' => int, 'total_tax' => int]
     */
    public function calculate(int $subtotalPaise, int $taxRatePercent, string $taxRegime): array
    {
        $cgst = 0;
        $sgst = 0;
        $igst = 0;
        $vat = 0;

        switch ($taxRegime) {
            case 'gst_intra':
                // CGST and SGST are each half of the total tax rate
                $totalTaxPercent = $taxRatePercent;
                $cgst = (int) round($subtotalPaise * $totalTaxPercent / 200);
                $sgst = (int) round($subtotalPaise * $totalTaxPercent / 200);
                // Recalculate total to match exact rounding
                $totalTax = $cgst + $sgst;
                // Adjust if rounding caused a 1 paise difference
                $expectedTotal = (int) round($subtotalPaise * $totalTaxPercent / 100);
                if ($totalTax !== $expectedTotal) {
                    $diff = $expectedTotal - $totalTax;
                    // Distribute the difference starting with CGST
                    $cgst += $diff;
                }
                break;

            case 'gst_inter':
                // Full IGST
                $igst = (int) round($subtotalPaise * $taxRatePercent / 100);
                break;

            case 'vat':
                $vat = (int) round($subtotalPaise * $taxRatePercent / 100);
                break;

            case 'none':
                // All zero, already set
                break;
        }

        return [
            'cgst' => $cgst,
            'sgst' => $sgst,
            'igst' => $igst,
            'vat' => $vat,
            'total_tax' => $cgst + $sgst + $igst + $vat,
        ];
    }

    /**
     * Format amount in Indian numbering words (for INR).
     * E.g., 123456 -> "One Lakh Twenty Three Thousand Four Hundred Fifty Six"
     */
    public function amountInWords(int $paise): string
    {
        $rupees = (int) ($paise / 100);
        $remainingPaise = $paise % 100;

        if ($rupees === 0 && $remainingPaise === 0) {
            return 'Zero Rupees';
        }

        $words = '';

        if ($rupees > 0) {
            $words .= $this->convertNumberToWords($rupees).' Rupees';
        }

        if ($remainingPaise > 0) {
            $paiseWords = $this->convertNumberToWords($remainingPaise);
            $words .= ($words ? ' and ' : '').$paiseWords.' Paise';
        }

        return $words.' Only';
    }

    protected function convertNumberToWords(int $number): string
    {
        if ($number === 0) {
            return 'Zero';
        }

        $words = '';
        $hundreds = (int) ($number / 100);
        $rest = $number % 100;

        if ($hundreds > 0) {
            $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine'];
            $words .= $ones[$hundreds].' Hundred';
        }

        if ($rest > 0) {
            $teens = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
                'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
            $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

            if ($rest < 20) {
                $words .= $words ? ' ' : '';
                $words .= $teens[$rest];
            } else {
                $tenner = (int) ($rest / 10);
                $unit = $rest % 10;
                $words .= $words ? ' ' : '';
                $words .= $tens[$tenner];
                if ($unit > 0) {
                    $words .= ' '.$ones[$unit];
                }
            }
        }

        return $words;
    }

    /**
     * Get the appropriate tax regime for a restaurant based on its settings.
     */
    public static function getRegimeForRestaurant(Restaurant $restaurant): string
    {
        $regime = $restaurant->setting('tax_regime');

        if ($regime !== null) {
            return $regime;
        }

        // Default based on existing tax_mode
        $mode = $restaurant->tax_mode ?? 'exclusive';

        // Default to GST intra-state for India
        return 'gst_intra';
    }

    /**
     * Get the tax rate percentage for a restaurant.
     */
    public static function getTaxRatePercent(Restaurant $restaurant): ?int
    {
        $rate = $restaurant->setting('tax_rate');

        if ($rate !== null) {
            return (int) $rate;
        }

        // Fallback to existing tax_mode-based default
        return null;
    }
}
