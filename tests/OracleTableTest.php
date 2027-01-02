<?php
declare(strict_types = 1);

namespace Slothsoft\MTG;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * OracleTableTest
 *
 * @see OracleTable
 *
 * @internal
 *
 * @todo auto-generated
 */
final class OracleTableTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(OracleTable::class), 'Failed to load class ' . OracleTable::class . '.');
    }
}