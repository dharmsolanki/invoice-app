<?php

namespace Tests\Unit;

use App\Services\InvoiceCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class InvoiceCalculatorTest extends TestCase
{
    private function item(array $over = []): array
    {
        return $over + [
            'description' => 'Item',
            'quantity'    => 1,
            'rate'        => 100,
            'gst_rate'    => 0,
        ];
    }

    public function test_simple_line_with_18_percent_gst(): void
    {
        $r = InvoiceCalculator::calculate([$this->item(['quantity' => 2, 'rate' => 100, 'gst_rate' => 18])]);

        $this->assertSame('200.00', $r['subtotal']);
        $this->assertSame('36.00', $r['tax_total']);
        $this->assertSame('236.00', $r['total']);
    }

    public function test_line_fields_are_formatted_with_two_decimals(): void
    {
        $r = InvoiceCalculator::calculate([$this->item(['quantity' => 2, 'rate' => 100, 'gst_rate' => 18])]);
        $line = $r['items'][0];

        $this->assertSame(1, $line['position']);
        $this->assertSame('2.00', $line['quantity']);
        $this->assertSame('100.00', $line['rate']);
        $this->assertSame('18.00', $line['gst_rate']);
        $this->assertSame('200.00', $line['line_subtotal']);
        $this->assertSame('36.00', $line['line_tax']);
        $this->assertSame('236.00', $line['line_total']);
    }

    public function test_zero_gst_has_no_tax(): void
    {
        $r = InvoiceCalculator::calculate([$this->item(['quantity' => 3, 'rate' => 50])]);

        $this->assertSame('150.00', $r['subtotal']);
        $this->assertSame('0.00', $r['tax_total']);
        $this->assertSame('150.00', $r['total']);
    }

    public function test_tax_rounds_half_up_to_the_paisa(): void
    {
        // 0.10 x 5% = 0.005, half up => 0.01
        $r = InvoiceCalculator::calculate([$this->item(['rate' => 0.10, 'gst_rate' => 5])]);

        $this->assertSame('0.10', $r['subtotal']);
        $this->assertSame('0.01', $r['tax_total']);
        $this->assertSame('0.11', $r['total']);
    }

    public function test_decimal_rate_does_not_drift(): void
    {
        // 3 x 33.33 = 99.99, tax 5% = 4.9995 => 5.00
        $r = InvoiceCalculator::calculate([$this->item(['quantity' => 3, 'rate' => 33.33, 'gst_rate' => 5])]);

        $this->assertSame('99.99', $r['subtotal']);
        $this->assertSame('5.00', $r['tax_total']);
        $this->assertSame('104.99', $r['total']);

        // 3 x 19.99 = 59.97 (float me 19.99*100 thoda neeche aata hai)
        $r = InvoiceCalculator::calculate([$this->item(['quantity' => 3, 'rate' => 19.99])]);

        $this->assertSame('59.97', $r['subtotal']);
    }

    public function test_quarter_percent_gst_rate(): void
    {
        // 1000 x 0.25% = 2.50
        $r = InvoiceCalculator::calculate([$this->item(['rate' => 1000, 'gst_rate' => 0.25])]);

        $this->assertSame('1000.00', $r['subtotal']);
        $this->assertSame('2.50', $r['tax_total']);
        $this->assertSame('1002.50', $r['total']);
    }

    public function test_multiple_lines_are_summed_and_numbered(): void
    {
        $r = InvoiceCalculator::calculate([
            $this->item(['description' => 'A', 'quantity' => 2, 'rate' => 100, 'gst_rate' => 18]),
            $this->item(['description' => 'B', 'quantity' => 1, 'rate' => 50, 'gst_rate' => 0]),
        ]);

        $this->assertSame('250.00', $r['subtotal']);
        $this->assertSame('36.00', $r['tax_total']);
        $this->assertSame('286.00', $r['total']);
        $this->assertSame([1, 2], array_column($r['items'], 'position'));
    }

    public function test_empty_hsn_becomes_null(): void
    {
        $r = InvoiceCalculator::calculate([$this->item(['hsn_code' => ''])]);

        $this->assertNull($r['items'][0]['hsn_code']);
    }

    public function test_requires_at_least_one_item(): void
    {
        $this->expectException(InvalidArgumentException::class);

        InvoiceCalculator::calculate([]);
    }

    public function test_rejects_blank_description(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('description is required');

        InvoiceCalculator::calculate([$this->item(['description' => '   '])]);
    }

    public function test_rejects_zero_quantity(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('quantity');

        InvoiceCalculator::calculate([$this->item(['quantity' => 0])]);
    }

    public function test_rejects_negative_rate(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('rate');

        InvoiceCalculator::calculate([$this->item(['rate' => -1])]);
    }

    public function test_rejects_removed_gst_slabs(): void
    {
        // 12% aur 28% slab GST 2.0 me hat chuke hain.
        foreach ([12, 28, 7] as $rate) {
            try {
                InvoiceCalculator::calculate([$this->item(['gst_rate' => $rate])]);
                $this->fail("GST rate {$rate}% should be rejected.");
            } catch (InvalidArgumentException $e) {
                $this->assertStringContainsString('not allowed', $e->getMessage());
            }
        }
    }
}