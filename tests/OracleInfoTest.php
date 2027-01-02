<?php
declare(strict_types = 1);

namespace Slothsoft\MTG;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * OracleInfoTest
 *
 * @see OracleInfo
 *
 * @internal
 *
 * @todo auto-generated
 */
final class OracleInfoTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(OracleInfo::class), 'Failed to load class ' . OracleInfo::class . '.');
    }
}