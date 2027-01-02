<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Assets;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ImageWorkBuilderTest
 *
 * @see ImageWorkBuilder
 *
 * @internal
 *
 * @todo auto-generated
 */
final class ImageWorkBuilderTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(ImageWorkBuilder::class), 'Failed to load class ' . ImageWorkBuilder::class . '.');
    }
}