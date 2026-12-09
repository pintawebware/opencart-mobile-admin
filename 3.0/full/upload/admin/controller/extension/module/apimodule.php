<?php

class ControllerExtensionModuleApimodule extends Controller
{
    private $error = [];
    private $API_VERSION = 0;
    private $OPENCART_VERSION = 0;

    private $get_site_info_url = 'https://check.pinta.com.ua/api/site';
    private $device_url = 'https://check.pinta.com.ua/api/device';
    private $get_push_limit_url = 'https://check.pinta.com.ua/api/site/push';

    const API_METHODS = [
        'login',
        'getOption',
        'addOrder',
        'statistic',
        'orders',
        'getorderinfo',
        'paymentanddelivery',
        'orderproducts',
        'orderhistory',
        'orderstatuses',
        'changestatus',
        'delivery',
        'clients',
        'products',
        'productinfo',
        'getSubstatus',
        'clientinfo',
        'clientorders',
        'updatedevicetoken',
        'deletedevicetoken',
        'updateProduct',
        'getReview',
        'mainImage',
        'deleteImage',
        'getCategories',
        'newOrder',
        'getClient',
        'getCountry',
        'setZone',
        'getCustomerGroup',
        'getMethodShipping',
        'getMethodPayment',
        'getStore',
        'getCurrency',
        'getProducts',
        'addReview',
        'editReview',
        'dailysummary',
        'summarycron',
        'pair', // keep new methods at the END: event codes are keyed by list position
        'lowstock',
    ];

    public function __construct($registry)
    {
        parent::__construct($registry);
        $this->load->model('extension/module/apimodule');

        $this->API_VERSION = $this->model_extension_module_apimodule->getVersion();
        $this->OPENCART_VERSION = substr(VERSION, 0, 3);
    }

    public function checkVersion()
    {
        $return = false;

        //$curl_handle = curl_init();
        //curl_setopt($curl_handle, CURLOPT_URL,'https://opencartapp.pro/app/index.php?opencart_version='.$this->OPENCART_VERSION);
        //curl_setopt($curl_handle, CURLOPT_CONNECTTIMEOUT, 2);
        //curl_setopt($curl_handle, CURLOPT_RETURNTRANSFER, 1);
        //curl_setopt($curl_handle, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 5.1; rv:31.0) Gecko/20100101 Firefox/31.0');
        //$json = curl_exec($curl_handle);
        //curl_close($curl_handle);
        //$version = json_decode($json,1);

        //if($this->API_VERSION <(float)$version['version']){
        //    $return = $version['version'];
        //}
        return $return;
    }

    public function index()
    {
        $this->load->language('extension/module/apimodule');
        $this->document->setTitle(strip_tags($this->language->get('heading_title')));
        $this->document->addStyle('/admin/view/stylesheet/module-apimodule.css');
        $this->document->addScript('view/javascript/module-apimodule.js');
        $this->document->addScript('view/javascript/qrcode.js');
        $this->load->model('setting/setting');

        $can_modify = $this->user->hasPermission('modify', 'extension/module/apimodule');
        if ($can_modify) { // read-only admins must not write settings or see the cron secret
            $this->model_extension_module_apimodule->install(); // idempotent: creates the summary cache table on upgrade
            $this->ensureEvents(); // idempotent: registers events for endpoints added since the module was installed
            $this->ensureSummarySettings();
        }

        if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate()) {
            $this->model_setting_setting->editSetting('module_apimodule', $this->prepareSettings($this->request->post));
            $this->session->data['success'] = $this->language->get('text_success');
            $this->response->redirect($this->url->link(
                'marketplace/extension',
                'user_token=' . $this->session->data['user_token'] . '&type=module',
                true
            ));
        }

        $data['heading_title'] = $this->language->get('heading_title');

        $data['text_edit'] = $this->language->get('text_edit');
        $data['text_enabled'] = $this->language->get('text_enabled');
        $data['text_disabled'] = $this->language->get('text_disabled');
        $data['text_default'] = $this->language->get('text_default');
        $data['entry_store'] = $this->language->get('entry_store');

        $data['entry_status'] = $this->language->get('entry_status');
        $data['entry_token_ttl_days'] = $this->language->get('entry_token_ttl_days');
        $data['help_token_ttl_days'] = $this->language->get('help_token_ttl_days');

        $data['button_save'] = $this->language->get('button_save');
        $data['button_cancel'] = $this->language->get('button_cancel');
        $data['button_update'] = $this->language->get('button_update');

        if (isset($this->error['warning'])) {
            $data['error_warning'] = $this->error['warning'];
        } else {
            $data['error_warning'] = '';
        }

        $data['breadcrumbs'] = [];

        $data['breadcrumbs'][] = [
            'text' => $this->language->get('text_home'),
            'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true),
        ];

