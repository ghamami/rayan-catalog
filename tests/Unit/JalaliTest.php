<?php

namespace Tests\Unit;

use App\Support\Fa;
use PHPUnit\Framework\TestCase;

class JalaliTest extends TestCase
{
    public function test_matches_icu_calendar_for_every_day_in_range(): void
    {
        $icu = new \IntlDateFormatter('en_US@calendar=persian', \IntlDateFormatter::SHORT, \IntlDateFormatter::NONE, 'UTC', \IntlDateFormatter::TRADITIONAL, 'yyyy/MM/dd');
        for ($day = new \DateTime('2015-01-01', new \DateTimeZone('UTC')); $day->format('Y') < 2040; $day->modify('+1 day')) {
            $expected = $icu->format($day);
            [$y, $m, $d] = array_map('intval', explode('-', $day->format('Y-m-d')));
            $this->assertSame($expected, sprintf('%04d/%02d/%02d', ...Fa::toJalali($y, $m, $d)), $day->format('Y-m-d'));
            $this->assertSame($day->format('Y-m-d'), Fa::parseJalali($expected), $expected);
        }
    }

    public function test_input_parsing_and_normalizing(): void
    {
        $this->assertSame('2026-12-13', Fa::parseJalali('۱۴۰۵/۰۹/۲۲'));
        $this->assertNull(Fa::parseJalali('1405/12/30'));
        $this->assertNull(Fa::parseJalali('1405/13/01'));
        $this->assertSame('1250000', Fa::number('۱,۲۵۰,۰۰۰'));
        $this->assertSame('کیک علی', Fa::normalize('كيك  علي'));
    }
}
