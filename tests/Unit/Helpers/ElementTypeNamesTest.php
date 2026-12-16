<?php

declare(strict_types=1);

namespace anvildev\trails\tests\Unit\Helpers;

use anvildev\trails\helpers\ElementTypeNames;
use PHPUnit\Framework\TestCase;

class ElementTypeNamesTest extends TestCase
{
    public function testLegacyNameAlsoMatchesTheCraft6Name(): void
    {
        $this->assertSame(
            ['craft\\elements\\Entry', 'CraftCms\\Cms\\Entry\\Elements\\Entry'],
            ElementTypeNames::equivalents('craft\\elements\\Entry'),
        );
    }

    public function testCraft6NameAlsoMatchesTheLegacyName(): void
    {
        $this->assertSame(
            ['CraftCms\\Cms\\User\\Elements\\User', 'craft\\elements\\User'],
            ElementTypeNames::equivalents('CraftCms\\Cms\\User\\Elements\\User'),
        );
    }

    public function testLeadingBackslashIsIgnored(): void
    {
        $this->assertSame(
            ['craft\\elements\\Asset', 'CraftCms\\Cms\\Asset\\Elements\\Asset'],
            ElementTypeNames::equivalents('\\craft\\elements\\Asset'),
        );
    }

    public function testOtherTypesMatchOnlyThemselves(): void
    {
        $this->assertSame(
            ['anvildev\\slots\\elements\\Reservation'],
            ElementTypeNames::equivalents('anvildev\\slots\\elements\\Reservation'),
        );
    }
}