        $data['breadcrumbs'][] = [
            'text' => $this->language->get('text_module'),
            'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module', true),
        ];

        $data['breadcrumbs'][] = [
            'text' => $this->language->get('heading_title'),
            'href' => $this->url->link('extension/module/apimodule', 'user_token=' . $this->session->data['user_token'], true),
        ];

        $data['action'] = $this->url->link('extension/module/apimodule', 'user_token=' . $this->session->data['user_token'], true);

        $data['cancel'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module', true);

        if (isset($this->request->post['module_apimodule_status'])) {
            $data['module_apimodule_status'] = $this->request->post['module_apimodule_status'];
        } else {
            $data['module_apimodule_status'] = $this->config->get('module_apimodule_status');
        }

        if (isset($this->request->post['module_apimodule_token_ttl_days'])) {
            $data['token_ttl_days'] = $this->request->post['module_apimodule_token_ttl_days'];
        } else {
            $data['token_ttl_days'] = (int)$this->config->get('module_apimodule_token_ttl_days') > 0 ? (int)$this->config->get('module_apimodule_token_ttl_days') : 30;
        }

        $data['summary'] = $this->summarySettingsForView($this->request->post);
        $data['ai_key_set'] = (string)$this->config->get('module_apimodule_ai_key') !== '';
        $data['summary_cron_url'] = !$can_modify ? '' : rtrim(HTTP_CATALOG, '/') . '/index.php?route=module/apimodule/summarycron&cron_token=' . $this->config->get('module_apimodule_summary_cron_token');

        $data['stores'] = $this->getStores();

        if (isset($this->request->post['apimodule_store'])) {
            $data['module_apimodule_store'] = $this->request->post['module_apimodule_store'];
        } else {
            $data['module_apimodule_store'] = $this->config->get('module_apimodule_store');
        }

        if (!extension_loaded('zip')) {
            $data['ext'] = 'not installed zip extension for update';
        } else {
            $data['ext'] = '';
        }

        if (isset($this->session->data['error'])) {
            $data['error'] = $this->session->data['error'];

            unset($this->session->data['error']);
        } else {
            $data['error'] = '';
        }

        $site_info = $this->getSiteInfo();
        $data['devices'] = $site_info['devices'] ?? [];
        $data['site_id'] = $site_info['site_id'] ?? '';
        $get_push_limit = $this->getPushLimit($data['site_id']);
        $is_limit_exeded = $get_push_limit['isLimitExeded'] ?? false;
        if ($is_limit_exeded) {
            $data['error'] = $this->language->get('error_push_limit');
        }

        $data['delete_action'] = $this->url->link(
            'extension/module/apimodule/deleteDevice',
            'user_token=' . $this->session->data['user_token'],
            true
        );

        $can_modify = $this->user->hasPermission('modify', 'extension/module/apimodule');
        $data['can_modify'] = $can_modify;
        $data['connections'] = array();
        if ($can_modify) {
            $this->ensurePairingSchema();
            $data['connections'] = $this->db->query("SELECT t.`id`, t.`device_name`, t.`created_at`, t.`last_used_at`, u.`username` FROM `" . DB_PREFIX . "user_token_mob_api` t LEFT JOIN `" . DB_PREFIX . "user` u ON u.`user_id` = t.`user_id` WHERE t.`device_name` IS NOT NULL ORDER BY t.`id` DESC")->rows;
        }
        $data['pair_action'] = $this->url->link('extension/module/apimodule/pairCreate', 'user_token=' . $this->session->data['user_token'], true);
        $data['revoke_action'] = $this->url->link('extension/module/apimodule/revokeConnection', 'user_token=' . $this->session->data['user_token'], true);
        foreach (array('text_mobile_heading', 'text_mobile_help', 'entry_device_name', 'button_pair', 'text_pair_scan', 'text_pair_text', 'text_pair_expires', 'text_connections', 'text_no_connections', 'column_device', 'column_user', 'column_created', 'column_last_used', 'button_revoke', 'text_revoke_confirm', 'text_revoked', 'text_never', 'error_pair') as $k) {
            $data[$k] = $this->language->get($k);
        }

        $data['image_spinner_src'] = 'view/image/apimodule/spinner.gif';

        $data['header'] = $this->load->controller('common/header');
        $data['column_left'] = $this->load->controller('common/column_left');
        $data['footer'] = $this->load->controller('common/footer');

        $data['version'] = $version = $this->checkVersion();
        $data['current_version'] = $this->API_VERSION;
        $data['update'] = $this->url->link(
            'extension/module/apimodule/update&v=' . $version,
            'user_token=' . $this->session->data['user_token'],
            true
        );

        $this->response->setOutput($this->load->view('extension/module/apimodule', $data));
    }

    private function summaryKeys()
    {
        return array('summary_status', 'summary_lang', 'summary_time', 'summary_low_stock', 'summary_stuck_statuses', 'summary_cron_token', 'lowstock_status', 'lowstock_threshold', 'ai_provider', 'ai_base_url', 'ai_model', 'ai_key');
    }

    private function summaryDefaults()
    {
        return array(
            'module_apimodule_summary_status' => 0,
            'module_apimodule_summary_lang' => 'en',
            'module_apimodule_summary_time' => '08:00',
            'module_apimodule_summary_low_stock' => 3,
            'module_apimodule_lowstock_status' => 0,
            'module_apimodule_lowstock_threshold' => 3,
            'module_apimodule_summary_stuck_statuses' => '',
            'module_apimodule_summary_cron_token' => $this->newSecret(),
            'module_apimodule_ai_provider' => '',
            'module_apimodule_ai_base_url' => '',
            'module_apimodule_ai_model' => '',
            'module_apimodule_ai_key' => ''
        );
    }

    private function newSecret()
    {
        return bin2hex(function_exists('random_bytes') ? random_bytes(16) : openssl_random_pseudo_bytes(16));
    }

    /** Settings saved in a form POST replace the whole module_apimodule group, so carry over what the form never shows. */
    private function prepareSettings($post)
    {
        foreach ($this->summaryKeys() as $k) {
            if (isset($post['module_apimodule_' . $k]) && is_string($post['module_apimodule_' . $k])) {
                $post['module_apimodule_' . $k] = trim($post['module_apimodule_' . $k]);
            }
        }
        $keep = array('summary_cron_token', 'ai_key', 'token_ttl_days');
        foreach ($keep as $k) {
            $old = (string)$this->config->get('module_apimodule_' . $k);
            if (!isset($post['module_apimodule_' . $k]) || $post['module_apimodule_' . $k] === '') {
                $post['module_apimodule_' . $k] = $old;
            }
        }
        if (!empty($post['module_apimodule_ai_key_clear'])) {
            $post['module_apimodule_ai_key'] = '';
        }
        unset($post['module_apimodule_ai_key_clear']);
        if ($post['module_apimodule_summary_cron_token'] === '') {
            $post['module_apimodule_summary_cron_token'] = $this->newSecret();
        }
        return $post;
    }

    private function validateSummary($post)
    {
        $p = function ($k) use ($post) {
            return isset($post['module_apimodule_' . $k]) && is_string($post['module_apimodule_' . $k]) ? trim($post['module_apimodule_' . $k]) : '';
        };
        $bad = array();
        if (!in_array($p('summary_lang'), array('', 'uk', 'ru', 'en'), true)) {
            $bad[] = 'summary_lang';
        }
        if ($p('summary_time') !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $p('summary_time'))) {
            $bad[] = 'summary_time';
        }
        if ($p('summary_low_stock') !== '' && !ctype_digit($p('summary_low_stock'))) {
            $bad[] = 'summary_low_stock';
        }
        foreach (array('lowstock_status', 'lowstock_threshold') as $k) { // an array-valued field must not reach the settings table
            if (isset($post['module_apimodule_' . $k]) && !is_string($post['module_apimodule_' . $k])) {
                $bad[] = $k;
            }
        }
        if ($p('lowstock_status') !== '' && !in_array($p('lowstock_status'), array('0', '1'), true)) {
            $bad[] = 'lowstock_status';
        }
        if ($p('lowstock_threshold') !== '' && (!ctype_digit($p('lowstock_threshold')) || strlen($p('lowstock_threshold')) > 9)) {
            $bad[] = 'lowstock_threshold';
        }
        if ($p('summary_stuck_statuses') !== '' && !preg_match('/^\d+(\s*,\s*\d+)*$/', $p('summary_stuck_statuses'))) {
            $bad[] = 'summary_stuck_statuses';
        }
        if (!in_array($p('ai_provider'), array('', 'openai', 'custom'), true)) {
            $bad[] = 'ai_provider';
        }
        if ($p('ai_base_url') !== '' && !preg_match('#^(https://[^\s/]+|http://(localhost|127\.0\.0\.1|\[::1\]|host\.docker\.internal)(:\d+)?)(/\S*)?$#i', $p('ai_base_url'))) {
            $bad[] = 'ai_base_url';
        }
        return $bad;
    }

    private function summarySettingsForView($post)
    {
        $out = array();
        foreach ($this->summaryKeys() as $k) {
            if ($k === 'ai_key' || $k === 'summary_cron_token') {
                continue;
            }
            $key = 'module_apimodule_' . $k;
            $v = isset($post[$key]) ? $post[$key] : $this->config->get($key);
            $out[$k] = is_scalar($v) ? (string)$v : '';
        }
        $out['summary_status'] = $out['summary_status'] === '1' ? '1' : '0';
        if ($out['summary_lang'] === '') {
            $out['summary_lang'] = 'en';
        }
        if ($out['summary_time'] === '') {
            $out['summary_time'] = '08:00';
        }
        if ($out['summary_low_stock'] === '') {
            $out['summary_low_stock'] = 3;
        }
        $out['lowstock_status'] = $out['lowstock_status'] === '1' ? '1' : '0';
        if ($out['lowstock_threshold'] === '') {
            $out['lowstock_threshold'] = 3;
        }
        return $out;
    }

    /** Upgrade path: a module upgraded over files has no summary settings/cron token yet. Never overwrites existing values. */
    private function ensureSummarySettings()
    {
        $this->load->model('setting/setting');
        $current = $this->model_setting_setting->getSetting('module_apimodule');
        $missing = array_diff_key($this->summaryDefaults(), $current);
        if ($missing) {
            $this->model_setting_setting->editSetting('module_apimodule', array_merge($current, $missing));
            foreach ($missing as $k => $v) {
                $this->config->set($k, $v);
            }
        }
    }

    /** Low stock: the order side (catalog) and the product save side (admin). */
    private function stockEvents()
    {
        return array(
            'apimodule_after_lowstock_order' => array('catalog/model/checkout/order/addOrderHistory/after', 'extension/module/apimodule/afterOrderStock'),
            'apimodule_after_lowstock_product' => array('admin/model/catalog/product/editProduct/after', 'extension/module/apimodule/afterEditProduct')
        );
    }

    private function ensureStockEvents()
    {
        $this->load->model('setting/event');
        foreach ($this->stockEvents() as $code => $e) {
            if (!$this->model_setting_event->getEventByCode($code)) {
                $this->model_setting_event->addEvent($code, $e[0], $e[1]);
            }
        }
    }

    private function ensureEvents()
    {
        $this->load->model('setting/event');
        $this->ensureStockEvents();
        foreach (self::API_METHODS as $key => $value) {
            if (!$this->model_setting_event->getEventByCode('apimodule_before_router' . $key)) {
                $this->model_setting_event->addEvent(
                    'apimodule_before_router' . $key,
                    'catalog/controller/module/apimodule/' . $value . '/before',
                    'extension/module/apimodule/routerIndex'
                );
            }
        }
    }

    private function getStores()
    {
        $this->load->model('setting/store');

        $data_stores = [];

        $data_stores[] = [
            'store_id' => 0,
            'name'     => $this->config->get('config_name') . ' (' . $this->language->get('text_default') . ')',
            'url'      => $this->config->get('config_secure') ? HTTPS_CATALOG : HTTP_CATALOG,
        ];

        $store_results = $this->model_setting_store->getStores();

        foreach ($store_results as $result) {
            $data_stores[] = [
                'store_id' => $result['store_id'],
                'name'     => $result['name'],
                'url'      => $result['url'],
            ];
        }

        return $data_stores;
    }

    private function getBaseUrl()
    {
        $protocol = 'http' . (empty($_SERVER['HTTPS']) ? '' : 's');
        if ($protocol == 'http') {
            $base_url = HTTP_CATALOG;
        } else {
            $base_url = HTTPS_CATALOG;
        }

        return rtrim($base_url, '/');
    }

    private function getSiteInfo() {
        if ($this->getApiAccessKey() === '') {
            return false;
        }
        $url = $this->get_site_info_url . '?url=' . $this->getBaseUrl();

        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->getApiAccessKey()
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $response = curl_exec($ch);
        curl_close($ch);

        $result = json_decode($response, true);

        if ($result['success']) {
            if (isset($result['data'][0]['devices']) && $result['data'][0]['devices']) {
                $server_time_zone = new DateTimeZone(date_default_timezone_get());
                foreach ($result['data'][0]['devices'] as $device) {
                    $created_at = new DateTime($device['createdAt'], new DateTimeZone('UTC'));
                    $created_at->setTimezone($server_time_zone);
                    $created_at_formatted = $created_at->format('d.m.Y H:i:s');
                    $devices[] = [
                        'device_id' => $device['deviceId'],
                        'device_model' => $device['deviceName'],
                        'device_token' => $device['fcmToken'],
                        'device_platform' => $device['platform'],
                        'created_at' => $created_at_formatted
                    ];
                }
            } else {
                $devices = [];
            }
            $site_id = $result['data'][0]['id'] ?? '';
            $site_token = $result['data'][0]['siteToken'] ?? '';
            $account_type = $result['data'][0]['accountType'] ?? '';
            $push_count = $result['data'][0]['pushCount'] ?? 0;

            return compact('devices', 'site_id', 'site_token', 'account_type', 'push_count');
        }

        return false;
    }

    private function getApiAccessKey()
    {
        // Pinta push backend key: define('PINTA_MOBILE_API_KEY', '...') in config.php; without it push notifications and the device list are off
        return defined('PINTA_MOBILE_API_KEY') ? (string)PINTA_MOBILE_API_KEY : '';
    }

    const MODULE_VERSION = '2.10.1';
    const PAIRING_TTL = 600; // seconds a pairing code stays valid

    /** Idempotent: connection columns on the token table and the one-time pairing code table. */
    private function ensurePairingSchema()
    {
        $t = DB_PREFIX . "user_token_mob_api";
        $this->db->query("CREATE TABLE IF NOT EXISTS `" . $t . "` (`id` INT NOT NULL PRIMARY KEY AUTO_INCREMENT, `user_id` INT NOT NULL, `token` VARCHAR(32) NOT NULL)");
        foreach (array('device_name' => 'VARCHAR(100) NULL', 'created_at' => 'DATETIME NULL', 'last_used_at' => 'DATETIME NULL') as $col => $def) {
            if (!$this->db->query("SHOW COLUMNS FROM `" . $t . "` LIKE '" . $col . "'")->num_rows) {
                $this->db->query("ALTER TABLE `" . $t . "` ADD COLUMN `" . $col . "` " . $def);
            }
        }
        $this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "mob_api_pairing` (`id` INT NOT NULL AUTO_INCREMENT, `code_hash` CHAR(64) NOT NULL, `user_id` INT NOT NULL, `device_name` VARCHAR(100) NOT NULL DEFAULT '', `created_at` DATETIME NOT NULL, `expires_at` DATETIME NOT NULL, `used_at` DATETIME NULL, PRIMARY KEY (`id`), UNIQUE KEY `code_hash` (`code_hash`)) ENGINE=InnoDB DEFAULT CHARSET=utf8");
    }

    /** POST: creates a one-time pairing code (10 minutes, stored as sha256) for the logged-in admin and returns the QR payload. */
    public function pairCreate()
    {
        $this->load->language('extension/module/apimodule');
        $json = array();
        if ($this->request->server['REQUEST_METHOD'] !== 'POST' || !$this->user->hasPermission('modify', 'extension/module/apimodule')) {
            $json['error'] = $this->language->get('error_permission');
        } elseif (!$this->user->getId()) {
            $json['error'] = $this->language->get('error_pair');
        } else {
            $this->ensurePairingSchema();
            $p = DB_PREFIX . "mob_api_pairing";
            $device = isset($this->request->post['device_name']) && is_string($this->request->post['device_name']) ? trim($this->request->post['device_name']) : '';
            $device = function_exists('mb_substr') ? mb_substr($device, 0, 100, 'UTF-8') : substr($device, 0, 100);
            $this->db->query("DELETE FROM `" . $p . "` WHERE `expires_at` < NOW() - INTERVAL 1 DAY");
            $code = strtoupper(bin2hex(function_exists('random_bytes') ? random_bytes(10) : openssl_random_pseudo_bytes(10))); // 80 bits
            $this->db->query("INSERT INTO `" . $p . "` SET `code_hash` = '" . $this->db->escape(hash('sha256', $code)) . "', `user_id` = " . (int)$this->user->getId() . ", `device_name` = '" . $this->db->escape($device) . "', `created_at` = NOW(), `expires_at` = NOW() + INTERVAL " . self::PAIRING_TTL . " SECOND");
            $json['code'] = $code;
            $json['expires_in'] = self::PAIRING_TTL;
            $json['payload'] = json_encode(array('v' => 1, 'u' => $this->getBaseUrl(), 'c' => $code, 'm' => self::MODULE_VERSION), defined('JSON_UNESCAPED_SLASHES') ? JSON_UNESCAPED_SLASHES : 0);
        }
        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }

    /** POST: revokes one paired device (its token stops working at once). */
    public function revokeConnection()
    {
        $this->load->language('extension/module/apimodule');
        $json = array();
        if ($this->request->server['REQUEST_METHOD'] !== 'POST' || !$this->user->hasPermission('modify', 'extension/module/apimodule')) {
            $json['error'] = $this->language->get('error_permission');
        } else {
            $this->ensurePairingSchema();
            $this->db->query("DELETE FROM `" . DB_PREFIX . "user_token_mob_api` WHERE `id` = " . (int)(isset($this->request->post['id']) ? $this->request->post['id'] : 0) . " AND `device_name` IS NOT NULL");
            if ($this->db->countAffected() > 0) {
                $json['success'] = $this->language->get('text_revoked');
            } else {
                $json['error'] = $this->language->get('error_pair');
            }
        }
        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }

    public function deleteDevice()
    {
        if ($this->getApiAccessKey() === '') {
            exit(json_encode(['status' => 'error']));
        }
        $device_id = $this->request->post['device_id'];
        $site_id = $this->request->post['site_id'];
        $url = $this->device_url . '?deviceId=' . $device_id . '&siteId=' . $site_id;

        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->getApiAccessKey()
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        curl_close($ch);
        $result = json_decode($response, true);

        if (isset($result['success']) && $result['success'] == true) {
            exit(json_encode(['status' => 'success']));
        }

        exit(json_encode(['status' => 'error']));
    }

    private function getPushLimit($site_id)
    {
        if ($this->getApiAccessKey() === '') {
            return false;
        }
        $url = $this->get_push_limit_url . '?id=' . $site_id;

        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->getApiAccessKey()
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $response = curl_exec($ch);
        curl_close($ch);

        $result = json_decode($response, true);
        return $result;
    }

    /** Empty = keep the stored value; otherwise a whole number of days 1-365. */
    private function validTokenTtl($post)
    {
        if (isset($post['module_apimodule_token_ttl_days']) && !is_string($post['module_apimodule_token_ttl_days'])) {
            return false;
        }
        $v = isset($post['module_apimodule_token_ttl_days']) ? trim($post['module_apimodule_token_ttl_days']) : '';
        return $v === '' || (ctype_digit($v) && (int)$v >= 1 && (int)$v <= 365);
    }

    protected function validate()
    {
        if (!$this->user->hasPermission('modify', 'extension/module/apimodule')) {
            $this->error['warning'] = $this->language->get('error_permission');
        } elseif ($this->validateSummary($this->request->post)) {
            $this->error['warning'] = $this->language->get('error_summary_settings');
        } elseif (!$this->validTokenTtl($this->request->post)) {
            $this->error['warning'] = $this->language->get('error_token_ttl');
        }

        return !$this->error;
    }

    private $path = "update";
    private $fileName = "";

    public function update()
    {
        if (isset($_GET['v'])) {
            //apimobile1.8.ocmod.zip
            $this->fileName = "apimobile" . $_GET['v'] . ".ocmod.zip";
            //$file = file_get_contents("https://opencartapp.pro/app/".$this->OPENCART_VERSION.'/'.$this->fileName);
            // If no temp directory exists create it

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
            curl_setopt($ch, CURLOPT_HEADER, 0);
            curl_setopt($ch, CURLOPT_FAILONERROR, 1);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_URL, "https://opencartapp.pro/app/".$this->OPENCART_VERSION.'/'.$this->fileName);
            $file = curl_exec($ch);
            curl_close($ch);

            if (!is_dir(DIR_UPLOAD . $this->path)) {
                mkdir(DIR_UPLOAD . $this->path, 0777);
            }

            $new_path = DIR_UPLOAD . $this->path . "/" . $this->fileName;
            if (!file_exists($new_path)) {
                file_put_contents( $new_path, $file );
            }

            $this->installPatch();
        } else {
            $this->error['warning'] = "Not version";
        }
        return $this->error;
    }


    public function install()
    {
        $this->model_extension_module_apimodule->install();
        $this->load->model('setting/setting');

        $this->model_setting_setting->editSetting('module_apimodule', array_merge([
            'module_apimodule_status' => 1,
            'version' => '1.7',
            'module_apimodule_store' => ['0']
        ], $this->summaryDefaults()));

        $this->load->model('setting/event');
        $this->model_setting_event->addEvent(
            'apimodule_after_aoh',
            'catalog/model/checkout/order/addOrderHistory/after',
            'extension/module/apimodule/afterAoh'
        );
        $this->model_setting_event->addEvent(
            'apimodule_after_addCustomer',
            'catalog/model/account/customer/addCustomer/after',
            'extension/module/apimodule/afterAddCustomer'
        );
        $this->model_setting_event->addEvent(
            'apimodule_after_addReview',
            'catalog/model/catalog/review/addReview/after',
            'extension/module/apimodule/afterAddReview'
        );
        foreach (self::API_METHODS as $key => $value) {
            $this->model_setting_event->addEvent(
                'apimodule_before_router' . $key,
                'catalog/controller/module/apimodule/' . $value . '/before',
                'extension/module/apimodule/routerIndex'
            );
        }
        $this->ensureStockEvents();
    }

    public function uninstall()
    {
        $this->load->model('setting/setting');
        $this->model_setting_setting->deleteSetting('apimodule');

        $this->model_setting_event->deleteEventByCode('apimodule_after_aoh');
        $this->model_setting_event->deleteEventByCode('apimodule_after_addCustomer');
        $this->model_setting_event->deleteEventByCode('apimodule_after_addReview');
        foreach (array_keys($this->stockEvents()) as $code) {
            $this->model_setting_event->deleteEventByCode($code);
        }
        for ($i = count(self::API_METHODS) - 1; $i >= 0; --$i) {
            $this->model_setting_event->deleteEventByCode('apimodule_before_router' . $i);
        }
        $this->model_extension_module_apimodule->uninstall();
    }

    private function installPatch()
    {
        $this->unzip();
        $ftp = $this->ftp();
        if (isset($ftp['error'])) {
            $this->session->data['error'] = $ftp['error'];
            $this->response->redirect($this->url->link('extension/module/apimodule', 'user_token=' . $this->session->data['user_token'], true));
        }
        $this->php();
        $this->sql();

        $this->clear();
        $this->session->data['success'] = "Модуль успешно обновлен";
        $this->response->redirect($this->url->link('extension/extension', 'user_token=' . $this->session->data['user_token'], true));
    }


    public function unzip()
    {
        $this->load->language('extension/installer');

        $json = [];
        // Sanitize the filename
        $file = DIR_UPLOAD . str_replace(['../', '..\\', '..'], '', $this->path) . '/' . $this->fileName;

        if (!file_exists($file)) {
            $json['error'] = $this->language->get('error_file');
        }

        if (!$json) {
            // Unzip the files
            $zip = new ZipArchive();

            if ($zip->open($file)) {
                $zip->extractTo(DIR_UPLOAD . str_replace(['../', '..\\', '..'], '', $this->path));
                //echo DIR_UPLOAD . str_replace(['../', '..\\', '..'], '', $this->path);

                $zip->close();
            } else {
                $json['error'] = $this->language->get('error_unzip');
            }

            // Remove Zip
            unlink($file);
        }
    }

    public function ftp()
    {
        $this->load->language('extension/installer');

        $json = [];

        // Check FTP status
        if (!$this->config->get('config_ftp_status')) {
            $json['error'] = $this->language->get('error_ftp_status');
        }

        $directory = DIR_UPLOAD . str_replace(['../', '..\\', '..'], '', $this->path ) . '/upload/';

        if (!is_dir($directory)) {
            $json['error'] = $this->language->get('error_directory');
        }

        if (!$json) {
            // Get a list of files ready to upload
            $files = [];

            $path = [$directory . '*'];

            while (count($path) != 0) {
                $next = array_shift($path);

                foreach ((array) glob($next) as $file) {
                    if (is_dir($file)) {
                        $path[] = $file . '/*';
                    }

                    $files[] = $file;
                }
            }

            // Connect to the site via FTP
            $connection = ftp_connect($this->config->get('config_ftp_hostname'), $this->config->get('config_ftp_port'));

            if ($connection) {
                $login = ftp_login($connection, $this->config->get('config_ftp_username'), $this->config->get('config_ftp_password'));

                if ($login) {
                    if ($this->config->get('config_ftp_root')) {
                        $root = ftp_chdir($connection, $this->config->get('config_ftp_root'));
                    } else {
                        $root = ftp_chdir($connection, '/');
                    }

                    if ($root) {
                        foreach ($files as $file) {
                            $destination = substr($file, strlen($directory));

                            // Upload everything in the upload directory
                            // Many people rename their admin folder for security purposes which I believe should be an option during installation just like setting the db prefix.
                            // the following code would allow you to change the name of the following directories and any extensions installed will still go to the right directory.
                            if (substr($destination, 0, 5) == 'admin') {
                                $destination = basename(DIR_APPLICATION) . substr($destination, 5);
                            }

                            if (substr($destination, 0, 7) == 'catalog') {
                                $destination = basename(DIR_CATALOG) . substr($destination, 7);
                            }

                            if (substr($destination, 0, 5) == 'image') {
                                $destination = basename(DIR_IMAGE) . substr($destination, 5);
                            }

                            if (substr($destination, 0, 6) == 'system') {
                                $destination = basename(DIR_SYSTEM) . substr($destination, 6);
                            }

                            if (is_dir($file)) {
                                $list = ftp_nlist($connection, substr($destination, 0, strrpos($destination, '/')));

                                // Basename all the directories because on some servers they don't return the fulll paths.
                                $list_data = [];

                                foreach ($list as $list) {
                                    $list_data[] = basename($list);
                                }

                                if (!in_array(basename($destination), $list_data)) {
                                    if (!ftp_mkdir($connection, $destination)) {
                                        $json['error'] = sprintf($this->language->get('error_ftp_directory'), $destination);
                                    }
                                }
                            }

                            if (is_file($file)) {
                                if (!ftp_put($connection, $destination, $file, FTP_BINARY)) {
                                    $json['error'] = sprintf($this->language->get('error_ftp_file'), $file);
                                }
                            }
                        }
                    } else {
                        $json['error'] = sprintf($this->language->get('error_ftp_root'), $root);
                    }
                } else {
                    $json['error'] = sprintf($this->language->get('error_ftp_login'), $this->config->get('config_ftp_username'));
                }

                ftp_close($connection);
            } else {
                $json['error'] = sprintf(
                    $this->language->get('error_ftp_connection'),
                    $this->config->get('config_ftp_hostname'),
                    $this->config->get('config_ftp_port')
                );
            }
        }
        return $json;
    }

    public function sql()
    {
        $this->load->language('extension/installer');

        $json = [];

        $file = DIR_UPLOAD . str_replace(['../', '..\\', '..'], '', $this->path ) . '/install.sql';

        if (!file_exists($file)) {
            $json['error'] = $this->language->get('error_file');
        }

        if (!$json) {
            $lines = file($file);

            if ($lines) {
                try {
                    $sql = '';

                    foreach ($lines as $line) {
                        if ($line && (substr($line, 0, 2) != '--') && (substr($line, 0, 1) != '#')) {
                            $sql .= $line;

                            if (preg_match('/;\s*$/', $line)) {
                                $sql = str_replace(" `oc_", " `" . DB_PREFIX, $sql);

                                $this->db->query($sql);

                                $sql = '';
                            }
                        }
                    }
                } catch(Exception $exception) {
                    $json['error'] = sprintf(
                        $this->language->get('error_exception'),
                        $exception->getCode(),
                        $exception->getMessage(),
                        $exception->getFile(),
                        $exception->getLine()
                    );
                }
            }
        }
    }

    public function xml()
    {
        $this->load->language('extension/installer');

        $json = [];

        $file = DIR_UPLOAD . str_replace(['../', '..\\', '..'], '', $this->path ) . '/install.xml';

        if (!file_exists($file)) {
            $json['error'] = $this->language->get('error_file');
        }

        if (!$json) {
            $this->load->model('extension/modification');

            // If xml file just put it straight into the DB
            $xml = file_get_contents($file);

            if ($xml) {
                try {
                    $dom = new DOMDocument('1.0', 'UTF-8');
                    $dom->loadXml($xml);

                    $name = $dom->getElementsByTagName('name')->item(0);

                    if ($name) {
                        $name = $name->nodeValue;
                    } else {
                        $name = '';
                    }

                    $code = $dom->getElementsByTagName('code')->item(0);

                    if ($code) {
                        $code = $code->nodeValue;

                        // Check to see if the modification is already installed or not.
                        $modification_info = $this->model_extension_modification->getModificationByCode($code);

                        if ($modification_info) {
                            $json['error'] = sprintf($this->language->get('error_exists'), $modification_info['name']);
                        }
                    } else {
                        $json['error'] = $this->language->get('error_code');
                    }

                    $author = $dom->getElementsByTagName('author')->item(0);

                    if ($author) {
                        $author = $author->nodeValue;
                    } else {
                        $author = '';
                    }

                    $version = $dom->getElementsByTagName('version')->item(0);

                    if ($version) {
                        $version = $version->nodeValue;
                    } else {
                        $version = '';
                    }

                    $link = $dom->getElementsByTagName('link')->item(0);

                    if ($link) {
                        $link = $link->nodeValue;
                    } else {
                        $link = '';
                    }

                    $modification_data = [
                        'name' => $name,
                        'code' => $code,
                        'author' => $author,
                        'version' => $version,
                        'link' => $link,
                        'xml' => $xml,
                        'status' => 1,
                    ];

                    if (!$json) {
                        $this->model_extension_modification->addModification($modification_data);
                    }
                } catch(Exception $exception) {
                    $json['error'] = sprintf(
                        $this->language->get('error_exception'),
                        $exception->getCode(),
                        $exception->getMessage(),
                        $exception->getFile(),
                        $exception->getLine()
                    );
                }
            }
        }
    }

    public function php()
    {
        $this->load->language('extension/installer');

        $json = [];

        if (!$this->user->hasPermission('modify', 'extension/installer')) {
            $json['error'] = $this->language->get('error_permission');
        }

        $file = DIR_UPLOAD . str_replace(['../', '..\\', '..'], '', $this->path) . '/install.php';

        if (!file_exists($file)) {
            $json['error'] = $this->language->get('error_file');
        }

        if (!$json) {
            try {
                include($file);
            } catch(Exception $exception) {
                $json['error'] = sprintf(
                    $this->language->get('error_exception'),
                    $exception->getCode(),
                    $exception->getMessage(),
                    $exception->getFile(),
                    $exception->getLine()
                );
            }
        }
    }

    public function remove()
    {
        $this->load->language('extension/installer');

        $json = [];

        $directory = DIR_UPLOAD . str_replace(['../', '..\\', '..'], '', $this->path);

        if (!is_dir($directory)) {
            $json['error'] = $this->language->get('error_directory');
        }

        if (!$json) {
            // Get a list of files ready to upload
            $files = [];

            $path = [$directory];

            while (count($path) != 0) {
                $next = array_shift($path);

                // We have to use scandir function because glob will not pick up dot files.
                foreach (array_diff(scandir($next), ['.', '..']) as $file) {
                    $file = $next . '/' . $file;

                    if (is_dir($file)) {
                        $path[] = $file;
                    }

                    $files[] = $file;
                }
            }

            rsort($files);

            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                } elseif (is_dir($file)) {
                    rmdir($file);
                }
            }

            if (file_exists($directory)) {
                rmdir($directory);
            }

            $json['success'] = $this->language->get('text_success');
        }
    }

    public function clear()
    {
        $this->load->language('extension/installer');

        $json = [];

        if (!$json) {
            $directories = glob(DIR_UPLOAD . 'update', GLOB_ONLYDIR);

            foreach ($directories as $directory) {
                // Get a list of files ready to upload
                $files = [];

                $path = [$directory];

                while (count($path) != 0) {
                    $next = array_shift($path);

                    // We have to use scandir function because glob will not pick up dot files.
                    foreach (array_diff(scandir($next), ['.', '..']) as $file) {
                        $file = $next . '/' . $file;

                        if (is_dir($file)) {
                            $path[] = $file;
                        }

                        $files[] = $file;
                    }
                }

                rsort($files);

                foreach ($files as $file) {
                    if (is_file($file)) {
                        unlink($file);
                    } elseif (is_dir($file)) {
                        rmdir($file);
                    }
                }

                if (file_exists($directory)) {
                    rmdir($directory);
                }
            }

            $json['success'] = $this->language->get('text_clear');
        }
    }

    // ---- Low stock -------------------------------------------------------
    // The order side runs in the catalog (apimodule::afterOrderStock). A product save happens here in the admin, so the
    // push is sent from here: same check (the catalog model, loaded by file) and the same push service as the catalog side.

    const LOWSTOCK_AUTH_URL = 'https://check.pinta.com.ua/api/auth';
    const LOWSTOCK_FCM_URL = 'https://fcm.googleapis.com/v1/projects/pinta-7691f/messages:send';

    // admin/model/catalog/product/editProduct/after
    public function afterEditProduct(&$route = '', &$args = array(), &$output = null)
    {
        if (!empty($args[0])) {
            $this->lowStockCheck((int)$args[0]);
        }
    }

    private function lowStockCheck($product_id)
    {
        ob_start(); // runs inside the product save redirect: no warning may reach the output
        try {
            // the admin only loads the 'config' settings group at startup, the module's own group has to be read
            $this->load->model('setting/setting');
            $cfg = $this->model_setting_setting->getSetting('module_apimodule');
            foreach (array('lowstock_status', 'lowstock_threshold') as $k) {
                if (isset($cfg['module_apimodule_' . $k])) {
                    $this->config->set('module_apimodule_' . $k, $cfg['module_apimodule_' . $k]);
                }
            }
            if (!class_exists('ModelExtensionModuleApimoduleLowstock', false)) {
                // DIR_CATALOG is the catalog root on a standard install; some installs point it into catalog/controller/
                foreach (array(DIR_CATALOG, DIR_APPLICATION . '../catalog/') as $dir) {
                    if (is_file($dir . 'model/extension/module/apimodule_lowstock.php')) {
                        require_once($dir . 'model/extension/module/apimodule_lowstock.php');
                        break;
                    }
                }
            }
            $m = new ModelExtensionModuleApimoduleLowstock($this->registry);
            if ($m->enabled()) {
                $items = $m->claim(array((int)$product_id));
                if ($items) {
                    $this->lowStockSend($m, $items);
                }
            }
        } catch (\Exception $e) {
            $this->log->write('apimodule low stock: ' . $e->getMessage());
        } catch (\Throwable $e) {
            $this->log->write('apimodule low stock: ' . $e->getMessage());
        }
        ob_end_clean();
    }

    private function lowStockSend($m, $items)
    {
        $site = $this->getSiteInfo();
        if (!$site || empty($site['devices']) || (string)$site['site_id'] === '') {
            return;
        }
        $limit = $this->getPushLimit($site['site_id']);
        if (!is_array($limit) || !isset($limit['isLimitExeded']) || $limit['isLimitExeded']) { // unknown = exceeded, as on the catalog side
            return;
        }
        $auth = $this->lowStockHttp(self::LOWSTOCK_AUTH_URL, array('Authorization: Bearer ' . $this->getApiAccessKey()));
        if (empty($auth['accessToken'])) {
            return;
        }
        foreach ($items as $item) {
            $msg = $m->message($item, $this->getBaseUrl());
            foreach ($site['devices'] as $device) {
                $fields = array('message' => $this->lowStockMessage($msg, $device['device_platform']));
                $fields['message']['token'] = $device['device_token'];
                $res = $this->lowStockHttp(self::LOWSTOCK_FCM_URL, array('Authorization: Bearer ' . $auth['accessToken']), $fields);
                if (is_array($res) && !isset($res['error']) && isset($res['name'])) {
                    $this->lowStockHttp($this->get_push_limit_url, array('Authorization: Bearer ' . $this->getApiAccessKey()), array('id' => $site['site_id'], 'pushCount' => 1));
                }
            }
        }
    }

    private function lowStockMessage($msg, $platform)
    {
        $title = $this->getBaseUrl();
        $out = array(
            'notification' => array('title' => $title, 'body' => $msg['body']),
            'data' => array($msg['action'] => json_encode($msg['data']), 'event_type' => $msg['action'])
        );
        if ($platform == 'ios') {
            $out['apns'] = array(
                'headers' => array('apns-priority' => '10'),
                'payload' => array('aps' => array(
                    'alert' => array('title' => $title, 'body' => $msg['body']),
                    'sound' => 'default', 'content-available' => 1, 'mutable-content' => 1
                ))
            );
        } else {
            $out['android'] = array('priority' => 'high');
        }
        return $out;
    }

    /** GET, or POST of $body as JSON; 5 s connect / 10 s total so a slow push service cannot hang a product save. */
    private function lowStockHttp($url, $headers, $body = null)
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array_merge(array('Content-Type: application/json'), $headers));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        }
        $result = json_decode(curl_exec($ch), true);
        curl_close($ch);
        return is_array($result) ? $result : null;
    }
}
