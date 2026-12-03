<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

final class ProductPriceOfferCompetitorCsv
{
    public const MAX_BYTES = 1048576;
    private const MAX_RECORDS = 1000;
    private const COLUMNS = ['id', 'name', 'domain', 'active', 'category_ids'];

    public static function read($stream): array
    {
        if (fread($stream, 3) !== "\xEF\xBB\xBF") {
            rewind($stream);
        }
        $offset = ftell($stream);
        $delimiter = ';';
        $header = fgetcsv($stream, null, $delimiter, '"', '');
        if (is_array($header) && count($header) === 1) {
            fseek($stream, $offset);
            $delimiter = ',';
            $header = fgetcsv($stream, null, $delimiter, '"', '');
        }
        if (!$header) {
            throw new InvalidArgumentException();
        }
        $header = array_map(static fn ($column) => strtolower(trim((string) $column)), $header);
        if (array_diff(array_slice(self::COLUMNS, 1), $header) || array_diff($header, self::COLUMNS)
            || count($header) !== count(array_unique($header))) {
            throw new InvalidArgumentException();
        }

        $rows = [];
        $record = 1;
        while (($cells = fgetcsv($stream, null, $delimiter, '"', '')) !== false) {
            ++$record;
            if ($cells === [null]) {
                continue;
            }
            if (count($rows) >= self::MAX_RECORDS) {
                throw new LengthException();
            }
            if (count($cells) !== count($header)) {
                throw new InvalidArgumentException('', $record);
            }
            $row = array_combine($header, $cells);
            $name = self::decodeName(trim($row['name']));
            $id = trim($row['id'] ?? '');
            $active = trim($row['active']);
            $categoryIds = trim($row['category_ids']);
            $allCategories = $categoryIds === '*';
            $categoryIds = $allCategories || $categoryIds === '' ? [] : array_map('trim', explode('|', $categoryIds));

            if ($name === '' || !mb_check_encoding($name, 'UTF-8') || mb_strlen($name) > 120 || str_contains($name, "\0")
                || ($id !== '' && !self::validId($id)) || !in_array($active, ['0', '1'], true)
                || ($active === '1' && !$allCategories && !$categoryIds)
                || array_filter($categoryIds, static fn ($value) => !self::validId($value))) {
                throw new InvalidArgumentException('', $record);
            }

            $rows[] = ['record' => $record, 'id' => (int) $id, 'name' => $name, 'domain' => trim($row['domain']),
                'active' => $active === '1', 'all_categories' => $allCategories,
                'category_ids' => array_values(array_unique(array_map('intval', $categoryIds)))];
        }

        return $rows;
    }

    public static function write($stream, array $competitors, array $assignments): void
    {
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, self::COLUMNS, ';', '"', '', "\r\n");
        foreach ($competitors as $competitor) {
            $id = (int) $competitor['id_competitor'];
            $name = $competitor['name'];
            $categories = $assignments[$id] ?? [];
            sort($categories, SORT_NUMERIC);
            fputcsv($stream, [$id, self::needsPrefix($name) ? "'" . $name : $name, $competitor['domain'],
                (int) $competitor['active'], $competitor['all_categories'] ? '*' : implode('|', $categories)], ';', '"', '', "\r\n");
        }
    }

    private static function validId(string $value): bool
    {
        return ctype_digit($value) && (int) $value > 0 && (int) $value <= 4294967295;
    }

    private static function needsPrefix(string $name): bool
    {
        // CSV quoting alone does not stop spreadsheets from interpreting a name as a formula.
        return str_starts_with($name, "'") || preg_match('/\A(?:[\t\r\n]|[\p{Z}\s]*[=+@\-＝＋＠－])/u', $name) === 1;
    }

    private static function decodeName(string $name): string
    {
        return str_starts_with($name, "'") && self::needsPrefix(substr($name, 1)) ? substr($name, 1) : $name;
    }
}
