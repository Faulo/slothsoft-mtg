<?php
declare(strict_types = 1);

namespace Slothsoft\MTG;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * OracleCustomTableTest
 *
 * @see OracleCustomTable
 *
 * @internal
 *
 * @todo auto-generated
 */
final class OracleCustomTableTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(OracleCustomTable::class), 'Failed to load class ' . OracleCustomTable::class . '.');
    }
}