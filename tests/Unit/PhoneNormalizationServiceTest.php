<?php

namespace Tests\Unit;

use App\Services\PhoneNormalizationService;
use PHPUnit\Framework\TestCase;

class PhoneNormalizationServiceTest extends TestCase
{
    public function test_egyptian_numbers_are_normalized(): void
    {
        $service = new PhoneNormalizationService();

        $this->assertSame('+201001234567', $service->normalize('01001234567', 'EG'));
        $this->assertSame('+201001234567', $service->normalize('1001234567', 'EG'));
        $this->assertSame('+201001234567', $service->normalize('201001234567', 'EG'));
        $this->assertSame('+201001234567', $service->normalize('+20 100 123 4567', 'EG'));
    }

    public function test_the_country_code_is_a_parameter_not_a_constant(): void
    {
        $service = new PhoneNormalizationService();

        $this->assertSame('+966551234567', $service->normalize('0551234567', 'SA'));
        $this->assertSame('+971501234567', $service->normalize('0501234567', 'AE'));
        $this->assertSame('+966551234567', $service->normalize('+966551234567', 'EG'));
    }

    public function test_empty_input_returns_an_empty_string(): void
    {
        $this->assertSame('', (new PhoneNormalizationService())->normalize('abc', 'EG'));
    }
}
