<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle\Work;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * FetchCustomTest
 *
 * @see FetchCustom
 *
 * @internal
 *
 * @todo auto-generated
 */
final class FetchCustomTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FetchCustom::class), 'Failed to load class ' . FetchCustom::class . '.');
    }
}