<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle\Work;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * FetchGathererTest
 *
 * @see FetchGatherer
 *
 * @internal
 *
 * @todo auto-generated
 */
final class FetchGathererTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FetchGatherer::class), 'Failed to load class ' . FetchGatherer::class . '.');
    }
}