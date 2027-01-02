<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Assets;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * OracleBuilderTest
 *
 * @see OracleBuilder
 *
 * @internal
 *
 * @todo auto-generated
 */
final class OracleBuilderTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(OracleBuilder::class), 'Failed to load class ' . OracleBuilder::class . '.');
    }
}