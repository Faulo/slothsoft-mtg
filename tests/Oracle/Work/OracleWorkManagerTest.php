<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle\Work;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * OracleWorkManagerTest
 *
 * @see OracleWorkManager
 *
 * @internal
 *
 * @todo auto-generated
 */
final class OracleWorkManagerTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(OracleWorkManager::class), 'Failed to load class ' . OracleWorkManager::class . '.');
    }
}