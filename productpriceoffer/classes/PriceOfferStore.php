<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

final class ProductPriceOfferStore
{
    public const COPY_WINDOW_SECONDS = 60;
    private const ALL_CATEGORIES_COLUMN = 'all_categories TINYINT UNSIGNED NOT NULL DEFAULT 0';
    private const REPORT_COLUMNS = [
        'report_category' => 'INT UNSIGNED NULL',
        'report_competitor' => 'INT UNSIGNED NULL',
        'report_currency' => 'CHAR(3) CHARACTER SET ascii NULL',
        'our_price' => 'DECIMAL(20,2) NULL',
        'compared_price' => 'DECIMAL(12,2) NULL',
    ];

    private Db $db;

    public function __construct(private int $shopId)
    {
        $this->db = Db::getInstance();
    }

    private static function table(string $name): string
    {
        return '`' . _DB_PREFIX_ . 'ppo_' . $name . '`';
    }

    private static function literal(string $value): string
    {
        return "'" . pSQL($value, true) . "'";
    }

    public static function install(): bool
    {
        $definitions = [
            'competitor' => "
                id_competitor INT UNSIGNED NOT NULL AUTO_INCREMENT,
                id_shop INT UNSIGNED NOT NULL,
                name VARCHAR(120) NOT NULL,
                domain VARCHAR(253) CHARACTER SET ascii NOT NULL,
                active TINYINT UNSIGNED NOT NULL DEFAULT 1,
                " . self::ALL_CATEGORIES_COLUMN . ",
                PRIMARY KEY (id_competitor), KEY (id_shop, active)",
            'category' => "
                id_competitor INT UNSIGNED NOT NULL,
                id_category INT UNSIGNED NOT NULL,
                PRIMARY KEY (id_competitor, id_category), KEY (id_category)",
            'copy' => "
                id_shop INT UNSIGNED NOT NULL,
                id_product INT UNSIGNED NOT NULL,
                browser_id CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                copied_on DATE NOT NULL,
                copies SMALLINT UNSIGNED NOT NULL DEFAULT 1,
                PRIMARY KEY (id_shop, copied_on, id_product, browser_id)",
            'request' => "
                id_request BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                id_shop INT UNSIGNED NOT NULL,
                id_product INT UNSIGNED NOT NULL,
                nonce CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                created_at DATETIME NOT NULL,
                accepted TINYINT UNSIGNED NOT NULL DEFAULT 0,
                mail_status VARCHAR(12) CHARACTER SET ascii NOT NULL,
                email VARCHAR(254) NULL,
                product_name VARCHAR(255) NULL,
                competitor_name VARCHAR(120) NULL,
                offer_url TEXT NULL,
                offer_price DECIMAL(12,2) NULL,
                currency CHAR(3) CHARACTER SET ascii NULL,
                note VARCHAR(1000) NULL, " . implode(', ', self::reportColumnDefinitions()) . ",
                PRIMARY KEY (id_request), UNIQUE KEY (id_shop, nonce),
                KEY (id_shop, accepted, created_at, id_product), KEY (id_shop, id_request)",
            'limit' => "
                bucket CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                expires_at INT UNSIGNED NOT NULL,
                hits SMALLINT UNSIGNED NOT NULL DEFAULT 1,
                PRIMARY KEY (bucket), KEY (expires_at)",
        ];

        foreach ($definitions as $name => $definition) {
            if (!Db::getInstance()->execute('CREATE TABLE IF NOT EXISTS ' . self::table($name)
                . ' (' . $definition . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4')) {
                return false;
            }
        }

        return true;
    }

    private static function reportColumnDefinitions(): array
    {
        $columns = [];
        foreach (self::REPORT_COLUMNS as $name => $definition) {
            $columns[$name] = '`' . $name . '` ' . $definition;
        }

        return $columns;
    }

    public static function upgradeReporting(): bool
    {
        return self::addMissingColumns('request', self::reportColumnDefinitions());
    }

    public static function upgradeCompetitorScope(): bool
    {
        return self::addMissingColumns('competitor', ['all_categories' => self::ALL_CATEGORIES_COLUMN]);
    }

    private static function addMissingColumns(string $name, array $columns): bool
    {
        $db = Db::getInstance();
        $table = self::table($name);
        $existing = $db->executeS('SHOW COLUMNS FROM ' . $table, true, false);
        if (!$existing) {
            return false;
        }
        $missing = array_diff_key($columns, array_flip(array_column($existing, 'Field')));

        return !$missing || $db->execute('ALTER TABLE ' . $table . ' ADD COLUMN ' . implode(', ADD COLUMN ', $missing));
    }

    public static function uninstall(): bool
    {
        return Db::getInstance()->execute('DROP TABLE IF EXISTS ' . implode(', ', array_map(
            self::table(...), ['category', 'competitor', 'copy', 'request', 'limit']
        )));
    }

    public function competitors(): array
    {
        return $this->db->executeS('SELECT * FROM ' . self::table('competitor')
            . ' WHERE id_shop = ' . $this->shopId . ' ORDER BY name, id_competitor') ?: [];
    }

    public function competitorCategories(): array
    {
        $rows = $this->db->executeS('SELECT m.id_competitor, m.id_category FROM ' . self::table('category') . ' m
            INNER JOIN ' . self::table('competitor') . ' c ON c.id_competitor = m.id_competitor
            WHERE c.id_shop = ' . $this->shopId) ?: [];
        $result = [];
        foreach ($rows as $row) {
            $result[$row['id_competitor']][] = (int) $row['id_category'];
        }

        return $result;
    }

    public function competitorsForExport(): array
    {
        $rows = $this->db->executeS('SELECT c.id_competitor, c.name, c.domain, c.active, c.all_categories, m.id_category FROM '
            . self::table('competitor') . ' c LEFT JOIN ' . self::table('category') . ' m ON m.id_competitor = c.id_competitor'
            . ' WHERE c.id_shop = ' . $this->shopId . ' ORDER BY c.name, c.id_competitor, m.id_category', true, false);
        if ($rows === false) {
            throw new RuntimeException();
        }
        $competitors = [];
        $assignments = [];
        foreach ($rows as $row) {
            $id = (int) $row['id_competitor'];
            $competitors[$id] = $row;
            if ($row['id_category'] !== null) {
                $assignments[$id][] = (int) $row['id_category'];
            }
        }

        return [$competitors, $assignments];
    }

    public function availableCompetitors(int $productId): array
    {
        return $this->db->executeS('SELECT c.id_competitor, c.name, c.domain
            FROM ' . self::table('competitor') . ' c
            WHERE c.active = 1 AND c.id_shop = ' . $this->shopId . '
            AND (c.all_categories = 1 OR EXISTS (
                SELECT 1 FROM ' . self::table('category') . ' m
                INNER JOIN `' . _DB_PREFIX_ . 'category_product` cp ON cp.id_category = m.id_category
                INNER JOIN `' . _DB_PREFIX_ . 'category_shop` cs ON cs.id_category = m.id_category AND cs.id_shop = c.id_shop
                WHERE m.id_competitor = c.id_competitor AND cp.id_product = ' . $productId . '
            )) ORDER BY c.name, c.id_competitor') ?: [];
    }

    public function saveCompetitor(int $id, string $name, string $domain, bool $active, bool $allCategories, array $categoryIds): bool
    {
        return $this->competitorTransaction(fn () => $this->writeCompetitor($id, $name, $domain, $active, $allCategories, $categoryIds));
    }

    public function importCompetitors(array $rows): bool
    {
        return $this->competitorTransaction(function () use ($rows): bool {
            $existing = $this->db->executeS('SELECT id_competitor, domain FROM ' . self::table('competitor')
                . ' WHERE id_shop = ' . $this->shopId, true, false);
            if ($existing === false) {
                return false;
            }
            $byId = [];
            $byDomain = [];
            foreach ($existing as $competitor) {
                $id = (int) $competitor['id_competitor'];
                $byId[$id] = true;
                $byDomain[strtolower($competitor['domain'])][] = $id;
            }

            $targets = [];
            foreach ($rows as &$row) {
                $id = $row['id'];
                if ($id === 0) {
                    $matches = $byDomain[$row['domain']] ?? [];
                    if (count($matches) > 1) {
                        throw new InvalidArgumentException('', $row['record']);
                    }
                    $id = $matches[0] ?? 0;
                } elseif (!isset($byId[$id])) {
                    throw new InvalidArgumentException('', $row['record']);
                }
                $target = $id ?: $row['domain'];
                if (isset($targets[$target])) {
                    throw new InvalidArgumentException('', $row['record']);
                }
                $targets[$target] = true;
                $row['id'] = $id;
            }
            unset($row);

            foreach ($rows as $row) {
                if (!$this->writeCompetitor($row['id'], $row['name'], $row['domain'], $row['active'], $row['all_categories'], $row['category_ids'])) {
                    return false;
                }
            }

            return true;
        });
    }

    private function competitorTransaction(callable $write): bool
    {
        if (!$this->db->execute('START TRANSACTION')) {
            return false;
        }
        $committed = false;
        try {
            // Serialize manual and CSV edits within a shop, including when there are no competitors yet.
            if (!$this->db->executeS('SELECT id_shop FROM `' . _DB_PREFIX_ . 'shop` WHERE id_shop = '
                . $this->shopId . ' FOR UPDATE', true, false) || !$write()) {
                return false;
            }

            return $committed = $this->db->execute('COMMIT');
        } finally {
            if (!$committed) {
                $this->db->execute('ROLLBACK');
            }
        }
    }

    private function writeCompetitor(int $id, string $name, string $domain, bool $active, bool $allCategories, array $categoryIds): bool
    {
        $values = ['name' => pSQL($name, true), 'domain' => pSQL($domain), 'active' => (int) $active,
            'all_categories' => (int) $allCategories];
        if ($id === 0) {
            if (!$this->db->insert('ppo_competitor', $values + ['id_shop' => $this->shopId])) {
                return false;
            }
            $id = (int) $this->db->Insert_ID();
        } else {
            $where = 'id_competitor = ' . $id . ' AND id_shop = ' . $this->shopId;
            if (!$this->db->executeS('SELECT id_competitor FROM ' . self::table('competitor') . ' WHERE ' . $where . ' FOR UPDATE', true, false)
                || !$this->db->update('ppo_competitor', $values, $where)) {
                return false;
            }
        }

        if (!$this->db->delete('ppo_category', 'id_competitor = ' . $id)) {
            return false;
        }
        $rows = [];
        foreach ($allCategories ? [] : $categoryIds as $categoryId) {
            $rows[] = ['id_competitor' => $id, 'id_category' => (int) $categoryId];
        }

        return !$rows || $this->db->insert('ppo_category', $rows);
    }

    public function recordCopy(int $productId, string $browserId): bool
    {
        return $this->db->execute('INSERT INTO ' . self::table('copy') . ' (id_shop, id_product, browser_id, copied_on)
            VALUES (' . $this->shopId . ', ' . $productId . ', ' . self::literal($browserId) . ', ' . self::literal(date('Y-m-d')) . ')
            ON DUPLICATE KEY UPDATE copies = LEAST(copies + 1, 1000)');
    }

    public function allowRequest(string $key): bool
    {
        return $this->consumeRateLimit($key, 3600, 30);
    }

    public function allowCopy(string $key): bool
    {
        return $this->consumeRateLimit('copy|' . $key, self::COPY_WINDOW_SECONDS, 120);
    }

    private function consumeRateLimit(string $key, int $windowSeconds, int $limit): bool
    {
        // Keep only an expiring keyed digest of the connection address for rate limiting.
        $now = time();
        $window = intdiv($now, $windowSeconds);
        $bucket = hash_hmac('sha256', $this->shopId . '|' . $window . '|' . $key, _COOKIE_KEY_);
        $table = self::table('limit');

        if (!$this->db->execute("INSERT INTO $table (bucket, expires_at) VALUES (" . self::literal($bucket) . ', '
            . (($window + 1) * $windowSeconds) . ") ON DUPLICATE KEY UPDATE hits = IF(hits < $limit, hits + 1, hits)")) {
            throw new RuntimeException('Could not update the price offer rate limit.');
        }

        if ($this->db->Affected_Rows() === 0) {
            return false;
        }
        $this->db->execute("DELETE FROM $table WHERE expires_at <= $now LIMIT 100");

        return true;
    }

    public function request(string $nonce): ?array
    {
        return $this->db->getRow('SELECT id_request, accepted, mail_status FROM ' . self::table('request')
            . ' WHERE id_shop = ' . $this->shopId . ' AND nonce = ' . self::literal($nonce), false) ?: null;
    }

    public function createRequest(int $productId, string $nonce, bool $store, bool $mail, array $details, array $metrics): bool
    {
        $values = ['id_shop' => $this->shopId, 'id_product' => $productId, 'nonce' => pSQL($nonce),
            'created_at' => date('Y-m-d H:i:s'), 'accepted' => (int) $store,
            'mail_status' => $mail ? 'sending' : 'off'] + $metrics;
        if ($store) {
            foreach ($details as $key => $value) {
                $values[$key] = pSQL($value, true);
            }
        }

        return $this->db->insert('ppo_request', $values, true, false, Db::INSERT_IGNORE)
            && $this->db->Affected_Rows() === 1;
    }

    public function retryMail(int $id, array $metrics): bool
    {
        return $this->db->update('ppo_request', ['mail_status' => 'sending'] + $metrics, 'id_shop = ' . $this->shopId
            . ' AND id_request = ' . $id . " AND accepted = 0 AND mail_status = 'failed'", 0, true)
            && $this->db->Affected_Rows() === 1;
    }

    public function finishMail(string $nonce, bool $sent): bool
    {
        $values = ['mail_status' => $sent ? 'sent' : 'failed'];
        if ($sent) {
            $values['accepted'] = 1;
        }

        return $this->db->update('ppo_request', $values, 'id_shop = ' . $this->shopId
            . ' AND nonce = ' . self::literal($nonce));
    }

    public function requests(int $page, int $size): array
    {
        return $this->db->executeS('SELECT * FROM ' . self::table('request')
            . ' WHERE id_shop = ' . $this->shopId . ' AND email IS NOT NULL ORDER BY id_request DESC LIMIT '
            . ($page - 1) * $size . ', ' . ($size + 1)) ?: [];
    }

    public function eraseDetails(int $id): bool
    {
        return $this->db->execute('UPDATE ' . self::table('request') . ' SET email = NULL, product_name = NULL,
            competitor_name = NULL, offer_url = NULL, offer_price = NULL, currency = NULL, note = NULL
            WHERE id_shop = ' . $this->shopId . ' AND id_request = ' . $id . ' AND email IS NOT NULL')
            && $this->db->Affected_Rows() === 1;
    }

    public function stats(string $from, string $to, int $languageId, int $page, int $size): array
    {
        $copy = 'SELECT id_product, SUM(copies) AS copies, COUNT(DISTINCT browser_id) AS browsers, 0 AS requests FROM ' . self::table('copy')
            . ' WHERE id_shop = ' . $this->shopId . ' AND copied_on BETWEEN ' . self::literal($from)
            . ' AND ' . self::literal($to) . ' GROUP BY id_product';
        $request = 'SELECT id_product, 0 AS copies, 0 AS browsers, COUNT(*) AS requests FROM ' . self::table('request')
            . ' WHERE id_shop = ' . $this->shopId . ' AND accepted = 1 AND created_at >= ' . self::literal($from . ' 00:00:00')
            . ' AND created_at <= ' . self::literal($to . ' 23:59:59') . ' GROUP BY id_product';
        $combined = '(' . $copy . ' UNION ALL ' . $request . ') s';
        $totals = $this->db->getRow('SELECT COALESCE(SUM(copies), 0) AS copies,
            COALESCE(SUM(requests), 0) AS requests FROM ' . $combined) ?: [];
        $totals['browsers'] = (int) $this->db->getValue('SELECT COUNT(DISTINCT browser_id) FROM '
            . self::table('copy') . ' WHERE id_shop = ' . $this->shopId . ' AND copied_on BETWEEN '
            . self::literal($from) . ' AND ' . self::literal($to));
        $products = $this->db->executeS('SELECT s.id_product, MAX(pl.name) AS name, SUM(s.copies) AS copies,
            SUM(s.browsers) AS browsers, SUM(s.requests) AS requests FROM ' . $combined . '
            LEFT JOIN `' . _DB_PREFIX_ . 'product_lang` pl ON pl.id_product = s.id_product AND pl.id_shop = '
            . $this->shopId . ' AND pl.id_lang = ' . $languageId . ' GROUP BY s.id_product
            ORDER BY requests DESC, copies DESC, s.id_product LIMIT ' . ($page - 1) * $size . ', ' . ($size + 1));

        return [$totals ?: [], $products ?: []];
    }

    public function requestInsights(string $from, string $to, int $languageId, array $productIds): array
    {
        $requests = self::table('request') . ' r';
        $scope = 'r.id_shop = ' . $this->shopId . ' AND r.accepted = 1 AND r.created_at >= ' . self::literal($from . ' 00:00:00')
            . ' AND r.created_at <= ' . self::literal($to . ' 23:59:59');
        $comparison = 'r.report_currency AS currency, COUNT(*) AS comparisons,
            ROUND(AVG(r.our_price - r.compared_price), 2) AS average_difference';
        $priced = $scope . ' AND r.our_price IS NOT NULL AND r.compared_price IS NOT NULL AND r.report_currency IS NOT NULL';
        $byProduct = [];
        if ($productIds) {
            $rows = $this->db->executeS('SELECT r.id_product, ' . $comparison . ' FROM ' . $requests . ' WHERE ' . $priced
                . ' AND r.id_product IN (' . implode(', ', array_map('intval', $productIds)) . ')
                GROUP BY r.id_product, r.report_currency ORDER BY r.report_currency') ?: [];
            foreach ($rows as $row) {
                $byProduct[$row['id_product']][] = $row;
            }
        }

        return [
            'by_product' => $byProduct,
            'prices' => $this->db->executeS('SELECT ' . $comparison . ' FROM ' . $requests . ' WHERE ' . $priced
                . ' GROUP BY r.report_currency ORDER BY r.report_currency') ?: [],
            'categories' => $this->db->executeS('SELECT r.report_category AS id, MAX(cl.name) AS name, COUNT(*) AS requests
                FROM ' . $requests . ' LEFT JOIN `' . _DB_PREFIX_ . 'category_lang` cl
                ON cl.id_category = r.report_category AND cl.id_shop = r.id_shop AND cl.id_lang = ' . $languageId . '
                WHERE ' . $scope . ' AND r.report_category > 0 GROUP BY r.report_category ORDER BY requests DESC, id LIMIT 25') ?: [],
            'competitors' => $this->db->executeS('SELECT r.report_competitor AS id, MAX(c.name) AS name, COUNT(*) AS requests
                FROM ' . $requests . ' LEFT JOIN ' . self::table('competitor') . ' c
                ON c.id_competitor = r.report_competitor AND c.id_shop = r.id_shop
                WHERE ' . $scope . ' AND r.report_competitor > 0 GROUP BY r.report_competitor ORDER BY requests DESC, id LIMIT 25') ?: [],
        ];
    }
}
