<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle\Work;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * FetchCardImageTest
 *
 * @see FetchCardImage
 *
 * @internal
 *
 * @todo auto-generated
 */
final class FetchCardImageTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FetchCardImage::class), 'Failed to load class ' . FetchCardImage::class . '.');
    }
}