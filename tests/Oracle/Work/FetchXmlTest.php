<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle\Work;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * FetchXmlTest
 *
 * @see FetchXml
 *
 * @internal
 *
 * @todo auto-generated
 */
final class FetchXmlTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FetchXml::class), 'Failed to load class ' . FetchXml::class . '.');
    }
}