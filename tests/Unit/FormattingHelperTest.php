<?php

namespace Tests\Unit;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FormattingHelperTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::set('currency', 'BDT');
    }

    public function test_format_price_hides_whole_taka_decimals(): void
    {
        $this->assertSame('৳100', format_price(100.00));
        $this->assertSame('৳1,500', format_price(1500.00));
        $this->assertSame('৳1,000,000', format_price(1000000.00));
        $this->assertSame('৳0', format_price(0.00));
    }

    public function test_format_price_keeps_meaningful_decimals(): void
    {
        $this->assertSame('৳1,500.50', format_price(1500.50));
        $this->assertSame('৳99.75', format_price(99.75));
        $this->assertSame('৳0.50', format_price(0.50));
    }

    public function test_format_quantity_hides_trailing_zeros(): void
    {
        $this->assertSame('10', format_quantity(10.000));
        $this->assertSame('10.5', format_quantity(10.500));
        $this->assertSame('10.25', format_quantity(10.250));
        $this->assertSame('10.125', format_quantity(10.125));
        $this->assertSame('0', format_quantity(0.000));
    }

    public function test_format_quantity_appends_unit(): void
    {
        $this->assertSame('10 pcs', format_quantity(10.000, 'pcs'));
        $this->assertSame('1.5 kg', format_quantity(1.500, 'kg'));
        $this->assertSame('2.25 kg', format_quantity(2.250, 'kg'));
        $this->assertSame('0.5 kg', format_quantity(0.500, 'kg'));
        $this->assertSame('1 L', format_quantity(1.000, 'L'));
        $this->assertSame('1.5 L', format_quantity(1.500, 'L'));
    }
}
