<?php

/**
 * AI daily summary: metrics, deterministic text, optional AI text, cache.
 * Written PHP 5.6-safe on purpose (same code as the 4.1 / 3.0 trees; only the class name and the config prefix differ).
 */
class ModelExtensionModuleApimoduleSummary extends Model
{
    const TABLE = 'pinta_ai_summary';
    const STUCK_HOURS = 24;
    const MAX_LIST = 10;
    const AI_MAX_AGE_DAYS = 31;
    const MAX_AGE_DAYS = 400;

    private function cfg($key, $default = '')
    {
        $v = $this->config->get('apimodule_' . $key);
        return ($v === null || $v === '') ? $default : $v;
    }

    public function tz()
    {
        $name = $this->config->get('config_timezone');
        try {
            return new \DateTimeZone($name ? $name : 'UTC');
        } catch (\Exception $e) {
            return new \DateTimeZone('UTC');
        }
    }

    /** Idempotent: safe to call on every request. */
    public function ensureTable()
    {
        static $done = false;
        if ($done) {
            return;
        }
        $this->db->query(
            "CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . self::TABLE . "` ("
            . "`summary_id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY, "
            . "`store_id` INT NOT NULL DEFAULT 0, "
            . "`summary_date` DATE NOT NULL, "
            . "`lang` VARCHAR(5) NOT NULL, "
            . "`source` VARCHAR(8) NOT NULL, "
            . "`fallback_reason` VARCHAR(32) NOT NULL DEFAULT '', "
            . "`data` MEDIUMTEXT NOT NULL, "
            . "`created_at` DATETIME NOT NULL, "
            . "`pushed_at` DATETIME DEFAULT NULL, "
            . "UNIQUE KEY `uniq_summary` (`store_id`, `summary_date`, `lang`)"
            . ") ENGINE=InnoDB DEFAULT CHARSET=utf8"
        );
        $done = true;
    }

    public function normalizeLang($lang)
    {
        $lang = strtolower(substr(trim((string)$lang), 0, 2));
        if ($lang === 'ua') {
            $lang = 'uk';
        }
        return in_array($lang, array('uk', 'ru', 'en'), true) ? $lang : false;
    }

    public function defaultLang()
    {
        $l = $this->normalizeLang($this->cfg('summary_lang', 'en'));
        return $l ? $l : 'en';
    }

    public function yesterday()
    {
        $d = new \DateTime('now', $this->tz());
        $d->modify('-1 day');
        return $d->format('Y-m-d');
    }

    public function today()
    {
        $d = new \DateTime('now', $this->tz());
        return $d->format('Y-m-d');
    }

    private function daysAgo($n)
    {
        $d = new \DateTime('now', $this->tz());
        $d->modify('-' . (int)$n . ' days');
        return $d->format('Y-m-d');
    }

