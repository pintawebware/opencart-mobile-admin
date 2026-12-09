<?php

/**
 * Low stock: list of products (and tracked option values) at or below the threshold, plus the "announce once" flag table.
 * Written PHP 5.6-safe on purpose (shared verbatim by all builds; the admin controllers load it by file too).
 */
class ModelExtensionModuleApimoduleLowstock extends Model
{
    const CFG = 'module_apimodule_';

    const TABLE = 'pinta_low_stock';
    const MAX_PUSH = 5;

    private function cfgv($key)
    {
        return $this->config->get(self::CFG . $key);
    }

    public function enabled()
    {
        return (int)$this->cfgv('lowstock_status') === 1;
    }

    public function threshold()
    {
        $v = $this->cfgv('lowstock_threshold');
        return ($v !== null && ctype_digit((string)$v) && strlen((string)$v) <= 9) ? (int)$v : 3;
    }

    /** Idempotent: safe to call on every request. One row = one product (or option value) already announced as low. */
    public function ensureTable()
    {
        static $done = false;
        if ($done) {
            return;
        }
        $this->db->query(
            "CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . self::TABLE . "` ("
            . "`product_id` INT NOT NULL, "
            . "`option_value_id` INT NOT NULL DEFAULT 0, "
            . "`flagged_at` DATETIME NOT NULL, "
            . "PRIMARY KEY (`product_id`, `option_value_id`)"
            . ") ENGINE=InnoDB DEFAULT CHARSET=utf8"
        );
        $done = true;
    }

    /** OpenCart 4.1 keeps the SKU in product_code (code = 'SKU'); older versions in product.sku. */
    private function skuSql()
    {
        static $codes = null;
        if ($codes === null) {
            $codes = (bool)$this->db->query("SHOW TABLES LIKE '" . DB_PREFIX . "product_code'")->num_rows;
        }
        return $codes
            ? "COALESCE(NULLIF((SELECT pc.`value` FROM `" . DB_PREFIX . "product_code` pc WHERE pc.`product_id` = p.`product_id` AND pc.`code` = 'SKU' LIMIT 1), ''), p.`sku`)"
            : "p.`sku`";
    }

    /**
     * Tracked stock at or below $threshold: the product itself (product.subtract = 1) and each option value that
     * subtracts (product_option_value.subtract = 1). Enabled products only. $ids limits to those products, $store_id > 0
     * to one store.
     */
    private function lowSql($threshold, $ids, $store_id)
    {
        $p = DB_PREFIX;
        $lang = (int)$this->config->get('config_language_id');
        $where = '';
        if ($ids !== null) {
            $where .= " AND p.`product_id` IN (" . implode(',', array_map('intval', $ids)) . ")";
        }
        if ($store_id > 0) {
            $where .= " AND p.`product_id` IN (SELECT `product_id` FROM `" . $p . "product_to_store` WHERE `store_id` = " . (int)$store_id . ")";
        }
        $t = (int)$threshold;
        return "SELECT p.`product_id` AS product_id, 0 AS option_value_id, p.`quantity` AS quantity, p.`model` AS model, " . $this->skuSql() . " AS sku, pd.`name` AS name, '' AS opt"
            . " FROM `" . $p . "product` p LEFT JOIN `" . $p . "product_description` pd ON (pd.`product_id` = p.`product_id` AND pd.`language_id` = " . $lang . ")"
            . " WHERE p.`status` = 1 AND p.`subtract` = 1 AND p.`quantity` <= " . $t . $where
            . " UNION ALL "
            . "SELECT p.`product_id`, pov.`product_option_value_id`, pov.`quantity`, p.`model`, " . $this->skuSql() . ", pd.`name`, CONCAT_WS(': ', od.`name`, ovd.`name`)"
            . " FROM `" . $p . "product_option_value` pov JOIN `" . $p . "product` p ON p.`product_id` = pov.`product_id`"
            . " LEFT JOIN `" . $p . "product_description` pd ON (pd.`product_id` = p.`product_id` AND pd.`language_id` = " . $lang . ")"
            . " LEFT JOIN `" . $p . "option_description` od ON (od.`option_id` = pov.`option_id` AND od.`language_id` = " . $lang . ")"
            . " LEFT JOIN `" . $p . "option_value_description` ovd ON (ovd.`option_value_id` = pov.`option_value_id` AND ovd.`language_id` = " . $lang . ")"
            . " WHERE p.`status` = 1 AND pov.`subtract` = 1 AND pov.`quantity` <= " . $t . $where;
    }

    private function item($r, $threshold)
    {
        // no description in the language of the request (buyer / admin language): fall back to the model
        $name = html_entity_decode(trim((string)$r['name']) !== '' ? (string)$r['name'] : (string)$r['model'], ENT_QUOTES, 'UTF-8');
        if ((string)$r['opt'] !== '') {
            $name .= ', ' . html_entity_decode((string)$r['opt'], ENT_QUOTES, 'UTF-8');
        }
        $sku = trim((string)$r['sku']) !== '' ? (string)$r['sku'] : (string)$r['model'];
        return array(
            'product_id' => (int)$r['product_id'],
            'option_value_id' => (int)$r['option_value_id'],
            'name' => $name,
            'sku' => $sku,
            'model' => (string)$r['model'],
            'quantity' => (int)$r['quantity'],
            'threshold' => (int)$threshold,
            'company_id' => 0,
            'parent_product_id' => 0,
            'link' => array('type' => 'product', 'id' => (int)$r['product_id'])
        );
    }

    /** @return array('total' => int, 'items' => array) */
    public function getList($page, $limit, $desc, $store_id)
    {
        $threshold = $this->threshold();
        $sql = $this->lowSql($threshold, null, (int)$store_id);
        $total = (int)$this->db->query("SELECT COUNT(*) AS c FROM (" . $sql . ") t")->row['c'];
        $rows = $this->db->query(
            "SELECT * FROM (" . $sql . ") t ORDER BY quantity " . ($desc ? 'DESC' : 'ASC') . ", product_id ASC, option_value_id ASC"
            . " LIMIT " . (int)(($page - 1) * $limit) . "," . (int)$limit
        )->rows;
        $items = array();
        foreach ($rows as $r) {
            $items[] = $this->item($r, $threshold);
        }
        return array('total' => $total, 'items' => $items);
    }

    public function orderProductIds($order_id)
    {
        $ids = array();
        foreach ($this->db->query("SELECT DISTINCT `product_id` FROM `" . DB_PREFIX . "order_product` WHERE `order_id` = " . (int)$order_id)->rows as $r) {
            $ids[] = (int)$r['product_id'];
        }
        return $ids;
    }

    /**
     * After a stock change: forget products that are back above the threshold, and claim (INSERT IGNORE on the primary
     * key, so concurrent requests cannot both win) the ones that just became low. Returns the claimed items = the pushes
     * to send. Nothing happens while the feature is off.
     */
    public function claim($product_ids)
    {
        $ids = array();
        foreach ((array)$product_ids as $id) {
            if ((int)$id > 0) {
                $ids[(int)$id] = (int)$id;
            }
        }
        if (!$ids || !$this->enabled()) {
            return array();
        }
        $this->ensureTable();
        $ids = array_values($ids);
        $threshold = $this->threshold();
        $low = array();
        foreach ($this->db->query($this->lowSql($threshold, $ids, 0))->rows as $r) {
            $low[$r['product_id'] . ':' . $r['option_value_id']] = $r;
        }
        $t = DB_PREFIX . self::TABLE;
        $flagged = array();
        foreach ($this->db->query("SELECT `product_id`, `option_value_id` FROM `" . $t . "` WHERE `product_id` IN (" . implode(',', $ids) . ")")->rows as $r) {
            $key = $r['product_id'] . ':' . $r['option_value_id'];
            if (isset($low[$key])) {
                $flagged[$key] = true;
            } else {
                $this->db->query("DELETE FROM `" . $t . "` WHERE `product_id` = " . (int)$r['product_id'] . " AND `option_value_id` = " . (int)$r['option_value_id']);
            }
        }
        $claimed = array();
        foreach ($low as $key => $r) {
            if (isset($flagged[$key])) {
                continue;
            }
            $this->db->query("INSERT IGNORE INTO `" . $t . "` SET `product_id` = " . (int)$r['product_id'] . ", `option_value_id` = " . (int)$r['option_value_id'] . ", `flagged_at` = NOW()");
            if ($this->db->countAffected() > 0) {
                $claimed[] = $this->item($r, $threshold);
            }
        }
        return array_slice($claimed, 0, self::MAX_PUSH);
    }

    /** Push envelope shared by all controllers: data.low_stock = JSON of the item + site_url. */
    public function message($item, $site_url)
    {
        $data = $item;
        unset($data['model']);
        $data['site_url'] = $site_url;
        return array(
            'action' => 'low_stock',
            'body' => 'Low stock: ' . $item['name'] . ' - ' . $item['quantity'] . ' left',
            'data' => $data
        );
    }
}
