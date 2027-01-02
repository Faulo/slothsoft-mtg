<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Assets;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * CardImageBuilderTest
 *
 * @see CardImageBuilder
 *
 * @internal
 *
 * @todo auto-generated
 */
final class CardImageBuilderTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(CardImageBuilder::class), 'Failed to load class ' . CardImageBuilder::class . '.');
    }
}