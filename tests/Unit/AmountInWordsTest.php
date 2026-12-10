<?php

namespace Tests\Unit;

use App\Services\SaleCalculator;
use App\Support\AmountInWords;
use PHPUnit\Framework\TestCase;

class AmountInWordsTest extends TestCase
{
    public function test_numbers_follow_french_rules(): void
    {
        $cases = [
            0 => 'zéro', 21 => 'vingt et un', 71 => 'soixante et onze', 80 => 'quatre-vingts', 81 => 'quatre-vingt-un',
            99 => 'quatre-vingt-dix-neuf', 200 => 'deux cents', 280 => 'deux cent quatre-vingts', 1000 => 'mille',
            80000 => 'quatre-vingt mille', 200000 => 'deux cent mille', 1001 => 'mille un',
            2500000 => 'deux millions cinq cent mille',
        ];
        foreach ($cases as $number => $words) {
            $this->assertSame($words, AmountInWords::number($number), (string) $number);
        }
    }

    public function test_money(): void
    {
        $this->assertSame('cent dix-huit mille francs CFA', AmountInWords::money(118000, 'XOF'));
        $this->assertSame('un franc CFA', AmountInWords::money(1, 'XOF'));
        $this->assertSame('un million de francs CFA', AmountInWords::money(1000000, 'XOF'));
        $this->assertSame('douze euros et cinquante centimes', AmountInWords::money(12.5, 'EUR'));
    }

    public function test_calculator(): void
    {
        $calc = new SaleCalculator;
        $this->assertSame(['total_ht' => 135000.0, 'tax_amount' => 24300.0, 'total_ttc' => 159300.0], $calc->line(10, 15000, 10, 18));
        $this->assertSame(['total_ht' => 0.33, 'tax_amount' => 0.06, 'total_ttc' => 0.39], $calc->line(1, 0.333, 0, 18));
        $this->assertSame(['subtotal' => 135000.33, 'tax_total' => 24300.06, 'total' => 159300.39], $calc->totals([
            ['total_ht' => 135000, 'tax_amount' => 24300], ['total_ht' => '0.33', 'tax_amount' => '0.06'],
        ]));
    }
}
