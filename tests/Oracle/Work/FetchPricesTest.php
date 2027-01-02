<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle\Work;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * FetchPricesTest
 *
 * @see FetchPrices
 *
 * @internal
 *
 * @todo auto-generated
 */
final class FetchPricesTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FetchPrices::class), 'Failed to load class ' . FetchPrices::class . '.');
    }
}