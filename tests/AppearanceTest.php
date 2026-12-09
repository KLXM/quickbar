<?php

namespace Klxm\Quickbar\Tests;

use Klxm\Quickbar\Appearance;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** @internal */
final class AppearanceTest extends TestCase
{
    #[DataProvider('provideHue')]
    public function testHue(int $input, int $expected): void
    {
        self::assertSame($expected, Appearance::hue($input));
    }

    /** @return iterable<array{int, int}> */
    public static function provideHue(): iterable
    {
        yield [0, 0];
        yield [250, 250];
        yield [359, 359];
        yield [360, 0];
        yield [400, 40];
        yield [-10, 350];
    }

    #[DataProvider('provideTint')]
    public function testTint(int $input, int $expected): void
    {
        self::assertSame($expected, Appearance::tint($input));
    }

    /** @return iterable<array{int, int}> */
    public static function provideTint(): iterable
    {
        yield [0, 0];
        yield [50, 50];
        yield [100, 100];
        yield [150, 100];
        yield [-5, 0];
    }

    public function testCustomThemeIsListed(): void
    {
        self::assertContains('custom', Appearance::THEMES);
        self::assertSame(250, Appearance::DEFAULTS['hue']);
    }
}
