<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Assets;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * RarityImageBuilderTest
 *
 * @see RarityImageBuilder
 *
 * @internal
 *
 * @todo auto-generated
 */
final class RarityImageBuilderTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(RarityImageBuilder::class), 'Failed to load class ' . RarityImageBuilder::class . '.');
    }
}