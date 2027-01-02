<?php
declare(strict_types = 1);

namespace Slothsoft\MTG;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

#[RunTestsInSeparateProcesses]
final class NativeTypeRegressionTest extends TestCase {
    
    public function testReadOnlyClassificationAcceptsArrayExpressions(): void {
        $this->assertSame('Land', OracleInfo::getCardTypeName(['type' => 'Basic Land']));
        $this->assertSame('Common', OracleInfo::getCardRarityName(['rarity' => 'Common']));
    }
}
