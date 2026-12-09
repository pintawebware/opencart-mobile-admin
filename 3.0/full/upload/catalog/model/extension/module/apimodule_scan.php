<?php

/**
 * Scan lookup: find products / orders by a scanned code (SKU, model, EAN / UPC / ISBN, order number).
 * Contract: docs/mobile-scan-api.md (same request / response as the CS-Cart module).
 * Written PHP 5.6-safe on purpose (shared verbatim by all builds). Every value reaches SQL through db->escape() after the
 * charset check; the prefix pattern has % _ \ escaped. ponytail: the code columns are read through one UNION derived table (full scan
 * per stage), fine up to some 100k products; add an index-friendly per-column query if a shop is bigger.
 */
class ModelExtensionModuleApimoduleScan extends Model
{
    const MAX_ITEMS = 20;

    /** Check digit of EAN-8 / UPC-A / EAN-13 / GTIN-14: weights 3,1,3,... from the digit left of the check digit. */
    private function gtinOk($d)
    {
        $sum = 0;
        for ($i = strlen($d) - 2, $w = 3; $i >= 0; $i--, $w = 4 - $w) {
            $sum += $w * (int)$d[$i];
        }
        return (10 - $sum % 10) % 10 === (int)substr($d, -1);
    }

    private function isbn10Check($nine)
    {
        $sum = 0;
        for ($i = 0; $i < 9; $i++) {
            $sum += (10 - $i) * (int)$nine[$i];
        }
        $c = (11 - $sum % 11) % 11;
        return $c === 10 ? 'X' : (string)$c;
    }

