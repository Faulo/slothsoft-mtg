<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle\Work;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * PrepareXmlTest
 *
 * @see PrepareXml
 *
 * @internal
 *
 * @todo auto-generated
 */
final class PrepareXmlTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(PrepareXml::class), 'Failed to load class ' . PrepareXml::class . '.');
    }
}