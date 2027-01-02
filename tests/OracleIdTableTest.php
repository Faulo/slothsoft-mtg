<?php
declare(strict_types = 1);

namespace Slothsoft\MTG;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * OracleIdTableTest
 *
 * @see OracleIdTable
 *
 * @internal
 *
 * @todo auto-generated
 */
final class OracleIdTableTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(OracleIdTable::class), 'Failed to load class ' . OracleIdTable::class . '.');
    }
}