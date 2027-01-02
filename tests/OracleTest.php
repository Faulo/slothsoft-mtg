<?php
declare(strict_types = 1);

namespace Slothsoft\MTG;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * OracleTest
 *
 * @see Oracle
 *
 * @internal
 *
 * @todo auto-generated
 */
final class OracleTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(Oracle::class), 'Failed to load class ' . Oracle::class . '.');
    }
}