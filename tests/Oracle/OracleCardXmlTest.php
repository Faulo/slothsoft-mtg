<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * OracleCardXmlTest
 *
 * @see OracleCardXml
 *
 * @internal
 *
 * @todo auto-generated
 */
final class OracleCardXmlTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(OracleCardXml::class), 'Failed to load class ' . OracleCardXml::class . '.');
    }
}