    public function validDate($date)
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
            return false;
        }
        return $date <= $this->today() && $date >= $this->daysAgo(self::MAX_AGE_DAYS);
    }

    private function idList($v)
    {
        $out = array();
        foreach ((array)$v as $x) {
            if ((int)$x > 0) {
                $out[] = (int)$x;
            }
        }
        return $out;
    }

    private function pct($cur, $prev)
    {
        if ($prev == 0) {
            return null;
        }
        return round(($cur - $prev) / $prev * 100, 1);
    }

    /** Statuses that count as sales: the ones OpenCart's own dashboard uses (complete + processing). */
    private function paidStatusSql($alias)
    {
        $paid = $this->idList(array_merge((array)$this->config->get('config_complete_status'), (array)$this->config->get('config_processing_status')));
        return $paid ? "`" . $alias . "`.`order_status_id` IN (" . implode(',', $paid) . ")" : "`" . $alias . "`.`order_status_id` > 0";
    }

    private function dayStats($store_id, $from, $to)
    {
        $q = $this->db->query("SELECT COUNT(*) AS c, COALESCE(SUM(`o`.`total`), 0) AS s FROM `" . DB_PREFIX . "order` `o` WHERE " . $this->paidStatusSql('o')
            . " AND `o`.`store_id` = " . (int)$store_id . " AND `o`.`date_added` >= '" . $this->db->escape($from) . "' AND `o`.`date_added` < '" . $this->db->escape($to) . "'");
        $orders = (int)$q->row['c'];
        $revenue = round((float)$q->row['s'], 2);
        return array('orders' => $orders, 'revenue' => $revenue, 'aov' => $orders ? round($revenue / $orders, 2) : 0);
    }

    private function hasColumn($table, $col)
    {
        $q = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . $table . "` LIKE '" . $this->db->escape($col) . "'");
        return $q->num_rows > 0;
    }

    private function hasTable($table)
    {
        $q = $this->db->query("SHOW TABLES LIKE '" . $this->db->escape(DB_PREFIX . $table) . "'");
        return $q->num_rows > 0;
    }

    public function buildAggregates($store_id, $date)
    {
        $store_id = (int)$store_id;
        $tz = $this->tz();
        $day = new \DateTime($date . ' 00:00:00', $tz);
        $from = $day->format('Y-m-d H:i:s');
        $next = clone $day;
        $next->modify('+1 day');
        $to = $next->format('Y-m-d H:i:s');
        $pday = clone $day;
        $pday->modify('-7 days');
        $pnext = clone $pday;
        $pnext->modify('+1 day');
        $weekStart = clone $next;
        $weekStart->modify('-7 days');

        $cur = $this->dayStats($store_id, $from, $to);
        $prev = $this->dayStats($store_id, $pday->format('Y-m-d H:i:s'), $pnext->format('Y-m-d H:i:s'));
        $metrics = array();
        foreach (array('orders', 'revenue', 'aov') as $k) {
            $metrics[$k] = array('value' => $cur[$k], 'previous' => $prev[$k], 'change_pct' => $this->pct($cur[$k], $prev[$k]));
        }

        $sold = "`o`.`store_id` = " . $store_id . " AND " . $this->paidStatusSql('o') . " AND `o`.`date_added` >= '%s' AND `o`.`date_added` < '%s'";

        // top 3 products by quantity
        $top = array();
        $q = $this->db->query("SELECT `op`.`product_id`, MAX(`op`.`name`) AS name, SUM(`op`.`quantity`) AS qty FROM `" . DB_PREFIX . "order_product` `op` JOIN `" . DB_PREFIX . "order` `o` ON (`o`.`order_id` = `op`.`order_id`) WHERE "
            . sprintf($sold, $this->db->escape($from), $this->db->escape($to)) . " GROUP BY `op`.`product_id` ORDER BY qty DESC, `op`.`product_id` ASC LIMIT 3");
        foreach ($q->rows as $r) {
            $top[] = array('product_id' => (int)$r['product_id'], 'name' => html_entity_decode($r['name'], ENT_QUOTES, 'UTF-8'), 'quantity' => (int)$r['qty'],
                'link' => array('type' => 'product', 'id' => (int)$r['product_id']));
        }

        // low stock among products sold in the 7 days up to the end of the date
        $threshold = max(0, (int)$this->cfg('summary_low_stock', 3));
        $low = array();
        $q = $this->db->query("SELECT `p`.`product_id`, `p`.`quantity`, `pd`.`name` FROM `" . DB_PREFIX . "product` `p` LEFT JOIN `" . DB_PREFIX . "product_description` `pd` ON (`pd`.`product_id` = `p`.`product_id` AND `pd`.`language_id` = " . (int)$this->config->get('config_language_id') . ") WHERE `p`.`status` = 1 AND `p`.`subtract` = 1 AND `p`.`quantity` <= " . $threshold
            . " AND `p`.`product_id` IN (SELECT `op`.`product_id` FROM `" . DB_PREFIX . "order_product` `op` JOIN `" . DB_PREFIX . "order` `o` ON (`o`.`order_id` = `op`.`order_id`) WHERE "
            . sprintf($sold, $this->db->escape($weekStart->format('Y-m-d H:i:s')), $this->db->escape($to)) . ") ORDER BY `p`.`quantity` ASC, `p`.`product_id` ASC LIMIT 200");
        foreach ($q->rows as $r) {
            $low[] = array('product_id' => (int)$r['product_id'], 'name' => html_entity_decode((string)$r['name'], ENT_QUOTES, 'UTF-8'), 'quantity' => (int)$r['quantity'],
                'link' => array('type' => 'product', 'id' => (int)$r['product_id']));
        }

        // orders stuck in pending/processing for more than 24h
        $custom = preg_split('/\s*,\s*/', trim((string)$this->cfg('summary_stuck_statuses')), -1, PREG_SPLIT_NO_EMPTY);
        // default: the "new order" status plus OpenCart's stock Processing (2); config_processing_status also lists Complete/Shipped/Reversed, so it is unusable here
        $stuckStatuses = $this->idList($custom ? $custom : array($this->config->get('config_order_status_id'), 2));
        $stuckIds = array();
        $stuckCount = 0;
        if ($stuckStatuses) {
            $ref = new \DateTime('now', $tz);
            $ref->modify('-' . self::STUCK_HOURS . ' hours');
            $q = $this->db->query("SELECT `order_id` FROM `" . DB_PREFIX . "order` WHERE `store_id` = " . $store_id . " AND `order_status_id` IN (" . implode(',', $stuckStatuses) . ") AND `date_modified` <= '" . $this->db->escape($ref->format('Y-m-d H:i:s')) . "' ORDER BY `date_modified` ASC, `order_id` ASC LIMIT 500");
            $stuckCount = $q->num_rows;
            foreach (array_slice($q->rows, 0, self::MAX_LIST) as $r) {
                $stuckIds[] = array('order_id' => (int)$r['order_id'], 'link' => array('type' => 'order', 'id' => (int)$r['order_id']));
            }
        }

        // abandoned carts (logged-in customers only: OpenCart purges guest carts after an hour)
        $carts = array('available' => false, 'count' => 0, 'sum' => 0, 'approximate' => true, 'items' => array());
        if ($this->hasTable('cart')) {
            $carts['available'] = true;
            $storeSql = $this->hasColumn('cart', 'store_id') ? " AND `c`.`store_id` = " . $store_id : '';
            $q = $this->db->query("SELECT `c`.`customer_id`, SUM(`c`.`quantity` * `p`.`price`) AS s FROM `" . DB_PREFIX . "cart` `c` JOIN `" . DB_PREFIX . "product` `p` ON (`p`.`product_id` = `c`.`product_id`) WHERE `c`.`customer_id` > 0 AND `c`.`date_added` >= '" . $this->db->escape($from) . "' AND `c`.`date_added` < '" . $this->db->escape($to) . "'" . $storeSql . " GROUP BY `c`.`customer_id` ORDER BY s DESC, `c`.`customer_id` ASC LIMIT 500");
            $carts['count'] = $q->num_rows;
            foreach ($q->rows as $i => $r) {
                $carts['sum'] += (float)$r['s'];
                if ($i < self::MAX_LIST) {
                    $carts['items'][] = array('customer_id' => (int)$r['customer_id'], 'link' => array('type' => 'client', 'id' => (int)$r['customer_id']));
                }
            }
            $carts['sum'] = round($carts['sum'], 2);
        }

        // reviews
        $rv = array('count' => 0, 'low_rating_count' => 0, 'items' => array());
        $q = $this->db->query("SELECT `review_id`, `product_id`, `rating` FROM `" . DB_PREFIX . "review` WHERE `date_added` >= '" . $this->db->escape($from) . "' AND `date_added` < '" . $this->db->escape($to) . "' ORDER BY `rating` ASC, `review_id` DESC LIMIT 500");
        $rv['count'] = $q->num_rows;
        foreach ($q->rows as $r) {
            if ((int)$r['rating'] <= 2) {
                $rv['low_rating_count']++;
            }
        }
        foreach (array_slice($q->rows, 0, self::MAX_LIST) as $r) {
            $rv['items'][] = array('review_id' => (int)$r['review_id'], 'product_id' => (int)$r['product_id'], 'rating' => (int)$r['rating'],
                'low' => (int)$r['rating'] <= 2, 'link' => array('type' => 'review', 'id' => (int)$r['review_id']));
        }

        return array(
            'date' => $date,
            'store_id' => $store_id,
            'timezone' => $tz->getName(),
            'currency' => (string)$this->config->get('config_currency'),
            'compared_to' => $pday->format('Y-m-d'),
            'metrics' => $metrics,
            'top_products' => $top,
            'low_stock' => array('threshold' => $threshold, 'count' => count($low), 'items' => array_slice($low, 0, self::MAX_LIST)),
            'stuck_orders' => array('threshold_hours' => self::STUCK_HOURS, 'count' => $stuckCount, 'items' => $stuckIds),
            'abandoned_carts' => $carts,
            'reviews' => $rv
        );
    }

    // ---- text -----------------------------------------------------------

    private function plural($n, $forms, $lang)
    {
        $n = abs((int)$n);
        if ($lang === 'en') {
            return $n === 1 ? $forms[0] : $forms[2];
        }
        $m10 = $n % 10;
        $m100 = $n % 100;
        if ($m10 === 1 && $m100 !== 11) {
            return $forms[0];
        }
        if ($m10 >= 2 && $m10 <= 4 && ($m100 < 12 || $m100 > 14)) {
            return $forms[1];
        }
        return $forms[2];
    }

    private function money($v)
    {
        return number_format((float)$v, 2, '.', ' ');
    }

    private function sign($p)
    {
        return ($p > 0 ? '+' : '') . rtrim(rtrim(number_format($p, 1, '.', ''), '0'), '.') . '%';
    }

    public function templateText($a, $lang)
    {
        $L = array(
            'uk' => array(
                'order' => array('замовлення', 'замовлення', 'замовлень'), 'pcs' => 'шт',
                'sales' => '%s: %d %s, виручка %s %s, середній чек %s %s.',
                'cmp' => 'До того ж дня тижня раніше (%s): замовлення %s, виручка %s, середній чек %s.',
                'nocmp' => 'Порівняння недоступне: за той самий день тиждень тому продажів не було.',
                'top' => 'Топ товарів за кількістю: %s.', 'notop' => 'Продажів товарів за цей день не було.',
                'low' => 'Закінчуються (залишок ≤ %d, серед проданих за тиждень): %s.', 'nolow' => 'Товарів з малим залишком серед проданих за тиждень немає.',
                'stuck' => 'Замовлень, що понад %d год у статусі «очікує/в обробці»: %d (№ %s).', 'nostuck' => 'Застряглих замовлень (понад %d год) немає.',
                'cart' => 'Покинуті кошики: %d на суму близько %s %s.',
                'rev' => 'Нових відгуків: %d, з них з оцінкою 1-2: %d.', 'norev' => 'Нових відгуків за цей день немає.',
                'na' => 'н/д'
            ),
            'ru' => array(
                'order' => array('заказ', 'заказа', 'заказов'), 'pcs' => 'шт',
                'sales' => '%s: %d %s, выручка %s %s, средний чек %s %s.',
                'cmp' => 'К тому же дню недели ранее (%s): заказы %s, выручка %s, средний чек %s.',
                'nocmp' => 'Сравнение недоступно: в тот же день неделю назад продаж не было.',
                'top' => 'Топ товаров по количеству: %s.', 'notop' => 'Продаж товаров за этот день не было.',
                'low' => 'Заканчиваются (остаток ≤ %d, среди проданных за неделю): %s.', 'nolow' => 'Товаров с малым остатком среди проданных за неделю нет.',
                'stuck' => 'Заказов, которые более %d ч в статусе «ожидает/в обработке»: %d (№ %s).', 'nostuck' => 'Застрявших заказов (более %d ч) нет.',
                'cart' => 'Брошенные корзины: %d на сумму около %s %s.',
                'rev' => 'Новых отзывов: %d, из них с оценкой 1-2: %d.', 'norev' => 'Новых отзывов за этот день нет.',
                'na' => 'н/д'
            ),
            'en' => array(
                'order' => array('order', 'orders', 'orders'), 'pcs' => 'pcs',
                'sales' => '%s: %d %s, revenue %s %s, average order value %s %s.',
                'cmp' => 'Versus the same weekday a week earlier (%s): orders %s, revenue %s, AOV %s.',
                'nocmp' => 'No comparison available: there were no sales on the same weekday a week earlier.',
                'top' => 'Top products by quantity: %s.', 'notop' => 'No products were sold that day.',
                'low' => 'Running low (stock <= %d, among products sold this week): %s.', 'nolow' => 'No low-stock products among this week\'s sellers.',
                'stuck' => 'Orders stuck in pending/processing for over %d h: %d (#%s).', 'nostuck' => 'No orders stuck for over %d h.',
                'cart' => 'Abandoned carts: %d worth about %s %s.',
                'rev' => 'New reviews: %d, of which rated 1-2: %d.', 'norev' => 'No new reviews that day.',
                'na' => 'n/a'
            )
        );
        $t = $L[$lang];
        $m = $a['metrics'];
        $cur = $a['currency'];
        $dd = date('d.m.Y', strtotime($a['date']));
        $out = array();

        $b = sprintf($t['sales'], $dd, $m['orders']['value'], $this->plural($m['orders']['value'], $t['order'], $lang), $this->money($m['revenue']['value']), $cur, $this->money($m['aov']['value']), $cur);
        $cmp = array();
        foreach (array('orders', 'revenue', 'aov') as $k) {
            $cmp[] = $m[$k]['change_pct'] === null ? $t['na'] : $this->sign($m[$k]['change_pct']);
        }
        $anyPrev = $m['orders']['previous'] > 0;
        $b .= ' ' . ($anyPrev ? sprintf($t['cmp'], date('d.m.Y', strtotime($a['compared_to'])), $cmp[0], $cmp[1], $cmp[2]) : $t['nocmp']);
        $out[] = $b;

        if ($a['top_products']) {
            $parts = array();
            foreach ($a['top_products'] as $p) {
                $parts[] = $p['name'] . ' — ' . $p['quantity'] . ' ' . $t['pcs'];
            }
            $out[] = sprintf($t['top'], implode('; ', $parts));
        } else {
            $out[] = $t['notop'];
        }

        if ($a['low_stock']['count']) {
            $parts = array();
            foreach ($a['low_stock']['items'] as $p) {
                $parts[] = $p['name'] . ' (' . $p['quantity'] . ')';
            }
            $out[] = sprintf($t['low'], $a['low_stock']['threshold'], implode(', ', $parts));
        } else {
            $out[] = $t['nolow'];
        }

        if ($a['stuck_orders']['count']) {
            $ids = array();
            foreach ($a['stuck_orders']['items'] as $s) {
                $ids[] = $s['order_id'];
            }
            $out[] = sprintf($t['stuck'], $a['stuck_orders']['threshold_hours'], $a['stuck_orders']['count'], implode(', ', $ids));
        } else {
            $out[] = sprintf($t['nostuck'], $a['stuck_orders']['threshold_hours']);
        }

        if ($a['abandoned_carts']['available'] && $a['abandoned_carts']['count']) {
            $out[] = sprintf($t['cart'], $a['abandoned_carts']['count'], $this->money($a['abandoned_carts']['sum']), $cur);
        }

        $out[] = $a['reviews']['count'] ? sprintf($t['rev'], $a['reviews']['count'], $a['reviews']['low_rating_count']) : $t['norev'];

        return $out;
    }

    // ---- AI -------------------------------------------------------------

    /** https only; plain http just for local development hosts, so the API key never travels in clear text over a network. */
    public static function aiUrlOk($url)
    {
        return (bool)preg_match('#^(https://[^\s/@]+|http://(localhost|127\.0\.0\.1|\[::1\]|host\.docker\.internal)(:\d+)?)(/\S*)?$#i', $url);
    }

    public function aiEnabled()
    {
        return $this->cfg('ai_provider') !== '' && $this->cfg('ai_model') !== '' && $this->cfg('ai_key') !== '';
    }

    /** Whitelist: counts, sums and product names only. No ids, customers, addresses, review text or authors. */
    public function aiPayload($a)
    {
        $p = array(
            'date' => $a['date'],
            'currency' => $a['currency'],
            'metrics' => $a['metrics'],
            'compared_to_date' => $a['compared_to'],
            'top_products' => array(),
            'low_stock' => array('threshold' => $a['low_stock']['threshold'], 'count' => $a['low_stock']['count'], 'items' => array()),
            'stuck_orders' => array('threshold_hours' => $a['stuck_orders']['threshold_hours'], 'count' => $a['stuck_orders']['count']),
            'reviews' => array('count' => $a['reviews']['count'], 'low_rated_count' => $a['reviews']['low_rating_count'])
        );
        foreach ($a['top_products'] as $x) {
            $p['top_products'][] = array('name' => $x['name'], 'quantity' => $x['quantity']);
        }
        foreach ($a['low_stock']['items'] as $x) {
            $p['low_stock']['items'][] = array('name' => $x['name'], 'quantity' => $x['quantity']);
        }
        if ($a['abandoned_carts']['available']) {
            $p['abandoned_carts'] = array('count' => $a['abandoned_carts']['count'], 'approx_sum' => $a['abandoned_carts']['sum']);
        }
        return $p;
    }

    /** Every number in $text as a list of candidate float readings (decimal comma vs thousands separator is ambiguous). */
    private function numbersIn($text)
    {
        $out = array();
        $re = '/\d{1,3}(?:[ \x{00A0}\x{202F}]\d{3})+(?:[.,]\d{1,2})?(?!\d)|\d{1,3}(?:,\d{3})+(?:\.\d+)?|\d{1,3}(?:\.\d{3})+,\d{1,2}|\d+(?:[.,]\d+)?/u';
        if (preg_match_all($re, $text, $mm)) {
            foreach ($mm[0] as $tok) {
                $plain = preg_replace('/[ \x{00A0}\x{202F}]/u', '', $tok);
                $c = array();
                if (preg_match('/^\d{1,3}(\.\d{3})+,\d{1,2}$/', $plain)) {
                    $c[] = (float)str_replace(',', '.', str_replace('.', '', $plain));
                } else {
                    $c[] = (float)str_replace(',', '.', $plain);
                    if (preg_match('/^\d{1,3}(,\d{3})+(\.\d+)?$/', $plain) || preg_match('/^\d+,\d{3}$/', $plain)) {
                        $c[] = (float)str_replace(',', '', $plain);
                    }
                }
                $out[] = $c;
            }
        }
        return $out;
    }

    private function collectAllowed($v, &$allowed)
    {
        if (is_array($v)) {
            foreach ($v as $x) {
                $this->collectAllowed($x, $allowed);
            }
        } elseif (is_int($v) || is_float($v)) {
            $v = abs($v);
            foreach (array($v, round($v), round($v, 1), round($v, 2)) as $x) {
                $allowed[] = (float)$x;
            }
        } elseif (is_string($v) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) { // dates are handled separately
            foreach ($this->numbersIn($v) as $cands) {
                $allowed[] = $cands[0];
            }
        }
    }

    private function collectPct($v, &$pcts)
    {
        foreach (array('orders', 'revenue', 'aov') as $k) {
            if (isset($v['metrics'][$k]['change_pct']) && $v['metrics'][$k]['change_pct'] !== null) {
                $c = (float)$v['metrics'][$k]['change_pct'];
                $pcts[] = $c;
                $pcts[] = round($c);
            }
        }
    }

    /** True only if every number in $text occurs in the payload (or is a fixed constant of the prompt). */
    public function numbersValid($text, $payload)
    {
        $allowed = array(24, 7);
        $this->collectAllowed($payload, $allowed);

        // the two dates may appear as dd.mm.yyyy, yyyy-mm-dd or dd.mm - and only in those shapes
        foreach (array('date', 'compared_to_date') as $k) {
            if (!empty($payload[$k]) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $payload[$k], $d)) {
                $text = str_replace($payload[$k], ' ', $text);
                $text = preg_replace('/(?<![\d.])' . $d[3] . '\.' . $d[2] . '\.' . $d[1] . '(?!\d)/', ' ', $text);
                $text = preg_replace('/(?<![\d.])' . $d[3] . '\.' . $d[2] . '(?![\d]|\.\d)/', ' ', $text);
            }
        }

        // a explicit sign before a percentage must match the sign of a real change_pct
        $pcts = array();
        $this->collectPct($payload, $pcts);
        if (preg_match_all('/([+\-\x{2212}\x{2013}])\s?(\d+(?:[.,]\d+)?)\s?%/u', $text, $sm, PREG_SET_ORDER)) {
            foreach ($sm as $m) {
                $val = (float)str_replace(',', '.', $m[2]);
                $signed = $m[1] === '+' ? $val : -$val;
                $ok = false;
                foreach ($pcts as $p) {
                    if (abs($p - $signed) < 0.06) {
                        $ok = true;
                    }
                }
                if (!$ok) {
                    return false;
                }
            }
        }

        foreach ($this->numbersIn($text) as $cands) {
            $ok = false;
            foreach ($cands as $c) {
                foreach ($allowed as $al) {
                    if (abs($c - $al) < 0.005) {
                        $ok = true;
                        break 2;
                    }
                }
            }
            if (!$ok) {
                return false;
            }
        }
        return true;
    }

    private function parseBullets($content)
    {
        $lines = array();
        $all = array();
        foreach (preg_split('/\r\n|\r|\n/', (string)$content) as $line) {
            $clean = trim(preg_replace('/^\s*(?:[-*\x{2022}]|\d+[.)])\s*/u', '', $line));
            if ($clean === '') {
                continue;
            }
            $all[] = $clean;
            if (preg_match('/^\s*(?:[-*\x{2022}]|\d+[.)])\s/u', $line)) {
                $lines[] = $clean; // a preamble such as "Here is your summary:" has no marker and is dropped
            }
        }
        return $lines ? $lines : $all;
    }

    /** Returns array(bullets|null, reason). Never throws, never logs the key. */
    public function aiText($a, $lang, $override = null)
    {
        if (!$this->aiEnabled()) {
            return array(null, 'ai_disabled');
        }
        $base = trim($this->cfg('ai_base_url', 'https://api.openai.com/v1'));
        if (!self::aiUrlOk($base)) {
            return array(null, 'ai_error');
        }
        $names = array('uk' => 'Ukrainian', 'ru' => 'Russian', 'en' => 'English');
        $payload = $this->aiPayload($a);
        $system = 'You write a short daily sales summary for an online store owner. Use ONLY the numbers present in the JSON the user sends; '
            . 'never invent, estimate, round differently or compute new numbers, and never mention facts that are not in the JSON. '
            . 'Percentages are given as change_pct (null means no comparison available). Write between 4 and 6 bullet lines, each starting with "- ", '
            . 'one sentence each, in ' . $names[$lang] . '. Never write star ratings as digits (say "low ratings"). Output nothing except the bullet lines.';
        $body = json_encode(array(
            'model' => $this->cfg('ai_model'),
            'temperature' => 0.2,
            'messages' => array(
                array('role' => 'system', 'content' => $system),
                array('role' => 'user', 'content' => json_encode($payload, JSON_UNESCAPED_UNICODE))
            )
        ));
        $ch = curl_init(rtrim($base, '/') . '/chat/completions');
        curl_setopt_array($ch, array(
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER => array('Content-Type: application/json', 'Authorization: Bearer ' . $this->cfg('ai_key'))
        ));
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($resp === false || $code < 200 || $code >= 300) {
            return array(null, 'ai_error');
        }
        $j = json_decode($resp, true);
        $content = isset($j['choices'][0]['message']['content']) && is_string($j['choices'][0]['message']['content']) ? $j['choices'][0]['message']['content'] : '';
        $lines = $this->parseBullets($content);
        if (count($lines) < 4 || count($lines) > 6) {
            return array(null, 'ai_bad_format');
        }
        if (!$this->numbersValid(implode("\n", $lines), $payload)) {
            return array(null, 'ai_invalid_numbers');
        }
        return array($lines, '');
    }

    // ---- cache + orchestration -----------------------------------------

    public function getCached($store_id, $date, $lang)
    {
        $this->ensureTable();
        $q = $this->db->query("SELECT * FROM `" . DB_PREFIX . self::TABLE . "` WHERE `store_id` = " . (int)$store_id . " AND `summary_date` = '" . $this->db->escape($date) . "' AND `lang` = '" . $this->db->escape($lang) . "'");
        return $q->num_rows ? $q->row : null;
    }

    private function isStale($row)
    {
        $age = time() - strtotime($row['created_at']);
        if ($row['summary_date'] >= $this->today() && $age > 600) {
            return true; // day still in progress
        }
        return $row['fallback_reason'] === 'ai_error' && $this->aiEnabled() && $age > 900;
    }

    /** Returns the response body; $meta['cache'] = hit|miss. */
    public function get($store_id, $date, $lang, $refresh = false)
    {
        $row = $this->getCached($store_id, $date, $lang);
        if ($row && $refresh && time() - strtotime($row['created_at']) < 60) {
            $refresh = false; // a refresh storm must not become an AI-cost storm
        }
        if ($row && !$refresh && !$this->isStale($row)) {
            $data = json_decode($row['data'], true);
            if (is_array($data)) {
                $data['cache'] = 'hit';
                $data['generated_at'] = $row['created_at'];
                return $data;
            }
        }
        $a = $this->buildAggregates($store_id, $date);
        if ($date >= $this->daysAgo(self::AI_MAX_AGE_DAYS)) {
            list($ai, $reason) = $this->aiText($a, $lang);
        } else {
            $ai = null; // old dates: template only
            $reason = 'ai_disabled';
        }
        $source = $ai ? 'ai' : 'template';
        $text = $ai ? $ai : $this->templateText($a, $lang);
        $now = new \DateTime('now', $this->tz());
        $out = array(
            'date' => $a['date'], 'store_id' => $a['store_id'], 'lang' => $lang, 'timezone' => $a['timezone'], 'currency' => $a['currency'],
            'compared_to' => $a['compared_to'],
            'text' => array('source' => $source, 'fallback_reason' => $reason === 'ai_disabled' ? '' : $reason, 'bullets' => $text),
            'metrics' => $a['metrics'], 'top_products' => $a['top_products'], 'low_stock' => $a['low_stock'],
            'stuck_orders' => $a['stuck_orders'], 'abandoned_carts' => $a['abandoned_carts'], 'reviews' => $a['reviews']
        );
        $created = $now->format('Y-m-d H:i:s');
        $this->db->query("REPLACE INTO `" . DB_PREFIX . self::TABLE . "` (`store_id`, `summary_date`, `lang`, `source`, `fallback_reason`, `data`, `created_at`, `pushed_at`) VALUES ("
            . (int)$store_id . ", '" . $this->db->escape($date) . "', '" . $this->db->escape($lang) . "', '" . $this->db->escape($source) . "', '" . $this->db->escape($out['text']['fallback_reason']) . "', '"
            . $this->db->escape(json_encode($out)) . "', '" . $created . "', " . ($row && $row['pushed_at'] ? "'" . $this->db->escape($row['pushed_at']) . "'" : 'NULL') . ")");
        $out['cache'] = 'miss';
        $out['generated_at'] = $created;
        return $out;
    }

    public function markPushed($store_id, $date, $lang)
    {
        $this->db->query("UPDATE `" . DB_PREFIX . self::TABLE . "` SET `pushed_at` = NOW() WHERE `store_id` = " . (int)$store_id . " AND `summary_date` = '" . $this->db->escape($date) . "' AND `lang` = '" . $this->db->escape($lang) . "'");
    }

    public function isPushed($store_id, $date, $lang)
    {
        $row = $this->getCached($store_id, $date, $lang);
        return $row && $row['pushed_at'];
    }
}
