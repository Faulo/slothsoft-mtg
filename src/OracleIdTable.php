<?php
declare(strict_types = 1);

namespace Slothsoft\MTG;

use Exception;
use RuntimeException;
use Slothsoft\MTG\Oracle\GathererCatalog;

/** @internal */
class OracleIdTable extends OracleTable {
    
    private const PREFERRED_PRINTING = "expansion_abbr LIKE 'custom-%' DESC, set_release_date DESC,"
    . " CAST(COALESCE(NULLIF(REGEXP_SUBSTR(expansion_number, '^[0-9]+'), ''), '0') AS UNSIGNED) DESC,"
    . " expansion_number DESC, id DESC";
    
    protected function install(): void {
        $sqlCols = [
            'id' => 'bigint UNSIGNED NOT NULL AUTO_INCREMENT',
            'oracle_id' => 'varchar(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL',
            'oracle_url' => 'text NULL',
            'name' => 'varchar(150) NOT NULL',
            'type' => 'varchar(150) NOT NULL',
            'cost' => 'varchar(50) NOT NULL',
            'cmc' => 'int unsigned NOT NULL',
            'colors' => ' tinyint(3) unsigned NOT NULL',
            'rarity' => 'varchar(50) NOT NULL',
            'expansion_name' => 'varchar(150) NOT NULL',
            'expansion_abbr' => 'varchar(50) NOT NULL',
            'expansion_number' => 'varchar(50) NOT NULL',
            'expansion_index' => 'int UNSIGNED NOT NULL',
            'set_release_date' => "varchar(10) NOT NULL DEFAULT ''",
            'description' => 'text NOT NULL',
            'flavor' => 'text NOT NULL',
            'legality' => 'text NOT NULL',
            'price' => 'float NOT NULL',
            'image' => 'text NOT NULL'
        ];
        $sqlKeys = [
            'id',
            [
                'type' => 'UNIQUE KEY',
                'columns' => [
                    'oracle_id'
                ]
            ],
            'name',
            'type',
            'cost',
            'rarity',
            'expansion_name',
            'expansion_abbr',
            'expansion_number',
            'expansion_index'
        ];
        $this->dbmsTable->createTable($sqlCols, $sqlKeys);
    }
    
    /**
     * @param array<array-key, array<string, mixed>> $dataList
     * @return array<array-key, array<string, mixed>>
     */
    protected function castList(array &$dataList): array {
        foreach ($dataList as $key => $data) {
            $dataList[$key] = $this->cast($data);
        }
        return $dataList;
    }
    
    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function cast(array $data): array {
        return $data;
    }
    
    /**
     * @param array<string, string> $query
     * @return array<string>|null
     */
    public function searchNameByCard(array $query): ?array {
        $condition = $this->createCardSearchCondition($query);
        return $condition === ''
            ? []
            : $this->dbmsTable->select('DISTINCT name', $condition);
    }
    
    /**
     * @param array<string, string> $query
     * @return array<array<string, mixed>>|null
     */
    public function searchPrintingsByCard(array $query): ?array {
        $condition = $this->createCardSearchCondition($query);
        return $condition === ''
            ? []
            : $this->dbmsTable->select(true, $condition, 'ORDER BY name, expansion_abbr, expansion_index, oracle_id');
    }
    
    /** @param array<string, string> $query */
    private function createCardSearchCondition(array $query): string {
        $sqlList = [];
        foreach ($query as $key => $queryValue) {
            if (strlen($queryValue)) {
                if ($queryValue[0] === '!') {
                    $queryValue = substr($queryValue, 1);
                    $not = true;
                } else {
                    $not = false;
                }
                $sql = [];
                $valList = explode('|', $queryValue);
                foreach ($valList as $val) {
                    $val = trim($val);
                    if (strlen($val)) {
                        $s = [];
                        $val = explode(' ', $val);
                        foreach ($val as $i => $n) {
                            $n = trim($n);
                            if (strlen($n)) {
                                switch ($key) {
                                    case 'expansion_name':
                                        $v = implode(' ', $val);
                                        if (preg_match('/[A-Z]/', $v)) {
                                            if ($i === 0) {
                                                $s[] = sprintf('%s = "%s"', $key, $this->dbmsTable->escape($v));
                                            }
                                        } else {
                                            $s[] = sprintf('%s LIKE "%s%s%s"', $key, '%', $this->dbmsTable->escape($n), '%');
                                        }
                                        break;
                                    case 'expansion_number':
                                    case 'expansion_abbr':
                                        $s[] = sprintf('%s = "%s"', $key, $this->dbmsTable->escape($n));
                                        break;
                                    case 'expansion_abbr_prefix':
                                        $s[] = sprintf('expansion_abbr LIKE "%s%%"', $this->dbmsTable->escape($n));
                                        break;
                                    case 'rarity':
                                        $s[] = sprintf('%s LIKE "%s%s"', $key, $this->dbmsTable->escape($n), '%');
                                        break;
                                    case 'price_gt':
                                        $s[] = sprintf('%s > %f', 'price', $n);
                                        break;
                                    default:
                                        $s[] = sprintf('%s LIKE "%s%s%s"', $key, '%', $this->dbmsTable->escape($n), '%');
                                        break;
                                }
                            }
                        }
                        if ($s) {
                            $s = implode(' AND ', $s);
                            $sql[] = sprintf('(%s)', $s);
                        }
                    }
                }
                if ($sql) {
                    $sql = implode(' OR ', $sql);
                    $sqlList[] = $not
                        ? sprintf('NOT(%s)', $sql)
                        : sprintf('(%s)', $sql);
                }
            }
        }
        return implode(' AND ', $sqlList);
    }
    
