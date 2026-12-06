<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_to_cents_is_exact(): void
    {
        $this->assertSame(12950, Money::toCents('129.50'));
        $this->assertSame(1999, Money::toCents(19.99));
        $this->assertSame(0, Money::toCents(null));
        $this->assertSame(30, Money::toCents('0.1') + Money::toCents('0.2'));
    }

    public function test_from_cents_gives_two_decimals_without_thousands_separator(): void
    {
        $this->assertSame('129.50', Money::fromCents(12950));
        $this->assertSame('0.05', Money::fromCents(5));
        $this->assertSame('1234567.89', Money::fromCents(123456789));
    }

    public function test_format_for_screen(): void
    {
        $this->assertSame('$1,234.50', Money::format('1234.5'));
        $this->assertSame('$0.00', Money::format(null));
    }
}
