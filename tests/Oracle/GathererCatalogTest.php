<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * GathererCatalogTest
 *
 * @see GathererCatalog
 *
 * @internal
 *
 * @todo auto-generated
 */
final class GathererCatalogTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(GathererCatalog::class), 'Failed to load class ' . GathererCatalog::class . '.');
    }
}