    private function isbn13From10($d)
    {
        $d = '978' . substr($d, 0, 9);
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += (int)$d[$i] * ($i % 2 ? 3 : 1);
        }
        return $d . (10 - $sum % 10) % 10;
    }

    /** Hyphens / spaces dropped, X upper-cased; '' unless 8..14 digits or an ISBN-10 (9 digits + digit / X). */
    private function barcode($code)
    {
        $n = strtoupper(str_replace(array('-', ' '), '', $code));
        return preg_match('/^(\d{8,14}|\d{9}[\dX])$/', $n) ? $n : '';
    }

    /** Equivalent stored spellings of one barcode: UPC-A 12 = EAN-13 with a leading 0 = GTIN-14, ISBN-10 = ISBN-13. */
    private function forms($n)
    {
        $forms = array($n);
        if (strlen($n) === 10) {
            $forms[] = $this->isbn13From10($n);
        } else {
            $s = ltrim($n, '0');
            foreach (array(12, 13, 14) as $len) {
                if ($s !== '' && strlen($s) <= $len) {
                    $forms[] = str_pad($s, $len, '0', STR_PAD_LEFT);
                }
            }
            $g13 = (strlen($n) === 14 && $n[0] === '0') ? substr($n, 1) : $n;
            if (strlen($g13) === 13 && strpos($g13, '978') === 0) {
                $isbn10 = substr($g13, 3, 9);
                $forms[] = $isbn10 . $this->isbn10Check($isbn10);
            }
        }
        return array_values(array_unique($forms));
    }

    private function inList($values)
    {
        $out = array();
        foreach ($values as $v) {
            $out[] = "'" . $this->db->escape((string)$v) . "'";
        }
        return implode(',', $out);
    }

    /**
     * Derived table "c" (product_id, k, v): every place a code can live. k = sku (SKU, model, MPN), ean, upc, isbn or
     * barcode (JAN). OpenCart 4.1 also keeps them in product_code rows (code = SKU / UPC / EAN ...), read when the table exists.
     */
    private function codesSql()
    {
        $p = DB_PREFIX;
        $cols = array();
        foreach ($this->db->query("SHOW COLUMNS FROM `" . $p . "product`")->rows as $r) {
            $cols[strtolower($r['Field'])] = true;
        }
        $kinds = array('sku' => 'sku', 'model' => 'sku', 'mpn' => 'sku', 'ean' => 'ean', 'upc' => 'upc', 'isbn' => 'isbn', 'jan' => 'barcode');
        $parts = array();
        foreach ($kinds as $col => $k) {
            if (isset($cols[$col])) {
                $parts[] = "SELECT `product_id`, '" . $k . "' AS k, CONVERT(`" . $col . "` USING utf8) AS v FROM `" . $p . "product`";
            }
        }
        if ($this->hasProductCode()) {
            $parts[] = "SELECT `product_id`, CASE UPPER(`code`) WHEN 'SKU' THEN 'sku' WHEN 'MPN' THEN 'sku' WHEN 'EAN' THEN 'ean' WHEN 'UPC' THEN 'upc'"
                . " WHEN 'ISBN' THEN 'isbn' WHEN 'JAN' THEN 'barcode' ELSE '' END AS k, CONVERT(`value` USING utf8) AS v FROM `" . $p . "product_code`";
        }
        return "(" . implode(" UNION ALL ", $parts) . ") c";
    }

    private function hasProductCode()
    {
        return (bool)$this->db->query("SHOW TABLES LIKE '" . DB_PREFIX . "product_code'")->num_rows;
    }

    /** @return array rows (product_id, k), one per product (the first matched kind), at most $limit */
    private function findCodes($cond, $order, $limit)
    {
        return $this->db->query(
            "SELECT c.`product_id`, MIN(c.k) AS k FROM " . $this->codesSql() . " INNER JOIN `" . DB_PREFIX . "product` p ON p.`product_id` = c.`product_id`"
            . " WHERE c.k <> '' AND (" . $cond . ") GROUP BY c.`product_id` ORDER BY " . $order . " LIMIT " . (int)$limit
        )->rows;
    }

    private function productItems($hits)
    {
        if (!$hits) {
            return array();
        }
        $p = DB_PREFIX;
        $lang = (int)$this->config->get('config_language_id');
        $cur = (string)$this->config->get('config_currency');
        $master = $this->db->query("SHOW COLUMNS FROM `" . $p . "product` LIKE 'master_id'")->num_rows ? "p.`master_id`" : "0";
        $rows = array();
        foreach ($this->db->query(
            "SELECT p.`product_id`, p.`model`, p.`sku`, p.`status`, p.`quantity`, p.`subtract`, p.`price`, " . $master . " AS master_id, pd.`name` AS name"
            . " FROM `" . $p . "product` p LEFT JOIN `" . $p . "product_description` pd ON (pd.`product_id` = p.`product_id` AND pd.`language_id` = " . $lang . ")"
            . " WHERE p.`product_id` IN (" . implode(',', array_map('intval', array_keys($hits))) . ")"
        )->rows as $r) {
            $rows[(int)$r['product_id']] = $r;
        }
        $skus = array(); // OpenCart 4.1 keeps the SKU in product_code (code = 'SKU'), the product column may be empty
        if ($rows && $this->hasProductCode()) {
            foreach ($this->db->query("SELECT `product_id`, `value` FROM `" . $p . "product_code` WHERE `code` = 'SKU' AND `value` <> '' AND `product_id` IN (" . implode(',', array_keys($rows)) . ") ORDER BY `product_code_id` DESC")->rows as $r) {
                $skus[(int)$r['product_id']] = (string)$r['value'];
            }
        }
        $items = array();
        foreach ($hits as $id => $h) {
            if (!isset($rows[$id])) {
                continue;
            }
            $r = $rows[$id];
            $sku = isset($skus[$id]) ? $skus[$id] : (trim((string)$r['sku']) !== '' ? (string)$r['sku'] : (string)$r['model']);
            $items[] = array(
                'type' => 'product',
                'match' => $h[0],
                'matched_by' => $h[1],
                'product_id' => (int)$id,
                'name' => html_entity_decode(trim((string)$r['name']) !== '' ? (string)$r['name'] : (string)$r['model'], ENT_QUOTES, 'UTF-8'),
                'sku' => $sku,
                'product_type' => (int)$r['master_id'] > 0 ? 'V' : 'P',
                'status' => $r['status'] ? 'A' : 'D',
                'stock' => (int)$r['quantity'],
                'tracked' => (int)$r['subtract'] === 1,
                'price' => number_format((float)$r['price'], 2, '.', ''),
                'currency_code' => $cur,
                'company_id' => 0,
                'parent_product_id' => (int)$r['master_id'],
                'link' => array('type' => 'product', 'id' => (int)$id)
            );
        }
        return $items;
    }

    /** Incomplete orders (order_status_id 0, the "missing orders") are not returned. */
    private function orderItems($order_id)
    {
        $p = DB_PREFIX;
        $lang = (int)$this->config->get('config_language_id');
        $items = array();
        foreach ($this->db->query(
            "SELECT o.`order_id`, o.`order_status_id`, o.`total`, o.`date_added`, o.`firstname`, o.`lastname`, os.`name` AS status_name"
            . " FROM `" . $p . "order` o LEFT JOIN `" . $p . "order_status` os ON (os.`order_status_id` = o.`order_status_id` AND os.`language_id` = " . $lang . ")"
            . " WHERE o.`order_id` = " . (int)$order_id . " AND o.`order_status_id` > 0"
        )->rows as $o) {
            $items[] = array(
                'type' => 'order',
                'match' => 'exact',
                'matched_by' => 'order',
                'order_id' => (int)$o['order_id'],
                'order_number' => (int)$o['order_id'],
                'status' => (string)$o['status_name'],
                'status_code' => (string)$o['order_status_id'],
                'total' => number_format((float)$o['total'], 2, '.', ''),
                'currency_code' => (string)$this->config->get('config_currency'),
                'customer' => trim($o['firstname'] . ' ' . $o['lastname']),
                'date_added' => (string)$o['date_added'],
                'company_id' => 0,
                'link' => array('type' => 'order', 'id' => (int)$o['order_id'])
            );
        }
        return $items;
    }

    /**
     * @param string $code raw scan, trimmed; $type auto|sku|ean|upc|isbn|order (lower-cased)
     * @param bool $can_products catalog/product access, $can_orders sale/order access
     * @return array('ok' => true, 'items' => array) or array('ok' => false, 'code' => error_code, 'error' => text)
     */
    public function lookup($code, $type, $can_products, $can_orders)
    {
        if (!in_array($type, array('auto', 'sku', 'ean', 'upc', 'isbn', 'order'), true)) {
            return $this->fail('bad_type', 'type must be auto, sku, ean, upc, isbn or order.');
        }
        if ($code === '' || !preg_match('/^[\p{L}\p{N} ._\-\/#:+]{1,64}$/u', $code)) {
            return $this->fail('bad_code', 'code must be 1-64 characters: letters, digits, space and . _ - / # : +');
        }
        $barcode = $this->barcode($code);
        if (in_array($type, array('ean', 'upc', 'isbn'), true)) { // an explicit barcode type must be a valid barcode of that kind
            $ok = $barcode !== '' && ($type === 'isbn'
                ? (strlen($barcode) === 10 ? $this->isbn10Check($barcode) === substr($barcode, 9) : (strlen($barcode) === 13 && preg_match('/^97[89]/', $barcode) && $this->gtinOk($barcode)))
                : (in_array(strlen($barcode), $type === 'upc' ? array(12) : array(8, 12, 13), true) && $this->gtinOk($barcode)));
            if (!$ok) {
                return $this->fail('bad_code', 'code is not a valid ' . strtoupper($type) . ' (length or check digit).');
            }
        }
        $order_id = preg_match('/^#?(\d{1,8})$/', $code, $m) ? (int)$m[1] : 0;
        if ($type === 'order' && !$order_id) {
            return $this->fail('bad_code', 'an order code is the order number (digits, 1-8).');
        }
        if ($type === 'order' ? !$can_orders : ($type !== 'auto' && !$can_products)) {
            return $this->fail('forbidden', 'You have no permission to view this (' . ($type === 'order' ? 'sale/order' : 'catalog/product') . ').');
        }

        $hits = array(); // product_id => array(match, matched_by); insertion order = result order
        $add = function ($rows, $match, $by) use (&$hits) {
            foreach ($rows as $r) {
                $id = (int)$r['product_id'];
                if (count($hits) < self::MAX_ITEMS && !isset($hits[$id])) {
                    $hits[$id] = array($match, $by !== null ? $by : $r['k']);
                }
            }
        };
        $forms = $barcode !== '' ? $this->forms($barcode) : array();
        $items = array();
        if ($can_products && $type !== 'order') {
            // exact SKU; shops without a barcode field keep the EAN in the SKU, so barcode types look there too
            $sku_vals = $type === 'sku' ? array($code) : array_unique(array_merge(array($code), $forms));
            $add($this->findCodes("c.k = 'sku' AND c.v IN (" . $this->inList($sku_vals) . ")", 'c.`product_id`', self::MAX_ITEMS), 'exact', 'sku');
            if ($forms && $type !== 'sku') {
                // EAN, UPC and ISBN are all GTINs: any barcode field may hold any of them (hyphens / spaces in the stored value ignored)
                $add($this->findCodes("c.k <> 'sku' AND UPPER(REPLACE(REPLACE(c.v, '-', ''), ' ', '')) IN (" . $this->inList($forms) . ")", 'c.`product_id`', self::MAX_ITEMS), 'exact', null);
            }
            $items = $this->productItems($hits);
        }
        if ($can_orders && $order_id && ($type === 'auto' || $type === 'order')) {
            $items = array_merge($items, $this->orderItems($order_id));
        }
        if ($can_products && ($type === 'auto' || $type === 'sku') && preg_match_all('/./us', $code, $unused) >= 3 && count($items) < self::MAX_ITEMS) {
            $like = str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), $code) . '%'; // below 3 characters a prefix would list the catalogue
            $seen = $hits;
            // twice the cap: the exact hits come back here too and are skipped by $add
            $add($this->findCodes("c.k = 'sku' AND c.v LIKE '" . $this->db->escape($like) . "'", 'MIN(c.v), c.`product_id`', 2 * self::MAX_ITEMS), 'prefix', 'sku');
            $items = array_slice(array_merge($items, $this->productItems(array_diff_key($hits, $seen))), 0, self::MAX_ITEMS);
        }
        if (!$items) {
            return $this->fail('not_found', 'Nothing found for this code.');
        }
        return array('ok' => true, 'items' => array_slice($items, 0, self::MAX_ITEMS));
    }

    private function fail($code, $msg)
    {
        return array('ok' => false, 'code' => $code, 'error' => $msg);
    }
}
