<?php

class ModelExtensionModuleApimodule extends Model
{
    private $API_VERSION = 2.0;

    public function getVersion(){
        return $this->API_VERSION;
    }

    public function getMaxOrderPrice()
    {
        $query = $this->db->query("SELECT MAX(total) AS total FROM `" . DB_PREFIX . "order`  o   WHERE o.order_status_id != 0 ");

        return number_format($query->row['total'], 2, '.','');
    }

    public function getOrders($data = array())
    {

        $sql = "SELECT  * FROM `" . DB_PREFIX . "order` AS o LEFT JOIN `" . DB_PREFIX . "order_status` AS s ON o.order_status_id = s.order_status_id  ";
        if (isset($data['filter'])) {
            if (isset($data['filter']['order_status_id']) && (int)($data['filter']['order_status_id']) != 0 && $data['filter']['order_status_id'] != '') {
                $sql .= " WHERE o.order_status_id = " . (int)$data['filter']['order_status_id'];
            } else {
                $sql .= " WHERE o.order_status_id != 0 ";
            }
            if (isset($data['filter']['fio']) && $data['filter']['fio'] !== '' && $data['filter']['fio'] !== 'null' && $data['filter']['fio'] !== '0' && !ctype_digit($data['filter']['fio']) && intval($data['filter']['fio']) == 0) {
                $params = [];
                $newparam = explode(' ', $data['filter']['fio']);

                foreach ($newparam as $key => $value) {
                    if ($value == '') {
                        unset($newparam[$key]);
                    } else {
                        $params[] = $value;
                    }
                }

                $sql .= " AND ( o.firstname LIKE \"%" . $this->db->escape($params[0]) . "%\" OR o.lastname LIKE \"%" . $this->db->escape($params[0]) . "%\" OR o.payment_lastname LIKE \"%" . $this->db->escape($params[0]) . "%\" OR o.payment_firstname LIKE \"%" . $this->db->escape($params[0]) . "%\"";

                foreach ($params as $param) {
                    if ($param != $params[0]) {
                        $sql .= " OR o.firstname LIKE \"%" . $this->db->escape($params[0]) . "%\" OR o.lastname LIKE \"%" . $this->db->escape($param) . "%\" OR o.payment_lastname LIKE \"%" . $this->db->escape($param) . "%\" OR o.payment_firstname LIKE \"%" . $this->db->escape($param) . "%\"";
                    };
                }
                $sql .= " ) ";
            } elseif (isset($data['filter']['fio']) && $data['filter']['fio'] !== '' && $data['filter']['fio'] !== 'null' && $data['filter']['fio'] !== '0' && intval($data['filter']['fio']) !== 0 && (strlen(intval($data['filter']['fio'])) < 6)) {
                $sql .= ' AND';
                $order_id = (int)$data['filter']['fio'];

                $sql .= " ( order_id = " . $order_id . "  ) ";
            } elseif (isset($data['filter']['fio']) && $data['filter']['fio'] !== '' && $data['filter']['fio'] !== 'null' && $data['filter']['fio'] !== '0' && intval($data['filter']['fio']) !== 0) {
                $sql .= ' AND';
                $str = str_replace(' ', '%', $data['filter']['fio']);

                $sql .= " ( telephone LIKE '%" . $this->db->escape($str) . "%'  ) ";
            }
            if (isset($data['filter']['min_price']) && isset($data['filter']['max_price']) && $data['filter']['max_price'] != ''  && $data['filter']['min_price'] != 0) {
                $sql .= " AND o.total > " . (float)$data['filter']['min_price'] . " AND o.total <= " . (float)$data['filter']['max_price'];
            }
            if (isset($data['filter']['date_min']) && $data['filter']['date_min'] != '') {
                $date_min = date('y-m-d', strtotime($data['filter']['date_min']));
                $sql .= " AND DATE_FORMAT(o.date_added,'%y-%m-%d') >= '" . $date_min . "'";
            }
            if (isset($data['filter']['date_max']) && $data['filter']['date_max'] != '') {
                $date_max = date('y-m-d', strtotime($data['filter']['date_max']));
                $sql .= " AND DATE_FORMAT(o.date_added,'%y-%m-%d') <= '" . $date_max . "'";
            }


        } else {
            $sql .= " WHERE o.order_status_id != 0 ";
        }
        $sql .= " GROUP BY o.order_id ORDER BY o.order_id DESC";

        $total_sum = $this->db->query("SELECT sum(`total`) as `summa`, count(*) as `quantity` FROM `" . DB_PREFIX . "order` WHERE `" . DB_PREFIX . "order`.order_status_id != 0");
        $sum = $total_sum->rows[0]['summa'];
        $quantity = $total_sum->rows[0]['quantity'];

        $sql .= " LIMIT " . (int)$data['limit'] . " OFFSET " . (int)$data['page'];

        $query = $this->db->query($sql);
        $query->totalsumm=$sum;
        $query->quantity=$quantity;
        return $query;
    }


