<?php

require_once DIR_CATALOG . "model/module/apimodule.php";

class ControllerModuleApimodule extends Controller {
    private $error = array();
    private $API_VERSION = 0;
    private $OPENCART_VERSION = 0;

    private $get_site_info_url = 'https://check.pinta.com.ua/api/site';
    private $device_url = 'https://check.pinta.com.ua/api/device';
    private $get_access_token_url = 'https://check.pinta.com.ua/api/auth';
    private $increment_push_count_url = 'https://check.pinta.com.ua/api/site/push';
    private $get_push_limit_url = 'https://check.pinta.com.ua/api/site/push';

    public function __construct( $registry ) {
        parent::__construct( $registry );
        $api = new ModelModuleApimodule($this->registry);
        $this->API_VERSION = $api->getVersion();
        $this->OPENCART_VERSION = substr(VERSION,0,3);
    }

    public function checkVersion(){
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

    public function index() {
        $this->data = $this->load->language('module/apimodule');

        $this->document->setTitle(strip_tags($this->language->get('heading_title')));
        $this->document->addStyle('/admin/view/stylesheet/apimodule/module-apimodule.css');
        $this->document->addStyle('/admin/view/stylesheet/apimodule/bootstrap.css');
        $this->document->addScript('/admin/view/javascript/module-apimodule.js');

        $this->load->model('setting/setting');

        if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate()) {

            $this->model_setting_setting->editSetting('apimodule', $this->request->post);

            $this->session->data['success'] = $this->language->get('text_success');

            $this->redirect($this->url->link('extension/module', 'token=' . $this->session->data['token'], 'SSL'));
        }

        if (isset($this->error['warning'])) {
            $this->data['error_warning'] = $this->error['warning'];
        } else {
            $this->data['error_warning'] = '';
        }

        $this->data['breadcrumbs'] = array();

        $this->data['breadcrumbs'][] = array(
            'text'      => $this->language->get('text_home'),
            'href'      => $this->url->link('common/home', 'token=' . $this->session->data['token'], 'SSL'),
            'separator' => false
        );

        $this->data['breadcrumbs'][] = array(
            'text'      => $this->language->get('text_module'),
            'href'      => $this->url->link('extension/module', 'token=' . $this->session->data['token'], 'SSL'),
            'separator' => ' :: '
        );

        $this->data['breadcrumbs'][] = array(
            'text'      => $this->language->get('heading_title'),
            'href'      => $this->url->link('module/apimodule', 'token=' . $this->session->data['token'], 'SSL'),
            'separator' => ' :: '
        );

        $this->data['action'] = $this->url->link('module/apimodule', 'token=' . $this->session->data['token'], 'SSL');

        $this->data['cancel'] = $this->url->link('extension/module', 'token=' . $this->session->data['token'], 'SSL');

        $this->data['delete_action'] = $this->url->link('module/apimodule/deleteDevice', 'token=' . $this->session->data['token'], 'SSL');

        if (isset($this->request->post['apimodule_status'])) {
            $this->data['apimodule_status'] = $this->request->post['apimodule_status'];
        } else {
            $this->data['apimodule_status'] = $this->config->get('apimodule_status');
        }

        $this->data['stores'] = $this->getStores();

        $site_info = $this->getSiteInfo();
        $this->data['devices'] = isset($site_info['devices']) ? $site_info['devices'] : [];
        $this->data['site_id'] = isset($site_info['site_id']) ? $site_info['site_id'] : '';
        $get_push_limit = $this->getPushLimit($this->data['site_id']);
        $is_limit_exeded = isset($get_push_limit['isLimitExeded']) ? $get_push_limit['isLimitExeded'] : false;

        if (isset($this->request->post['apimodule_store'])) {
            $this->data['apimodule_store'] = $this->request->post['apimodule_store'];
        } else {
            $this->data['apimodule_store'] = $this->config->get('apimodule_store');
        }

        if (!extension_loaded('zip')) {
            $this->data['ext'] = "not installed zip extension for update";
        } else {
            $this->data['ext'] = "";
        }

        if (isset($this->session->data['error'])) {
            $this->data['error'] = $this->session->data['error'];

            unset($this->session->data['error']);
        } else {
            $this->data['error'] = '';
        }
        if ($is_limit_exeded) {
            $this->data['error'] = $this->language->get('error_push_limit');
        }

        $this->load->model('design/layout');

        $this->data['layouts'] = $this->model_design_layout->getLayouts();

        $this->template = 'module/apimodule.tpl';
        $this->children = array(
            'common/header',
            'common/footer'
        );

        $this->data['image_spinner_src'] = 'view/image/apimodule/spinner.gif';
        $this->data['image_trash_src'] = 'view/image/apimodule/trash-can-regular.svg';

        $this->data['version'] = $version = $this->checkVersion();
        $this->data['update'] = $this->url->link('extension/module/apimodule/update&v='.$version, 'token=' . $this->session->data['token'], 'SSL');

        $this->response->setOutput($this->render());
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

    private function getApiAccessKey()
    {
        // Pinta push backend key: define('PINTA_MOBILE_API_KEY', '...') in config.php; without it push notifications and the device list are off
        return defined('PINTA_MOBILE_API_KEY') ? (string)PINTA_MOBILE_API_KEY : '';
    }

    public function deleteDevice()
    {
        if ($this->getApiAccessKey() === '') {
            exit(json_encode(['status' => 'error']));
        }
        if (!$this->user->hasPermission('modify', 'module/apimodule')) {
            exit(json_encode(['status' => 'error']));
        }
        $device_id = $this->request->post['device_id'];
        $site_id = $this->request->post['site_id'];
        $url = $this->device_url . '?' . http_build_query(array('deviceId' => $device_id, 'siteId' => $site_id));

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

    protected function validate() {
        if (!$this->user->hasPermission('modify', 'module/apimodule')) {
            $this->error['warning'] = $this->language->get('error_permission');
        }

        if (!$this->error) {
            return true;
        } else {
            return false;
        }
    }

    private $path = "update";
    private $fileName = "";

    public function update() {

        if (!$this->user->hasPermission('modify', 'module/apimodule') || !$this->user->hasPermission('modify', 'extension/installer') || !isset($_GET['v']) || !preg_match('/^[0-9.]+$/D', $_GET['v'])) {
            $this->error['warning'] = "Not version";
            return $this->error;
        }
        if(isset($_GET['v'])) {
            //apimobile1.8.ocmod.zip
            $this->fileName = "apimobile" . $_GET['v'] .".ocmod.zip";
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

            $new_path = DIR_UPLOAD . $this->path ."/" . $this->fileName;
            if(!file_exists($new_path)) {
                file_put_contents( $new_path, $file );
            }

            $this->installPatch();
        }else{
            $this->error['warning'] = "Not version";
        }
        return $this->error;
    }


    public function install() {

        $this->db->query("CREATE TABLE IF NOT EXISTS " . DB_PREFIX."user_token_mob_api (id INT NOT NULL PRIMARY KEY AUTO_INCREMENT, user_id INT NOT NULL, token VARCHAR(32) NOT NULL, expires_at DATETIME NULL, pw_fp CHAR(64) NULL )");
        // $this->db->query("CREATE TABLE IF NOT EXISTS " . DB_PREFIX."user_device_mob_api (id INT NOT NULL PRIMARY KEY AUTO_INCREMENT, user_id INT NOT NULL, device_token VARCHAR(500) , os_type VARCHAR(20))");

        $this->load->model('setting/setting');
        $this->model_setting_setting->editSetting('apimodule', ['apimodule_store' => ['0']]);

    }

        public function uninstall()
    {
        $this->load->model('setting/setting');
        $this->model_setting_setting->deleteSetting('apimodule');
        $this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX."user_token_mob_api`");
        $this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "mob_api_login_attempts`");
    }