    /**
     * @return array<string>|null
     */
    public function getOracleIdList(): ?array {
        return $this->dbmsTable->select('oracle_id');
    }
    
    /**
     * @return array<string>|null
     */
    public function getExpansionList(): ?array {
        return $this->dbmsTable->select('DISTINCT expansion_name');
    }
    
    /**
     * @return array<string>|null
     */
    public function getSetAbbrList(): ?array {
        return $this->dbmsTable->select('DISTINCT expansion_abbr');
    }
    
    /**
     * @return array<string>|null
     */
    public function getCustomSetAbbrList(): ?array {
        return $this->dbmsTable->select('DISTINCT expansion_abbr', 'expansion_abbr LIKE "custom-%"');
    }
    
    /**
     * @return array<array-key, string>
     */
    public function getSetList(): array {
        $ret = [];
        $res = $this->dbmsTable->select([
            'expansion_abbr',
            'expansion_name',
            'count(id) cards'
        ], '', 'GROUP BY expansion_abbr ORDER BY cards DESC');
        foreach ($res ?? [] as $row) {
            $ret[$row['expansion_abbr']] = $row['expansion_name'];
        }
        return $ret;
    }
    
    /**
     * @param array<array-key, int|string> $idList
     * @return array<string>|null
     */
    public function getNameListByOracleIdList(array $idList): ?array {
        return $this->dbmsTable->select('name', [
            'oracle_id' => $idList
        ]);
    }
    
    public function getNameByOracleId(string $id): string|false {
        $nameList = $this->dbmsTable->select('name', [
            'oracle_id' => $id
        ]);
        return current($nameList ?? []);
    }
    
    /**
     * @return array<string>|null
     */
    public function getNameListBySetName(string $setName): ?array {
        return $this->dbmsTable->select('name', [
            'expansion_name' => $setName
        ], 'ORDER BY expansion_index');
    }
    
    /**
     * @return array<int|string>|null
     */
    public function getIdListByName(string $name): ?array {
        return $this->dbmsTable->select('id', [
            'name' => $name
        ]);
    }
    
    /**
     * @return array<array<string, mixed>>|null
     */
    public function getCardListBySetName(string $setName): ?array {
        return $this->dbmsTable->select(true, [
            'expansion_name' => $setName
        ], 'ORDER BY expansion_index');
    }
    
    /**
     * @return array<array<string, mixed>>|null
     */
    public function getCardListBySetAbbr(string $setAbbr): ?array {
        return $this->dbmsTable->select(true, [
            'expansion_abbr' => $setAbbr
        ], 'ORDER BY expansion_index');
    }
    
    /**
     * @return array<string, mixed>|null
     */
    public function getCardByOracleId(string $id): ?array {
        return $this->dbmsTable->select(true, ['oracle_id' => $id])[0] ?? null;
    }
    
    /** @return array<string, mixed>|null */
    public function getCardByName(string $name): ?array {
        return $this->findCardByName(['name' => $name]);
    }
    
    /** @return array<string, mixed>|null */
    public function getCardByNameInSet(string $name, string $set): ?array {
        return $this->findCardByName(['name' => $name, 'expansion_abbr' => $set]);
    }
    
    /**
     * @param array<string, string> $query
     * @return array<string, mixed>|null
     */
    private function findCardByName(array $query): ?array {
        $ret = $this->dbmsTable->select(true, $query, 'ORDER BY ' . self::PREFERRED_PRINTING . ' LIMIT 1');
        return $ret
            ? reset($ret)
            : null;
    }
    
    /**
     * @return array<array<string, mixed>>|null
     * @phpstan-impure
     */
    public function getCardListByName(string $name): ?array {
        return $this->dbmsTable->select(true, [
            'name' => $name
        ]);
    }
    
    /**
     * @param array<array-key, string> $nameList
     * @return array<array<string, mixed>>|null
     */
    public function getCardListByNameList(array $nameList): ?array {
        return $this->dbmsTable->select(true, [
            'name' => $nameList
        ]);
    }
    
