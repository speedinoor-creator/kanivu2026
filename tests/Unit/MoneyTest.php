<?php

namespace Tests\Unit;

use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_converts_rupee_strings_to_exact_integer_paise(): void
    {
        $this->assertSame(0, Money::toPaise('0'));
        $this->assertSame(100, Money::toPaise('1'));
        $this->assertSame(125050, Money::toPaise('1250.50'));
        $this->assertSame(1999, Money::toPaise('19.99'));
        $this->assertSame(300010, Money::toPaise('3,000.1'));
    }

    public function test_rejects_invalid_rupee_strings(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::toPaise('-50.00');
    }

    public function test_formats_indian_currency_correctly(): void
    {
        $this->assertSame('₹0.00', Money::format(0));
        $this->assertSame('₹3,240.75', Money::format(324075));
        $this->assertSame('₹1,50,000.00', Money::format(15000000));
        $this->assertSame('-₹500.25', Money::format(-50025));
    }
}