    private function installPatch() {

        $this->unzip();
        $ftp = $this->ftp();
        if(isset($ftp['error'])){
            $this->session->data['error'] = $ftp['error'];
            $this->response->redirect($this->url->link('module/apimodule', 'token=' . $this->session->data['token'], 'SSL'));
        }
        $this->php();
        $this->sql();

        $this->clear();
        $this->session->data['success'] = "Модуль успешно обновлен";
        $this->response->redirect($this->url->link('extension/extension', 'token=' . $this->session->data['token'], 'SSL'));

    }


    public function unzip() {
        $this->load->language('extension/installer');

        $json = array();
        // Sanitize the filename
        $file = DIR_UPLOAD . str_replace(array('../', '..\\', '..'), '', $this->path) . '/'.$this->fileName;

        if (!file_exists($file)) {
            $json['error'] = $this->language->get('error_file');
        }

        if (!$json) {
            // Unzip the files
            $zip = new ZipArchive();

            if ($zip->open($file)) {
                $zip->extractTo(DIR_UPLOAD . str_replace(array('../', '..\\', '..'), '', $this->path ));
                //echo DIR_UPLOAD . str_replace(array('../', '..\\', '..'), '', $this->path );

                $zip->close();
            } else {
                $json['error'] = $this->language->get('error_unzip');
            }

            // Remove Zip
            unlink($file);
        }

    }