    /** @return list<string> */
    public function getSyncedCardNames(?string $set, bool $custom = false): array {
        $query = $custom
            ? "expansion_abbr LIKE 'custom-%'"
            : '';
        if ($set !== null) {
            $query = ['expansion_abbr' => strtolower($set)];
        }
        $names = $this->dbmsTable->select('DISTINCT name', $query) ?? throw new RuntimeException('Could not read imported card names.');
        return array_values(array_filter($names, is_string(...)));
    }
    
    /**
     * @param array<array-key, string> $names
     * @return iterable<array<string, mixed>>
     */
    public function getPreferredCardsByNames(array $names): iterable {
        foreach (array_chunk($names, 250) as $batch) {
            $rank = 'ROW_NUMBER() OVER (PARTITION BY name ORDER BY ' . self::PREFERRED_PRINTING . ') AS printing_rank';
            $rows = $this->dbmsTable->select(['*', $rank], ['name' => $batch], 'ORDER BY name')
                ?? throw new RuntimeException('Could not read imported cards.');
            foreach ($rows as $row) {
                if ((int) $row['printing_rank'] === 1) {
                    unset($row['printing_rank']);
                    yield $row;
                }
            }
        }
    }
    
    private function syncedImageQuery(): string {
        return sprintf('(oracle_url LIKE "%s/%%" OR image LIKE "%s%%")', $this->dbmsTable->escape(GathererCatalog::URL), $this->dbmsTable->escape(GathererCatalog::CARD_IMAGES));
    }
    
    /** @return list<string> */
    public function getImageSets(): array {
        $sets = $this->dbmsTable->select('DISTINCT expansion_abbr') ?? throw new RuntimeException('Could not read image set codes.');
        return array_values(array_filter($sets, is_string(...)));
    }
    
    /** @return list<string> */
    public function getOracleIdsForSet(string $set): array {
        $ids = $this->dbmsTable->select('oracle_id', ['expansion_abbr' => $set])
            ?? throw new RuntimeException('Could not read Oracle IDs for the image warmup.');
        return array_values($ids);
    }
    
    /** @return list<string> */
    public function getRaritiesForSet(string $set): array {
        return array_values($this->dbmsTable->select('DISTINCT rarity', ['expansion_abbr' => $set]) ?? []);
    }
    
    public function hasGathererImages(string $set): bool {
        return (bool) $this->dbmsTable->select('id', ['expansion_abbr' => $set], 'AND ' . $this->syncedImageQuery() . ' LIMIT 1');
    }
    
    /**
     * @return list<array<string, mixed>>
     */
    public function getUniqueCardList(): array {
        $retList = [];
        $nameList = $this->dbmsTable->select('DISTINCT name');
        foreach ($nameList ?? [] as $name) {
            if ($resList = $this->dbmsTable->select(true, [
                'name' => $name
            ], 'ORDER BY ' . self::PREFERRED_PRINTING)) {
                $card = reset($resList);
                $card['expansion_list'] = [];
                $card['legality_list'] = [];
                foreach ($resList as $res) {
                    $card['expansion_list'][$res['oracle_id']] = [
                        'name' => $res['expansion_name'],
                        'abbr' => $res['expansion_abbr'],
                        'number' => $res['expansion_number'],
                        'index' => $res['expansion_index']
                    ];
                    if (strlen($res['legality'])) {
                        $card['legality_list'] += array_flip(explode(PHP_EOL, $res['legality']));
                    }
                }
                $card['legality_list'] = array_keys($card['legality_list']);
                sort($card['legality_list']);
                $card['legality'] = implode(PHP_EOL, $card['legality_list']);
                $retList[] = $card;
            }
        }
        return $retList;
    }
    
    /**
     * @param array<string, mixed> $data
     */
    public function createRow(array $data): ?bool {
        try {
            $inserted = $this->dbmsTable->insert($data + ['price' => 0], $data);
            $ret = $inserted === null
                ? null
                : (bool) $inserted;
        } catch (Exception) {
            $ret = null;
        }
        return $ret;
    }
    
    /**
     * @param array<string, mixed> $data
     */
    public function updateRowByName(array $data, string $name): ?bool {
        try {
            $ids = $this->getIdListByName($name);
            $ret = $ids === null
                ? null
                : (bool) $this->dbmsTable->update($data, $ids);
        } catch (Exception) {
            $ret = null;
        }
        return $ret;
    }
    
    /**
     * @param array<string, mixed> $data
     */
    public function updateRowById(array $data, int|string $id): ?bool {
        try {
            $ret = (bool) $this->dbmsTable->update($data, $id);
        } catch (Exception) {
            $ret = null;
        }
        return $ret;
    }
    
    public function createCard(string $oracleId, string $name, string $expansion): ?bool {
        $data = [];
        $data['oracle_id'] = $oracleId;
        $data['name'] = $name;
        $data['expansion_name'] = $expansion;
        return $this->createRow($data);
    }
    
    public function deleteCustomCards(): int|string|null {
        $ids = $this->dbmsTable->select('id', 'expansion_abbr LIKE "custom-%"');
        return $ids === null
            ? null
            : $this->dbmsTable->delete($ids);
    }
}
