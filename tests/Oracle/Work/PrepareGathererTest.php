<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle\Work;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * PrepareGathererTest
 *
 * @see PrepareGatherer
 *
 * @internal
 *
 * @todo auto-generated
 */
final class PrepareGathererTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(PrepareGatherer::class), 'Failed to load class ' . PrepareGatherer::class . '.');
    }
}