<?php
declare(strict_types = 1);

namespace Slothsoft\MTG\Oracle;

use Slothsoft\MTG\OracleInfo;

/** @internal */
class Card {
    
    /** @var array<string, mixed> */
    private array $data;
    
    /**
     * @param array<string, mixed> $data
     */
    public function __construct(array $data) {
        $this->data = $data;
    }
    
    public function getName(): string {
        return $this->data['name'] ?? '';
    }
    
    /**
     * @return array<string, mixed>
     */
    public function getData(): array {
        return $this->data;
    }
    
    public function getType(): string {
        return $this->data['type'] ?? '';
    }
    
    public function getTypeName(): string {
        return OracleInfo::getCardTypeName($this->data);
    }
    
    public function getTypeIndex(): int {
        return OracleInfo::getCardTypeIndex($this->data);
    }
    
    public function getSetName(): string {
        return $this->data['expansion_name'] ?? '';
    }
    
    public function getSetAbbr(): string {
        return $this->data['expansion_abbr'] ?? '';
    }
    
    public function getSetNumber(): string {
        return $this->data['expansion_number'] ?? '';
    }
}
