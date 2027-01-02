<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle\Work;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * PrepareCustomTest
 *
 * @see PrepareCustom
 *
 * @internal
 *
 * @todo auto-generated
 */
final class PrepareCustomTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(PrepareCustom::class), 'Failed to load class ' . PrepareCustom::class . '.');
    }
}