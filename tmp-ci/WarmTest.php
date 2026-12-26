<?php

namespace FacturaScripts\Test\Core\Model;

use FacturaScripts\Test\Traits\DefaultSettingsTrait;
use PHPUnit\Framework\TestCase;

final class WarmTest extends TestCase
{
    use DefaultSettingsTrait;

    public function testWarm(): void
    {
        self::loadCoreModels();
        self::setDefaultSettings();
        self::installAccountingPlan();
        $this->assertTrue(true);
    }
}
