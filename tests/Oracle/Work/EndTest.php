<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle\Work;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * EndTest
 *
 * @see End
 *
 * @internal
 *
 * @todo auto-generated
 */
final class EndTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(End::class), 'Failed to load class ' . End::class . '.');
    }
}