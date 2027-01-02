<?php
declare(strict_types = 1);

namespace Slothsoft\MTG;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * OracleXSLTTest
 *
 * @see OracleXSLT
 *
 * @internal
 *
 * @todo auto-generated
 */
final class OracleXSLTTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(OracleXSLT::class), 'Failed to load class ' . OracleXSLT::class . '.');
    }
}