<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle\Work;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * AbstractOracleWorkTest
 *
 * @see AbstractOracleWork
 *
 * @internal
 *
 * @todo auto-generated
 */
final class AbstractOracleWorkTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(AbstractOracleWork::class), 'Failed to load class ' . AbstractOracleWork::class . '.');
    }
}