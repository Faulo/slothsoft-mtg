<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Assets;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * CustomWorkBuilderTest
 *
 * @see CustomWorkBuilder
 *
 * @internal
 *
 * @todo auto-generated
 */
final class CustomWorkBuilderTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(CustomWorkBuilder::class), 'Failed to load class ' . CustomWorkBuilder::class . '.');
    }
}