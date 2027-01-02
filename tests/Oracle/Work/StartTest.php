<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle\Work;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * StartTest
 *
 * @see Start
 *
 * @internal
 *
 * @todo auto-generated
 */
final class StartTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(Start::class), 'Failed to load class ' . Start::class . '.');
    }
}