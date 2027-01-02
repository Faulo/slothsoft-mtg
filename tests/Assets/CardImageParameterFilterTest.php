<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Assets;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * CardImageParameterFilterTest
 *
 * @see CardImageParameterFilter
 *
 * @internal
 *
 * @todo auto-generated
 */
final class CardImageParameterFilterTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(CardImageParameterFilter::class), 'Failed to load class ' . CardImageParameterFilter::class . '.');
    }
}