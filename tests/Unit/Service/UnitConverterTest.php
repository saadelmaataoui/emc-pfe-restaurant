<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Enum\Unit;
use App\Service\UnitConverter;
use PHPUnit\Framework\TestCase;

final class UnitConverterTest extends TestCase
{
    private UnitConverter $converter;

    protected function setUp(): void
    {
        $this->converter = new UnitConverter();
    }

    public function testConvertsWithinMassFamily(): void
    {
        self::assertSame(500.0, $this->converter->convert(0.5, Unit::KG, Unit::G));
        self::assertSame(2.0, $this->converter->convert(2000.0, Unit::G, Unit::KG));
        self::assertSame(250.0, $this->converter->convert(250.0, Unit::G, Unit::G));
    }

    public function testConvertsWithinVolumeFamily(): void
    {
        self::assertSame(1500.0, $this->converter->convert(1.5, Unit::L, Unit::ML));
        self::assertSame(0.25, $this->converter->convert(250.0, Unit::ML, Unit::L));
    }

    public function testConvertsWithinUnitFamily(): void
    {
        self::assertSame(3.0, $this->converter->convert(3.0, Unit::PIECE, Unit::PIECE));
    }

    public function testConvertsToBaseUnit(): void
    {
        self::assertSame(500.0, $this->converter->toBaseUnit(0.5, Unit::KG));
        self::assertSame(120.0, $this->converter->toBaseUnit(120.0, Unit::G));
        self::assertSame(750.0, $this->converter->toBaseUnit(0.75, Unit::L));
        self::assertSame(60.0, $this->converter->toBaseUnit(60.0, Unit::ML));
        self::assertSame(2.0, $this->converter->toBaseUnit(2.0, Unit::PIECE));
    }

    public function testConvertRejectsCrossFamilyConversion(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->converter->convert(100.0, Unit::G, Unit::ML);
    }

    public function testConvertRejectsMassToUnitConversion(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->converter->convert(1.0, Unit::KG, Unit::PIECE);
    }

    public function testConvertRejectsVolumeToMassConversion(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->converter->convert(1.0, Unit::L, Unit::G);
    }
}