    public function getOrderById($id)
    {
        $query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "order` AS o LEFT JOIN `" . DB_PREFIX . "order_status` AS s ON o.order_status_id = s.order_status_id WHERE order_id = " . (int)$id . " GROUP BY o.order_id ORDER BY o.order_id");
        return $query->rows;
    }

    public function getOrderFindById($id)
    {
        $query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "order` AS o 
                LEFT JOIN `" . DB_PREFIX . "order_status` AS s ON o.order_status_id = s.order_status_id 
                WHERE o.order_id = " . (int)$id . " and o.order_status_id != 0 GROUP BY o.order_id ORDER BY o.order_id");
        return $query->row;
    }

    public function AddComment($orderID, $statusID, $comment = '', $inform = false)
    {
        $orderID = (int)$orderID;
        $statusID = (int)$statusID;
        $comment_sql = $this->db->escape($comment);
        $setStatus = $this->db->query("UPDATE `" . DB_PREFIX . "order` SET order_status_id = " . $statusID . " WHERE order_id = " . $orderID);
        if ($setStatus === true) {
            $getStatus = $this->db->query("SELECT name, date_added FROM `" . DB_PREFIX . "order_status` AS s LEFT JOIN `" . DB_PREFIX . "order` AS o ON o.order_status_id = s.order_status_id WHERE o.order_id = " . $orderID);
            $notify = ( $inform == 'true' ) ? 1 : 0;
            $this->db->query("INSERT INTO `" . DB_PREFIX . "order_history` (order_id, order_status_id, notify, comment, date_added)  VALUES (" . $orderID . ", " . $statusID . ", ".$notify.", \"" . $comment_sql . "\", NOW() ) ");

            $email = $this->db->query("SELECT o.email, o.store_name, o.firstname  FROM `" . DB_PREFIX . "order` AS o WHERE o.order_id = " . $orderID);
            if( $inform == 'true' ){
                $mail = new Mail();
                $mail->protocol = $this->config->get('config_mail_protocol');
                $mail->parameter = $this->config->get('config_mail_parameter');
                $mail->smtp_hostname = $this->config->get('config_mail_smtp_hostname');
                $mail->smtp_username = $this->config->get('config_mail_smtp_username');
                $mail->smtp_password = html_entity_decode($this->config->get('config_mail_smtp_password'), ENT_QUOTES, 'UTF-8');
                $mail->smtp_port = $this->config->get('config_mail_smtp_port');
                $mail->smtp_timeout = $this->config->get('config_mail_smtp_timeout');

                $mail->setTo($email->row['email']);
                $mail->setFrom($this->config->get('config_email'));
                $mail->setSender(html_entity_decode($email->row['store_name'], ENT_QUOTES, 'UTF-8'));
                $mail->setSubject(html_entity_decode($email->row['firstname'], ENT_QUOTES, 'UTF-8'));

                $data = $this->getTemplateForEmail( $orderID, $getStatus->row['name'], $comment , $inform );

                if (file_exists(DIR_TEMPLATE . $this->config->get('config_template') . '/template/mail/order.tpl')) {
                    $html = $this->load->view($this->config->get('config_template') . '/template/mail/order.tpl', $data);
                } else {
                    $html = $this->load->view('default/template/mail/order.tpl', $data);
                }

                $mail->setHtml($html);
                $mail->send();

            }
        }
        return $getStatus->row;

    }


    public function getTemplateForEmail( $orderID, $status,  $comment, $notify) {
        $order_id = $orderID;
        $order_info = $this->getOrder($order_id);

        // Load the language for any mails that might be required to be sent out
        $language = new Language($order_info['language_code']);
        $language->load($order_info['language_code']);
        $language->load('mail/order');


        // HTML Mail
        $data = array();

        $data['title'] = sprintf($language->get('text_new_subject'), $order_info['store_name'], $order_id);

        $data['text_greeting'] = sprintf($language->get('text_new_greeting'), $order_info['store_name']);
        $data['text_link'] = $language->get('text_new_link');
        $data['text_download'] = $language->get('text_new_download');
        $data['text_order_detail'] = $language->get('text_new_order_detail');
        $data['text_instruction'] = $language->get('text_new_instruction');
        $data['text_order_id'] = $language->get('text_new_order_id');
        $data['text_date_added'] = $language->get('text_new_date_added');
        $data['text_payment_method'] = $language->get('text_new_payment_method');
        $data['text_shipping_method'] = $language->get('text_new_shipping_method');
        $data['text_email'] = $language->get('text_new_email');
        $data['text_telephone'] = $language->get('text_new_telephone');
        $data['text_ip'] = $language->get('text_new_ip');
        $data['text_order_status'] = $language->get('text_new_order_status');
        $data['text_payment_address'] = $language->get('text_new_payment_address');
        $data['text_shipping_address'] = $language->get('text_new_shipping_address');
        $data['text_product'] = $language->get('text_new_product');
        $data['text_model'] = $language->get('text_new_model');
        $data['text_quantity'] = $language->get('text_new_quantity');
        $data['text_price'] = $language->get('text_new_price');
        $data['text_total'] = $language->get('text_new_total');
        $data['text_footer'] = $language->get('text_new_footer');

        $data['logo'] = $this->config->get('config_url') . 'image/' . $this->config->get('config_logo');
        $data['store_name'] = $order_info['store_name'];
        $data['store_url'] = $order_info['store_url'];
        $data['customer_id'] = $order_info['customer_id'];
        $data['link'] = $order_info['store_url'] . 'index.php?route=account/order/info&order_id=' . $order_id;

        $data['download'] = '';

        $data['order_id'] = $order_id;
        $data['date_added'] = date($language->get('date_format_short'), strtotime($order_info['date_added']));
        $data['payment_method'] = $order_info['payment_method'];
        $data['shipping_method'] = $order_info['shipping_method'];
        $data['email'] = $order_info['email'];
        $data['telephone'] = $order_info['telephone'];
        $data['ip'] = $order_info['ip'];
        $data['order_status'] = $status;

        if ($comment && $notify) {
            $data['comment'] = nl2br($comment);
        } else {
            $data['comment'] = '';
        }

        if ($order_info['payment_address_format']) {
            $format = $order_info['payment_address_format'];
        } else {
            $format = '{firstname} {lastname}' . "\n" . '{company}' . "\n" . '{address_1}' . "\n" . '{address_2}' . "\n" . '{city} {postcode}' . "\n" . '{zone}' . "\n" . '{country}';
        }

        $find = array(
            '{firstname}',
            '{lastname}',
            '{company}',
            '{address_1}',
            '{address_2}',
            '{city}',
            '{postcode}',
            '{zone}',
            '{zone_code}',
            '{country}'
        );

        $replace = array(
            'firstname' => $order_info['payment_firstname'],
            'lastname'  => $order_info['payment_lastname'],
            'company'   => $order_info['payment_company'],
            'address_1' => $order_info['payment_address_1'],
            'address_2' => $order_info['payment_address_2'],
            'city'      => $order_info['payment_city'],
            'postcode'  => $order_info['payment_postcode'],
            'zone'      => $order_info['payment_zone'],
            'zone_code' => $order_info['payment_zone_code'],
            'country'   => $order_info['payment_country']
        );

        $data['payment_address'] = str_replace(array("\r\n", "\r", "\n"), '<br />', preg_replace(array("/\s\s+/", "/\r\r+/", "/\n\n+/"), '<br />', trim(str_replace($find, $replace, $format))));

        if ($order_info['shipping_address_format']) {
            $format = $order_info['shipping_address_format'];
        } else {
            $format = '{firstname} {lastname}' . "\n" . '{company}' . "\n" . '{address_1}' . "\n" . '{address_2}' . "\n" . '{city} {postcode}' . "\n" . '{zone}' . "\n" . '{country}';
        }

        $find = array(
            '{firstname}',
            '{lastname}',
            '{company}',
            '{address_1}',
            '{address_2}',
            '{city}',
            '{postcode}',
            '{zone}',
            '{zone_code}',
            '{country}'
        );

        $replace = array(
            'firstname' => $order_info['shipping_firstname'],
            'lastname'  => $order_info['shipping_lastname'],
            'company'   => $order_info['shipping_company'],
            'address_1' => $order_info['shipping_address_1'],
            'address_2' => $order_info['shipping_address_2'],
            'city'      => $order_info['shipping_city'],
            'postcode'  => $order_info['shipping_postcode'],
            'zone'      => $order_info['shipping_zone'],
            'zone_code' => $order_info['shipping_zone_code'],
            'country'   => $order_info['shipping_country']
        );

        $data['shipping_address'] = str_replace(array("\r\n", "\r", "\n"), '<br />', preg_replace(array("/\s\s+/", "/\r\r+/", "/\n\n+/"), '<br />', trim(str_replace($find, $replace, $format))));

        $this->load->model('tool/upload');

        // Products
        $data['products'] = array();

        // Stock subtraction
        $order_product_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "order_product WHERE order_id = '" . (int)$order_id . "'");

        foreach ($order_product_query->rows as $order_product) {
            $this->db->query("UPDATE " . DB_PREFIX . "product SET quantity = (quantity - " . (int)$order_product['quantity'] . ") WHERE product_id = '" . (int)$order_product['product_id'] . "' AND subtract = '1'");

            $order_option_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "order_option WHERE order_id = '" . (int)$order_id . "' AND order_product_id = '" . (int)$order_product['order_product_id'] . "'");

            foreach ($order_option_query->rows as $option) {
                $this->db->query("UPDATE " . DB_PREFIX . "product_option_value SET quantity = (quantity - " . (int)$order_product['quantity'] . ") WHERE product_option_value_id = '" . (int)$option['product_option_value_id'] . "' AND subtract = '1'");
            }
        }

        foreach ($order_product_query->rows as $product) {
            $option_data = array();

            $order_option_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "order_option WHERE order_id = '" . (int)$order_id . "' AND order_product_id = '" . (int)$product['order_product_id'] . "'");

            foreach ($order_option_query->rows as $option) {
                if ($option['type'] != 'file') {
                    $value = $option['value'];
                } else {
                    $upload_info = $this->model_tool_upload->getUploadByCode($option['value']);

                    if ($upload_info) {
                        $value = $upload_info['name'];
                    } else {
                        $value = '';
                    }
                }

                $option_data[] = array(
                    'name'  => $option['name'],
                    'value' => (utf8_strlen($value) > 20 ? utf8_substr($value, 0, 20) . '..' : $value)
                );
            }

            $data['products'][] = array(
                'name'     => $product['name'],
                'model'    => $product['model'],
                'option'   => $option_data,
                'quantity' => $product['quantity'],
                'price'    => $this->currency->format($product['price'] + ($this->config->get('config_tax') ? $product['tax'] : 0), $order_info['currency_code'], $order_info['currency_value']),
                'total'    => $this->currency->format($product['total'] + ($this->config->get('config_tax') ? ($product['tax'] * $product['quantity']) : 0), $order_info['currency_code'], $order_info['currency_value'])
            );
        }

        // Vouchers
        $data['vouchers'] = array();

        $order_voucher_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "order_voucher WHERE order_id = '" . (int)$order_id . "'");

        foreach ($order_voucher_query->rows as $voucher) {
            $data['vouchers'][] = array(
                'description' => $voucher['description'],
                'amount'      => $this->currency->format($voucher['amount'], $order_info['currency_code'], $order_info['currency_value']),
            );
        }

        // Order Totals
        $data['totals'] = array();

        $order_total_query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "order_total` WHERE order_id = '" . (int)$order_id . "' ORDER BY sort_order ASC");

        foreach ($order_total_query->rows as $total) {
            $data['totals'][] = array(
                'title' => $total['title'],
                'text'  => $this->currency->format($total['value'], $order_info['currency_code'], $order_info['currency_value']),
            );
        }

        return $data;
    }

    public function getProducts($page)
    {
        $sql = "SELECT p.product_id";
        $sql .= " FROM `" . DB_PREFIX . "product` p";
        $sql .= " LEFT JOIN `" . DB_PREFIX . "product_description` pd ON (p.product_id = pd.product_id) LEFT JOIN `" . DB_PREFIX . "product_to_store` p2s ON (p.product_id = p2s.product_id) WHERE pd.language_id = '" . (int)$this->config->get('config_language_id') . "' AND p.status = '1' AND p.date_available <= NOW() AND p2s.store_id = '" . (int)$this->config->get('config_store_id') . "'";
        $sql .= " GROUP BY p.product_id";
        $sql .= " ORDER BY p.product_id ASC";
        $sql .= " LIMIT 5 OFFSET " . (int)$page;
        $query = $this->db->query($sql);
        $this->load->model('catalog/product');
        foreach ($query->rows as $result) {
            $product_data[$result['product_id']] = $this->model_catalog_product->getProduct($result['product_id']);
        }
        return $product_data;

    }

    public function checkLogin($username, $password)
    {
        $query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "user` WHERE username = '" . $this->db->escape($username) . "' AND (password = SHA1(CONCAT(salt, SHA1(CONCAT(salt, SHA1('" . $this->db->escape(htmlspecialchars($password, ENT_QUOTES)) . "'))))) OR password = '" . $this->db->escape(md5($password)) . "') AND status = '1'");

        return $query->row;
    }

    const LOGIN_MAX_ACCOUNT = 5;
    const LOGIN_MAX_IP = 20;
    const LOGIN_WINDOW = 900;
    const PAIRING_MAX_IP = 10; // pairing-code attempts per client IP per LOGIN_WINDOW

    /**
     * Login attempt limit: failed-or-not attempts are counted per account name (hashed, so unknown names lock the same way
     * and existence is not leaked) and per client IP in a sliding window (5 / 20 / 15 min). The attempt is recorded BEFORE the
     * password is checked and re-counted by row id, so parallel requests cannot all slip through. Returns the seconds to wait
     * (0 = go ahead; call loginSucceeded() after a correct password).
     */
    public function loginBegin($username, $ip)
    {
        $t = DB_PREFIX . "mob_api_login_attempts";
        $this->db->query("CREATE TABLE IF NOT EXISTS `" . $t . "` (`id` INT NOT NULL AUTO_INCREMENT, `login_hash` CHAR(64) NOT NULL, `ip` VARCHAR(45) NOT NULL, `attempted` INT UNSIGNED NOT NULL, PRIMARY KEY (`id`), KEY `login_hash` (`login_hash`, `attempted`), KEY `ip` (`ip`, `attempted`)) ENGINE=InnoDB DEFAULT CHARSET=utf8");
        $now = time();
        $since = $now - self::LOGIN_WINDOW;
        $key = $this->loginKey($username);
        $ip = substr((string)$ip, 0, 45);
        $this->db->query("DELETE FROM `" . $t . "` WHERE `attempted` < " . (int)$since);
        $this->db->query("INSERT INTO `" . $t . "` SET `login_hash` = '" . $this->db->escape($key) . "', `ip` = '" . $this->db->escape($ip) . "', `attempted` = " . (int)$now);
        $id = (int)$this->db->getLastId();
        $retry = 0;
        $checks = array(array('login_hash', $key, self::LOGIN_MAX_ACCOUNT), array('ip', $ip, self::LOGIN_MAX_IP));
        foreach ($checks as $c) {
            $rows = $this->db->query("SELECT `attempted` FROM `" . $t . "` WHERE `" . $c[0] . "` = '" . $this->db->escape($c[1]) . "' AND `attempted` >= " . (int)$since . " AND `id` <= " . $id . " ORDER BY `id` ASC")->rows;
            if (count($rows) > $c[2]) {
                // locked until enough of the earlier rows leave the window
                $retry = max($retry, 1, (int)$rows[count($rows) - $c[2] - 1]['attempted'] + self::LOGIN_WINDOW - $now);
            }
        }
        if ($retry > 0) {
            $this->db->query("DELETE FROM `" . $t . "` WHERE `id` = " . $id); // a locked attempt must not extend the lock
        }
        return max(0, $retry);
    }

    /** A correct password clears the account's counter (the per-IP counter keeps it). */
    public function loginSucceeded($username)
    {
        $this->db->query("DELETE FROM `" . DB_PREFIX . "mob_api_login_attempts` WHERE `login_hash` = '" . $this->db->escape($this->loginKey($username)) . "'");
    }

    /** Key of the account being tried: the matched user_id (the DB collation folds case / accents, so 'admin' and 'ádmin' share one budget) or a hash of the name when no such user exists. */
    private function loginKey($username)
    {
        $username = trim((string)$username);
        $row = $this->db->query("SELECT `user_id` FROM `" . DB_PREFIX . "user` WHERE `username` = '" . $this->db->escape($username) . "' LIMIT 1")->row;
        if ($row) {
            return hash('sha256', 'u' . (int)$row['user_id']);
        }
        return hash('sha256', 'n' . (function_exists('mb_strtolower') ? mb_strtolower($username, 'UTF-8') : strtolower($username)));
    }

    /** Token lifetime in days (sliding). */
    public function tokenTtlDays()
    {
        return 30;
    }

    /**
     * Idempotent migration of user_token_mob_api: expires_at + pw_fp (fingerprint of the admin's password hash).
     * Tokens that already exist get an expiry of now + TTL (not invalidated) and the current password fingerprint.
     */
    public function ensureTokenSchema()
    {
        $t = DB_PREFIX . "user_token_mob_api";
        $have = "SHOW COLUMNS FROM `" . $t . "` WHERE `Field` IN ('expires_at', 'pw_fp', 'device_name', 'created_at', 'last_used_at')";
        if ($this->db->query($have)->num_rows >= 5) {
            return;
        }
        // one request migrates, parallel first requests wait and then see the columns
        $this->db->query("SELECT GET_LOCK('apimodule_token_schema', 10)");
        if ($this->db->query($have)->num_rows < 5) {
            foreach (array('device_name' => 'VARCHAR(100) NULL', 'created_at' => 'DATETIME NULL', 'last_used_at' => 'DATETIME NULL') as $col => $def) {
                if (!$this->db->query("SHOW COLUMNS FROM `" . $t . "` LIKE '" . $col . "'")->num_rows) {
                    $this->db->query("ALTER TABLE `" . $t . "` ADD COLUMN `" . $col . "` " . $def);
                }
            }
            // pw_fp first and expires_at last: the fast path above only passes once both exist, and the placeholder expiry keeps live tokens valid until the backfill ran
            if (!$this->db->query("SHOW COLUMNS FROM `" . $t . "` LIKE 'pw_fp'")->num_rows) {
                $this->db->query("ALTER TABLE `" . $t . "` ADD COLUMN `pw_fp` CHAR(64) NULL");
            }
            $this->db->query("UPDATE `" . $t . "` t JOIN `" . DB_PREFIX . "user` u ON u.`user_id` = t.`user_id` SET t.`pw_fp` = SHA2(u.`password`, 256) WHERE t.`pw_fp` IS NULL");
            if (!$this->db->query("SHOW COLUMNS FROM `" . $t . "` LIKE 'expires_at'")->num_rows) {
                $this->db->query("ALTER TABLE `" . $t . "` ADD COLUMN `expires_at` DATETIME NOT NULL DEFAULT '2099-12-31 00:00:00'");
                // tokens from before this migration are md5(mt_rand()) values that the old login SQL injection could hand out: drop them, the app logs in again on token_invalid
                $this->db->query("DELETE FROM `" . $t . "` WHERE `expires_at` = '2099-12-31 00:00:00'");
            }
        }
        $this->db->query("SELECT RELEASE_LOCK('apimodule_token_schema')");
    }

    /** Reuses the user's live token (and slides its expiry) or mints a new random one. Returns the token string. */
    public function issueToken($user_id)
    {
        $this->ensureTokenSchema();
        $t = DB_PREFIX . "user_token_mob_api";
        $u = DB_PREFIX . "user";
        $uid = (int)$user_id;
        $this->db->query("DELETE t FROM `" . $t . "` t LEFT JOIN `" . $u . "` u ON u.`user_id` = t.`user_id` WHERE t.`user_id` = " . $uid . " AND (t.`expires_at` IS NULL OR t.`expires_at` < NOW() OR t.`pw_fp` IS NULL OR t.`pw_fp` <> SHA2(u.`password`, 256))");
        $row = $this->db->query("SELECT `id`, `token` FROM `" . $t . "` WHERE `user_id` = " . $uid . " AND `device_name` IS NULL ORDER BY `id` DESC LIMIT 1")->row; // paired-device tokens are never handed to a password login
        if ($row) {
            $this->db->query("UPDATE `" . $t . "` SET `expires_at` = NOW() + INTERVAL " . $this->tokenTtlDays() . " DAY WHERE `id` = " . (int)$row['id']);
            return $row['token'];
        }
        $token = bin2hex((function_exists('random_bytes') ? random_bytes(16) : openssl_random_pseudo_bytes(16)));
        $this->db->query("INSERT INTO `" . $t . "` (`user_id`, `token`, `expires_at`, `pw_fp`) SELECT `user_id`, '" . $this->db->escape($token) . "', NOW() + INTERVAL " . $this->tokenTtlDays() . " DAY, SHA2(`password`, 256) FROM `" . $u . "` WHERE `user_id` = " . $uid);
        return $token;
    }

    /** user_group.permission is JSON in newer 2.x and serialize() in older ones. */
    private function decodePermission($raw)
    {
        $perm = json_decode((string)$raw, true);
        if (!is_array($perm)) {
            $perm = PHP_VERSION_ID >= 70000 ? @unserialize((string)$raw, array('allowed_classes' => false)) : @unserialize((string)$raw);
        }
        return is_array($perm) ? $perm : null;
    }

    /**
     * Checks a presented token. Returns ['ok' => true, 'user_id' => n] or ['ok' => false, 'http' => ..., 'code' => ..., 'error' => ...].
     * $modify: OpenCart permission route (e.g. 'catalog/product') the user must hold under "modify"; $access: route the user must hold under "access" (read endpoints); '' = not checked.
     */
    public function authenticateToken($given, $modify = '', $access = '')
    {
        $given = is_string($given) ? $given : '';
        if ($given === '') {
            return array('ok' => false, 'http' => 401, 'code' => 'unauthorized', 'error' => 'You need to be logged!');
        }
        $this->ensureTokenSchema();
        $t = DB_PREFIX . "user_token_mob_api";
        $row = $this->db->query("SELECT t.`id`, t.`token`, t.`user_id`, (t.`expires_at` IS NULL OR t.`expires_at` < NOW()) AS expired, (t.`pw_fp` IS NULL OR t.`pw_fp` <> SHA2(u.`password`, 256)) AS pw_changed, u.`user_id` AS u_id, u.`status`, u.`user_group_id` FROM `" . $t . "` t LEFT JOIN `" . DB_PREFIX . "user` u ON u.`user_id` = t.`user_id` WHERE t.`token` = '" . $this->db->escape($given) . "' LIMIT 1")->row;
        // the SQL match is case-insensitive and ignores trailing spaces; the strict comparison is the real check
        $same = $row && (function_exists('hash_equals') ? hash_equals((string)$row['token'], $given) : (string)$row['token'] === $given);
        if (!$same) {
            return array('ok' => false, 'http' => 401, 'code' => 'token_invalid', 'error' => 'Your token is no longer relevant!');
        }
        if ($row['expired']) {
            $this->db->query("DELETE FROM `" . $t . "` WHERE `id` = " . (int)$row['id']);
            return array('ok' => false, 'http' => 401, 'code' => 'token_expired', 'error' => 'Your token has expired, log in again.');
        }
        if (!$row['u_id'] || !$row['status'] || $row['pw_changed']) {
            $this->db->query("DELETE FROM `" . $t . "` WHERE `id` = " . (int)$row['id']);
            return array('ok' => false, 'http' => 401, 'code' => 'token_revoked', 'error' => 'Your token was revoked, log in again.');
        }
        if ($modify !== '' || $access !== '') {
            $g = $this->db->query("SELECT `permission` FROM `" . DB_PREFIX . "user_group` WHERE `user_group_id` = " . (int)$row['user_group_id'])->row;
            $perm = $g ? $this->decodePermission($g['permission']) : null;
            if ($access !== '' && (!$perm || empty($perm['access']) || !in_array($access, $perm['access'], true))) {
                return array('ok' => false, 'http' => 403, 'code' => 'forbidden', 'error' => 'You have no permission to view this (' . $access . ').');
            }
            if ($modify !== '' && (!$perm || empty($perm['modify']) || !in_array($modify, $perm['modify'], true))) {
                return array('ok' => false, 'http' => 403, 'code' => 'forbidden', 'error' => 'You have no permission to modify this (' . $modify . ').');
            }
        }
        $this->db->query("UPDATE `" . $t . "` SET `expires_at` = NOW() + INTERVAL " . $this->tokenTtlDays() . " DAY, `last_used_at` = NOW() WHERE `id` = " . (int)$row['id']);
        return array('ok' => true, 'user_id' => (int)$row['user_id']);
    }


    /**
     * Mobile pairing. The admin page creates a short-lived one-time code (stored as sha256, 10 minutes); the app exchanges it
     * for its own long-lived token row (device_name set, listed and revocable in the admin page).
     * Returns ['ok' => true, 'token' => ...] or ['ok' => false, 'code' => pairing_invalid|pairing_expired|pairing_used|too_many_attempts, 'retry' => seconds].
     */
    public function exchangePairingCode($code, $ip, $device = '')
    {
        $this->ensureTokenSchema();
        $p = DB_PREFIX . "mob_api_pairing";
        $a = DB_PREFIX . "mob_api_login_attempts";
        $this->db->query("CREATE TABLE IF NOT EXISTS `" . $p . "` (`id` INT NOT NULL AUTO_INCREMENT, `code_hash` CHAR(64) NOT NULL, `user_id` INT NOT NULL, `device_name` VARCHAR(100) NOT NULL DEFAULT '', `created_at` DATETIME NOT NULL, `expires_at` DATETIME NOT NULL, `used_at` DATETIME NULL, PRIMARY KEY (`id`), UNIQUE KEY `code_hash` (`code_hash`)) ENGINE=InnoDB DEFAULT CHARSET=utf8");
        $this->db->query("CREATE TABLE IF NOT EXISTS `" . $a . "` (`id` INT NOT NULL AUTO_INCREMENT, `login_hash` CHAR(64) NOT NULL, `ip` VARCHAR(45) NOT NULL, `attempted` INT UNSIGNED NOT NULL, PRIMARY KEY (`id`), KEY `login_hash` (`login_hash`, `attempted`), KEY `ip` (`ip`, `attempted`)) ENGINE=InnoDB DEFAULT CHARSET=utf8");
        // rate limit: every attempt counts, per client IP (ip column left empty so the login budget is untouched)
        $now = time();
        $since = $now - self::LOGIN_WINDOW;
        $key = hash('sha256', 'pair|' . substr((string)$ip, 0, 45));
        $this->db->query("DELETE FROM `" . $a . "` WHERE `attempted` < " . (int)$since);
        $this->db->query("INSERT INTO `" . $a . "` SET `login_hash` = '" . $this->db->escape($key) . "', `ip` = '', `attempted` = " . (int)$now);
        $id = (int)$this->db->getLastId();
        $rows = $this->db->query("SELECT `attempted` FROM `" . $a . "` WHERE `login_hash` = '" . $this->db->escape($key) . "' AND `attempted` >= " . (int)$since . " AND `id` <= " . $id . " ORDER BY `id` ASC")->rows;
        if (count($rows) > self::PAIRING_MAX_IP) {
            $this->db->query("DELETE FROM `" . $a . "` WHERE `id` = " . $id);
            return array('ok' => false, 'code' => 'too_many_attempts', 'retry' => max(1, (int)$rows[count($rows) - self::PAIRING_MAX_IP - 1]['attempted'] + self::LOGIN_WINDOW - $now));
        }
        $this->db->query("DELETE FROM `" . $p . "` WHERE `expires_at` < NOW() - INTERVAL 1 DAY");
        $hash = hash('sha256', strtoupper(trim((string)$code)));
        // single use: only one request can flip used_at from NULL
        $this->db->query("UPDATE `" . $p . "` SET `used_at` = NOW() WHERE `code_hash` = '" . $this->db->escape($hash) . "' AND `used_at` IS NULL AND `expires_at` >= NOW()");
        $won = $this->db->countAffected();
        $row = $this->db->query("SELECT `id`, `user_id`, `device_name`, `used_at`, (`expires_at` < NOW()) AS expired FROM `" . $p . "` WHERE `code_hash` = '" . $this->db->escape($hash) . "' LIMIT 1")->row;
        if (!$row) {
            return array('ok' => false, 'code' => 'pairing_invalid');
        }
        if (!$won) {
            return array('ok' => false, 'code' => $row['used_at'] !== null ? 'pairing_used' : 'pairing_expired');
        }
        $device = trim((string)$device) !== '' ? $device : $row['device_name'];
        $device = preg_replace('/[\x00-\x1f\x7f]+/', ' ', (string)$device); // no control characters (log lines, admin list)
        $device = function_exists('mb_substr') ? mb_substr(trim((string)$device), 0, 100, 'UTF-8') : substr(trim((string)$device), 0, 100);
        if ($device === '') {
            $device = 'Mobile device';
        }
        $token = bin2hex((function_exists('random_bytes') ? random_bytes(16) : openssl_random_pseudo_bytes(16)));
        $t = DB_PREFIX . "user_token_mob_api";
        $this->db->query("INSERT INTO `" . $t . "` (`user_id`, `token`, `expires_at`, `pw_fp`, `device_name`, `created_at`) SELECT `user_id`, '" . $this->db->escape($token) . "', NOW() + INTERVAL " . $this->tokenTtlDays() . " DAY, SHA2(`password`, 256), '" . $this->db->escape($device) . "', NOW() FROM `" . DB_PREFIX . "user` WHERE `user_id` = " . (int)$row['user_id'] . " AND `status` = 1");
        if (!$this->db->countAffected()) {
            return array('ok' => false, 'code' => 'pairing_invalid'); // the admin was disabled or deleted after creating the code
        }
        return array('ok' => true, 'token' => $token, 'user_id' => (int)$row['user_id'], 'device' => $device);
    }

    public function getOrderProducts($id)
    {
        $query = $this->db->query(
            "SELECT p.image, "
            ."p.product_id, "
            ."p.tax_class_id, "
            ."op.order_id, "
            ."op.model, "
            ."op.quantity, "
            ."op.price, "
            ."p.price AS old_price, "
            ."op.name, "
            ."o.store_url, "
            ."o.total, "
            ."o.currency_code, "
            ."ot.code, "
            ."ot.value, "
            ."("
            ."SELECT price "
            ."FROM " . DB_PREFIX . "product_discount pd2 "
            ."WHERE pd2.product_id = p.product_id "
            ."AND ("
            ."pd2.customer_group_id = " . (int) $this->config->get('config_customer_group_id') . " "
            ."OR pd2.customer_group_id = o.customer_group_id"
            .") "
            ."AND pd2.quantity <= op.quantity "
            ."AND ("
            ."(pd2.date_start = '0000-00-00' OR pd2.date_start < o.date_added) "
            ."AND (pd2.date_end = '0000-00-00' OR pd2.date_end > o.date_added)"
            .") "
            ."ORDER BY (pd2.customer_group_id = o.customer_group_id) DESC, pd2.priority ASC, pd2.price ASC "
            ."LIMIT 1"
            .") AS discount, "
            ."("
            ."SELECT price "
            ."FROM " . DB_PREFIX . "product_special ps "
            ."WHERE ps.product_id = p.product_id "
            ."AND ("
            ."ps.customer_group_id = " . (int) $this->config->get('config_customer_group_id') . " "
            ."OR ps.customer_group_id = o.customer_group_id"
            .") "
            ."AND ("
            ."(ps.date_start = '0000-00-00' OR ps.date_start < o.date_added) "
            ."AND (ps.date_end = '0000-00-00' OR ps.date_end > o.date_added)"
            .") "
            ."ORDER BY (ps.customer_group_id = o.customer_group_id) DESC, ps.priority ASC, ps.price ASC "
            ."LIMIT 1"
            .") AS special "
            ."FROM `" . DB_PREFIX . "order_product` AS op "
            ."INNER JOIN `" . DB_PREFIX . "product` AS p ON (p.product_id = op.product_id) "
            ."INNER JOIN `" . DB_PREFIX . "order` AS o ON (o.order_id = op.order_id) "
            ."INNER JOIN `" . DB_PREFIX . "order_total` AS ot ON (ot.order_id = op.order_id) "
            ."WHERE op.order_id = " . (int) $id
        );

//        var_dump($query);
//        die();
        return $query->rows;
    }


    public function getProductDiscount($id, $quantity)
    {

        $query = $this->db->query("SELECT price FROM `" . DB_PREFIX . "product_discount` AS pd2 WHERE pd2.product_id = " . (int)$id . " AND pd2.quantity <= " . (int)$quantity . " AND pd2.date_start < NOW() AND pd2.date_end > NOW() LIMIT 1");

        return $query->row;
    }

    public function getOrderHistory($id)
    {
        $query = $this->db->query("SELECT  * FROM `" . DB_PREFIX . "order_history` h  LEFT JOIN `" . DB_PREFIX . "order_status` s ON h.order_status_id = s.order_status_id WHERE h.order_id = ". (int)$id ." AND s.name IS NOT NULL GROUP BY h.date_added ORDER BY h.date_added DESC  ");

        return $query->rows;
    }

    public function OrderStatusList()
    {
        $query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "order_status` WHERE language_id = '" . (int)$this->config->get('config_language_id') . "'");

        return $query->rows;
    }

    public function ChangeOrderDelivery($address, $city, $order_id)
    {

        $sql = "UPDATE `" . DB_PREFIX . "order` SET shipping_address_1 = \"" . $this->db->escape($address) . "\" ";
        if ($city !== false) {
            $sql .= " , shipping_city = \"" . $this->db->escape($city) . "\" WHERE order_id = " . (int)$order_id;
        } else {
            $sql .= " WHERE order_id = " . (int)$order_id;
        }

        $setStatus = $this->db->query($sql);

        return $setStatus;
    }


    public function getTotalSales($data = array())
    {
        $sql = "SELECT SUM(total) AS total FROM `" . DB_PREFIX . "order` WHERE order_status_id > '0'";

        if (!empty($data['this_year'])) {
            $sql .= " AND DATE_FORMAT(date_added,'%Y') = DATE_FORMAT(NOW(),'%Y')";
        }

        $query = $this->db->query($sql);

        return $query->row['total'];
    }

    public function getTotalOrders($data = array())
    {
        if (isset($data['filter'])) {
            $sql = "SELECT date_added FROM `" . DB_PREFIX . "order` WHERE order_status_id > '0'";

            if ($data['filter'] == 'day') {
                $sql .= " AND DATE(date_added) = DATE(NOW())";
            } elseif ($data['filter'] == 'week') {
                $date_start = strtotime('-' . date('w') . ' days');
                $sql .= "AND DATE(date_added) >= DATE('" . $this->db->escape(date('Y-m-d', $date_start)) . "') ";

            } elseif ($data['filter'] == 'month') {
                $sql .= "AND DATE(date_added) >= '" . $this->db->escape(date('Y') . '-' . date('m') . '-1') . "' ";

            } elseif ($data['filter'] == 'year') {
                $sql .= "AND YEAR(date_added) = YEAR(NOW())";
            } else {
                return false;
            }
        } else {
            $sql = "SELECT COUNT(*) FROM `" . DB_PREFIX . "order` WHERE order_status_id > '0'";
        }

        $query = $this->db->query($sql);

        return $query->rows;
    }

    public function getTotalCustomers($data = array())
    {

        if (isset($data['filter'])) {
            $sql = "SELECT date_added FROM `" . DB_PREFIX . "customer` ";
            if ($data['filter'] == 'day') {
                $sql .= " WHERE DATE(date_added) = DATE(NOW())";
            } elseif ($data['filter'] == 'week') {
                $date_start = strtotime('-' . date('w') . ' days');
                $sql .= "WHERE DATE(date_added) >= DATE('" . $this->db->escape(date('Y-m-d', $date_start)) . "') ";
            } elseif ($data['filter'] == 'month') {
                $sql .= "WHERE DATE(date_added) >= '" . $this->db->escape(date('Y') . '-' . date('m') . '-1') . "' ";
            } elseif ($data['filter'] == 'year') {
                $sql .= "WHERE YEAR(date_added) = YEAR(NOW()) ";
            } else {
                return false;
            }
        } else {
            $sql = "SELECT COUNT(*) FROM `" . DB_PREFIX . "customer` ";
        }

        $query = $this->db->query($sql);

        return $query->rows;
    }
    public function getClients($data = array())
    {

        $sql = "SELECT  SUM(o.total) sum, COUNT(o.total) quantity, c.firstname, c.lastname, c.date_added, c.customer_id FROM `" . DB_PREFIX . "customer` AS c LEFT JOIN `" . DB_PREFIX . "order` AS o ON c.customer_id = o.customer_id  WHERE c.customer_id != 0 ";

        if (isset($data['fio']) && $data['fio'] != '') {
            $params = [];
            $newparam = explode(' ', $data['fio']);

            foreach ($newparam as $key => $value) {
                if ($value == '') {
                    unset($newparam[$key]);
                } else {
                    $params[] = $value;
                }
            }

            $sql .= " AND ( c.firstname LIKE \"%" . $this->db->escape($params[0]) . "%\" OR c.lastname LIKE \"%" . $this->db->escape($params[0]) . "%\" ";

            foreach ($params as $param) {
                if ($param != $params[0]) {
                    $sql .= " OR c.firstname LIKE \"%" . $this->db->escape($params[0]) . "%\" OR  c.lastname LIKE \"%" . $this->db->escape($param) . "%\" ";
                };
            }
            $sql .= " ) ";
        }
        $sql .= " group by c.customer_id";

        if(isset($data['order']) && $data['order'] != ''){
            $sql .= " ORDER BY " . (in_array($data['order'], array('date_added', 'sum', 'quantity', 'firstname', 'lastname', 'customer_id'), true) ? $data['order'] : 'date_added') . " DESC";
        }


        $sql .= " LIMIT " . (int)$data['limit'] . " OFFSET " . (int)$data['page'];

        $query = $this->db->query($sql);

        return $query->rows;
    }

    public function getClientInfo ($id)
    {

        $sql = "SELECT  SUM(o.total) sum, COUNT(o.total) quantity, c.firstname, c.lastname, c.date_added, c.customer_id, c.email, c.telephone FROM `" . DB_PREFIX . "customer` AS c LEFT JOIN `" . DB_PREFIX . "order` AS o ON c.customer_id = o.customer_id ";

        $id = (int)$id;
        $sql .= "  WHERE c.customer_id = ".$id ;
        $sql .= " group by c.customer_id";

        $completed = $this->db->query("SELECT  COUNT(o.total) completed  FROM `" . DB_PREFIX . "order` AS o LEFT JOIN `" . DB_PREFIX . "customer` AS c ON c.customer_id = o.customer_id WHERE c.customer_id = ". $id ." AND o.order_status_id = 5 group by c.customer_id");

        $cancelled = $this->db->query("SELECT  COUNT(o.total) cancelled FROM `" . DB_PREFIX . "order` AS o LEFT JOIN `" . DB_PREFIX . "customer` AS c ON c.customer_id = o.customer_id WHERE c.customer_id = ". $id ." AND o.order_status_id = 7 group by c.customer_id");

        $query = $this->db->query($sql);
        if (isset($completed->row['completed']) && $completed->row['completed'] != '') {
            $query->row['completed'] = $completed->row['completed'];
        }else{
            $query->row['completed'] = '0';
        }
        if (isset($cancelled->row['cancelled']) && $cancelled->row['cancelled'] != '') {
            $query->row['cancelled'] = $cancelled->row['cancelled'];
        }else{
            $query->row['cancelled'] = '0';
        }

        return $query->row;
    }

    public function getClientOrders($id, $sort)
    {
        $id = (int)$id;

        if ($sort != 'cancelled' && $sort != 'completed'){
            $sql = "SELECT o.order_id, o.total, o.date_added, os.name FROM `" . DB_PREFIX . "order` AS o LEFT JOIN `" . DB_PREFIX . "order_status` AS os ON o.order_status_id = os.order_status_id WHERE o.customer_id = " . $id;
            $sql .= " GROUP BY o.order_id ORDER BY " . (in_array($sort, array('date_added', 'total'), true) ? $sort : 'date_added') . " DESC";
            $query = $this->db->query($sql);
        }elseif($sort == 'cancelled'){
            $sql = "SELECT o.order_id, o.total, o.date_added, os.name FROM `" . DB_PREFIX . "order` AS o LEFT JOIN `" . DB_PREFIX . "order_status` AS os ON o.order_status_id = os.order_status_id WHERE o.customer_id = " . $id . " AND  os.order_status_id != 7";
            $sql .= " GROUP BY o.order_id ORDER BY o.date_added DESC";
            $query = $this->db->query("SELECT o.order_id, o.total, o.date_added, os.name FROM `" . DB_PREFIX . "order` AS o LEFT JOIN `" . DB_PREFIX . "order_status` AS os ON o.order_status_id = os.order_status_id WHERE o.customer_id = " . $id . " AND  os.order_status_id = 7 GROUP BY o.order_id ORDER BY o.date_added DESC");
            $cancelled = $this->db->query($sql);
            foreach ($cancelled->rows as $value){
                $query->rows[] = $value;
            }
        }elseif($sort == 'completed'){
            $sql = "SELECT o.order_id, o.total, o.date_added, os.name FROM `" . DB_PREFIX . "order` AS o LEFT JOIN `" . DB_PREFIX . "order_status` AS os ON o.order_status_id = os.order_status_id WHERE o.customer_id = " . $id . " AND  os.order_status_id != 5";
            $sql .= " GROUP BY o.order_id ORDER BY o.date_added DESC";
            $query = $this->db->query("SELECT o.order_id, o.total, o.date_added, os.name FROM `" . DB_PREFIX . "order` AS o LEFT JOIN `" . DB_PREFIX . "order_status` AS os ON o.order_status_id = os.order_status_id WHERE o.customer_id = " . $id . " AND  os.order_status_id = 5 GROUP BY o.order_id ORDER BY o.date_added DESC");
            $cancelled = $this->db->query($sql);
            foreach ($cancelled->rows as $value){
                $query->rows[] = $value;
            }
        }



        return $query->rows;
    }

    public function getProductsList ($page, $limit, $name = '')
    {
        $sql = "SELECT p.product_id, p.model, p.quantity, p.image, p.price, pd.name, p.tax_class_id 
                    FROM `" . DB_PREFIX . "product` AS p 
                    LEFT JOIN `" . DB_PREFIX . "product_description` pd ON p.product_id = pd.product_id 
                    WHERE pd.language_id = '" . (int)$this->config->get('config_language_id') . "'" ;
        if($name != ''){
            $sql .= " AND (pd.name LIKE \"%" . $this->db->escape($name) . "%\" OR p.model LIKE \"%" . $this->db->escape($name) . "%\")";
        }
        $sql .= " LIMIT " . (int)$limit . " OFFSET " . (int)$page;

        $query = $this->db->query($sql);

        return $query->rows;
    }

    public function getProductsByID ($id)
    {
        $sql = "SELECT p.product_id, p.model, p.quantity,  p.price, pd.name, p.tax_class_id,
                        pd.description, p.sku, p.status,
                         ss.name stock_status_name 
                FROM `" . DB_PREFIX . "product` AS p 
                LEFT JOIN `" . DB_PREFIX . "product_description` pd ON p.product_id = pd.product_id 
                LEFT JOIN `" . DB_PREFIX . "stock_status` ss ON p.stock_status_id = ss.stock_status_id 
                WHERE pd.language_id = '" . (int)$this->config->get('config_language_id') . "' AND p.product_id = ". (int)$id ;

        $query = $this->db->query($sql);

        return $query->row;
    }

    public function getProductOptionsByID ($id)
    {
        $product_option_data = array();

        $product_option_query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "product_option` po LEFT JOIN `" . DB_PREFIX . "option` o ON (po.option_id = o.option_id) LEFT JOIN `" . DB_PREFIX . "option_description` od ON (o.option_id = od.option_id) WHERE po.product_id = '" . (int)$id . "' AND od.language_id = '" . (int)$this->config->get('config_language_id') . "'");

        foreach ($product_option_query->rows as $product_option) {
            $product_option_value_data = array();

            $product_option_value_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "product_option_value WHERE product_option_id = '" . (int)$product_option['product_option_id'] . "'");

            foreach ($product_option_value_query->rows as $product_option_value) {
                $product_option_value_data[] = array(
                    'product_option_value_id' => $product_option_value['product_option_value_id'],
                    'option_value_id'         => $product_option_value['option_value_id'],
                    'quantity'                => $product_option_value['quantity'],
                    'subtract'                => $product_option_value['subtract'],
                    'price'                   => $product_option_value['price'],
                    'price_prefix'            => $product_option_value['price_prefix'],
                    'points'                  => $product_option_value['points'],
                    'points_prefix'           => $product_option_value['points_prefix'],
                    'weight'                  => $product_option_value['weight'],
                    'weight_prefix'           => $product_option_value['weight_prefix']
                );
            }

            $product_option_data[] = array(
                'product_option_id'    => $product_option['product_option_id'],
                'product_option_value' => $product_option_value_data,
                'option_id'            => $product_option['option_id'],
                'name'                 => $product_option['name'],
                'type'                 => $product_option['type'],
                'value'                => $product_option['value'],
                'required'             => $product_option['required']
            );
        }

        return $product_option_data;
    }

    public function getProductImages($product_id) {

        $main_image = $this->db->query("SELECT p.image, pd.description FROM `" . DB_PREFIX . "product` p 
                                        LEFT JOIN `" . DB_PREFIX . "product_description` pd ON p.product_id = pd.product_id 
                                        WHERE p.product_id = '" . (int)$product_id . "' AND pd.language_id = '" . (int)$this->config->get('config_language_id') . "'");
        $all_images = $this->db->query("SELECT * FROM `" . DB_PREFIX . "product_image` WHERE product_id = '" . (int)$product_id . "' ORDER BY sort_order ASC");

        $response['description'] = $main_image->row['description'];
        $all_images->rows[] = ['product_image_id' => -1, 'image' => $main_image->row['image']];
        $response['images'] = array_reverse($all_images->rows);

        return $response;
    }

    public function getDefaultCurrency(){
        $sql = "SELECT c.value code FROM `" . DB_PREFIX . "setting` c WHERE  c.key = 'config_currency'";
        $query = $this->db->query($sql);
        return $query->row['code'];
    }

    // public function setUserDeviceToken($user_id, $token,$os_type){
    //     $sql = "INSERT INTO `" . DB_PREFIX . "user_device_mob_api` (user_id, device_token,os_type) 
    //             VALUES (" . $user_id . ",'" . $token . "','" . $os_type . "') ";
    //     $this->db->query($sql);
    //     return;
    // }
    // public function getUserDevices(){
    //     $sql = "SELECT device_token,os_type FROM `" . DB_PREFIX . "user_device_mob_api`  ";
    //     $query = $this->db->query($sql);
    //     return $query->rows;
    // }
    // public function deleteUserDeviceToken($token){
    //     $sql = "DELETE FROM `" . DB_PREFIX . "user_device_mob_api`  WHERE  device_token = '". $token."'";
    //     $query = $this->db->query($sql);
    //     $sql = "SELECT * FROM `" . DB_PREFIX . "user_device_mob_api` WHERE device_token = '". $token ."';";
    //     $query = $this->db->query($sql);
    //     return $query->rows;
    // }
    // public function findUserToken($token){
    //     $sql = "SELECT *  FROM " . DB_PREFIX . "user_device_mob_api WHERE device_token = '".$token."' ";
    //     $query = $this->db->query($sql);
    //     return $query->rows;
    // }

    // public function updateUserDeviceToken($old, $new){
    //     $sql = "UPDATE `" . DB_PREFIX . "user_device_mob_api` SET device_token = '". $new ."' WHERE  device_token = '". $old ."';";

    //     $query = $this->db->query($sql);

    //     $sql = "SELECT * FROM `" . DB_PREFIX . "user_device_mob_api` WHERE device_token = '". $new ."';";
    //     $query = $this->db->query($sql);
    //     return $query->rows;
    // }

    public function setProductQuantity($quantity, $product_id){
        $sql = "UPDATE `" . DB_PREFIX . "product` SET quantity = ". (int)$quantity ." WHERE  product_id = ". (int)$product_id .";";

        $this->db->query($sql);

        $sql = "SELECT quantity FROM `" . DB_PREFIX . "product` WHERE product_id = ". (int)$product_id .";";
        $query = $this->db->query($sql);
        return $query->row['quantity'];
    }

    public function addProduct($data) {
        $this->db->query("INSERT INTO " . DB_PREFIX . "product SET 
        model = '" . $this->db->escape($data['model']) . "', 
        sku = '" . $this->db->escape($data['sku']) . "', 
        stock_status_id = '". (int)$data['stock_status_id']."',  
        quantity = '" . (int)$data['quantity'] . "', 
        status = '" . (int)$data['status'] . "', 
    
        price = '" . (float)$data['price'] . "',
    
        date_added = NOW()");

        $product_id = $this->db->getLastId();

        if (isset($data['image'])) {
            $this->db->query("UPDATE " . DB_PREFIX . "product SET image = '" . $this->db->escape($data['image']) . "'
             WHERE product_id = '" . (int)$product_id . "'");
        }

        foreach ($data['product_description'] as $language_id => $value) {
            $this->db->query("INSERT INTO " . DB_PREFIX . "product_description SET 
            product_id = '" . (int)$product_id . "', 
            language_id = '" . (int)$language_id . "', 
            name = '" . $this->db->escape($value['name']) . "', 
            description = '" . $this->db->escape($value['description']) . "'        
            ");

        }

        if (isset($data['product_store'])) {
            foreach ($data['product_store'] as $store_id) {
                $this->db->query("INSERT INTO " . DB_PREFIX . "product_to_store SET 
                product_id = '" . (int)$product_id . "', store_id = '" . (int)$store_id . "'");
            }
        }

        if (isset($data['product_attribute'])) {
            foreach ($data['product_attribute'] as $product_attribute) {
                if ($product_attribute['attribute_id']) {
                    // Removes duplicates
                    $this->db->query("DELETE FROM " . DB_PREFIX . "product_attribute WHERE product_id = '" . (int)$product_id . "' AND attribute_id = '" . (int)$product_attribute['attribute_id'] . "'");

                    foreach ($product_attribute['product_attribute_description'] as $language_id => $product_attribute_description) {
                        $this->db->query("DELETE FROM " . DB_PREFIX . "product_attribute WHERE product_id = '" . (int)$product_id . "' AND attribute_id = '" . (int)$product_attribute['attribute_id'] . "' AND language_id = '" . (int)$language_id . "'");

                        $this->db->query("INSERT INTO " . DB_PREFIX . "product_attribute SET product_id = '" . (int)$product_id . "', attribute_id = '" . (int)$product_attribute['attribute_id'] . "', language_id = '" . (int)$language_id . "', text = '" .  $this->db->escape($product_attribute_description['text']) . "'");
                    }
                }
            }
        }

        /*
         * Add product options.
         */
        if (isset($data['product_option'])) {

            foreach ($data['product_option'] as $option_id => $option_value_ids) {

                /*
                 * Verify that the option id is present in the database.
                 */
                $option_id_is_correct_query = $this->db->query("SELECT COUNT(*) AS total FROM `" . DB_PREFIX . "option` WHERE option_id = '" . (int)$option_id . "'");
                $option_id_is_correct =  $option_id_is_correct_query->row['total'];

                if ($option_id_is_correct) {

                    $this->db->query("INSERT INTO `" . DB_PREFIX . "product_option` (product_id, option_id) VALUES ('" . (int)$product_id . "', '" . (int)$option_id . "')");
                    $product_option_id = $this->db->getLastId();

                    foreach ($option_value_ids as $option_value_id) {

                        /*
                         * Check if the given option id is allowed to be associated with the given option value id
                         */
                        $option_value_id_is_correct_query = $this->db->query("SELECT COUNT(*) AS total FROM `" . DB_PREFIX . "option_value` WHERE option_id = '" . (int)$option_id . "' AND option_value_id = '" . (int)$option_value_id . "'");
                        $option_value_id_is_correct = $option_value_id_is_correct_query->row['total'];

                        if ($option_value_id_is_correct) {

                            /*
                             * Register the option id, option value id and the product id in the database.
                             */

                            $this->db->query("INSERT INTO `" . DB_PREFIX . "product_option_value` (
                product_option_id,
                product_id,
                option_id,
                option_value_id
              ) VALUES ( " .
                                "'" . (int)$product_option_id . "'," .
                                "'" . (int)$product_id . "'," .
                                "'" .  (int)$option_id . "'," .
                                "'" .  (int)$option_value_id . "')"
                            );
                        }
                    }
                }
            }
        }

        if (isset($data['product_discount'])) {
            foreach ($data['product_discount'] as $product_discount) {
                $this->db->query("INSERT INTO " . DB_PREFIX . "product_discount SET product_id = '" . (int)$product_id . "', customer_group_id = '" . (int)$product_discount['customer_group_id'] . "', quantity = '" . (int)$product_discount['quantity'] . "', priority = '" . (int)$product_discount['priority'] . "', price = '" . (float)$product_discount['price'] . "', date_start = '" . $this->db->escape($product_discount['date_start']) . "', date_end = '" . $this->db->escape($product_discount['date_end']) . "'");
            }
        }

        if (isset($data['product_special'])) {
            foreach ($data['product_special'] as $product_special) {
                $this->db->query("INSERT INTO " . DB_PREFIX . "product_special SET product_id = '" . (int)$product_id . "', customer_group_id = '" . (int)$product_special['customer_group_id'] . "', priority = '" . (int)$product_special['priority'] . "', price = '" . (float)$product_special['price'] . "', date_start = '" . $this->db->escape($product_special['date_start']) . "', date_end = '" . $this->db->escape($product_special['date_end']) . "'");
            }
        }

        if (isset($data['product_image'])) {
            foreach ($data['product_image'] as $product_image) {
                $this->db->query("INSERT INTO " . DB_PREFIX . "product_image SET 
                product_id = '" . (int)$product_id . "', 
                image = '" . $this->db->escape($product_image) . "', 
                sort_order = '" . 0 . "'");
            }
        }

        if (isset($data['product_download'])) {
            foreach ($data['product_download'] as $download_id) {
                $this->db->query("INSERT INTO " . DB_PREFIX . "product_to_download SET product_id = '" . (int)$product_id . "', download_id = '" . (int)$download_id . "'");
            }
        }

        if (isset($data['product_category'])) {
            foreach ($data['product_category'] as $category_id) {
                $this->db->query("INSERT INTO " . DB_PREFIX . "product_to_category SET product_id = '" . (int)$product_id . "', category_id = '" . (int)$category_id . "'");
            }
        }

        if (isset($data['product_filter'])) {
            foreach ($data['product_filter'] as $filter_id) {
                $this->db->query("INSERT INTO " . DB_PREFIX . "product_filter SET product_id = '" . (int)$product_id . "', filter_id = '" . (int)$filter_id . "'");
            }
        }

        if (isset($data['product_related'])) {
            foreach ($data['product_related'] as $related_id) {
                $this->db->query("DELETE FROM " . DB_PREFIX . "product_related WHERE product_id = '" . (int)$product_id . "' AND related_id = '" . (int)$related_id . "'");
                $this->db->query("INSERT INTO " . DB_PREFIX . "product_related SET product_id = '" . (int)$product_id . "', related_id = '" . (int)$related_id . "'");
                $this->db->query("DELETE FROM " . DB_PREFIX . "product_related WHERE product_id = '" . (int)$related_id . "' AND related_id = '" . (int)$product_id . "'");
                $this->db->query("INSERT INTO " . DB_PREFIX . "product_related SET product_id = '" . (int)$related_id . "', related_id = '" . (int)$product_id . "'");
            }
        }

        if (isset($data['product_reward'])) {
            foreach ($data['product_reward'] as $customer_group_id => $product_reward) {
                if ((int)$product_reward['points'] > 0) {
                    $this->db->query("INSERT INTO " . DB_PREFIX . "product_reward SET product_id = '" . (int)$product_id . "', customer_group_id = '" . (int)$customer_group_id . "', points = '" . (int)$product_reward['points'] . "'");
                }
            }
        }

        if (isset($data['product_layout'])) {
            foreach ($data['product_layout'] as $store_id => $layout_id) {
                $this->db->query("INSERT INTO " . DB_PREFIX . "product_to_layout SET product_id = '" . (int)$product_id . "', store_id = '" . (int)$store_id . "', layout_id = '" . (int)$layout_id . "'");
            }
        }
        /*
                if ($data['keyword']) {
                    $this->db->query("INSERT INTO " . DB_PREFIX . "url_alias SET
                    query = 'product_id=" . (int)$product_id . "',
                    keyword = '" . $this->db->escape($data['keyword']) . "'");
                }
        */
        if (isset($data['product_recurring'])) {
            foreach ($data['product_recurring'] as $recurring) {
                $this->db->query("INSERT INTO `" . DB_PREFIX . "product_recurring` SET `product_id` = " . (int)$product_id . ", customer_group_id = " . (int)$recurring['customer_group_id'] . ", `recurring_id` = " . (int)$recurring['recurring_id']);
            }
        }

        $this->cache->delete('product');

        return $product_id;
    }

    public function editProduct($product_id, $data)
    {
        // Обновление основной таблицы product
        if (!isset($data['price_old'])) {
            $this->db->query(
                "UPDATE `" . DB_PREFIX . "product` "
                . "SET model = '" . $this->db->escape($data['model']) . "', "
                . "sku = '" . $this->db->escape($data['sku']) . "', "
                . "quantity = " . (int) $data['quantity'] . ", "
                . "price = " . (float) $data['price'] . ", "
                . "status = " . (int) $data['status'] . ", "
                . "stock_status_id = " . (int) $data['stock_status_id'] . ", "
                . "date_modified = NOW() "
                . "WHERE product_id = " . (int) $product_id
            );
        } else {
            $this->db->query(
                "UPDATE `" . DB_PREFIX . "product` "
                . "SET model = '" . $this->db->escape($data['model']) . "', "
                . "sku = '" . $this->db->escape($data['sku']) . "', "
                . "quantity = " . (int) $data['quantity'] . ", "
                . "status = " . (int) $data['status'] . ", "
                . "stock_status_id = " . (int) $data['stock_status_id'] . ", "
                . "date_modified = NOW() "
                . "WHERE product_id = " . (int) $product_id
            );
        }

        if (isset($data['image'])) {
            $this->db->query(
                "UPDATE `" . DB_PREFIX . "product` "
                . "SET image = '" . $this->db->escape($data['image']) . "' "
                . "WHERE product_id = " . (int) $product_id
            );
        }

        // Обновление таблицы product_description
        foreach ($data['product_description'] as $language_id => $value) {
            $sql = "UPDATE `" . DB_PREFIX . "product_description` SET ";
            $fields = array();

            if (isset($value['name'])) {
                $fields[] = "name = '" . $this->db->escape($value['name']) . "'";
            }
            if (isset($value['description'])) {
                $fields[] = "description = '" . $this->db->escape($value['description']) . "'";
            }
            if (isset($value['meta_description'])) {
                $fields[] = "meta_description = '" . $this->db->escape($value['meta_description']) . "'";
            }
            if (isset($value['meta_keyword'])) {
                $fields[] = "meta_keyword = '" . $this->db->escape($value['meta_keyword']) . "'";
            }
            if (isset($value['meta_title'])) {
                $fields[] = "meta_title = '" . $this->db->escape($value['meta_title']) . "'";
            }
            if (isset($value['tag'])) {
                $fields[] = "tag = '" . $this->db->escape($value['tag']) . "'";
            }

            if ($fields) {
                $sql .= implode(", ", $fields);
                $sql .= " WHERE product_id = " . (int) $product_id . " AND language_id = " . (int) $language_id;
                $this->db->query($sql);
            }
        }

        // Обновление других связанных таблиц (пример обновления product_to_store)
        if (isset($data['product_store'])) {
            $this->db->query("DELETE FROM `" . DB_PREFIX . "product_to_store` WHERE product_id = " . (int) $product_id);

            foreach ($data['product_store'] as $store_id) {
                $this->db->query(
                    "INSERT INTO `" . DB_PREFIX . "product_to_store` ("
                    . "`product_id`, `store_id`"
                    . ") VALUES ("
                    . (int) $product_id . ", "
                    . (int) $store_id
                    . ")"
                );
            }
        }

        if (isset($data['product_category'])) {
            $this->db->query("DELETE FROM `" . DB_PREFIX . "product_to_category` WHERE product_id = '" . (int)$product_id . "'");

            foreach ($data['product_category'] as $category_id) {
                $this->db->query("INSERT INTO `" . DB_PREFIX . "product_to_category` SET product_id = '" . (int)$product_id . "', category_id = '" . (int)$category_id . "'");
            }
        }

        // Повторите аналогично для других таблиц

        // Очистка кэша
        $this->cache->delete('product');
    }
    public function addProductImages($new_images, $product_id){
        $images = [];
        foreach ($new_images as $image){
            $this->db->query("INSERT INTO `" . DB_PREFIX . "product_image` (product_id, image) 
            VALUES (" . (int)$product_id . ",'" . $this->db->escape($image) . "')");
            $val = [];
            $val['image_id'] = $this->db->getLastId();
            $val['image'] = $image;
            $images[] = $val;
        }
        return $images;
    }

    public function removeProductImages($removed_image, $product_id){

        $this->db->query("DELETE FROM `" . DB_PREFIX . "product_image` WHERE product_id = " . (int)$product_id . " AND image = '" . $this->db->escape($removed_image) . "'");

    }

    public function removeProductImageById($image_id, $product_id){

        $this->db->query("DELETE FROM `" . DB_PREFIX . "product_image` WHERE product_id = " . (int)$product_id . " AND product_image_id = " . (int)$image_id);

    }
    public function removeProductMainImage($product_id){

        $this->db->query("UPDATE `" . DB_PREFIX . "product` SET image = ' ' WHERE product_id = " . (int)$product_id);
        $sql = "SELECT image FROM `" . DB_PREFIX . "product` WHERE product_id = ". (int)$product_id;
        $query = $this->db->query($sql);
        return $query->row['image'];

    }
    public function getStockStatuses(){
        $query = $this->db->query("SELECT stock_status_id status_id, name FROM `" . DB_PREFIX . "stock_status` WHERE language_id = ".(int)$this->config->get('config_language_id'));
        return $query->rows;
    }

    public function setMainImage($main_image, $product_id){
        $this->db->query("UPDATE `" . DB_PREFIX . "product` SET image = '" . $this->db->escape($main_image) . "' WHERE product_id = " . (int)$product_id);

        $sql = "SELECT image FROM `" . DB_PREFIX . "product` WHERE product_id = ". (int)$product_id;
        $query = $this->db->query($sql);
        return $query->row['image'];
    }

    public function setMainImageByImageId($image_id, $product_id){
        $image_id = (int)$image_id;
        $product_id = (int)$product_id;
        $found = $this->db->query("SELECT image FROM `" . DB_PREFIX . "product_image` 
            WHERE product_id = '". $product_id ."' AND product_image_id = ".$image_id)->row;
        if (!$found) {
            return;
        }
        $new_main_image = $found['image'];


        $old_main_image = $this->db->query("SELECT image FROM `" . DB_PREFIX . "product` 
            WHERE product_id = ". $product_id)->row['image'];

        $this->db->query("UPDATE `" . DB_PREFIX . "product` SET image = '" . $this->db->escape($new_main_image) . "' 
            WHERE product_id = " . $product_id);


        if(trim($old_main_image)!=""){
            $sql = "UPDATE `" . DB_PREFIX . "product_image` SET image = '" . $this->db->escape($old_main_image) . "' WHERE product_id = " . $product_id ." AND product_image_id = ".$image_id;

            $this->db->query($sql);
        }else{
            $sql = "DELETE FROM `" . DB_PREFIX . "product_image` WHERE product_id = " . $product_id . " AND product_image_id = ".$image_id;

            $this->db->query($sql);
        }    }

    public function getProductCategoriesMain($product_id){

        $query = $this->db->query("SELECT cd.name, cd.category_id, c.parent_id FROM `" . DB_PREFIX . "product_to_category` ptc
                LEFT JOIN `" . DB_PREFIX . "category` c ON ptc.category_id = c.category_id 
                LEFT JOIN `" . DB_PREFIX . "category_description` cd ON c.category_id = cd.category_id  
                WHERE cd.language_id = ".(int)$this->config->get('config_language_id')."
                 AND  ptc.product_id = " . (int)$product_id ." LIMIT 0,1");
        $return =  $query->rows;

        return $return;
    }

    public $ar = [];
    public $categories = [];
    public function getProductCategories($product_id){

        $query = $this->db->query("SELECT cd.name, cd.category_id, c.parent_id FROM `" . DB_PREFIX . "product_to_category` ptc
                LEFT JOIN `" . DB_PREFIX . "category` c ON ptc.category_id = c.category_id 
                LEFT JOIN `" . DB_PREFIX . "category_description` cd ON c.category_id = cd.category_id  
                WHERE cd.language_id = ".(int)$this->config->get('config_language_id')."
                 AND  ptc.product_id = " . (int)$product_id);
        $cats =  $query->rows;

        $query = $this->db->query("SELECT cd.name, cd.category_id category_id,c.parent_id  FROM  `" . DB_PREFIX . "category` c  
                LEFT JOIN `" . DB_PREFIX . "category_description` cd ON c.category_id = cd.category_id  
                WHERE  cd.language_id = ".(int)$this->config->get('config_language_id'). " ORDER BY cd.category_id ASC ");

        $categories  = $query->rows;

        foreach ($categories as $cat):
            $this->categories[$cat['category_id']] = $cat;
        endforeach;

        $return = [];
        foreach ($cats as $one):
            $this->ar = [];
            $category = [];
            $category['category_id'] = $one['category_id'];
            $category['name'] = $this->categoryTree($one['category_id']);
            $return[] = $category;
        endforeach;

        foreach ($return as $k => $one):
            $name = implode(' - ',array_reverse($one['name']));
            $return[$k]['name'] = $name;
        endforeach;
        sort($return);
        return $return;
    }

    public function categoryTree($id){
        if($this->categories[$id]['parent_id'] != 0){
            $this->ar[] = $this->categories[$id]['name'];
            $this->categoryTree($this->categories[$id]['parent_id']);
        }else{
            $this->ar[] = $this->categories[$id]['name'];
        }
        return $this->ar;
    }

    public function getCategories(){

        $query = $this->db->query("SELECT cd.name, cd.category_id category_id FROM  `" . DB_PREFIX . "category` c  
                LEFT JOIN `" . DB_PREFIX . "category_description` cd ON c.category_id = cd.category_id  
                WHERE c.top = 1 AND cd.language_id = ".(int)$this->config->get('config_language_id'));

        $categories = $query->rows;


        if ( empty($categories) || is_null($categories) ) {
            $query = $this->db->query("SELECT cd.name, cd.category_id category_id FROM  `" . DB_PREFIX . "category` c  
                    LEFT JOIN `" . DB_PREFIX . "category_description` cd ON c.category_id = cd.category_id  
                    WHERE cd.language_id = ".(int)$this->config->get('config_language_id'));

            $categories = $query->rows;
        }


        $query = $this->db->query("SELECT c.parent_id FROM  `" . DB_PREFIX . "category` c  ");
        $parents = $query->rows;
        $resposne = $this->getParentsCategories($categories, $parents);
        return $resposne;
    }

    public function getParentsCategories( $categories, $parents ) {
        $array =  array_map(function($v) { return $v['parent_id']; },$parents);
        $return = [];
        foreach ($categories as $one):
            $cat = [];
            $cat['name'] = $one['name'];
            $cat['category_id'] = $one['category_id'];
            if(in_array($one['category_id'],$array)){
                $cat['parent'] = true;
            }else{
                $cat['parent'] = false;
            }
            $return[] = $cat;
        endforeach;
        return $return;
    }

    public function getCategoriesById($id){
        $query = $this->db->query("SELECT  cd.name, cd.category_id category_id FROM  `" . DB_PREFIX . "category` c  
                LEFT JOIN `" . DB_PREFIX . "category_description` cd ON c.category_id = cd.category_id  
                WHERE c.parent_id = ".(int)$id." AND cd.language_id = ".(int)$this->config->get('config_language_id'));

        $categories = $query->rows;

        $query = $this->db->query("SELECT c.parent_id FROM  `" . DB_PREFIX . "category` c  ");
        $parents = $query->rows;
        $resposne = $this->getParentsCategories($categories, $parents);
        return $resposne;
    }

    public function getSubstatus(){

        $query = $this->db->query("SELECT c.name, c.stock_status_id status_id FROM  `" . DB_PREFIX . "stock_status` c  
                    WHERE c.language_id = ".(int)$this->config->get('config_language_id'));
        return $query->rows;
    }


    public function getOrder($order_id) {
        $order_query = $this->db->query("SELECT *, (SELECT os.name FROM `" . DB_PREFIX . "order_status` os WHERE os.order_status_id = o.order_status_id AND os.language_id = o.language_id) AS order_status FROM `" . DB_PREFIX . "order` o WHERE o.order_id = '" . (int)$order_id . "'");

        if ($order_query->num_rows) {
            $country_query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "country` WHERE country_id = '" . (int)$order_query->row['payment_country_id'] . "'");

            if ($country_query->num_rows) {
                $payment_iso_code_2 = $country_query->row['iso_code_2'];
                $payment_iso_code_3 = $country_query->row['iso_code_3'];
            } else {
                $payment_iso_code_2 = '';
                $payment_iso_code_3 = '';
            }

            $zone_query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "zone` WHERE zone_id = '" . (int)$order_query->row['payment_zone_id'] . "'");

            if ($zone_query->num_rows) {
                $payment_zone_code = $zone_query->row['code'];
            } else {
                $payment_zone_code = '';
            }

            $country_query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "country` WHERE country_id = '" . (int)$order_query->row['shipping_country_id'] . "'");

            if ($country_query->num_rows) {
                $shipping_iso_code_2 = $country_query->row['iso_code_2'];
                $shipping_iso_code_3 = $country_query->row['iso_code_3'];
            } else {
                $shipping_iso_code_2 = '';
                $shipping_iso_code_3 = '';
            }

            $zone_query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "zone` WHERE zone_id = '" . (int)$order_query->row['shipping_zone_id'] . "'");

            if ($zone_query->num_rows) {
                $shipping_zone_code = $zone_query->row['code'];
            } else {
                $shipping_zone_code = '';
            }

            $this->load->model('localisation/language');

            $language_info = $this->model_localisation_language->getLanguage($order_query->row['language_id']);

            if ($language_info) {
                $language_code = $language_info['code'];
                $language_directory = $language_info['directory'];
            } else {
                $language_code = '';
                $language_directory = '';
            }

            return array(
                'order_id'                => $order_query->row['order_id'],
                'invoice_no'              => $order_query->row['invoice_no'],
                'invoice_prefix'          => $order_query->row['invoice_prefix'],
                'store_id'                => $order_query->row['store_id'],
                'store_name'              => $order_query->row['store_name'],
                'store_url'               => $order_query->row['store_url'],
                'customer_id'             => $order_query->row['customer_id'],
                'firstname'               => $order_query->row['firstname'],
                'lastname'                => $order_query->row['lastname'],
                'email'                   => $order_query->row['email'],
                'telephone'               => $order_query->row['telephone'],
                'fax'                     => $order_query->row['fax'],
                'custom_field'            => unserialize($order_query->row['custom_field']),
                'payment_firstname'       => $order_query->row['payment_firstname'],
                'payment_lastname'        => $order_query->row['payment_lastname'],
                'payment_company'         => $order_query->row['payment_company'],
                'payment_address_1'       => $order_query->row['payment_address_1'],
                'payment_address_2'       => $order_query->row['payment_address_2'],
                'payment_postcode'        => $order_query->row['payment_postcode'],
                'payment_city'            => $order_query->row['payment_city'],
                'payment_zone_id'         => $order_query->row['payment_zone_id'],
                'payment_zone'            => $order_query->row['payment_zone'],
                'payment_zone_code'       => $payment_zone_code,
                'payment_country_id'      => $order_query->row['payment_country_id'],
                'payment_country'         => $order_query->row['payment_country'],
                'payment_iso_code_2'      => $payment_iso_code_2,
                'payment_iso_code_3'      => $payment_iso_code_3,
                'payment_address_format'  => $order_query->row['payment_address_format'],
                'payment_custom_field'    => unserialize($order_query->row['payment_custom_field']),
                'payment_method'          => $order_query->row['payment_method'],
                'payment_code'            => $order_query->row['payment_code'],
                'shipping_firstname'      => $order_query->row['shipping_firstname'],
                'shipping_lastname'       => $order_query->row['shipping_lastname'],
                'shipping_company'        => $order_query->row['shipping_company'],
                'shipping_address_1'      => $order_query->row['shipping_address_1'],
                'shipping_address_2'      => $order_query->row['shipping_address_2'],
                'shipping_postcode'       => $order_query->row['shipping_postcode'],
                'shipping_city'           => $order_query->row['shipping_city'],
                'shipping_zone_id'        => $order_query->row['shipping_zone_id'],
                'shipping_zone'           => $order_query->row['shipping_zone'],
                'shipping_zone_code'      => $shipping_zone_code,
                'shipping_country_id'     => $order_query->row['shipping_country_id'],
                'shipping_country'        => $order_query->row['shipping_country'],
                'shipping_iso_code_2'     => $shipping_iso_code_2,
                'shipping_iso_code_3'     => $shipping_iso_code_3,
                'shipping_address_format' => $order_query->row['shipping_address_format'],
                'shipping_custom_field'   => unserialize($order_query->row['shipping_custom_field']),
                'shipping_method'         => $order_query->row['shipping_method'],
                'shipping_code'           => $order_query->row['shipping_code'],
                'comment'                 => $order_query->row['comment'],
                'total'                   => $order_query->row['total'],
                'order_status_id'         => $order_query->row['order_status_id'],
                'order_status'            => $order_query->row['order_status'],
                'affiliate_id'            => $order_query->row['affiliate_id'],
                'commission'              => $order_query->row['commission'],
                'language_id'             => $order_query->row['language_id'],
                'language_code'           => $language_code,
                'language_directory'      => $language_directory,
                'currency_id'             => $order_query->row['currency_id'],
                'currency_code'           => $order_query->row['currency_code'],
                'currency_value'          => $order_query->row['currency_value'],
                'ip'                      => $order_query->row['ip'],
                'forwarded_ip'            => $order_query->row['forwarded_ip'],
                'user_agent'              => $order_query->row['user_agent'],
                'accept_language'         => $order_query->row['accept_language'],
                'date_modified'           => $order_query->row['date_modified'],
                'date_added'              => $order_query->row['date_added']
            );
        } else {
            return false;
        }
    }

    public function addOrderHistory($order_id, $order_status_id, $comment = '', $notify = false) {
        $this->event->trigger('pre.order.history.add', $order_id);

        $order_info = $this->getOrder($order_id);

        if ($order_info) {
            // Fraud Detection
            $this->load->model('account/customer');

            $customer_info = $this->model_account_customer->getCustomer($order_info['customer_id']);

            if ($customer_info && $customer_info['safe']) {
                $safe = true;
            } else {
                $safe = false;
            }

            if ($this->config->get('config_fraud_detection')) {
                $this->load->model('checkout/fraud');

                $risk_score = $this->model_checkout_fraud->getFraudScore($order_info);

                if (!$safe && $risk_score > $this->config->get('config_fraud_score')) {
                    $order_status_id = $this->config->get('config_fraud_status_id');
                }
            }

            // Ban IP
            if (!$safe) {
                $status = false;

                if ($order_info['customer_id']) {
                    $results = $this->model_account_customer->getIps($order_info['customer_id']);

                    foreach ($results as $result) {
                        if ($this->model_account_customer->isBanIp($result['ip'])) {
                            $status = true;

                            break;
                        }
                    }
                } else {
                    $status = $this->model_account_customer->isBanIp($order_info['ip']);
                }

                if ($status) {
                    $order_status_id = $this->config->get('config_order_status_id');
                }
            }

            $this->db->query("UPDATE `" . DB_PREFIX . "order` SET order_status_id = '" . (int)$order_status_id . "', date_modified = NOW() WHERE order_id = '" . (int)$order_id . "'");

            $this->db->query("INSERT INTO " . DB_PREFIX . "order_history SET order_id = '" . (int)$order_id . "', order_status_id = '" . (int)$order_status_id . "', notify = '" . (int)$notify . "', comment = '" . $this->db->escape($comment) . "', date_added = NOW()");

            // If current order status is not processing or complete but new status is processing or complete then commence completing the order
            if (!in_array($order_info['order_status_id'], array_merge($this->config->get('config_processing_status'), $this->config->get('config_complete_status'))) && in_array($order_status_id, array_merge($this->config->get('config_processing_status'), $this->config->get('config_complete_status')))) {
                // Stock subtraction
                $order_product_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "order_product WHERE order_id = '" . (int)$order_id . "'");

                foreach ($order_product_query->rows as $order_product) {
                    $this->db->query("UPDATE " . DB_PREFIX . "product SET quantity = (quantity - " . (int)$order_product['quantity'] . ") WHERE product_id = '" . (int)$order_product['product_id'] . "' AND subtract = '1'");

                    $order_option_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "order_option WHERE order_id = '" . (int)$order_id . "' AND order_product_id = '" . (int)$order_product['order_product_id'] . "'");

                    foreach ($order_option_query->rows as $option) {
                        $this->db->query("UPDATE " . DB_PREFIX . "product_option_value SET quantity = (quantity - " . (int)$order_product['quantity'] . ") WHERE product_option_value_id = '" . (int)$option['product_option_value_id'] . "' AND subtract = '1'");
                    }
                }

                // Redeem coupon, vouchers and reward points
                $order_total_query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "order_total` WHERE order_id = '" . (int)$order_id . "' ORDER BY sort_order ASC");

                foreach ($order_total_query->rows as $order_total) {
                    $this->load->model('total/' . $order_total['code']);

                    if (method_exists($this->{'model_total_' . $order_total['code']}, 'confirm')) {
                        $this->{'model_total_' . $order_total['code']}->confirm($order_info, $order_total);
                    }
                }

                // Add commission if sale is linked to affiliate referral.
                if ($order_info['affiliate_id'] && $this->config->get('config_affiliate_auto')) {
                    $this->load->model('affiliate/affiliate');

                    $this->model_affiliate_affiliate->addTransaction($order_info['affiliate_id'], $order_info['commission'], $order_id);
                }
            }

            // If old order status is the processing or complete status but new status is not then commence restock, and remove coupon, voucher and reward history
            if (in_array($order_info['order_status_id'], array_merge($this->config->get('config_processing_status'), $this->config->get('config_complete_status'))) && !in_array($order_status_id, array_merge($this->config->get('config_processing_status'), $this->config->get('config_complete_status')))) {
                // Restock
                $product_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "order_product WHERE order_id = '" . (int)$order_id . "'");

                foreach($product_query->rows as $product) {
                    $this->db->query("UPDATE `" . DB_PREFIX . "product` SET quantity = (quantity + " . (int)$product['quantity'] . ") WHERE product_id = '" . (int)$product['product_id'] . "' AND subtract = '1'");

                    $option_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "order_option WHERE order_id = '" . (int)$order_id . "' AND order_product_id = '" . (int)$product['order_product_id'] . "'");

                    foreach ($option_query->rows as $option) {
                        $this->db->query("UPDATE " . DB_PREFIX . "product_option_value SET quantity = (quantity + " . (int)$product['quantity'] . ") WHERE product_option_value_id = '" . (int)$option['product_option_value_id'] . "' AND subtract = '1'");
                    }
                }

                // Remove coupon, vouchers and reward points history
                $this->load->model('account/order');

                $order_total_query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "order_total` WHERE order_id = '" . (int)$order_id . "' ORDER BY sort_order ASC");

                foreach ($order_total_query->rows as $order_total) {
                    $this->load->model('total/' . $order_total['code']);

                    if (method_exists($this->{'model_total_' . $order_total['code']}, 'unconfirm')) {
                        $this->{'model_total_' . $order_total['code']}->unconfirm($order_id);
                    }
                }

                // Remove commission if sale is linked to affiliate referral.
                if ($order_info['affiliate_id']) {
                    $this->load->model('affiliate/affiliate');

                    $this->model_affiliate_affiliate->deleteTransaction($order_id);
                }
            }

            $this->cache->delete('product');

            // If order status is 0 then becomes greater than 0 send main html email
            if (!$order_info['order_status_id'] && $order_status_id) {
                // Check for any downloadable products
                $download_status = false;

                $order_product_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "order_product WHERE order_id = '" . (int)$order_id . "'");

                foreach ($order_product_query->rows as $order_product) {
                    // Check if there are any linked downloads
                    $product_download_query = $this->db->query("SELECT COUNT(*) AS total FROM `" . DB_PREFIX . "product_to_download` WHERE product_id = '" . (int)$order_product['product_id'] . "'");

                    if ($product_download_query->row['total']) {
                        $download_status = true;
                    }
                }

                // Load the language for any mails that might be required to be sent out
                $language = new Language($order_info['language_directory']);
                $language->load('default');
                $language->load('mail/order');

                $order_status_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "order_status WHERE order_status_id = '" . (int)$order_status_id . "' AND language_id = '" . (int)$order_info['language_id'] . "'");

                if ($order_status_query->num_rows) {
                    $order_status = $order_status_query->row['name'];
                } else {
                    $order_status = '';
                }

                $subject = sprintf($language->get('text_new_subject'), $order_info['store_name'], $order_id);

                // HTML Mail
                $data = array();

                $data['title'] = sprintf($language->get('text_new_subject'), html_entity_decode($order_info['store_name'], ENT_QUOTES, 'UTF-8'), $order_id);

                $data['text_greeting'] = sprintf($language->get('text_new_greeting'), html_entity_decode($order_info['store_name'], ENT_QUOTES, 'UTF-8'));
                $data['text_link'] = $language->get('text_new_link');
                $data['text_download'] = $language->get('text_new_download');
                $data['text_order_detail'] = $language->get('text_new_order_detail');
                $data['text_instruction'] = $language->get('text_new_instruction');
                $data['text_order_id'] = $language->get('text_new_order_id');
                $data['text_date_added'] = $language->get('text_new_date_added');
                $data['text_payment_method'] = $language->get('text_new_payment_method');
                $data['text_shipping_method'] = $language->get('text_new_shipping_method');
                $data['text_email'] = $language->get('text_new_email');
                $data['text_telephone'] = $language->get('text_new_telephone');
                $data['text_ip'] = $language->get('text_new_ip');
                $data['text_order_status'] = $language->get('text_new_order_status');
                $data['text_payment_address'] = $language->get('text_new_payment_address');
                $data['text_shipping_address'] = $language->get('text_new_shipping_address');
                $data['text_product'] = $language->get('text_new_product');
                $data['text_model'] = $language->get('text_new_model');
                $data['text_quantity'] = $language->get('text_new_quantity');
                $data['text_price'] = $language->get('text_new_price');
                $data['text_total'] = $language->get('text_new_total');
                $data['text_footer'] = $language->get('text_new_footer');

                $data['logo'] = $this->config->get('config_url') . 'image/' . $this->config->get('config_logo');
                $data['store_name'] = $order_info['store_name'];
                $data['store_url'] = $order_info['store_url'];
                $data['customer_id'] = $order_info['customer_id'];
                $data['link'] = $order_info['store_url'] . 'index.php?route=account/order/info&order_id=' . $order_id;

                if ($download_status) {
                    $data['download'] = $order_info['store_url'] . 'index.php?route=account/download';
                } else {
                    $data['download'] = '';
                }

                $data['order_id'] = $order_id;
                $data['date_added'] = date($language->get('date_format_short'), strtotime($order_info['date_added']));
                $data['payment_method'] = $order_info['payment_method'];
                $data['shipping_method'] = $order_info['shipping_method'];
                $data['email'] = $order_info['email'];
                $data['telephone'] = $order_info['telephone'];
                $data['ip'] = $order_info['ip'];
                $data['order_status'] = $order_status;

                if ($comment && $notify) {
                    $data['comment'] = nl2br($comment);
                } else {
                    $data['comment'] = '';
                }

                if ($order_info['payment_address_format']) {
                    $format = $order_info['payment_address_format'];
                } else {
                    $format = '{firstname} {lastname}' . "\n" . '{company}' . "\n" . '{address_1}' . "\n" . '{address_2}' . "\n" . '{city} {postcode}' . "\n" . '{zone}' . "\n" . '{country}';
                }

                $find = array(
                    '{firstname}',
                    '{lastname}',
                    '{company}',
                    '{address_1}',
                    '{address_2}',
                    '{city}',
                    '{postcode}',
                    '{zone}',
                    '{zone_code}',
                    '{country}'
                );

                $replace = array(
                    'firstname' => $order_info['payment_firstname'],
                    'lastname'  => $order_info['payment_lastname'],
                    'company'   => $order_info['payment_company'],
                    'address_1' => $order_info['payment_address_1'],
                    'address_2' => $order_info['payment_address_2'],
                    'city'      => $order_info['payment_city'],
                    'postcode'  => $order_info['payment_postcode'],
                    'zone'      => $order_info['payment_zone'],
                    'zone_code' => $order_info['payment_zone_code'],
                    'country'   => $order_info['payment_country']
                );

                $data['payment_address'] = str_replace(array("\r\n", "\r", "\n"), '<br />', preg_replace(array("/\s\s+/", "/\r\r+/", "/\n\n+/"), '<br />', trim(str_replace($find, $replace, $format))));

                if ($order_info['shipping_address_format']) {
                    $format = $order_info['shipping_address_format'];
                } else {
                    $format = '{firstname} {lastname}' . "\n" . '{company}' . "\n" . '{address_1}' . "\n" . '{address_2}' . "\n" . '{city} {postcode}' . "\n" . '{zone}' . "\n" . '{country}';
                }

                $find = array(
                    '{firstname}',
                    '{lastname}',
                    '{company}',
                    '{address_1}',
                    '{address_2}',
                    '{city}',
                    '{postcode}',
                    '{zone}',
                    '{zone_code}',
                    '{country}'
                );

                $replace = array(
                    'firstname' => $order_info['shipping_firstname'],
                    'lastname'  => $order_info['shipping_lastname'],
                    'company'   => $order_info['shipping_company'],
                    'address_1' => $order_info['shipping_address_1'],
                    'address_2' => $order_info['shipping_address_2'],
                    'city'      => $order_info['shipping_city'],
                    'postcode'  => $order_info['shipping_postcode'],
                    'zone'      => $order_info['shipping_zone'],
                    'zone_code' => $order_info['shipping_zone_code'],
                    'country'   => $order_info['shipping_country']
                );

                $data['shipping_address'] = str_replace(array("\r\n", "\r", "\n"), '<br />', preg_replace(array("/\s\s+/", "/\r\r+/", "/\n\n+/"), '<br />', trim(str_replace($find, $replace, $format))));

                $this->load->model('tool/upload');

                // Products
                $data['products'] = array();

                foreach ($order_product_query->rows as $product) {
                    $option_data = array();

                    $order_option_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "order_option WHERE order_id = '" . (int)$order_id . "' AND order_product_id = '" . (int)$product['order_product_id'] . "'");

                    foreach ($order_option_query->rows as $option) {
                        if ($option['type'] != 'file') {
                            $value = $option['value'];
                        } else {
                            $upload_info = $this->model_tool_upload->getUploadByCode($option['value']);

                            if ($upload_info) {
                                $value = $upload_info['name'];
                            } else {
                                $value = '';
                            }
                        }

                        $option_data[] = array(
                            'name'  => $option['name'],
                            'value' => (utf8_strlen($value) > 20 ? utf8_substr($value, 0, 20) . '..' : $value)
                        );
                    }

                    $data['products'][] = array(
                        'name'     => $product['name'],
                        'model'    => $product['model'],
                        'option'   => $option_data,
                        'quantity' => $product['quantity'],
                        'price'    => $this->currency->format($product['price'] + ($this->config->get('config_tax') ? $product['tax'] : 0), $order_info['currency_code'], $order_info['currency_value']),
                        'total'    => $this->currency->format($product['total'] + ($this->config->get('config_tax') ? ($product['tax'] * $product['quantity']) : 0), $order_info['currency_code'], $order_info['currency_value'])
                    );
                }

                // Vouchers
                $data['vouchers'] = array();

                $order_voucher_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "order_voucher WHERE order_id = '" . (int)$order_id . "'");

                foreach ($order_voucher_query->rows as $voucher) {
                    $data['vouchers'][] = array(
                        'description' => $voucher['description'],
                        'amount'      => $this->currency->format($voucher['amount'], $order_info['currency_code'], $order_info['currency_value']),
                    );
                }

                // Order Totals
                $order_total_query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "order_total` WHERE order_id = '" . (int)$order_id . "' ORDER BY sort_order ASC");

                foreach ($order_total_query->rows as $total) {
                    $data['totals'][] = array(
                        'title' => $total['title'],
                        'text'  => $this->currency->format($total['value'], $order_info['currency_code'], $order_info['currency_value']),
                    );
                }

                if (file_exists(DIR_TEMPLATE . $this->config->get('config_template') . '/template/mail/order.tpl')) {
                    $html = $this->load->view($this->config->get('config_template') . '/template/mail/order.tpl', $data);
                } else {
                    $html = $this->load->view('default/template/mail/order.tpl', $data);
                }

                // Can not send confirmation emails for CBA orders as email is unknown
                $this->load->model('payment/amazon_checkout');

                if (!$this->model_payment_amazon_checkout->isAmazonOrder($order_info['order_id'])) {
                    // Text Mail
                    $text  = sprintf($language->get('text_new_greeting'), html_entity_decode($order_info['store_name'], ENT_QUOTES, 'UTF-8')) . "\n\n";
                    $text .= $language->get('text_new_order_id') . ' ' . $order_id . "\n";
                    $text .= $language->get('text_new_date_added') . ' ' . date($language->get('date_format_short'), strtotime($order_info['date_added'])) . "\n";
                    $text .= $language->get('text_new_order_status') . ' ' . $order_status . "\n\n";

                    if ($comment && $notify) {
                        $text .= $language->get('text_new_instruction') . "\n\n";
                        $text .= $comment . "\n\n";
                    }

                    // Products
                    $text .= $language->get('text_new_products') . "\n";

                    foreach ($order_product_query->rows as $product) {
                        $text .= $product['quantity'] . 'x ' . $product['name'] . ' (' . $product['model'] . ') ' . html_entity_decode($this->currency->format($product['total'] + ($this->config->get('config_tax') ? ($product['tax'] * $product['quantity']) : 0), $order_info['currency_code'], $order_info['currency_value']), ENT_NOQUOTES, 'UTF-8') . "\n";

                        $order_option_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "order_option WHERE order_id = '" . (int)$order_id . "' AND order_product_id = '" . $product['order_product_id'] . "'");

                        foreach ($order_option_query->rows as $option) {
                            if ($option['type'] != 'file') {
                                $value = $option['value'];
                            } else {
                                $upload_info = $this->model_tool_upload->getUploadByCode($option['value']);

                                if ($upload_info) {
                                    $value = $upload_info['name'];
                                } else {
                                    $value = '';
                                }
                            }

                            $text .= chr(9) . '-' . $option['name'] . ' ' . (utf8_strlen($value) > 20 ? utf8_substr($value, 0, 20) . '..' : $value) . "\n";
                        }
                    }

                    foreach ($order_voucher_query->rows as $voucher) {
                        $text .= '1x ' . $voucher['description'] . ' ' . $this->currency->format($voucher['amount'], $order_info['currency_code'], $order_info['currency_value']);
                    }

                    $text .= "\n";

                    $text .= $language->get('text_new_order_total') . "\n";

                    foreach ($order_total_query->rows as $total) {
                        $text .= $total['title'] . ': ' . html_entity_decode($this->currency->format($total['value'], $order_info['currency_code'], $order_info['currency_value']), ENT_NOQUOTES, 'UTF-8') . "\n";
                    }

                    $text .= "\n";

                    if ($order_info['customer_id']) {
                        $text .= $language->get('text_new_link') . "\n";
                        $text .= $order_info['store_url'] . 'index.php?route=account/order/info&order_id=' . $order_id . "\n\n";
                    }

                    if ($download_status) {
                        $text .= $language->get('text_new_download') . "\n";
                        $text .= $order_info['store_url'] . 'index.php?route=account/download' . "\n\n";
                    }

                    // Comment
                    if ($order_info['comment']) {
                        $text .= $language->get('text_new_comment') . "\n\n";
                        $text .= $order_info['comment'] . "\n\n";
                    }

                    $text .= $language->get('text_new_footer') . "\n\n";

                    $mail = new Mail($this->config->get('config_mail'));
                    $mail->setTo($order_info['email']);
                    $mail->setFrom($this->config->get('config_email'));
                    $mail->setSender($order_info['store_name']);
                    $mail->setSubject($subject);
                    $mail->setHtml($html);
                    $mail->setText($text);
                    $mail->send();
                }

                // Admin Alert Mail
                if ($this->config->get('config_order_mail')) {
                    $subject = sprintf($language->get('text_new_subject'), html_entity_decode($this->config->get('config_name'), ENT_QUOTES, 'UTF-8'), $order_id);

                    // HTML Mail
                    $data['text_greeting'] = $language->get('text_new_received');

                    if ($comment) {
                        if ($order_info['comment']) {
                            $data['comment'] = nl2br($comment) . '<br/><br/>' . $order_info['comment'];
                        } else {
                            $data['comment'] = nl2br($comment);
                        }
                    } else {
                        if ($order_info['comment']) {
                            $data['comment'] = $order_info['comment'];
                        } else {
                            $data['comment'] = '';
                        }
                    }
                    $data['text_download'] = '';

                    $data['text_footer'] = '';

                    $data['text_link'] = '';
                    $data['link'] = '';
                    $data['download'] = '';

                    if (file_exists(DIR_TEMPLATE . $this->config->get('config_template') . '/template/mail/order.tpl')) {
                        $html = $this->load->view($this->config->get('config_template') . '/template/mail/order.tpl', $data);
                    } else {
                        $html = $this->load->view('default/template/mail/order.tpl', $data);
                    }

                    // Text
                    $text  = $language->get('text_new_received') . "\n\n";
                    $text .= $language->get('text_new_order_id') . ' ' . $order_id . "\n";
                    $text .= $language->get('text_new_date_added') . ' ' . date($language->get('date_format_short'), strtotime($order_info['date_added'])) . "\n";
                    $text .= $language->get('text_new_order_status') . ' ' . $order_status . "\n\n";
                    $text .= $language->get('text_new_products') . "\n";

                    foreach ($order_product_query->rows as $product) {
                        $text .= $product['quantity'] . 'x ' . $product['name'] . ' (' . $product['model'] . ') ' . html_entity_decode($this->currency->format($product['total'] + ($this->config->get('config_tax') ? ($product['tax'] * $product['quantity']) : 0), $order_info['currency_code'], $order_info['currency_value']), ENT_NOQUOTES, 'UTF-8') . "\n";

                        $order_option_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "order_option WHERE order_id = '" . (int)$order_id . "' AND order_product_id = '" . $product['order_product_id'] . "'");

                        foreach ($order_option_query->rows as $option) {
                            if ($option['type'] != 'file') {
                                $value = $option['value'];
                            } else {
                                $value = utf8_substr($option['value'], 0, utf8_strrpos($option['value'], '.'));
                            }

                            $text .= chr(9) . '-' . $option['name'] . ' ' . (utf8_strlen($value) > 20 ? utf8_substr($value, 0, 20) . '..' : $value) . "\n";
                        }
                    }

                    foreach ($order_voucher_query->rows as $voucher) {
                        $text .= '1x ' . $voucher['description'] . ' ' . $this->currency->format($voucher['amount'], $order_info['currency_code'], $order_info['currency_value']);
                    }

                    $text .= "\n";

                    $text .= $language->get('text_new_order_total') . "\n";

                    foreach ($order_total_query->rows as $total) {
                        $text .= $total['title'] . ': ' . html_entity_decode($this->currency->format($total['value'], $order_info['currency_code'], $order_info['currency_value']), ENT_NOQUOTES, 'UTF-8') . "\n";
                    }

                    $text .= "\n";

                    if ($order_info['comment']) {
                        $text .= $language->get('text_new_comment') . "\n\n";
                        $text .= $order_info['comment'] . "\n\n";
                    }

                    $mail = new Mail($this->config->get('config_mail'));
                    $mail->setTo($this->config->get('config_email'));
                    $mail->setFrom($this->config->get('config_email'));
                    $mail->setReplyTo($order_info['email']);
                    $mail->setSender($order_info['store_name']);
                    $mail->setSubject($subject);
                    $mail->setHtml($html);
                    $mail->setText(html_entity_decode($text, ENT_QUOTES, 'UTF-8'));
                    $mail->send();

                    // Send to additional alert emails
                    $emails = explode(',', $this->config->get('config_mail_alert'));

                    foreach ($emails as $email) {
                        if ($email && preg_match('/^[^\@]+@.*.[a-z]{2,15}$/i', $email)) {
                            $mail->setTo($email);
                            $mail->send();
                        }
                    }
                }
            }

            // If order status is not 0 then send update text email
            if ($order_info['order_status_id'] && $order_status_id) {
                $language = new Language($order_info['language_directory']);
                $language->load('default');
                $language->load('mail/order');

                $subject = sprintf($language->get('text_update_subject'), html_entity_decode($order_info['store_name'], ENT_QUOTES, 'UTF-8'), $order_id);

                $message  = $language->get('text_update_order') . ' ' . $order_id . "\n";
                $message .= $language->get('text_update_date_added') . ' ' . date($language->get('date_format_short'), strtotime($order_info['date_added'])) . "\n\n";

                $order_status_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "order_status WHERE order_status_id = '" . (int)$order_status_id . "' AND language_id = '" . (int)$order_info['language_id'] . "'");

                if ($order_status_query->num_rows) {
                    $message .= $language->get('text_update_order_status') . "\n\n";
                    $message .= $order_status_query->row['name'] . "\n\n";
                }

                if ($order_info['customer_id']) {
                    $message .= $language->get('text_update_link') . "\n";
                    $message .= $order_info['store_url'] . 'index.php?route=account/order/info&order_id=' . $order_id . "\n\n";
                }

                if ($notify && $comment) {
                    $message .= $language->get('text_update_comment') . "\n\n";
                    $message .= strip_tags($comment) . "\n\n";
                }

                $message .= $language->get('text_update_footer');

                $mail = new Mail($this->config->get('config_mail'));
                $mail->setTo($order_info['email']);
                $mail->setFrom($this->config->get('config_email'));
                $mail->setSender($order_info['store_name']);
                $mail->setSubject($subject);
                $mail->setText(html_entity_decode($message, ENT_QUOTES, 'UTF-8'));
                $mail->send();
            }

            // If order status in the complete range create any vouchers that where in the order need to be made available.
            if (in_array($order_info['order_status_id'], $this->config->get('config_complete_status'))) {
                // Send out any gift voucher mails
                $this->load->model('extension/total/voucher');

                $this->model_extension_total_voucher->confirm($order_id);
            }
        }

        $this->event->trigger('post.order.history.add', $order_id);
    }

    public function getUserCurrency(){
        $sql = "SELECT c.value code FROM `" . DB_PREFIX . "setting` c WHERE  c.key = 'config_currency'";
        $query = $this->db->query($sql);
        return $query->row['code'];
    }

    public function sendNotifications($output) {

        header("Access-Control-Allow-Origin: *");
        $id = $output;
        $registrationIds = array();
        $this->load->model('module/apimodule');
        $devices = $this->model_module_apimodule->getUserDevices();
        $ids = [];

        foreach ($devices as $device) {
            if (strtolower($device['os_type']) == 'ios') {
                $ids['ios'][] = $device['device_token'];
            } else {
                $ids['android'][] = $device['device_token'];
            }
        }

        $this->load->model('module/apimodule');
        $order = $this->model_module_apimodule->getOrderFindById($id);
        $msg = array(
            'body' => $this->currency->format($order['total'], $order['currency_code'], $order['currency_value']),
            'title' => "https://" . $_SERVER['HTTP_HOST'],
            'vibrate' => 1,
            'sound' => 1,
            'priority' => 'high',
            'content_available' => true,
            'mutable_content' => true,
            'new_order' => [
                'order_id' => $id,
                'total' => $this->currency->format($order['total'], $order['currency_code'], $order['currency_value']),
                'currency_code' => $order['currency_code'],
                'site_url' => "https://" . $_SERVER['HTTP_HOST'],
            ],
            'event_type' => 'new_order'
        );

        $msg_android = array(

            'new_order' => [
                'order_id' => $id,
                'total' => $this->currency->format($order['total'], $order['currency_code'], $order['currency_value']),
                'currency_code' => $order['currency_code'],
                'site_url' => "https://" . $_SERVER['HTTP_HOST'],
            ],
            'event_type' => 'new_order'
        );

        foreach ($ids as $k => $mas):
            if ($k == 'ios') {
                $fields = array
                (
                    'registration_ids' => $ids[$k],
                    'notification' => $msg,
                );
            } else {
                $fields = array
                (
                    'registration_ids' => $ids[$k],
                    'data' => $msg_android
                );
            }
            $this->sendCurl($fields);

        endforeach;
    }

    private function sendCurl($fields)
    {
        $API_ACCESS_KEY = 'AAAAlhKCZ7w:APA91bGGTpgKQbktZAef-VD85nF8n-jPAeDaedFFTNbj849Etcf7WKZJWcZcl-2B4ttvwYrkqxTsLfifNZrMvbkx6V1zkWyTUKUSR6jWsIPInTK6eAE7nct1h2k09rxqSJJgOAQSjqDo';
        $headers = array
        (
            'Authorization: key=' . $API_ACCESS_KEY,
            'Content-Type: application/json'
        );

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://fcm.googleapis.com/fcm/send');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields));
        curl_exec($ch);
        curl_close($ch);
    }

    public function getLanguages() {
        $query = $this->db->query("SELECT c.language_id as id, c.code, c.name FROM  `" . DB_PREFIX . "language` c  
                    WHERE c.status = 1");

        return $query->rows;
    }

    public function getDefaultProductAttributes() {

        $query = $this->db->query("SELECT od.attribute_id as attribute_id, od.name as attribute, ogd.name as category
        FROM 
            `". DB_PREFIX ."attribute` oa
            JOIN `". DB_PREFIX ."attribute_description` od ON oa.`attribute_id` = od.`attribute_id`
            JOIN `". DB_PREFIX ."attribute_group_description` ogd ON oa.`attribute_group_id` = ogd.`attribute_group_id`
        WHERE 
            od.`language_id` = ". (int)$this->config->get('config_language_id') ." AND
            ogd.`language_id` = " . (int)$this->config->get('config_language_id'));

        return $query->rows;
    }

    public function getOption($value, $option_id = null)
    {

        if(isset($option_id) && !is_null($option_id)) {

            $query = $this->db->query("SELECT option_id, language_id, name FROM " . DB_PREFIX . "option_value_description WHERE language_id =". (int)$this->config->get('config_language_id')." AND option_value_id = ". (int)$option_id);


            return $query->row;
        }

//        var_dump($value);
//        die();

        if (isset($value) && !empty($value)) {

//            $query = $this->db->query(
//                "SELECT d.product_option_value_id, d.product_id, d.price, d.option_id, d.quantity, d.product_option_id, d.option_value_id, c.name FROM `"
//                . DB_PREFIX ."product_option_value` d JOIN `"
//                .DB_PREFIX."option_value_description` c ON d.`option_value_id` = c.`option_value_id` WHERE product_id = ". (int)$value." AND language_id = ". (int) $this->config->get('config_language_id'));

            $product_option_data = [];

            $product_option_query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "product_option` po LEFT JOIN `" . DB_PREFIX . "option` o ON (po.`option_id` = o.`option_id`) LEFT JOIN `" . DB_PREFIX . "option_description` od ON (o.`option_id` = od.`option_id`) WHERE po.`product_id` = '" . (int)$value . "' AND od.`language_id` = '" . (int)$this->config->get('config_language_id') . "' ORDER BY o.`sort_order` ASC");

            foreach ($product_option_query->rows as $product_option) {
                $product_option_value_data = [];

                $product_option_value_query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "product_option_value` pov LEFT JOIN `" . DB_PREFIX . "option_value` ov ON (pov.`option_value_id` = ov.`option_value_id`) WHERE pov.`product_option_id` = '" . (int)$product_option['product_option_id'] . "' ORDER BY ov.`sort_order` ASC");

                foreach ($product_option_value_query->rows as $product_option_value) {
                    $query = $this->db->query("SELECT name FROM " . DB_PREFIX . "option_value_description WHERE language_id =". (int)$this->config->get('config_language_id')." AND option_value_id = ". (int)$product_option_value['option_value_id']);

                    $product_option_value_data[] = [
                        'product_option_value_id' => $product_option_value['product_option_value_id'],
                        'option_value_id'         => $product_option_value['option_value_id'],
                        'quantity'                => $product_option_value['quantity'],
                        'subtract'                => $product_option_value['subtract'],
                        'price'                   => $product_option_value['price'],
                        'name'                    => $query->row['name'],
                        'price_prefix'            => $product_option_value['price_prefix'],
                        'points'                  => $product_option_value['points'],
                        'points_prefix'           => $product_option_value['points_prefix'],
                        'weight'                  => $product_option_value['weight'],
                        'weight_prefix'           => $product_option_value['weight_prefix']
                    ];
                }

                $product_option_data[] = [
                    'product_option_id'    => $product_option['product_option_id'],
                    'product_option_value' => $product_option_value_data,
                    'option_id'            => $product_option['option_id'],
                    'name'                 => $product_option['name'],
                    'type'                 => $product_option['type'],
                    'value'                => $product_option['value'],
                    'required'             => $product_option['required']
                ];
            }

            return $product_option_data;

        } else {

            $query = $this->db->query("SELECT option_id, language_id, name FROM " . DB_PREFIX . "option_description WHERE language_id =" . (int)$this->config->get('config_language_id'));
//                var_dump($query);
//                die();
            return $query->rows;
        }


        return $query->rows;
    }

    public function getReviewComment($product_id)
    {
        if(isset($product_id) && !empty($product_id)) {

            $query = $this->db->query("SELECT review_id, author, status, rating, text, date_added FROM " . DB_PREFIX . "review WHERE product_id = ". (int)$product_id);

        } else {
            $limit = 33;
            //$query = $this->db->query("SELECT product_id, review_id, author, status, rating, text, date_added FROM " . DB_PREFIX . "review ORDER BY date_added DESC LIMIT " . (int)$limit);
            $query = $this->db->query(
                "SELECT od.product_id as product_id, od.name, oa.review_id, oa.author, oa.status, oa.rating, oa.text, oa.date_added"
                ." FROM `" . DB_PREFIX . "review` oa "
                ."JOIN `" . DB_PREFIX . "product_description` od ON oa.`product_id` = od.`product_id`"
                ."WHERE od.`language_id` = " . (int) $this->config->get('config_language_id') . " "
                ."ORDER BY date_added DESC LIMIT " . (int)$limit
            );
        }
//        echo(
//            "SELECT od.product_id as product_id, oa.review_id, oa.author, oa.status, oa.rating, oa.text, oa.date_added"
//            ."FROM `" . DB_PREFIX . "review` oa "
//            ."JOIN `" . DB_PREFIX . "product_description` od ON oa.`product_id` = od.`product_id` "
//            ."WHERE od.`language_id` = " . (int) $this->config->get('config_language_id') . " "
//            ."ORDER BY date_added DESC LIMIT " . (int)$limit
//        );


        return $query->rows;
    }

    public function editReview($review_id, $data) {
        $request = $this->db->query("UPDATE " . DB_PREFIX . "review SET author = '" . $this->db->escape($data['author']) . "', product_id = '" . (int)$data['product_id'] . "', text = '" . $this->db->escape(strip_tags($data['text'])) . "', rating = '" . (int)$data['rating'] . "', status = '" . (int)$data['status'] . "', date_added = '" . $this->db->escape($data['date_added']) . "', date_modified = NOW() WHERE review_id = '" . (int)$review_id . "'");

        $this->cache->delete('product');
        return $request;
    }

    public function addReview($data) {

        $this->db->query("INSERT INTO " . DB_PREFIX . "review SET author = '" . $this->db->escape($data['author']) . "', product_id = '" . (int)$data['product_id'] . "', text = '" . $this->db->escape(strip_tags($data['text'])) . "', rating = '" . (int)$data['rating'] . "', status = '" . (int)$data['status'] . "', date_added = '" . $this->db->escape($data['date_added']) . "'");

        $review_id = $this->db->getLastId();

        $this->cache->delete('product');

        return $review_id;
    }

    public function getCustomerGroups()
    {
        $query = $this->db->query("SELECT customer_group_id,name FROM " . DB_PREFIX . "customer_group_description WHERE language_id = ". (int)$this->config->get('config_language_id'));

        return $query->rows;
    }

    public function getStores()
    {
        $query = $this->db->query("SELECT store_id,name,url FROM " . DB_PREFIX . "store");

        return $query->rows;
    }

    public function getCountries()
    {
        $query = $this->db->query("SELECT country_id,name,iso_code_2 FROM " . DB_PREFIX . "country WHERE status = ". (int)1);

        return $query->rows;
    }

    public function getZone($id_country)
    {
        $query = $this->db->query("SELECT zone_id,name,code FROM " . DB_PREFIX
            . "zone WHERE country_id = ". (int)$id_country);

        return $query->rows;
    }

    public function getCurrency()
    {
        $query = $this->db->query("SELECT currency_id,code,title,symbol_left,symbol_right,status FROM " . DB_PREFIX . "currency");

        return $query->rows;
    }

    public function addOrder($data) {
        $this->db->query("INSERT INTO `" . DB_PREFIX . "order` SET invoice_prefix = '" . $this->db->escape($data['invoice_prefix']) . "', order_status_id = '" . $this->db->escape($data['order_status_id']) . "', store_id = '" . (int)$data['store_id'] . "', store_name = '" . $this->db->escape($data['store_name']) . "', store_url = '" . $this->db->escape($data['store_url']) . "', customer_id = '" . (int)$data['customer_id'] . "', customer_group_id = '" . (int)$data['customer_group_id'] . "', firstname = '" . $this->db->escape($data['firstname']) . "', lastname = '" . $this->db->escape($data['lastname']) . "', email = '" . $this->db->escape($data['email']) . "', telephone = '" . $this->db->escape($data['telephone']) . "', custom_field = '" . $this->db->escape(isset($data['custom_field']) ? json_encode($data['custom_field']) : '') . "', payment_firstname = '" . $this->db->escape($data['payment_firstname']) . "', payment_lastname = '" . $this->db->escape($data['payment_lastname']) . "', payment_company = '" . $this->db->escape($data['payment_company']) . "', payment_address_1 = '" . $this->db->escape($data['payment_address_1']) . "', payment_address_2 = '" . $this->db->escape($data['payment_address_2']) . "', payment_city = '" . $this->db->escape($data['payment_city']) . "', payment_postcode = '" . $this->db->escape($data['payment_postcode']) . "', payment_country = '" . $this->db->escape($data['payment_country']) . "', payment_country_id = '" . (int)$data['payment_country_id'] . "', payment_zone = '" . $this->db->escape($data['payment_zone']) . "', payment_zone_id = '" . (int)$data['payment_zone_id'] . "', payment_address_format = '" . $this->db->escape($data['payment_address_format']) . "', payment_custom_field = '" . $this->db->escape(isset($data['payment_custom_field']) ? json_encode($data['payment_custom_field']) : '') . "', payment_method = '" . $this->db->escape($data['payment_method']) . "', payment_code = '" . $this->db->escape($data['payment_code']) . "', shipping_firstname = '" . $this->db->escape($data['shipping_firstname']) . "', shipping_lastname = '" . $this->db->escape($data['shipping_lastname']) . "', shipping_company = '" . $this->db->escape($data['shipping_company']) . "', shipping_address_1 = '" . $this->db->escape($data['shipping_address_1']) . "', shipping_address_2 = '" . $this->db->escape($data['shipping_address_2']) . "', shipping_city = '" . $this->db->escape($data['shipping_city']) . "', shipping_postcode = '" . $this->db->escape($data['shipping_postcode']) . "', shipping_country = '" . $this->db->escape($data['shipping_country']) . "', shipping_country_id = '" . (int)$data['shipping_country_id'] . "', shipping_zone = '" . $this->db->escape($data['shipping_zone']) . "', shipping_zone_id = '" . (int)$data['shipping_zone_id'] . "', shipping_address_format = '" . $this->db->escape($data['shipping_address_format']) . "', shipping_custom_field = '" . $this->db->escape(isset($data['shipping_custom_field']) ? json_encode($data['shipping_custom_field']) : '') . "', shipping_method = '" . $this->db->escape($data['shipping_method']) . "', shipping_code = '" . $this->db->escape($data['shipping_code']) . "', comment = '" . $this->db->escape($data['comment']) . "', total = '" . (float)$data['total'] . "', affiliate_id = '" . (int)$data['affiliate_id'] . "', commission = '" . (float)$data['commission'] . "', marketing_id = '" . (int)$data['marketing_id'] . "', tracking = '" . $this->db->escape($data['tracking']) . "', language_id = '" . (int)$data['language_id'] . "', currency_id = '" . (int)$data['currency_id'] . "', currency_code = '" . $this->db->escape($data['currency_code']) . "', currency_value = '" . (float)$data['currency_value'] . "', ip = '" . $this->db->escape($data['ip']) . "', forwarded_ip = '" .  $this->db->escape($data['forwarded_ip']) . "', user_agent = '" . $this->db->escape($data['user_agent']) . "', accept_language = '" . $this->db->escape($data['accept_language']) . "', date_added = NOW(), date_modified = NOW()");

        $order_id = $this->db->getLastId();


//        var_dump($data['products']);
//        die();

        // Products
        if (isset($data['products'])) {
            foreach ($data['products'] as $product) {

                $product['price'] = str_replace(",", "", $product['price']);

                $this->db->query("INSERT INTO " . DB_PREFIX . "order_product SET order_id = '" . (int)$order_id . "', product_id = '" . (int)$product['product_id'] . "', name = '" . $this->db->escape($product['name']) . "', model = '" . $this->db->escape($product['model']) . "', quantity = '" . (int)$product['quantity'] . "', price = '" . (float)$product['price'] . "', total = '" . (float)$product['total'] . "', tax = '" . (int)0 . "', reward = '" . (int)0 . "'");

                $order_product_id = $this->db->getLastId();

                foreach ($product['option'] as $option) {
                    $this->db->query("INSERT INTO " . DB_PREFIX . "order_option SET order_id = '" . (int)$order_id . "', order_product_id = '" . (int)$order_product_id . "', product_option_id = '" . (int)$option['product_option_id'] . "', product_option_value_id = '" . (int)0 . "', name = '" . $this->db->escape($option['name']) . "', `value` = '" . $this->db->escape($option['value']) . "', `type` = '" . $this->db->escape($option['type']) . "'");
                }
            }
        }

        // Gift Voucher
        $this->load->model('extension/total/voucher');

        // Vouchers
        if (isset($data['vouchers'])) {
            foreach ($data['vouchers'] as $voucher) {
                $this->db->query("INSERT INTO " . DB_PREFIX . "order_voucher SET order_id = '" . (int)$order_id . "', description = '" . $this->db->escape($voucher['description']) . "', code = '" . $this->db->escape($voucher['code']) . "', from_name = '" . $this->db->escape($voucher['from_name']) . "', from_email = '" . $this->db->escape($voucher['from_email']) . "', to_name = '" . $this->db->escape($voucher['to_name']) . "', to_email = '" . $this->db->escape($voucher['to_email']) . "', voucher_theme_id = '" . (int)$voucher['voucher_theme_id'] . "', message = '" . $this->db->escape($voucher['message']) . "', amount = '" . (float)$voucher['amount'] . "'");

                $order_voucher_id = $this->db->getLastId();

                $voucher_id = $this->model_extension_total_voucher->addVoucher($order_id, $voucher);

                $this->db->query("UPDATE " . DB_PREFIX . "order_voucher SET voucher_id = '" . (int)$voucher_id . "' WHERE order_voucher_id = '" . (int)$order_voucher_id . "'");
            }
        }

        // Totals
        if (isset($data['totals'])) {
            foreach ($data['totals'] as $total) {
                $this->db->query("INSERT INTO " . DB_PREFIX . "order_total SET order_id = '" . (int)$order_id . "', code = '" . $this->db->escape($total['code']) . "', title = '" . $this->db->escape($total['title']) . "', `value` = '" . (float)$total['value'] . "', sort_order = '" . (int)$total['sort_order'] . "'");
            }
        }

        return $order_id;
    }

    public function historyorder($data)
    {
        $order_history_id = $this->db->getLastId();

        $this->db->query("INSERT INTO " . DB_PREFIX . "order_history SET order_history_id = '" . (int)$order_history_id . "', order_id = '" . (int)$data['order_id'] . "', order_status_id = '" . (int)$data['order_status_id'] . "', `notify` = '" . (float)$data['notify'] . "', comment = '" . $this->db->escape($data['comment']) . "', date_added = '" . $this->db->escape($data['date_added']) ."'");

        return $order_history_id;
    }

    public function getClientStore($id_store)
    {
        $query = $this->db->query("SELECT customer_id,firstname,lastname,email,telephone FROM " . DB_PREFIX . "customer WHERE store_id = ". (int)$id_store);

        return $query->rows;

    }


}