    public function ftp() {
        $this->load->language('extension/installer');

        $json = array();

        // Check FTP status
        if (!$this->config->get('config_ftp_status')) {
            $json['error'] = $this->language->get('error_ftp_status');
        }

        $directory = DIR_UPLOAD . str_replace(array('../', '..\\', '..'), '', $this->path ) . '/upload/';

        if (!is_dir($directory)) {
            $json['error'] = $this->language->get('error_directory');
        }

        if (!$json) {
            // Get a list of files ready to upload
            $files = array();

            $path = array($directory . '*');

            while (count($path) != 0) {
                $next = array_shift($path);

                foreach ((array)glob($next) as $file) {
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
                                $list_data = array();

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
                $json['error'] = sprintf($this->language->get('error_ftp_connection'), $this->config->get('config_ftp_hostname'), $this->config->get('config_ftp_port'));
            }
        }
        return $json;
    }

    public function sql() {
        $this->load->language('extension/installer');

        $json = array();

        $file = DIR_UPLOAD . str_replace(array('../', '..\\', '..'), '', $this->path ) . '/install.sql';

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
                    $json['error'] = sprintf($this->language->get('error_exception'), $exception->getCode(), $exception->getMessage(), $exception->getFile(), $exception->getLine());
                }
            }
        }
    }

    public function xml() {
        $this->load->language('extension/installer');

        $json = array();

        $file = DIR_UPLOAD . str_replace(array('../', '..\\', '..'), '', $this->path ) . '/install.xml';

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

                    $modification_data = array(
                        'name'    => $name,
                        'code'    => $code,
                        'author'  => $author,
                        'version' => $version,
                        'link'    => $link,
                        'xml'     => $xml,
                        'status'  => 1
                    );

                    if (!$json) {
                        $this->model_extension_modification->addModification($modification_data);
                    }
                } catch(Exception $exception) {
                    $json['error'] = sprintf($this->language->get('error_exception'), $exception->getCode(), $exception->getMessage(), $exception->getFile(), $exception->getLine());
                }
            }
        }
    }

    public function php() {
        $this->load->language('extension/installer');

        $json = array();

        if (!$this->user->hasPermission('modify', 'extension/installer')) {
            $json['error'] = $this->language->get('error_permission');
        }

        $file = DIR_UPLOAD . str_replace(array('../', '..\\', '..'), '', $this->path ) . '/install.php';

        if (!file_exists($file)) {
            $json['error'] = $this->language->get('error_file');
        }

        if (!$json) {
            try {
                include($file);
            } catch(Exception $exception) {
                $json['error'] = sprintf($this->language->get('error_exception'), $exception->getCode(), $exception->getMessage(), $exception->getFile(), $exception->getLine());
            }
        }

    }

    public function remove() {
        $this->load->language('extension/installer');

        $json = array();

        $directory = DIR_UPLOAD . str_replace(array('../', '..\\', '..'), '', $this->path );

        if (!is_dir($directory)) {
            $json['error'] = $this->language->get('error_directory');
        }

        if (!$json) {
            // Get a list of files ready to upload
            $files = array();

            $path = array($directory);

            while (count($path) != 0) {
                $next = array_shift($path);

                // We have to use scandir function because glob will not pick up dot files.
                foreach (array_diff(scandir($next), array('.', '..')) as $file) {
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

    public function clear() {
        $this->load->language('extension/installer');

        $json = array();

        if (!$json) {
            $directories = glob(DIR_UPLOAD . 'update', GLOB_ONLYDIR);

            foreach ($directories as $directory) {
                // Get a list of files ready to upload
                $files = array();

                $path = array($directory);

                while (count($path) != 0) {
                    $next = array_shift($path);

                    // We have to use scandir function because glob will not pick up dot files.
                    foreach (array_diff(scandir($next), array('.', '..')) as $file) {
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

    public function sendNotifications($data) 
    {
        $site_info = $this->getSiteInfo();
        if (!$site_info) {            return;        }        $site_id = $site_info['site_id'];
        $get_push_limit = $this->getPushLimit($site_id);
        $is_limit_exeded = isset($get_push_limit['isLimitExeded']) ? $get_push_limit['isLimitExeded'] : true;
        if (!$devices = $site_info['devices']) {
            return;
        }

        if (!$access_token = $this->getAccessToken()) {
            return;
        }

        $this->load->model('sale/order');
        $order = $this->model_sale_order->getOrder($data['order_id']);
        $body = $this->getOrderStatusNameFromOrderStatusId($order['order_status_id'])['name'];

        $data_field = [
            'order_id' => $data['order_id'],
            'order_status_id' => $body,
            'site_url' => $this->getBaseUrl()
        ];

        $msg_data = [
            'action' => $data['action'],
            'body' => $body,
            'data' => $data_field
        ];

        $msg_ios = $this->createMessageIos($msg_data);
        $msg_android = $this->createMessageAndroid($msg_data);

        if (!$is_limit_exeded) {
            foreach ($devices as $device) {
                $fields = ['message' => $device['device_platform'] == 'ios' ? $msg_ios : $msg_android];
                $fields['message']['token'] = $device['device_token'];
                $this->sendCurl($fields, $access_token, $site_id);
            }
        }
    }

    private function createMessageIos($msg_data) {
        return [
            'notification' => [
                'title' => $this->getBaseUrl(),
                'body'=> $msg_data['body']
            ],
            'apns' => [
                'headers' => [
                    'apns-priority' => '10',
                ],
                'payload' => [
                    'aps' => [
                        'alert' => [
                          'title' => $this->getBaseUrl(),
                          'body'=> $msg_data['body']
                        ],
                        'sound' => 'default',
                        'content-available' => 1,
                        'mutable-content' => 1,
                    ],
                ],
            ],   
            'data' => [
                $msg_data['action'] => json_encode($msg_data['data']),
                'event_type' => $msg_data['action']
            ]
        ];
    }

    private function createMessageAndroid($msg_data) {
        return [
            'notification' => [
                'title' => $this->getBaseUrl(),
                'body'=> $msg_data['body']
            ],
            'android' => [
                'priority' => 'high',
            ],
            'data' => [
                $msg_data['action'] => json_encode($msg_data['data']),
                'event_type' => $msg_data['action']
            ]
        ];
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
            $site_id = isset($result['data'][0]['id']) ? $result['data'][0]['id'] : '';
            $site_token = isset($result['data'][0]['siteToken']) ? $result['data'][0]['siteToken'] : '';
            $account_type = isset($result['data'][0]['accountType']) ? $result['data'][0]['accountType'] : '';
            $push_count = isset($result['data'][0]['pushCount']) ? $result['data'][0]['pushCount'] : 0;

            return compact('devices', 'site_id', 'site_token', 'account_type', 'push_count');
        }

        return false;
    }


    private function getAccessToken() {
        $url = $this->get_access_token_url;

        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->getApiAccessKey()
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        curl_close($ch);

        $data = json_decode($response, true);
        if (isset($data['accessToken']) && $data['accessToken']) {
            $access_token = $data['accessToken'];
        } else {
            $access_token = null;   
        }

        return $access_token;
    }

    private function sendCurl($fields, $access_token, $site_id)
    {
        $project_id = 'pinta-7691f';

        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $access_token
        ];
    
        $ch = curl_init('https://fcm.googleapis.com/v1/projects/' . $project_id . '/messages:send');
    
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields));
        $response = curl_exec($ch);
        $result = json_decode($response, true);
        if (!isset($result['error']) && isset($result['name'])) {
            $this->incrementPushCount($site_id, 1);
        }
        curl_close($ch);
    }

    private function incrementPushCount($site_id, $push_count)
    {
        $url = $this->increment_push_count_url;

        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->getApiAccessKey()
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['id' => $site_id, 'pushCount' => $push_count]));
        curl_exec($ch);
        curl_close($ch);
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
        $response = curl_exec($ch);
        curl_close($ch);

        $result = json_decode($response, true);
        return $result;
    }

    private function getOrderStatusNameFromOrderStatusId($order_status_id) {
        $query = $this->db->query("SELECT * FROM " . DB_PREFIX . "order_status WHERE order_status_id = '" . (int)$order_status_id . "' AND language_id = '" . (int)$this->config->get('config_language_id') . "'");

        return $query->rows[0];
    }
}
