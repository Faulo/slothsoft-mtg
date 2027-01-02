<?php
declare(strict_types = 1);

namespace Slothsoft\MTG;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * OracleXMLTableTest
 *
 * @see OracleXMLTable
 *
 * @internal
 *
 * @todo auto-generated
 */
final class OracleXMLTableTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(OracleXMLTable::class), 'Failed to load class ' . OracleXMLTable::class . '.');
    }
}