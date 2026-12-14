<?php

class ControllerExtensionModuleApimodule extends Controller
{
    private $error = array();
    private $API_VERSION = 0;

    private $get_site_info_url = 'https://check.pinta.com.ua/api/site';
    private $get_access_token_url = 'https://check.pinta.com.ua/api/auth';
    private $increment_push_count_url = 'https://check.pinta.com.ua/api/site/push';
    private $get_push_limit_url = 'https://check.pinta.com.ua/api/site/push';

    public function getVersion()
    {
        return $this->API_VERSION;
    }
    public function __construct( $registry ) {
        parent::__construct( $registry );
        $this->removeOldFiles();
        $this->load->model('setting/setting');

        $this->load->model('extension/module/apimodule');

        $this->API_VERSION = $this->model_extension_module_apimodule->getVersion();

        $setting = $this->model_setting_setting->getSetting('apimodule');

        if(!isset($setting['apimodule_status']) || (isset($setting['apimodule_status']) && $setting['apimodule_status']==0)){

            $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => 'You do not activated module', 'status' => false]));
            return;
        }

    }

    // Older versions kept the model at catalog/model/module/apimodule.php. The
    // extension installer never deletes files, so it stays after an upgrade,
    // and while it exists OpenCart 2.3's compatibility event sends every call
    // to this module's model there: the API fails with "Could not load model".
    // Removed only if it holds the old class and nothing still calls it.
    private function removeOldFiles()
    {
        $path = DIR_APPLICATION . 'model/module/apimodule.php';

        if (is_file($path) && strpos(file_get_contents($path), 'class ModelModuleApimodule') !== false && $this->oldModelUnused()) {
            @unlink($path);
        }
    }

    // Old modifications call the old model when an order is confirmed. It is
    // unused once Modifications > Refresh has built the cache from this
    // version's install.xml and no modification calls it.
    private function oldModelUnused()
    {
        $action = DIR_MODIFICATION . 'system/engine/action.php';

        if (!is_file($action) || strpos(file_get_contents($action), "'extension/module/apimodule/'") === false) {
            return false;
        }

        // "_" matches either quote, so no escaping is needed
        $query = $this->db->query("SELECT COUNT(*) AS total FROM `" . DB_PREFIX . "modification` WHERE xml LIKE '%model(_module/apimodule_)%'");

        return empty($query->row['total']);
    }



    /**
     * @api {get} index.php?route=module/apimodule/orders  getOrders
     * @apiName GetOrders
     * @apiGroup All
     *
     * @apiParam {Token} token your unique token.
     * @apiParam {Number} page number of the page.
     * @apiParam {Number} limit limit of the orders for the page.
     * @apiParam {Array} filter array of the filter params.
     * @apiParam {String} filter[fio] full name of the client.
     * @apiParam {Number} filter[order_status_id] unique id of the order.
     * @apiParam {Number} filter[min_price] min price of order.
     * @apiParam {Number} filter[max_price] max price of order.
     * @apiParam {Date} filter[date_min] min date adding of the order.
     * @apiParam {Date} filter[date_max] max date adding of the order.
     *
     * @apiSuccess {Number} version  Current API version.
     * @apiSuccess {Array} orders  Array of the orders.
     * @apiSuccess {Array} statuses  Array of the order statuses.
     * @apiSuccess {Number} order_id  ID of the order.
     * @apiSuccess {Number} order_number  Number of the order.
     * @apiSuccess {String} fio     Client's FIO.
     * @apiSuccess {String} status  Status of the order.
     * @apiSuccess {String} currency_code  Default currency of the shop.
     * @apiSuccess {String} order[currency_code] currency of the order.
     * @apiSuccess {Number} total  Total sum of the order.
     * @apiSuccess {Date} date_added  Date added of the order.
     * @apiSuccess {Date} total_quantity  Total quantity of the orders.
     *
     *
     *
     *
     * @apiSuccessExample Success-Response:
     *     HTTP/1.1 200 OK
     * {
     *   "Response"
     *   {
     *      "orders":
     *      {
     *            {
     *             "order_id" : "1",
     *             "order_number" : "1",
     *             "fio" : "Anton Kiselev",
     *             "status" : "Сделка завершена",
     *             "total" : "106.00",
     *             "date_added" : "2016-12-09 16:17:02",
     *             "currency_code": "RUB"
     *             },
     *            {
     *             "order_id" : "2",
     *             "order_number" : "2",
     *             "fio" : "Vlad Kochergin",
     *             "status" : "В обработке",
     *             "total" : "506.00",
     *             "date_added" : "2016-10-19 16:00:00",
     *             "currency_code": "RUB"
     *             }
     *       },
     *       "statuses" :
     *       {
     *             {
     *              "name": "Отменено",
     *              "order_status_id": "7",
     *              "language_id": "1"
     *              },
     *             {
     *              "name": "Сделка завершена",
     *              "order_status_id": "5",
     *              "language_id": "1"
     *              },
     *              {
     *               "name": "Ожидание",
     *               "order_status_id": "1",
     *               "language_id": "1"
     *               }
     *       },
     *       "currency_code": "RUB",
     *       "total_quantity": 50,
     *       "total_sum": "2026.00",
     *       "max_price": "1405.00"
     *   },
     *   "Status" : true,
     *   "version": 1.0
     * }
     * @apiErrorExample Error-Response:
     *
     * {
     *      "version": 1.0,
     *      "Status" : false
     *
     * }
     *
     *
     */
    public function orders()
    {

        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');


        $error = $this->valid('', 'sale/order');
        if ($error != null) {

            $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => $error, 'error_code' => $this->auth['code'], 'status' => false]));
            return;
        }

        if (isset($_REQUEST['page']) && (int)$_REQUEST['page'] != 0 && isset($_REQUEST['limit']) && (int)$_REQUEST['limit'] != 0) {
            $page = ($_REQUEST['page'] - 1) * $_REQUEST['limit'];
            $limit = $_REQUEST['limit'];
        } else {
            $page = 0;
            $limit = 9999;
        }

        $this->load->model('extension/module/apimodule');

        if (isset($_REQUEST['filter'])) {

            $orders = $this->model_extension_module_apimodule->getOrders(array('filter' => $_REQUEST['filter'], 'page' => $page, 'limit' => $limit));
        } elseif (isset($_REQUEST['platform']) && $_REQUEST['platform'] == 'android') {
            $filter = [];
            if (isset($_REQUEST['order_status_id'])) {
                $filter['order_status_id'] = $_REQUEST['order_status_id'];
            }
            if (isset($_REQUEST['fio'])) {
                $filter['fio'] = $_REQUEST['fio'];
            }
            if (isset($_REQUEST['min_price']) && $_REQUEST['min_price'] != 0) {
                $filter['min_price'] = $_REQUEST['min_price'];
            } else {
                $filter['min_price'] = 1;
            }
            if (isset($_REQUEST['max_price'])) {
                $filter['max_price'] = $_REQUEST['max_price'];
            } else {
                $filter['max_price'] = $this->model_extension_module_apimodule->getMaxOrderPrice();
            }


            $filter['date_min'] = $_REQUEST['date_min'];
            $filter['date_max'] = $_REQUEST['date_max'];

            $orders = $this->model_extension_module_apimodule->getOrders(array('filter' => $filter, 'page' => $page, 'limit' => $limit));

        } else {
            $orders = $this->model_extension_module_apimodule->getOrders(array('page' => $page, 'limit' => $limit));
        }
        $response = [];
        $orders_to_response = [];

        $currency = $this->model_extension_module_apimodule->getUserCurrency();
        if(empty($currency)){
            $currency = $this->model_extension_module_apimodule->getDefaultCurrency();
        }
        $response['currency_code'] = $currency;

        foreach ($orders->rows as $order) {

            $data['order_number'] = $order['order_id'];
            $data['order_id'] = $order['order_id'];
            if (isset($order['firstname']) && isset($order['lastname'])) {
                $data['fio'] = $order['firstname'] . ' ' . $order['lastname'];
            } else {
                $data['fio'] = $order['payment_firstname'] . ' ' . $order['payment_lastname'];
            }
            $data['status'] = $order['name'];

            $data['total'] = $this->currency->format($order['total'], $order['currency_code'], $order['currency_value']);
            $data['date_added'] = $order['date_added'];
            $data['currency_code'] = $order['currency_code'];
            $orders_to_response[] = $data;

        }

        $response['total_quantity'] = $orders->quantity;
        $response['total_sum'] = number_format($orders->totalsumm, 2, '.', '');
        $response['orders'] = $orders_to_response;
        $response['max_price'] = $this->model_extension_module_apimodule->getMaxOrderPrice();
        $statuses = $this->model_extension_module_apimodule->OrderStatusList();
        $response['statuses'] = $statuses;
        $response['api_version'] = $this->API_VERSION;

        $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'response' => $response, 'status' => true]));
        return;
    }

    /**
     * @api {get} index.php?route=module/apimodule/getorderinfo  getOrderInfo
     * @apiName getOrderInfo
     * @apiGroup All
     *
     * @apiParam {Number} order_id unique order ID.
     * @apiParam {Token} token your unique token.
     *
     * @apiSuccess {Number} version  Current API version.
     * @apiSuccess {Number} order_number  Number of the order.
     * @apiSuccess {String} fio     Client's FIO.
     * @apiSuccess {String} status  Status of the order.
     * @apiSuccess {String} email  Client's email.
     * @apiSuccess {Number} phone  Client's phone.
     * @apiSuccess {Number} total  Total sum of the order.
     * @apiSuccess {String} currency_code  Default currency of the shop.
     * @apiSuccess {Date} date_added  Date added of the order.
     * @apiSuccess {Array} statuses  Statuses list for order.
     *
     * @apiSuccessExample Success-Response:
     *     HTTP/1.1 200 OK
     * {
     *      "response" :
     *          {
     *              "order_number" : "6",
     *              "currency_code": "RUB",
     *              "fio" : "Anton Kiselev",
     *              "email" : "client@mail.ru",
     *              "telephone" : "056 000-11-22",
     *              "date_added" : "2016-12-24 12:30:46",
     *              "total" : "1405.00",
     *              "status" : "Сделка завершена",
     *              "statuses" :
     *                  {
     *                         {
     *                             "name": "Отменено",
     *                             "order_status_id": "7",
     *                             "language_id": "1"
     *                         },
     *                         {
     *                             "name": "Сделка завершена",
     *                             "order_status_id": "5",
     *                             "language_id": "1"
     *                          },
     *                          {
     *                              "name": "Ожидание",
     *                              "order_status_id": "1",
     *                              "language_id": "1"
     *                           }
     *                    }
     *          },
     *      "status" : true,
     *      "version": 1.0
     * }
     *
     * @apiErrorExample Error-Response:
     *
     *     {
     *       "error" : "Can not found order with id = 5",
     *       "version": 1.0,
     *       "Status" : false
     *     }
     */
    public function getorderinfo()
    {
        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');
        if (isset($_REQUEST['order_id']) && $_REQUEST['order_id'] != '') {
            $id = $_REQUEST['order_id'];

            $error = $this->valid('', 'sale/order');
            if ($error != null) {

                $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => $error, 'error_code' => $this->auth['code'], 'status' => false]));
                return;
            }

            $this->load->model('extension/module/apimodule');
            $order = $this->model_extension_module_apimodule->getOrderById($id);

            if (count($order) > 0) {
                $data['order_number'] = $order[0]['order_id'];

                if (isset($order[0]['firstname']) && isset($order[0]['lastname'])) {
                    $data['fio'] = $order[0]['firstname'] . ' ' . $order[0]['lastname'];
                } else {
                    $data['fio'] = $order[0]['payment_firstname'] . ' ' . $order[0]['payment_lastname'];
                }
                if (isset($order[0]['email'])) {
                    $data['email'] = $order[0]['email'];
                } else {
                    $data['email'] = '';
                }
                if (isset($order[0]['telephone'])) {
                    $data['telephone'] = $order[0]['telephone'];
                } else {
                    $data['telephone'] = '';
                }

                $data['date_added'] = $order[0]['date_added'];

                if (isset($order[0]['total'])) {
                    $data['total'] = $this->currency->format($order[0]['total'], $order[0]['currency_code'], $order[0]['currency_value']);
                }
                if (isset($order[0]['name'])) {
                    $data['status'] = $order[0]['name'];
                } else {
                    $data['status'] = '';
                }
                $statuses = $this->model_extension_module_apimodule->OrderStatusList();
                $data['statuses'] = $statuses;
                $data['currency_code'] = $this->model_extension_module_apimodule->getDefaultCurrency();
                $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'response' => $data, 'status' => true]));

            } else {

                $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => 'Can not found order with id = ' . $id, 'status' => false]));
            }
        } else {

            $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => 'You have not specified ID', 'status' => false]));
        }
    }

    /**
     * @api {get} index.php?route=module/apimodule/paymentanddelivery  getOrderPaymentAndDelivery
     * @apiName getOrderPaymentAndDelivery
     * @apiGroup All
     *
     * @apiParam {Number} order_id unique order ID.
     * @apiParam {Token} token your unique token.
     *
     * @apiSuccess {Number} version  Current API version.
     * @apiSuccess {String} payment_method     Payment method.
     * @apiSuccess {String} shipping_method  Shipping method.
     * @apiSuccess {String} shipping_address  Shipping address.
     *
     * @apiSuccessExample Success-Response:
     *     HTTP/1.1 200 OK
     *
     *      {
     *          "response":
     *              {
     *                  "payment_method" : "Оплата при доставке",
     *                  "shipping_method" : "Доставка с фиксированной стоимостью доставки",
     *                  "shipping_address" : "проспект Карла Маркса 1, Днепропетровск, Днепропетровская область, Украина."
     *              },
     *          "status": true,
     *          "version": 1.0
     *      }
     * @apiErrorExample Error-Response:
     *
     *    {
     *      "error": "Can not found order with id = 90",
     *      "version": 1.0,
     *      "Status" : false
     *   }
     *
     */

    public function paymentanddelivery()
    {
        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');
        if (isset($_REQUEST['order_id']) && $_REQUEST['order_id'] != '') {
            $id = $_REQUEST['order_id'];

            $error = $this->valid('', 'sale/order');
            if ($error != null) {

                $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => $error, 'error_code' => $this->auth['code'], 'status' => false]));
                return;
            }

            $this->load->model('extension/module/apimodule');
            $order = $this->model_extension_module_apimodule->getOrderById($id);


            if (count($order) > 0) {

                $data['shipping_address'] = '';

                if (isset($order[0]['payment_method']) && $order[0]['payment_method'] != '') {
                    $data['payment_method'] = $order[0]['payment_method'];
                }
                if (isset($order[0]['shipping_method']) && $order[0]['shipping_method'] != '') {
                    $data['shipping_method'] = $order[0]['shipping_method'];
                }
                if (isset($order[0]['shipping_address_1']) && $order[0]['shipping_address_1'] != '') {
                    $data['shipping_address'] .= $order[0]['shipping_address_1'];
                }
                if (isset($order[0]['shipping_address_2']) && $order[0]['shipping_address_2'] != '') {
                    $data['shipping_address'] .= ', ' . $order[0]['shipping_address_2'];
                }
                if (isset($order[0]['shipping_city']) && $order[0]['shipping_city'] != '') {
                    $data['shipping_address'] .= ', ' . $order[0]['shipping_city'];
                }
                if (isset($order[0]['shipping_country']) && $order[0]['shipping_country'] != '') {
                    $data['shipping_address'] .= ', ' . $order[0]['shipping_country'];
                }
                if (isset($order[0]['shipping_zone']) && $order[0]['shipping_zone'] != '') {
                    $data['shipping_address'] .= ', ' . $order[0]['shipping_zone'];
                }

                $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'response' => $data, 'status' => true]));


            } else {

                $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => 'Can not found order with id = ' . $id, 'status' => false]));
            }
        } else {

            $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => 'You have not specified ID', 'status' => false]));
        }
    }

    /**
     * @api {get} index.php?route=module/apimodule/orderhistory  getOrderHistory
     * @apiName getOrderHistory
     * @apiGroup All
     *
     * @apiParam {Number} order_id unique order ID.
     * @apiParam {Token} token your unique token.
     *
     * @apiSuccess {Number} version  Current API version.
     * @apiSuccess {String} name     Status of the order.
     * @apiSuccess {Number} order_status_id  ID of the status of the order.
     * @apiSuccess {Date} date_added  Date of adding status of the order.
     * @apiSuccess {String} comment  Some comment added from manager.
     * @apiSuccess {Array} statuses  Statuses list for order.
     *
     * @apiSuccessExample Success-Response:
     *     HTTP/1.1 200 OK
     *       {
     *           "response":
     *               {
     *                   "orders":
     *                      {
     *                          {
     *                              "name": "Отменено",
     *                              "order_status_id": "7",
     *                              "date_added": "2016-12-13 08:27:48.",
     *                              "comment": "Some text"
     *                          },
     *                          {
     *                              "name": "Сделка завершена",
     *                              "order_status_id": "5",
     *                              "date_added": "2016-12-25 09:30:10.",
     *                              "comment": "Some text"
     *                          },
     *                          {
     *                              "name": "Ожидание",
     *                              "order_status_id": "1",
     *                              "date_added": "2016-12-01 11:25:18.",
     *                              "comment": "Some text"
     *                           }
     *                       },
     *                    "statuses":
     *                        {
     *                             {
     *                                  "name": "Отменено",
     *                                  "order_status_id": "7",
     *                                  "language_id": "1"
     *                             },
     *                             {
     *                                  "name": "Сделка завершена",
     *                                  "order_status_id": "5",
     *                                  "language_id": "1"
     *                              },
     *                              {
     *                                  "name": "Ожидание",
     *                                  "order_status_id": "1",
     *                                  "language_id": "1"
     *                              }
     *                         }
     *               },
     *           "status": true,
     *           "version": 1.0
     *       }
     * @apiErrorExample Error-Response:
     *
     *     {
     *          "error": "Can not found any statuses for order with id = 5",
     *          "version": 1.0,
     *          "Status" : false
     *     }
     */

    public function orderhistory()
    {

        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');
        if (isset($_REQUEST['order_id']) && $_REQUEST['order_id'] != '') {
            $id = $_REQUEST['order_id'];

            $error = $this->valid('', 'sale/order');
            if ($error != null) {

                $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => $error, 'error_code' => $this->auth['code'], 'status' => false]));
                return;
            }

            $this->load->model('extension/module/apimodule');
            $statuses = $this->model_extension_module_apimodule->getOrderHistory($id);

            $data = array();
            $response = [];
            if (count($statuses) > 0) {

                for ($i = 0; $i < count($statuses); $i++) {

                    $data['name'] = $statuses[$i]['name'];
                    $data['order_status_id'] = $statuses[$i]['order_status_id'];
                    $data['date_added'] = $statuses[$i]['date_added'];
                    $data['comment'] = $statuses[$i]['comment'];
                    $response['orders'][] = $data;
                }

                $statuses = $this->model_extension_module_apimodule->OrderStatusList();
                $response['statuses'] = $statuses;

                $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'response' => $response, 'status' => true]));

            } else {

                $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => 'Can not found any statuses for order with id = ' . $id, 'status' => false]));
            }
        } else {

            $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => 'You have not specified ID', 'status' => false]));
        }
    }


    /**
     * @api {get} index.php?route=module/apimodule/orderproducts  getOrderProducts
     * @apiName getOrderProducts
     * @apiGroup All
     *
     * @apiParam {Token} token your unique token.
     * @apiParam {ID} order_id unique order id.
     *
     * @apiSuccess {Number} version  Current API version.
     * @apiSuccess {Url} image  Picture of the product.
     * @apiSuccess {Number} quantity  Quantity of the product.
     * @apiSuccess {String} name     Name of the product.
     * @apiSuccess {String} model  Model of the product.
     * @apiSuccess {Number} Price  Price of the product.
     * @apiSuccess {Number} total_order_price  Total sum of the order.
     * @apiSuccess {Number} total_price  Sum of product's prices.
     * @apiSuccess {String} currency_code  currency of the order.
     * @apiSuccess {Number} shipping_price  Cost of the shipping.
     * @apiSuccess {Number} total  Total order sum.
     * @apiSuccess {Number} product_id  unique product id.
     *
     * @apiSuccessExample Success-Response:
     *     HTTP/1.1 200 OK
     * {
     *      "response":
     *          {
     *              "products": [
     *              {
     *                  "image" : "http://opencart/image/catalog/demo/htc_touch_hd_1.jpg",
     *                  "name" : "HTC Touch HD",
     *                  "model" : "Product 1",
     *                  "quantity" : 3,
     *                  "price" : 100.00,
     *                  "product_id" : 90
     *              },
     *              {
     *                  "image" : "http://opencart/image/catalog/demo/iphone_1.jpg",
     *                  "name" : "iPhone",
     *                  "model" : "Product 11",
     *                  "quantity" : 1,
     *                  "price" : 500.00,
     *                  "product_id" : 97
     *               }
     *            ],
     *            "total_order_price":
     *              {
     *                   "total_discount": 0,
     *                   "total_price": 2250,
     *                   "currency_code": "RUB",
     *                   "shipping_price": 35,
     *                   "total": 2285
     *               }
     *
     *         },
     *      "status": true,
     *      "version": 1.0
     * }
     *
     *
     * @apiErrorExample Error-Response:
     *
     *     {
     *          "error": "Can not found any products in order with id = 10",
     *          "version": 1.0,
     *          "Status" : false
     *     }
     *
     */

    public function orderproducts()
    {
        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');
        if (isset($_REQUEST['order_id']) && $_REQUEST['order_id'] != '') {
            $id = $_REQUEST['order_id'];

            $error = $this->valid('', 'sale/order');
            if ($error != null) {

                $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => $error, 'error_code' => $this->auth['code'], 'status' => false]));
                return;
            }

            $this->load->model('extension/module/apimodule');
            $products = $this->model_extension_module_apimodule->getOrderProducts($id);
            $this->load->model('catalog/product');

            if (count($products) > 0) {
                $data = array();
                $total_discount_sum = 0;
                $a = 0;
                $this->load->model('tool/image');
                for ($i = 0; $i < count($products); $i++) {

                    $image = $this->model_tool_image->resize($products[$i]['image'], 200, 200);
                    $product['image'] = !empty($image) ? $image : "";

                    if (isset($products[$i]['name']) && $products[$i]['name'] != '') {
                        $product['name'] = strip_tags(htmlspecialchars_decode($products[$i]['name']));
                    }
                    if (isset($products[$i]['model']) && $products[$i]['model'] != '') {
                        $product['model'] = $products[$i]['model'];
                    }
                    if (isset($products[$i]['quantity']) && $products[$i]['quantity'] != '') {
                        $product['quantity'] = number_format($products[$i]['quantity'], 2, '.', '');
                    }
                    if (isset($products[$i]['price']) && $products[$i]['price'] != '') {
                        $currency = $this->model_extension_module_apimodule->getUserCurrency();
                        if(empty($currency)){
                            $currency = $this->model_extension_module_apimodule->getDefaultCurrency();
                        }
                        $product['price'] = $this->calculatePriceProduct($products[$i]['price'], $products[$i]['tax_class_id'], $currency);
                    }
                    $product['product_id'] = $products[$i]['product_id'];

                    $discount_price = $this->model_extension_module_apimodule->getProductDiscount($products[$i]['product_id'], $products[$i]['quantity']);

                    if (isset($discount_price['price']) && $discount_price['price'] != '') {
                        $product['discount_price'] = $discount_price['price'];
                        $discount = (($products[$i]['price']) - $discount_price['price']) / ($products[$i]['price']);
                        $product['discount'] = ($discount * 100) . '%';
                        $discount_sum = ($products[$i]['price'] - $discount_price['price']) * $products[$i]['quantity'];
                    } else {
                        $discount_sum = 0;
                    }


                    if ($i > 0) {
                        $a = $a + ($products[$i]['price'] * $products[$i]['quantity']);
                        if (isset($discount_price['price']) && $discount_price['price'] != '') {
                            $total_discount_sum = $total_discount_sum + ($products[$i]['price'] * $products[$i]['quantity']);
                        }
                    } else {
                        $a = $products[$i]['price'] * $products[$i]['quantity'];
                        $total_discount_sum = $discount_sum;
                    }
                    $shipping_price = $products[$i]['value'];

                    $product_options = $this->model_extension_module_apimodule->getProductOptionsByID($products[$i]['product_id']);
                    $product['options'] = $product_options;

                    $attributes = $this->model_catalog_product->getProductAttributes($products[$i]['product_id']);
                    $product['attributes '] = $attributes;

                    $data['products'][] = $product;
                }

                $data['total_order_price'] = array(
                    'total_discount' => $total_discount_sum,
                    'total_price' => $a,
                    'shipping_price' => +number_format($shipping_price, 2, '.', ''),
                    'total' => $a + $shipping_price,
                    'currency_code' => $products[0]['currency_code']
                );


                $this->response->addHeader('Content-Type: application/json; charset=utf-8');
                $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'response' => $data, 'status' => true]));

            } else {

                $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => 'Can not found any products in order with id = ' . $id, 'status' => false]));

            }
        } else {

            $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => 'You have not specified ID', 'status' => false]));

        }
    }


    /**
     * @api {get} index.php?route=module/apimodule/delivery  ChangeOrderDelivery
     * @apiName ChangeOrderDelivery
     * @apiGroup All
     *
     * @apiParam {String} address New shipping address.
     * @apiParam {String} city New shipping city.
     * @apiParam {Number} order_id unique order ID.
     * @apiParam {Token} token your unique token.
     *
     * @apiSuccess {Number} version  Current API version.
     * @apiSuccess {Boolean} response Status of change address.
     *
     * @apiSuccessExample Success-Response:
     *     HTTP/1.1 200 OK
     *   {
     *         "status": true,
     *         "version": 1.0
     *    }
     * @apiErrorExample Error-Response:
     *
     *     {
     *       "error": "Can not change address",
     *       "version": 1.0,
     *       "Status" : false
     *     }
     *
     */

    public function delivery()
    {
        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');
        $error = $this->valid('sale/order');
        if ($error != null) {

            $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => $error, 'error_code' => $this->auth['code'], 'status' => false]));
            return;
        }

        if (isset($_REQUEST['address']) && $_REQUEST['address'] != '' && isset($_REQUEST['order_id'])) {
            $address = $_REQUEST['address'];
            $order_id = $_REQUEST['order_id'];
            if (isset($_REQUEST['city']) && $_REQUEST['city'] != '') {
                $city = $_REQUEST['city'];
            } else {
                $city = false;
            }

            $this->load->model('extension/module/apimodule');
            $data = $this->model_extension_module_apimodule->ChangeOrderDelivery($address, $city, $order_id);
            if ($data) {

                $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'status' => true]));

            } else {

                $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => 'Can not change address', 'status' => false]));

            }
        } else {

            $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => 'Missing some params', 'status' => false]));

        }
    }

    /**
     * @api {get} index.php?route=module/apimodule/changestatus  ChangeStatus
     * @apiName ChangeStatus
     * @apiGroup All
     *
     * @apiParam {String} comment New comment for order status.
     * @apiParam {Number} order_id unique order ID.
     * @apiParam {Number} status_id unique status ID.
     * @apiParam {Token} token your unique token.
     * @apiParam {Boolean} inform status of the informing client.
     *
     * @apiSuccess {Number} version  Current API version.
     * @apiSuccess {String} name Name of the new status.
     * @apiSuccess {String} date_added Date of adding status.
     *
     * @apiSuccessExample Success-Response:
     *     HTTP/1.1 200 OK
     *   {
     *          "response":
     *              {
     *                  "name" : "Сделка завершена",
     *                  "date_added" : "2016-12-27 12:01:51"
     *              },
     *          "status": true,
     *          "version": 1.0
     *   }
     *
     * @apiErrorExample Error-Response:
     *
     *     {
     *       "error" : "Missing some params",
     *       "version": 1.0,
     *       "Status" : false
     *     }
     *
     */

    public function changestatus()
    {
        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');
        $error = $this->valid('sale/order');
        if ($error != null) {

            $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => $error, 'error_code' => $this->auth['code'], 'status' => false]));
            return;
        }

        if (isset($_REQUEST['comment']) && isset($_REQUEST['status_id']) && $_REQUEST['status_id'] != '' && isset($_REQUEST['order_id']) && $_REQUEST['order_id'] != '') {
            $statusID = $_REQUEST['status_id'];
            $orderID = $_REQUEST['order_id'];
            $comment = $_REQUEST['comment'];
            $inform = $_REQUEST['inform'];
            $this->load->model('extension/module/apimodule');
            //$this->model_extension_module_apimodule->addOrderHistory($orderID, $statusID);
            $data = $this->model_extension_module_apimodule->AddComment($orderID, $statusID, $comment, $inform);

            $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'response' => $data, 'status' => true]));
        } else {

            $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => 'Missing some params', 'status' => false]));

        }
        return;
    }


    /**
     * @api {post} index.php?route=module/apimodule/login  Login
     * @apiName Login
     * @apiGroup All
     *
     * @apiParam {String} username User unique username.
     * @apiParam {Number} password User's  password.
     * @apiParam {String} device_token User's device's token for firebase notifications.
     * @apiParam {String} os_type Type of the user's device's OS.
     *
     * @apiSuccess {Number} version  Current API version.
     * @apiSuccess {String} token  Token.
     * @apiSuccess {String} token  Token.
     *
     * @apiSuccessExample Success-Response:
     *     HTTP/1.1 200 OK
     *   {
     *       "response":
     *       {
     *          "token": "e9cf23a55429aa79c3c1651fe698ed7b",
     *          "version": 1.0,
     *          "status": true
     *       }
     *   }
     *
     * @apiErrorExample Error-Response:
     *
     *     {
     *       "error": "Incorrect username or password",
     *       "version": 1.0,
     *       "Status" : false
     *     }
     *
     */
    public function login()
    {
        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');

        $this->load->model('extension/module/apimodule');
        if (!$this->config->get('apimodule_status')) {
            $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => 'You do not activated module', 'error_code' => 'module_disabled', 'status' => false]));
            return;
        }
        if(!isset($this->request->post['username']) || !isset($this->request->post['password']) || !is_string($this->request->post['username']) || !is_string($this->request->post['password'])){
            $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => 'You have not specified a user name or password.', 'status' => false]));
            return;
        }else{
            $retry = $this->model_extension_module_apimodule->loginBegin($this->request->post['username'], isset($this->request->server['REMOTE_ADDR']) ? $this->request->server['REMOTE_ADDR'] : '');
            if ($retry > 0) {
                header('Retry-After: ' . $retry);
                $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => 'Too many login attempts, try again later', 'error_code' => 'too_many_attempts', 'retry_after' => $retry, 'status' => false]));
                return;
            }
            $user = $this->model_extension_module_apimodule->checkLogin($this->request->post['username'], $this->request->post['password']);
            if (!isset($user['user_id'])) {
                $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => 'Incorrect username or password', 'error_code' => 'invalid_credentials', 'status' => false]));
                return;
            }
        }

        // if (isset($this->request->post['device_token']) && $this->request->post['device_token'] != '' &&
        //     isset($this->request->post['os_type']) && $this->request->post['os_type'] != '') {
        //     $devices = $this->model_extension_module_apimodule->getUserDevices($user['user_id']);
        //     $matches = 0;
        //     foreach ($devices as $device) {
        //         if ($this->request->post['device_token'] == $device['device_token']) {
        //             $matches++;
        //         }
        //     }

        //     if ($matches == 0) {
        //         $this->model_extension_module_apimodule->setUserDeviceToken($user['user_id'], $_REQUEST['device_token'],$_REQUEST['os_type']);
        //     }
        // }


        $this->model_extension_module_apimodule->loginSucceeded($this->request->post['username']);


        $token = $this->model_extension_module_apimodule->issueToken($user['user_id']);

        $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'response' => ['token' => $token, 'expires_in' => $this->model_extension_module_apimodule->tokenTtlDays() * 86400], 'status' => true]));


    }
    /**
     * @api {post} index.php?route=module/apimodule/pair  Exchange a pairing code for a token
     * @apiName  Pair
     * @apiDescription  The app scanned the QR from the module settings page; the one-time pairing code is exchanged for the
     *                  long-lived API token of that admin (single use, 10 minutes, rate limited). See docs/mobile-pairing-api.md.
     * @apiGroup Auth
     *
     * @apiParam {String} code         one-time pairing code from the QR.
     * @apiParam {String} [device_name] device model shown in the admin list of connections.
     */
    public function pair()
    {
        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');

        $this->load->model('extension/module/apimodule');
        $out = function ($a) {
            $this->response->setOutput(json_encode(array_merge(['version' => $this->API_VERSION], $a)));
        };

        if (!$this->config->get('apimodule_status')) {
            return $out(['error' => 'The module is switched off.', 'error_code' => 'module_disabled', 'status' => false]);
        }
        if (!isset($this->request->post['code']) || !is_string($this->request->post['code']) || $this->request->post['code'] === '') {
            return $out(['error' => 'You have not specified a pairing code.', 'error_code' => 'pairing_invalid', 'status' => false]);
        }
        $ip = isset($this->request->server['REMOTE_ADDR']) ? $this->request->server['REMOTE_ADDR'] : '';
        $device = isset($this->request->post['device_name']) && is_string($this->request->post['device_name']) ? $this->request->post['device_name'] : '';
        $r = $this->model_extension_module_apimodule->exchangePairingCode($this->request->post['code'], $ip, $device);
        if (!$r['ok']) {
            $msgs = ['pairing_invalid' => 'Unknown pairing code.', 'pairing_expired' => 'The pairing code has expired, create a new one.', 'pairing_used' => 'The pairing code was already used, create a new one.', 'too_many_attempts' => 'Too many attempts, try again later'];
            if ($r['code'] !== 'too_many_attempts') { // a flood must not grow the log
                $this->log->write('Mobile pairing refused (' . $r['code'] . ') from ' . $ip);
            }
            if ($r['code'] === 'too_many_attempts') {
                header('Retry-After: ' . $r['retry']);
                return $out(['error' => $msgs[$r['code']], 'error_code' => $r['code'], 'retry_after' => $r['retry'], 'status' => false]);
            }
            return $out(['error' => $msgs[$r['code']], 'error_code' => $r['code'], 'status' => false]);
        }
        $this->log->write('Mobile pairing: admin user ' . $r['user_id'] . ' paired "' . $r['device'] . '" from ' . $ip);
        $out(['response' => ['token' => $r['token'], 'expires_in' => $this->model_extension_module_apimodule->tokenTtlDays() * 86400], 'status' => true]);
    }

    /**
     * @api {post} index.php?route=module/apimodule/deletedevicetoken  deleteUserDeviceToken
     * @apiName deleteUserDeviceToken
     * @apiGroup All
     *
     * @apiParam {String} old_token User's device's token for firebase notifications.
     *
     * @apiSuccess {Number} version  Current API version.
     * @apiSuccess {Boolean} status  true.
     *
     * @apiSuccessExample Success-Response:
     *     HTTP/1.1 200 OK
     *   {
     *       "response":
     *       {
     *          "status": true,
     *          "version": 1.0
     *       }
     *   }
     *
     * @apiErrorExample Error-Response:
     *
     *     {
     *       "error": "Missing some params",
     *       "version": 1.0,
     *       "Status" : false
     *     }
     *
     */
    // public function deletedevicetoken(){
    //     header("Access-Control-Allow-Origin: *");
    //     $this->response->addHeader('Content-Type: application/json');
    //     if (isset($_REQUEST['old_token'])) {
    //         $this->load->model('extension/module/apimodule');

    //         $deleted = $this->model_extension_module_apimodule->findUserToken($_REQUEST['old_token']);
    //         if(count($deleted) != 0){
    //             $this->model_extension_module_apimodule->deleteUserDeviceToken($_REQUEST['old_token']);
    //             $this->response->setOutput(json_encode(['response' => ['version' => $this->API_VERSION, 'status' => true]]));
    //         }else{
    //             $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => 'Can not find your token', 'status' => false]));
    //         }
    //     }else{
    //         $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => 'Missing some params', 'status' => false]));
    //     }
    // }

    /**
     * @api {post} index.php?route=module/apimodule/updatedevicetoken  updateUserDeviceToken
     * @apiName updateUserDeviceToken
     * @apiGroup All
     *
     * @apiParam {String} new_token User's device's new token for firebase notifications.
     * @apiParam {String} old_token User's device's old token for firebase notifications.
     *
     * @apiSuccess {Number} version  Current API version.
     * @apiSuccess {Boolean} status  true.
     *
     * @apiSuccessExample Success-Response:
     *     HTTP/1.1 200 OK
     *   {
     *       "response":
     *       {
     *          "status": true,
     *          "version": 1.0
     *       }
     *   }
     *
     * @apiErrorExample Error-Response:
     *
     *     {
     *       "error": "Missing some params",
     *       "version": 1.0,
     *       "Status" : false
     *     }
     *
     */
    // public function updatedevicetoken(){
    //     header("Access-Control-Allow-Origin: *");
    //     $this->response->addHeader('Content-Type: application/json');
    //     if (isset($_REQUEST['old_token']) && isset($_REQUEST['new_token'])) {
    //         $this->load->model('extension/module/apimodule');
    //         $updated = $this->model_extension_module_apimodule->updateUserDeviceToken($_REQUEST['old_token'], $_REQUEST['new_token']);
    //         if(count($updated) != 0){
    //             $this->response->setOutput(json_encode(['response' => ['version' => $this->API_VERSION, 'status' => true]]));
    //         }else{
    //             $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => 'Can not find your token', 'status' => false]));
    //         }
    //     }else{
    //         $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => 'Missing some params', 'status' => false]));
    //     }
    // }



    //    public function sendNotifi_2_2_0_0($route, $id, $order_status_id, $comment = '', $notify = false, $override = false){
    //     $this->sendNotifications($order_status_id);
    // }

    //    public function sendNotifications($id)
    //    {
    //        $registrationIds = array();
    //        $this->load->model('extension/module/apimodule');
    //        $devices = $this->model_extension_module_apimodule->getUserDevices();
    //        $ids = [];

    //        foreach($devices as $device){
    //         if(strtolower($device['os_type']) == 'ios'){
    //             $ids['ios'][] = $device['device_token'];
    //         }else{
    //             $ids['android'][] = $device['device_token'];
    //         }
    //        }

    //     $this->load->model('extension/module/apimodule');
    //     $order = $this->model_extension_module_apimodule->getOrderFindById($id);
    //     if($order) {
    //         $msg = array(
    //             'body'       => number_format( $order['total'], 2, '.', '' ),
    //             'title'      => "http://" . $_SERVER['HTTP_HOST'],
    //             'vibrate'    => 1,
    //             'sound'      => 1,
    //             'priority'   => 'high',
    //             'new_order'  => [
    //                 'order_id'      => $id,
    //                 'total'         => number_format( $order['total'], 2, '.', '' ),
    //                 'currency_code' => $order['currency_code'],
    //                 'site_url'      => "http://" . $_SERVER['HTTP_HOST'],
    //             ],
    //             'event_type' => 'new_order'
    //         );

    //         $msg_android = array(

    //             'new_order'  => [
    //                 'order_id'      => $id,
    //                 'total'         => number_format( $order['total'], 2, '.', '' ),
    //                 'currency_code' => $order['currency_code'],
    //                 'site_url'      => "http://" . $_SERVER['HTTP_HOST'],
    //             ],
    //             'event_type' => 'new_order'
    //         );

    //         foreach ( $ids as $k => $mas ):
    //             if ( $k == 'ios' ) {
    //                 $fields = array
    //                 (
    //                     'registration_ids' => $ids[$k],
    //                     'notification'     => $msg,
    //                 );
    //             } else {
    //                 $fields = array
    //                 (
    //                     'registration_ids' => $ids[$k],
    //                     'data'             => $msg_android
    //                 );
    //             }
    //             $this->sendCurl( $fields );

    //         endforeach;
    //     }
    //    }

    //    private function sendCurl($fields){
    //     $API_ACCESS_KEY = 'AAAAlhKCZ7w:APA91bGGTpgKQbktZAef-VD85nF8n-jPAeDaedFFTNbj849Etcf7WKZJWcZcl-2B4ttvwYrkqxTsLfifNZrMvbkx6V1zkWyTUKUSR6jWsIPInTK6eAE7nct1h2k09rxqSJJgOAQSjqDo';
    //     $headers = array
    //     (
    //         'Authorization: key=' . $API_ACCESS_KEY,
    //         'Content-Type: application/json'
    //     );

    //     $ch = curl_init();
    //     curl_setopt($ch, CURLOPT_URL, 'https://fcm.googleapis.com/fcm/send');
    //     curl_setopt($ch, CURLOPT_POST, true);
    //     curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    //     curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    //     curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    //     curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields));
    //     curl_exec($ch);
    //     curl_close($ch);
    //    }


    /**
     * @api {get} index.php?route=module/apimodule/statistic  getDashboardStatistic
     * @apiName getDashboardStatistic
     * @apiGroup All
     *
     * @apiParam {String} filter Period for filter(day/week/month/year).
     * @apiParam {Token} token your unique token.
     *
     * @apiSuccess {Number} version  Current API version.
     * @apiSuccess {Array} xAxis Period of the selected filter.
     * @apiSuccess {Array} Clients Clients for the selected period.
     * @apiSuccess {Array} Orders Orders for the selected period.
     * @apiSuccess {String} currency_code  Default currency of the shop.
     * @apiSuccess {Number} total_sales  Sum of sales of the shop.
     * @apiSuccess {Number} sale_year_total  Sum of sales of the current year.
     * @apiSuccess {Number} orders_total  Total orders of the shop.
     * @apiSuccess {Number} clients_total  Total clients of the shop.
     *
     * @apiSuccessExample Success-Response:
     *     HTTP/1.1 200 OK
     *   {
     *           "response": {
     *               "xAxis": [
     *                  1,
     *                  2,
     *                  3,
     *                  4,
     *                  5,
     *                  6,
     *                  7
     *              ],
     *              "clients": [
     *                  0,
     *                  0,
     *                  0,
     *                  0,
     *                  0,
     *                  0,
     *                  0
     *              ],
     *              "orders": [
     *                  1,
     *                  0,
     *                  0,
     *                  0,
     *                  0,
     *                  0,
     *                  0
     *              ],
     *              "total_sales": "1920.00",
     *              "sale_year_total": "305.00",
     *              "currency_code": "UAH",
     *              "orders_total": "4",
     *              "clients_total": "3"
     *           },
     *           "status": true,
     *           "version": 1.0
     *  }
     *
     * @apiErrorExample Error-Response:
     *
     *     {
     *       "error": "Unknown filter set",
     *       "version": 1.0,
     *       "Status" : false
     *     }
     *
     */

    public function statistic()
    {
        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');
        $error = $this->valid('', 'report/sale_order');
        if ($error != null) {

            $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => $error, 'error_code' => $this->auth['code'], 'status' => false]));
            return;
        }
        $this->load->model('extension/module/apimodule');

        if (isset($_REQUEST['filter']) && $_REQUEST['filter'] != '') {
            $clients = $this->model_extension_module_apimodule->getTotalCustomers(array('filter' => $_REQUEST['filter']));
            $orders = $this->model_extension_module_apimodule->getTotalOrders(array('filter' => $_REQUEST['filter']));

            if ($clients === false || $orders === false) {

                $this->response->setOutput(json_encode(['error' => 'Unknown filter set', 'status' => false]));
                return;

            } else {
                $clients_for_time = [];
                $orders_for_time = [];
                if ($_REQUEST['filter'] == 'month') {

                    $hours = range(1, 30);
                    for ($i = 1; $i <= 30; $i++) {
                        $b = 0;
                        $o = 0;
                        foreach ($clients as $value) {

                            $day = strtotime($value['date_added']);
                            $day = date("d", $day);

                            if ($day == $i) {
                                $b = $b + 1;
                            }
                        }
                        $clients_for_time[] = $b;

                        foreach ($orders as $value) {

                            $day = strtotime($value['date_added']);
                            $day = date("d", $day);

                            if ($day == $i) {
                                $o = $o + 1;
                            }
                        }
                        $orders_for_time[] = $o;
                    }
                } elseif ($_REQUEST['filter'] == 'day') {
                    $hours = range(0, 23);

                    for ($i = 0; $i <= 23; $i++) {
                        $b = 0;
                        $o = 0;
                        foreach ($clients as $value) {

                            $hour = strtotime($value['date_added']);
                            $hour = date("H", $hour);

                            if ($hour == $i) {
                                $b = $b + 1;
                            }
                        }
                        $clients_for_time[] = $b;

                        foreach ($orders as $value) {

                            $day = strtotime($value['date_added']);
                            $day = date("H", $day);

                            if ($day == $i) {
                                $o = $o + 1;
                            }
                        }
                        $orders_for_time[] = $o;

                    }

                } elseif ($_REQUEST['filter'] == 'week') {
                    $start = new DateTime( date('Y-m-d') );
                    $start->modify( '-6 day' );
                    $end = new DateTime( date('Y-m-d') );
                    $end->modify( '+1 day' );

                    $interval = new DateInterval('P1D');
                    $daterange = new DatePeriod($start, $interval ,$end);

                    foreach( $daterange as $date ){
                        $countClients = 0;
                        $countOrders = 0;
                        $hours[] = (int)$date->format("d");
                        $currentDay = $date->format("d");

                        foreach ( $clients as $value ) {
                            $date = strtotime($value['date_added']);
                            $dateOrder = date("d", $date);
                            if ($dateOrder == $currentDay ) {
                                $countClients++;
                            }
                        }
                        $clients_for_time[] = $countClients;

                        foreach ($orders as $val) {
                            $day = strtotime($val['date_added']);
                            $day = date("d", $day);
                            if ($day == $currentDay) {
                                $countOrders++;
                            }
                        }
                        $orders_for_time[] = $countOrders;
                    }

                } elseif ($_REQUEST['filter'] == 'year') {
                    $hours = range(1, 12);

                    for ($i = 1; $i <= 12; $i++) {
                        $b = 0;
                        $o = 0;
                        foreach ($clients as $value) {

                            $date = strtotime($value['date_added']);

                            $f = date("m", $date);

                            if ($f == $i) {
                                $b = $b + 1;
                            }
                        }
                        $clients_for_time[] = $b;

                        foreach ($orders as $val) {

                            $day = strtotime($val['date_added']);
                            $day = date("m", $day);

                            if ($day == $i) {
                                $o = $o + 1;
                            }
                        }
                        $orders_for_time[] = $o;
                    }
                }

                $data['xAxis'] = $hours;
                $data['clients'] = $clients_for_time;
                $data['orders'] = $orders_for_time;
            }

            $sale_total = $this->model_extension_module_apimodule->getTotalSales();

            $data['total_sales'] = number_format($sale_total, 2, '.', '');
            $sale_year_total = $this->model_extension_module_apimodule->getTotalSales(array('this_year' => true));


            $data['sale_year_total'] = number_format($sale_year_total, 2, '.', '');
            $orders_total = $this->model_extension_module_apimodule->getTotalOrders();
            $data['orders_total'] = $orders_total[0]['COUNT(*)'];
            $clients_total = $this->model_extension_module_apimodule->getTotalCustomers();
            $data['clients_total'] = $clients_total[0]['COUNT(*)'];
            $data['currency_code'] = $this->model_extension_module_apimodule->getDefaultCurrency();


            $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'response' => $data, 'status' => true]));

        } else {

            $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => 'Missing some params', 'status' => false]));

        }
    }


    private $auth = array('ok' => false, 'http' => 401, 'code' => 'unauthorized', 'error' => 'You need to be logged!');

    private function valid($modify = '', $access = '')
    {
        $this->load->model('extension/module/apimodule');
        if (!$this->config->get('apimodule_status')) {
            $this->auth = array('ok' => false, 'http' => 403, 'code' => 'module_disabled', 'error' => 'You do not activated module');
        } else {
            $this->auth = $this->model_extension_module_apimodule->authenticateToken(isset($_REQUEST['token']) ? $_REQUEST['token'] : '', $modify, $access);
            if ($this->auth['ok']) {
                return null;
            }
        }
        return $this->auth['error'];
    }

    /**
     * Stores uploaded product images: type from the real image header (getimagesize) (jpg/png/gif/webp only), random server-side name,
     * max 5 MB, files carrying PHP tags are dropped. The client-supplied name is never used.
     */
    private function saveUploadedImages()
    {
        $images = array();
        if (empty($_FILES['image']) || !is_array($_FILES['image'])) {
            return $images;
        }
        $f = $_FILES['image'];
        $types = array('image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp');
        $dir = DIR_IMAGE . 'catalog/';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $tmps = (array)$f['tmp_name'];
        $errs = (array)$f['error'];
        foreach ($tmps as $k => $tmp) {
            if (!is_string($tmp) || (isset($errs[$k]) && $errs[$k] !== UPLOAD_ERR_OK) || !is_uploaded_file($tmp) || filesize($tmp) > 5 * 1024 * 1024) {
                continue;
            }
            $info = @getimagesize($tmp);
            $mime = $info ? $info['mime'] : '';
            if (!isset($types[$mime]) || preg_match('/<\?(php|=)/i', file_get_contents($tmp))) {
                continue;
            }
            $name = 'mobile-' . bin2hex(function_exists('random_bytes') ? random_bytes(8) : openssl_random_pseudo_bytes(8)) . '.' . $types[$mime];
            if (move_uploaded_file($tmp, $dir . $name)) {
                $images[] = 'catalog/' . $name;
            }
        }
        return $images;
    }


    /**
     * @api {get} index.php?route=module/apimodule/clients  getClients
     * @apiName GetClients
     * @apiGroup All
     *
     * @apiParam {Token} token your unique token.
     * @apiParam {Number} page number of the page.
     * @apiParam {Number} limit limit of the orders for the page.
     * @apiParam {String} fio full name of the client.
     * @apiParam {String} sort param for sorting clients(sum/quantity/date_added).
     *
     * @apiSuccess {Number} version  Current API version.
     * @apiSuccess {Number} client_id  ID of the client.
     * @apiSuccess {String} fio     Client's FIO.
     * @apiSuccess {Number} total  Total sum of client's orders.
     * @apiSuccess {String} currency_code  Default currency of the shop.
     * @apiSuccess {Number} quantity  Total quantity of client's orders.
     *
     * @apiSuccessExample Success-Response:
     *     HTTP/1.1 200 OK
     * {
     *   "Response"
     *   {
     *     "clients"
     *      {
     *          {
     *              "client_id" : "88",
     *              "fio" : "Anton Kiselev",
     *              "total" : "1006.00",
     *              "currency_code": "UAH",
     *              "quantity" : "5"
     *          },
     *          {
     *              "client_id" : "10",
     *              "fio" : "Vlad Kochergin",
     *              "currency_code": "UAH",
     *              "total" : "555.00",
     *              "quantity" : "1"
     *          }
     *      }
     *    },
     *    "Status" : true,
     *    "version": 1.0
     * }
     * @apiErrorExample Error-Response:
     * {
     *      "Error" : "Not one client found",
     *      "version": 1.0,
     *      "Status" : false
     * }
     *
     *
     */
    public function clients()
    {
        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');
        $error = $this->valid('', 'customer/customer');
        if ($error != null) {

            $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => $error, 'error_code' => $this->auth['code'], 'status' => false]));
            return;
        }

        if (isset($_REQUEST['page']) && (int)$_REQUEST['page'] != 0 && (int)$_REQUEST['limit'] != 0 && isset($_REQUEST['limit'])) {
            $page = ($_REQUEST['page'] - 1) * $_REQUEST['limit'];
            $limit = $_REQUEST['limit'];
        } else {
            $page = 0;
            $limit = 20;
        }
        if (isset($_REQUEST['sort']) && $_REQUEST['sort'] != '') {
            $order = $_REQUEST['sort'];
        } else {
            $order = 'date_added';
        }
        if (isset($_REQUEST['fio']) && $_REQUEST['fio'] != '') {
            $fio = $_REQUEST['fio'];
        } else {
            $fio = '';
        }

        $this->load->model('extension/module/apimodule');

        $clients = $this->model_extension_module_apimodule->getClients(array('page' => $page, 'limit' => $limit, 'order' => $order, 'fio' => $fio));
        $response = [];
        if (count($clients) > 0) {
            $currency = $this->model_extension_module_apimodule->getDefaultCurrency();
            $data = [];
            foreach ($clients as $client) {

                $data['client_id'] = $client['customer_id'];
                if (isset($client['firstname']) && $client['firstname'] != '') {
                    $data['fio'] = $client['firstname'] . ' ' . $client['lastname'];
                } elseif (isset($client['lastname']) && $client['lastname'] != '') {
                    $data['fio'] .= ' ' . $client['lastname'];
                }

                $data['total'] = number_format($client['sum'], 2, '.', '');
                $data['quantity'] = $client['quantity'];
                $data['currency_code'] = $currency;
                $clients_to_response[] = $data;

            }
            $response['clients'] = $clients_to_response;


        } else {
            $response['clients'] = [];
        }
        $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'response' => $response, 'status' => true]));
        return;
    }

    /**
     * @api {get} index.php?route=module/apimodule/clientinfo  getClientInfo
     * @apiName getClientInfo
     * @apiGroup All
     *
     * @apiParam {Token} token your unique token.
     * @apiParam {Number} client_id unique client ID.
     *
     * @apiSuccess {Number} version  Current API version.
     * @apiSuccess {Number} client_id  ID of the client.
     * @apiSuccess {String} fio     Client's FIO.
     * @apiSuccess {Number} total  Total sum of client's orders.
     * @apiSuccess {Number} quantity  Total quantity of client's orders.
     * @apiSuccess {String} email  Client's email.
     * @apiSuccess {String} telephone  Client's telephone.
     * @apiSuccess {String} currency_code  Default currency of the shop.
     * @apiSuccess {Number} cancelled  Total quantity of cancelled orders.
     * @apiSuccess {Number} completed  Total quantity of completed orders.
     *
     * @apiSuccessExample Success-Response:
     *     HTTP/1.1 200 OK
     * {
     *   "Response"
     *   {
     *         "client_id" : "88",
     *         "fio" : "Anton Kiselev",
     *         "total" : "1006.00",
     *         "quantity" : "5",
     *         "cancelled" : "1",
     *         "completed" : "2",
     *         "email" : "client@mail.ru",
     *         "currency_code": "UAH",
     *         "telephone" : "13456789"
     *   },
     *   "Status" : true,
     *   "version": 1.0
     * }
     * @apiErrorExample Error-Response:
     * {
     *      "Error" : "Not one client found",
     *      "version": 1.0,
     *      "Status" : false
     * }
     *
     *
     */
    public function clientinfo()
    {
        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');
        if (isset($_REQUEST['client_id']) && $_REQUEST['client_id'] != '') {
            $id = $_REQUEST['client_id'];

            $error = $this->valid('', 'customer/customer');
            if ($error != null) {

                $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => $error, 'error_code' => $this->auth['code'], 'status' => false]));
                return;
            }

            $this->load->model('extension/module/apimodule');
            $client = $this->model_extension_module_apimodule->getClientInfo($id);
            $currency_code = $this->model_extension_module_apimodule->getDefaultCurrency();
            if (count($client) > 0) {
                $data['client_id'] = $client['customer_id'];

                if (isset($client['firstname']) && $client['firstname'] != '') {
                    $data['fio'] = $client['firstname'] . ' ' . $client['lastname'];
                } elseif (isset($client['lastname']) && $client['lastname'] != '') {
                    $data['fio'] .= ' ' . $client['lastname'];
                }
                if (isset($client['email']) && $client['email'] != '') {
                    $data['email'] = $client['email'];
                }
                if (isset($client['telephone']) && $client['telephone'] != '') {
                    $data['telephone'] = $client['telephone'];
                }

                $data['total'] = number_format($client['sum'], 2, '.', '');
                $data['quantity'] = $client['quantity'];
                $data['currency_code'] = $currency_code;

                $data['completed'] = $client['completed'];
                $data['cancelled'] = $client['cancelled'];

                $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'response' => $data, 'status' => true]));

            } else {

                $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => 'Can not found client with id = ' . $id, 'status' => false]));
            }
        } else {

            $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => 'You have not specified ID', 'status' => false]));
        }
    }

    /**
     * @api {get} index.php?route=module/apimodule/clientorders  getClientOrders
     * @apiName getClientOrders
     * @apiGroup All
     *
     * @apiParam {Token} token your unique token.
     * @apiParam {Number} client_id unique client ID.
     * @apiParam {String} sort param for sorting orders(total/date_added/completed/cancelled).
     *
     * @apiSuccess {Number} version  Current API version.
     * @apiSuccess {Number} order_id  ID of the order.
     * @apiSuccess {Number} order_number  Number of the order.
     * @apiSuccess {String} status  Status of the order.
     * @apiSuccess {String} currency_code  Default currency of the shop.
     * @apiSuccess {Number} total  Total sum of the order.
     * @apiSuccess {Date} date_added  Date added of the order.
     *
     * @apiSuccessExample Success-Response:
     *     HTTP/1.1 200 OK
     * {
     *   "Response"
     *   {
     *       "orders":
     *          {
     *             "order_id" : "1",
     *             "order_number" : "1",
     *             "status" : "Сделка завершена",
     *             "currency_code": "UAH",
     *             "total" : "106.00",
     *             "date_added" : "2016-12-09 16:17:02"
     *          },
     *          {
     *             "order_id" : "2",
     *             "currency_code": "UAH",
     *             "order_number" : "2",
     *             "status" : "В обработке",
     *             "total" : "506.00",
     *             "date_added" : "2016-10-19 16:00:00"
     *          }
     *    },
     *    "Status" : true,
     *    "version": 1.0
     * }
     * @apiErrorExample Error-Response:
     * {
     *      "Error" : "You have not specified ID",
     *      "version": 1.0,
     *      "Status" : false
     * }
     *
     *
     */

    public function clientorders()
    {
        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');
        if (isset($_REQUEST['client_id']) && $_REQUEST['client_id'] != '') {
            $id = $_REQUEST['client_id'];

            $error = $this->valid('', 'customer/customer');
            if ($error != null) {

                $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => $error, 'error_code' => $this->auth['code'], 'status' => false]));
                return;
            }
            if (isset($_REQUEST['sort']) && $_REQUEST['sort'] != '') {
                switch ($_REQUEST['sort']) {
                    case 'date_added':
                        $sort = 'date_added';
                        break;
                    case 'total':
                        $sort = 'total';
                        break;
                    case 'completed':
                        $sort = 'completed';
                        break;
                    case 'cancelled':
                        $sort = 'cancelled';
                        break;
                    default:
                        $sort = 'date_added';
                }
            } else {
                $sort = 'date_added';
            }

            $this->load->model('extension/module/apimodule');
            $orders = $this->model_extension_module_apimodule->getClientOrders($id, $sort);
            $currency_code = $this->model_extension_module_apimodule->getDefaultCurrency();
            if (count($orders) > 0) {
                foreach ($orders as $order) {
                    $data['order_id'] = $order['order_id'];
                    $data['order_number'] = $order['order_id'];
                    $data['total'] = number_format($order['total'], 2, '.', '');
                    $data['date_added'] = $order['date_added'];
                    $data['currency_code'] = $currency_code;
                    if (isset($order['name'])) {
                        $data['status'] = $order['name'];
                    } else {
                        $data['status'] = '';
                    }

                    $to_response[] = $data;
                }
                $response['orders'] = $to_response;

                $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'response' => $response, 'status' => true]));

            } else {

                $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'response' => ['orders' => []], 'status' => true]));
            }
        } else {

            $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => 'You have not specified ID', 'status' => false]));
        }
    }


    /**
     * @api {get} index.php?route=module/apimodule/products  getProductsList
     * @apiName getProductsList
     * @apiGroup All
     *
     * @apiParam {Token} token your unique token.
     * @apiParam {Number} page number of the page.
     * @apiParam {Number} limit limit of the orders for the page.
     * @apiParam {String} name name of the product for search.
     *
     * @apiSuccess {Number} version  Current API version.
     * @apiSuccess {Number} product_id  ID of the product.
     * @apiSuccess {String} model     Model of the product.
     * @apiSuccess {String} name  Name of the product.
     * @apiSuccess {String} currency_code  Default currency of the shop.
     * @apiSuccess {Number} price  Price of the product.
     * @apiSuccess {Number} quantity  Actual quantity of the product.
     * @apiSuccess {Url} image  Url to the product image.
     *
     *
     * @apiSuccessExample Success-Response:
     *     HTTP/1.1 200 OK
     * {
     *   "Response":
     *   {
     *      "products":
     *      {
     *           {
     *             "product_id" : "1",
     *             "model" : "Black",
     *             "name" : "HTC Touch HD",
     *             "price" : "100.00",
     *             "currency_code": "UAH",
     *             "quantity" : "83",
     *             "image" : "http://site-url/image/catalog/demo/htc_touch_hd_1.jpg"
     *           },
     *           {
     *             "product_id" : "2",
     *             "model" : "White",
     *             "name" : "iPhone",
     *             "price" : "300.00",
     *             "currency_code": "UAH",
     *             "quantity" : "30",
     *             "image" : "http://site-url/image/catalog/demo/iphone_1.jpg"
     *           }
     *      }
     *   },
     *   "Status" : true,
     *   "version": 1.0
     * }
     * @apiErrorExample Error-Response:
     * {
     *      "Error" : "Not one product not found",
     *      "version": 1.0,
     *      "Status" : false
     * }
     *
     *
     */

    public function products()
    {
        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');
        $error = $this->valid('', 'catalog/product');
        if ($error != null) {

            $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => $error, 'error_code' => $this->auth['code'], 'status' => false]));
            return;
        }
        if (isset($_REQUEST['page']) && (int)$_REQUEST['page'] != 0 && (int)$_REQUEST['limit'] != 0 && isset($_REQUEST['limit'])) {
            $page = ($_REQUEST['page'] - 1) * $_REQUEST['limit'];
            $limit = $_REQUEST['limit'];
        } else {
            $page = 0;
            $limit = 10;
        }
        if (isset($_REQUEST['name']) && $_REQUEST['name'] != '') {
            $name = str_replace('&', '&amp;', $_REQUEST['name']);
        } else {
            $name = '';
        }
        $to_response = [];
        $this->load->model('extension/module/apimodule');
        $products = $this->model_extension_module_apimodule->getProductsList($page, $limit, $name);

        foreach ($products as $product) {
            $data['product_id'] = $product['product_id'];
            $data['model'] = $product['model'];
            $data['quantity'] = $product['quantity'];
            $this->load->model('tool/image');
            if (!empty($product['image'])) {
                $resized_omage = $this->model_tool_image->resize($product['image'], 200, 200);
                $data['image'] =  $resized_omage;
            } else {
                $data['image'] = '';
            }

            $currency = $this->model_extension_module_apimodule->getUserCurrency();
            if(empty($currency)){
                $currency = $this->model_extension_module_apimodule->getDefaultCurrency();
            }
            $data['price'] = $this->calculatePriceProduct($product['price'], $product['tax_class_id'], $currency);

            $data['name'] = strip_tags(htmlspecialchars_decode($product['name']));
            $data['currency_code'] = $this->model_extension_module_apimodule->getDefaultCurrency();
            $product_categories = $this->model_extension_module_apimodule->getProductCategoriesMain($product['product_id']);
            $categories = array();
            foreach ($product_categories as $pc){
                $categories[] = $pc['name'];
            }
            $data['category'] = htmlspecialchars_decode(implode(', ', $categories));
            $to_response[] = $data;
        }
        $response['products'] = $to_response;

        $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'response' => $response, 'status' => true]));
    }

    /**
     * @api {get} index.php?route=module/apimodule/productinfo  getProductInfo
     * @apiName getProductInfo
     * @apiGroup All
     *
     * @apiParam {Token} token your unique token.
     * @apiParam {Number} product_id unique product ID.
     *
     * @apiSuccess {Number} version  Current API version.
     * @apiSuccess {Number} product_id  ID of the product.
     * @apiSuccess {String} model     Model of the product.
     * @apiSuccess {String} name  Name of the product.
     * @apiSuccess {Number} price  Price of the product.
     * @apiSuccess {String} currency_code  Default currency of the shop.
     * @apiSuccess {Number} quantity  Actual quantity of the product.
     * @apiSuccess {String} description     Detail description of the product.
     * @apiSuccess {Array} images  Array of the images of the product.
     *
     * @apiSuccessExample Success-Response:
     *     HTTP/1.1 200 OK
     * {
     *   "Response":
     *   {
     *       "product_id" : "1",
     *       "model" : "Black",
     *       "name" : "HTC Touch HD",
     *       "price" : "100.00",
     *       "currency_code": "UAH"
     *       "quantity" : "83",
     *       "description" : "Revolutionary multi-touch interface.↵    iPod touch features the same multi-touch screen technology as iPhone.",
     *       "images" :
     *       [
     *           "http://site-url/image/catalog/demo/htc_iPhone_1.jpg",
     *           "http://site-url/image/catalog/demo/htc_iPhone_2.jpg",
     *           "http://site-url/image/catalog/demo/htc_iPhone_3.jpg"
     *       ]
     *   },
     *   "Status" : true,
     *   "version": 1.0
     * }
     * @apiErrorExample Error-Response:
     * {
     *      "Error" : "Can not found product with id = 10",
     *      "version": 1.0,
     *      "Status" : false
     * }
     *
     *
     */

    public function productinfo()
    {
        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');
        $error = $this->valid('', 'catalog/product');
        if ($error != null) {
            $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => $error, 'error_code' => $this->auth['code'], 'status' => false]));
            return;
        }
        if (isset($_REQUEST['product_id']) && (int)$_REQUEST['product_id'] != 0) {
            $id = $_REQUEST['product_id'];

            $this->load->model('extension/module/apimodule');
            $product = $this->model_extension_module_apimodule->getProductsByID($id);
            if (count($product) > 0) {
                $response['product_id'] = $product['product_id'];
                $response['stock_statuses'] = $this->model_extension_module_apimodule->getStockStatuses();
                $response['model'] = $product['model'];
                $response['quantity'] = $product['quantity'];
                $response['sku'] = $product['sku'];
                $response['stock_status_name'] = $product['stock_status_name'];

                $currency = $this->model_extension_module_apimodule->getUserCurrency();
                if(empty($currency)){
                    $currency = $this->model_extension_module_apimodule->getDefaultCurrency();
                }
                $response['price'] = $this->calculatePriceProduct($product['price'], $product['tax_class_id'], $currency);

                $response['name'] = strip_tags(htmlspecialchars_decode($product['name']));
                $response['currency_code'] = $this->model_extension_module_apimodule->getDefaultCurrency();
                //$response['description'] = $product['description'];
                $response['description'] = html_entity_decode($product['description'], ENT_QUOTES, 'UTF-8');
                $this->load->model('tool/image');

                $product_img = $this->model_extension_module_apimodule->getProductImages($id);
                $response['images'] = [];
                if (count($product_img['images']) > 0) {
                    $response['images'] = [];

                    foreach ($product_img['images'] as $key => $image) {
                        $product_img['images'][$key]['image'] = $this->model_tool_image->resize($product_img['images'][$key]['image'], 600, 800);

                        $product_img['images'][$key]['image_id'] = $product_img['images'][$key]['product_image_id'];

                        unset($product_img['images'][$key]['product_id'], $product_img['images'][$key]['sort_order'], $product_img['images'][$key]['product_image_id']);
                    }
                    $response['images'] = $product_img['images'];
                } else {
                    $response['images'] = [];
                }

                if ($product['status']) {
                    $response['status_name'] = 'Enabled';
                } else {
                    $response['status_name'] = 'Disabled';
                }

                $product_categories = $this->model_extension_module_apimodule->getProductCategories($id);

                $response['categories'] = $product_categories;

                $product_options = $this->model_extension_module_apimodule->getProductOptionsByID($id);
                $response['options'] = $product_options;

                $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'response' => $response, 'status' => true]));
            } else {
                $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => 'Can not found order with id = ' . $_REQUEST['product_id'], 'status' => false]));
            }
        } else {
            $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => 'You have not specified ID', 'status' => false]));
        }
    }


    /**
     * @api {post} index.php?route=module/apimodule/setQuantity  setQuantity
     * @apiName setQuantity
     * @apiGroup All
     *
     * @apiParam {Token} token your unique token.
     * @apiParam {Number} product_id unique product ID.
     * @apiParam {Number} quantity unique product ID.
     *
     * @apiSuccess {Number} quantity  Updated quantity of the product.
     * @apiSuccess {Number} version  Current API version.
     *
     * @apiSuccessExample Success-Response:
     *     HTTP/1.1 200 OK
     * {
     *   "Response":
     *   {
     *       "quantity" : "999"
     *   },
     *   "Status" : true,
     *   "version": 1.0
     * }
     * @apiErrorExample Error-Response:
     * {
     *      "Error" : "Missing some params",
     *      "version": 1.0,
     *      "Status" : false
     * }
     *
     *
     */


    public function setQuantity()
    {
        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');

        $error = $this->valid('catalog/product');
        if ($error != null) {
            $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => $error, 'error_code' => $this->auth['code'], 'status' => false]));
            return;
        }
        if (!empty($_REQUEST['quantity']) && !empty($_REQUEST['product_id'])) {
            $this->load->model('extension/module/apimodule');
            $quantity = $this->model_extension_module_apimodule->setProductQuantity($_REQUEST['quantity'], $_REQUEST['product_id']);
            if ($quantity == $_REQUEST['quantity']) {
                $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'response' => ['quantity' => $quantity], 'status' => true]));
            }
        } else {
            $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => 'Missing some params', 'status' => false]));
        }
    }

    /**
     * @api {post} index.php?route=module/apimodule/updateProduct  updateProduct
     * @apiName updateProduct
     * @apiGroup All
     *
     * @apiParam {Token} token your unique token.
     * @apiParam {Number} product_id unique product ID.
     * @apiParam {String} quantity new quantity for the product.
     * @apiParam {Number} language_id new language_id for the product.
     * @apiParam {String} name name of the product.
     * @apiParam {String} description description of the product.
     * @apiParam {Number} model model of the product.
     * @apiParam {Sku} sku SKU of the product.
     * @apiParam {Status} 1:0 Status of the product.
     * @apiParam {substatus} substatus stock status id of the product.
     *
     *
     * @apiSuccess {Number} version  Current API version.
     * @apiSuccess {Boolean} status Status of the product update.
     *
     *
     * @apiSuccessExample Success-Response:
     *     HTTP/1.1 200 OK
     * {
     *   "Status" : true,
     *   "version": 1.0
     * }
     * @apiErrorExample Error-Response:
     * {
     *      "Error" : "Can not found product with id = 10",
     *      "version": 1.0,
     *      "Status" : false
     * }
     *
     *
     */

    public function updateProduct()
    {
        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');

        $error = $this->valid('catalog/product');
        if ($error != null) {
            $this->response->setOutput(json_encode(['version' => $this->API_VERSION,
                'error' => $error, 'error_code' => $this->auth['code'],
                'status' => false]));
            return;
        }

        $images = $this->saveUploadedImages();

        if (isset($_REQUEST['name']) && isset($_REQUEST['categories'])) {

            $data = [];

            if (isset($_REQUEST['language_id'])) {
                $data['language_id'] = $_REQUEST['language_id'];
            } else {
                $data['language_id'] = $this->config->get('config_language_id');
            }
            if (isset($_REQUEST['name'])) {
                $data['product_description'][$data['language_id']]['name'] = $_REQUEST['name'];
            }

            if (isset($_REQUEST['description'])) {
                $data['product_description'][$data['language_id']]['description'] = $_REQUEST['description'];
            }

            if (isset($_REQUEST['price'])) {

                $currency = $this->model_extension_module_apimodule->getDefaultCurrency();

                $this->load->model('localisation/currency');
                $result = $this->model_localisation_currency->getCurrencyByCode($currency);

                if (isset($_REQUEST['product_id'])) {
                    $product = $this->model_extension_module_apimodule->getProductsByID($_REQUEST['product_id']);
                    if (!empty($product)) {
                        if ( $_REQUEST['price'] == $this->calculatePriceProduct($product['price'], $product['tax_class_id'], $currency) ) {
                            $data['price_old'] = true;
                        }
                    }
                }

                $price = (float)$_REQUEST['price']/(float)$result['value'];
                $data['price'] = $price;
            }else{
                $data['price'] = 0;
            }

            if (isset($_REQUEST['model'])) {  $data['model'] = $_REQUEST['model'];  }else{    $data['model'] = "";  }
            if (isset($_REQUEST['sku'])) {  $data['sku'] = $_REQUEST['sku'];  }else{   $data['sku'] = '';  }
            if (isset($_REQUEST['quantity'])) {  $data['quantity'] = $_REQUEST['quantity'];  }else{  $data['quantity'] = 0;  }
            if (isset($_REQUEST['status'])) { $data['status'] = $_REQUEST['status'];  }else{    $data['status'] = 0;   }
            if (isset($_REQUEST['substatus'])) {   $data['stock_status_id'] = $_REQUEST['substatus'];  }else{   $data['stock_status_id'] = 7; }
            if (!empty($_REQUEST['categories'])){ $data['product_category'] = $_REQUEST['categories'];  }

            if ( !empty($_REQUEST['attributes']) ){
                $data['product_attribute'] = $_REQUEST['attributes'];
            }

            if (!empty($_REQUEST['options'])){ $data['product_option'] = $_REQUEST['options']; }

            if (!empty($_REQUEST['product_id'])) {
                $product_id = $_REQUEST['product_id'];

                $data['product_image'] = $images;
                $this->model_extension_module_apimodule->editProduct($product_id,$data);

            }else{


                $data['product_id'] = 0;
                if(!empty($images[0])){
                    $data['image'] = $images[0];
                    unset($images[0]);
                }
                $data['product_image'] = $images;
                $data['product_store'] = $this->config->get('apimodule_store');
                $product_id = $this->model_extension_module_apimodule->addProduct($data);
            }


            /*         if(!empty($new_images)){
                         $this->model_extension_module_apimodule->addProductImages($new_images, $product_id);
                     }
                      if(isset($main_image)){
                        $this->model_extension_module_apimodule->setMainImage($main_image, $product_id);
                     }
                     if(!empty($_REQUEST['removed_image'])){
                         $removed_image = str_replace($server.'image/cache/', '', $_REQUEST['removed_image']);
                         $this->model_extension_module_apimodule->removeProductImages($removed_image, $product_id);
                     }*/

            $images = [];
            $product_img = $this->model_extension_module_apimodule->getProductImages($product_id);
            $this->load->model('tool/image');
            if (count($product_img['images']) > 0) {

                foreach ($product_img['images'] as $key => $image) {
                    $img = [];
                    $img['image'] = $this->model_tool_image->resize($product_img['images'][$key]['image'], 600, 800);
                    $img['image_id'] = (int)$product_img['images'][$key]['product_image_id'];
                    $images[] = $img;
                }

            } else {
                $images = [];
            }
            $this->response->setOutput(json_encode(['version' => $this->API_VERSION,
                    'status' => true,
                    'response' =>[
                        'product_id'=>$product_id,
                        'images' => $images
                    ]
                ]
            ));
        } else {
            $this->response->setOutput(json_encode(['version' => $this->API_VERSION,
                'error' => 'You have not specified ID',
                'status' => false]));
        }
    }

    /**
     * @api {post} index.php?route=module/apimodule/productAttributes  List product attributes
     * @apiName productAttributes
     * @apiDescription Get list product attributes
     * @apiGroup Product
     *
     * @apiParam {Token}      token                                     Your unique token.
     *
     *
     * @apiSuccess {Array[]}  response                                  Array with content response.
     * @apiSuccess {Number}   version                                   Current API version.
     * @apiSuccess {Bool}     status                                    Response status.
     *
     * @apiSuccess {String}   response.attributes                       Array attributes.
     *
     * @apiSuccess {Array[]}  response.attributes.group                 Array of attributes of this group.
     * @apiSuccess {String}   response.attributes.group.attribute_id    Attribute id.
     * @apiSuccess {String}   response.attributes.group.attribute       Attribute.
     *
     * @apiSuccessExample Success-Response:
     *     HTTP/1.1 200 OK {
     *      "version": 0,
     *       "status": true,
     *       "response": {
     *         "attributes": {
     *               "Processor": [
     *                   {
     *                       "attribute_id": "1",
     *                       "attribute": "Description"
     *                   },
     *                   {
     *                       "attribute_id": "2",
     *                       "attribute": "No. of Cores"
     *                   },
     *                   {
     *                       "attribute_id": "3",
     *                       "attribute": "Clockspeed"
     *                   }
     *               ],
     *               "Memory": [
     *                   {
     *                       "attribute_id": "9",
     *                       "attribute": "test 6"
     *                   },
     *                   {
     *                       "attribute_id": "10",
     *                       "attribute": "test 7"
     *                   },
     *                   {
     *                       "attribute_id": "11",
     *                       "attribute": "test 8"
     *                   }
     *               ]
     *           }
     *       }
     * }
     * @apiErrorExample Error-Response:
     * {
     *      "Error": "You need to be logged!",
     *      "version": 2,
     *      "Status" : false
     * }
     *
     *
     */
    public function productAttributes()
    {
        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');

        $error = $this->valid('', 'catalog/product');
        if ($error != null) {
            $this->response->setOutput(json_encode(['version' => $this->API_VERSION,
                'error' => $error, 'error_code' => $this->auth['code'],
                'status' => false]));
            return;
        }

        $this->load->model('extension/module/apimodule');
        $attributes = $this->model_extension_module_apimodule->getDefaultProductAttributes();

        $listAttributes = [];

        foreach ( $attributes as $key => $value ) {
            $listAttributes[$value['category']][] = [
                'attribute_id' => $value['attribute_id'],
                'attribute' => $value['attribute']
            ];
        }

        $this->response->setOutput(json_encode([
                'version' => $this->API_VERSION,
                'status' => true,
                'response' =>[
                    'attributes' => $listAttributes
                ]
            ]
        ));
    }

    /**
     * @api {post} index.php?route=module/apimodule/deleteImage  deleteImage
     * @apiName deleteImage
     * @apiGroup All
     *
     * @apiParam {Token} token your unique token.
     * @apiParam {Number} product_id unique product ID.
     * @apiParam {Number} image_id unique image ID.
     *
     *
     * @apiSuccess {Number} version  Current API version.
     * @apiSuccess {Boolean} status Status of the product update.
     *
     *
     * @apiSuccessExample Success-Response:
     *     HTTP/1.1 200 OK
     * {
     *   "Status" : true,
     *   "version": 1.0
     * }
     * @apiErrorExample Error-Response:
     * {
     *      "Error" : "Can not found category with id = 10",
     *      "version": 1.0,
     *      "Status" : false
     * }
     *
     *
     */

    public function deleteImage(){
        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');
        $error = $this->valid('catalog/product');
        if ($error != null) {
            $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => $error, 'error_code' => $this->auth['code'], 'status' => false]));
            return;
        }
        if(!empty($_REQUEST['product_id'])){
            if(!empty($_REQUEST['image_id'])){
                if($_REQUEST['image_id'] == -1){
                    $this->model_extension_module_apimodule->removeProductMainImage($_REQUEST['product_id']);
                    $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'status' => true]));
                }else{
                    $this->model_extension_module_apimodule->removeProductImageById($_REQUEST['image_id'], $_REQUEST['product_id']);
                    $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'status' => true]));
                }
            }else{
                $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => 'You have not specified image id', 'status' => false]));
            }
        }else{
            $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => 'You have not specified ID', 'status' => false]));
        }
    }

    /**
     * @api {post} index.php?route=module/apimodule/mainImage  mainImage
     * @apiName mainImage
     * @apiGroup All
     *
     * @apiParam {Token} token your unique token.
     * @apiParam {Number} product_id unique product ID.
     * @apiParam {Number} image_id unique image ID.
     *
     *
     * @apiSuccess {Number} version  Current API version.
     * @apiSuccess {Boolean} status Status of the product update.
     *
     *
     * @apiSuccessExample Success-Response:
     *     HTTP/1.1 200 OK
     * {
     *   "Status" : true,
     *   "version": 1.0
     * }
     * @apiErrorExample Error-Response:
     * {
     *      "Error" : "Can not found category with id = 10",
     *      "version": 1.0,
     *      "Status" : false
     * }
     *
     *
     */

    public function mainImage(){
        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');
        $error = $this->valid('catalog/product');
        if ($error != null) {
            $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => $error, 'error_code' => $this->auth['code'], 'status' => false]));
            return;
        }
        if(!empty($_REQUEST['product_id'])){
            if(!empty($_REQUEST['product_id'])){
                if(!empty($_REQUEST['image_id'])){
                    $this->model_extension_module_apimodule->setMainImageByImageId($_REQUEST['image_id'], $_REQUEST['product_id']);
                    $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'status' => true]));
                }else{
                    $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => 'You have not specified image id', 'status' => false]));
                }
            }
        }else{
            $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => 'You have not specified ID', 'status' => false]));
        }
    }

    /**
     * @api {post} index.php?route=module/apimodule/getCategories  getCategories
     * @apiName getCategories
     * @apiGroup All
     *
     * @apiParam {Token} token your unique token.
     * @apiParam {Number} category_id unique category ID.
     *
     *
     * @apiSuccess {Number} version  Current API version.
     * @apiSuccess {Array} categories  array of categories.
     * @apiSuccess {Boolean} status Status of the product update.
     *
     *
     * @apiSuccessExample Success-Response:
     *     HTTP/1.1 200 OK
     * {
     *   "Status" : true,
     *   "version": 1.0
     * }
     * @apiErrorExample Error-Response:
     * {
     *      "Error" : "Can not found category with id = 10",
     *      "version": 1.0,
     *      "Status" : false
     * }
     *
     *
     */
    public function getCategories()
    {
        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');

        $error = $this->valid('', 'catalog/product');
        if ($error != null) {
            $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => $error, 'error_code' => $this->auth['code'], 'status' => false]));
            return;
        }
        $this->load->model('extension/module/apimodule');
        if($_REQUEST['category_id'] == -1){
            $categories = $this->model_extension_module_apimodule->getCategories();
        }else{
            $categories = $this->model_extension_module_apimodule->getCategoriesById($_REQUEST['category_id']);
        }


        $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'response' => ['categories' => $categories], 'status' => true]));
    }


    /**
     * @api {post} index.php?route=module/apimodule/getSubstatus  getSubstatus
     * @apiName getSubstatus
     * @apiGroup All
     *
     * @apiParam {Token} token your unique token.
     *
     *
     * @apiSuccess {Number} version  Current API version.
     * @apiSuccess {Boolean} status Status of the product update.
     *
     *
     * @apiSuccessExample Success-Response:
     *     HTTP/1.1 200 OK
     * {
     *   "Status" : true,
     *   "version": 1.0
     * }
     * @apiErrorExample Error-Response:
     * {
     *      "Error" : "Can not found category with id = 10",
     *      "version": 1.0,
     *      "Status" : false
     * }
     *
     *
     */
    public function getSubstatus()
    {
        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');

        $error = $this->valid();
        if ($error != null) {
            $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => $error, 'error_code' => $this->auth['code'], 'status' => false]));
            return;
        }
        $this->load->model('extension/module/apimodule');

        $categories = $this->model_extension_module_apimodule->getSubstatus();

        $this->response->setOutput(json_encode(['version' => $this->API_VERSION,
            'response' => ['stock_statuses' => $categories], 'status' => true]));
    }

    private function calculatePrice($price, $currency){
        $this->load->model('localisation/currency');
        $result = $this->model_localisation_currency->getCurrencyByCode($currency);
        $price = number_format($price/$result['value'], 2, '.', '');
        return $price;
    }

    private function calculatePriceProduct($priceOld, $tax_class_id, $currency ){
        $price = $this->currency->format($this->tax->calculate($priceOld, $tax_class_id, $this->config->get('config_tax')), $currency);
        $symbol = $this->currency->getSymbolRight($currency);
        if ( empty($symbol) || is_null($symbol) )
            $symbol = $this->currency->getSymbolLeft($currency);
        $price = str_replace($symbol, '', $price);
        return $price;
    }

    public function getLanguages() {
        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');

        $error = $this->valid();
        if ($error != null) {
            $this->response->setOutput(json_encode([
                'version' => $this->API_VERSION,
                'error' => $error, 'error_code' => $this->auth['code'],
                'status' => false
            ]));
            return;
        }
        $this->load->model('extension/module/apimodule');

        $languages = $this->model_extension_module_apimodule->getLanguages();

        $this->response->setOutput(json_encode([
                'version' => $this->API_VERSION,
                'response' => [
                    'languages' => $languages
                ],
                'status' => true]
        ));

    }




    public function getOption()
    {


        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');

        $error = $this->valid();
        if ($error != null) {
            $this->response->setOutput(json_encode(['version' => $this->API_VERSION,
                'error' => $error, 'error_code' => $this->auth['code'],
                'status' => false]));
            return;
        }

        $value = $_REQUEST['value'];

        if(isset($option_id)) {
            $option_id = $_REQUEST['option_value_id'];
        } else {
//            $option_id = '';
        }

        $this->load->model('extension/module/apimodule');
        $option = $this->model_extension_module_apimodule->getOption($value,$option_id = null);

        $this->response->setOutput(json_encode([
                'version' => $this->API_VERSION,
                'status' => true,
                'response' =>[
                    'attributes' => $option
                ]
            ]
        ));
    }



    public function getReview()
    {

        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');

        $error = $this->valid('', 'catalog/review');
        if ($error != null) {
            $this->response->setOutput(json_encode(['version' => $this->API_VERSION,
                'error' => $error, 'error_code' => $this->auth['code'],
                'status' => false]));
            return "";
        }

        if (!empty($product_id) && isset($product_id)) {
            $product_id = $_REQUEST['product_id'];
        } else {
            $product_id = 0;
        }


        $this->load->model('extension/module/apimodule');
        $reviews = $this->model_extension_module_apimodule->getReviewComment($product_id);

//        $this->load->model('catalog/review');

//        $limit_reviews = 33;

//        $this->data['reviews'] = array();
//        $reviews = $this->model_extension_PintaMobailAdmin_module_apimodule->getReviewComment();
//        foreach ($reviews as $review) {
//            $this->data['reviews'][] = array(
//                'author' => $review['author'],
//                'text' => $review['text'],
//                'rating' => (int)$review['rating'],
//                'date_added' => date($this->language->get('date_format_short'), strtotime($review['date_added']))
//            );
//        }


//        $listAttributes = [];



//        foreach ($attributes as $key => $value) {
//            $listAttributes[$value['category']][] = [
//                'attribute_id' => $value['attribute_id'],
//                'attribute' => $value['attribute']
//            ];
//
//        }

        $this->response->setOutput(json_encode([
                'version' => $this->API_VERSION,
                'status' => true,
                'response' =>[
                    'attributes' => $reviews
                ]
            ]
        ));
    }

    public function editReview()
    {
        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');

        $error = $this->valid('catalog/review');
        if ($error != null) {
            $this->response->setOutput(json_encode(['version' => $this->API_VERSION,
                'error' => $error, 'error_code' => $this->auth['code'],
                'status' => false]));
            return;
        }


        $data = $_REQUEST['data'];
        $review_id = $_REQUEST['review_id'];



        $this->load->model('extension/module/apimodule');
        $new_review = $this->model_extension_module_apimodule->editReview($review_id,$data);
        // $this->model_catalog_review->editReview($this->request->get['review_id'], $this->request->post);




        $this->response->setOutput(json_encode([
                'version' => $this->API_VERSION,
                'status' => true,
                'response' =>
                    $new_review

            ]
        ));
    }

    public function addReview()
    {
        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');

        $error = $this->valid('catalog/review');
        if ($error != null) {
            $this->response->setOutput(json_encode(['version' => $this->API_VERSION,
                'error' => $error, 'error_code' => $this->auth['code'],
                'status' => false]));
            return;
        }


        $data = $_REQUEST['data'];


        $this->load->model('extension/module/apimodule');
        $new_review = $this->model_extension_module_apimodule->addReview($data);




        $this->response->setOutput(json_encode([
                'version' => $this->API_VERSION,
                'status' => true,
                'response' =>
                    $new_review

            ]
        ));
    }

    public function getCustomerGroup()
    {


        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');

        $error = $this->valid();
        if ($error != null) {
            $this->response->setOutput(json_encode(['version' => $this->API_VERSION,
                'error' => $error, 'error_code' => $this->auth['code'],
                'status' => false]));
            return;
        }

        $this->load->model('extension/module/apimodule');
        $option = $this->model_extension_module_apimodule->getCustomerGroups();


        $this->response->setOutput(json_encode([
                'version' => $this->API_VERSION,
                'status' => true,
                'response' =>[
                    'attributes' => $option
                ]
            ]
        ));
    }

    public function getStore()
    {
        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');

        $error = $this->valid();
        if ($error != null) {
            $this->response->setOutput(json_encode(['version' => $this->API_VERSION,
                'error' => $error, 'error_code' => $this->auth['code'],
                'status' => false]));
            return;
        }

        $this->load->model('extension/module/apimodule');
        $option = $this->model_extension_module_apimodule->getStores();


        $this->response->setOutput(json_encode([
                'version' => $this->API_VERSION,
                'status' => true,
                'response' =>[
                    'attributes' => $option
                ]
            ]
        ));
    }

    public function getCurrency()
    {


        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');

        $error = $this->valid();
        if ($error != null) {
            $this->response->setOutput(json_encode(['version' => $this->API_VERSION,
                'error' => $error, 'error_code' => $this->auth['code'],
                'status' => false]));
            return;
        }


        $this->load->model('extension/module/apimodule');
        $option = $this->model_extension_module_apimodule->getCurrency();


        $this->response->setOutput(json_encode([
                'version' => $this->API_VERSION,
                'status' => true,
                'response' =>[
                    'attributes' => $option
                ]
            ]
        ));
    }

    public function getCountry()
    {


        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');

        $error = $this->valid();
        if ($error != null) {
            $this->response->setOutput(json_encode(['version' => $this->API_VERSION,
                'error' => $error, 'error_code' => $this->auth['code'],
                'status' => false]));
            return;
        }

        $this->load->model('extension/module/apimodule');
        $option = $this->model_extension_module_apimodule->getCountries();


        $this->response->setOutput(json_encode([
                'version' => $this->API_VERSION,
                'status' => true,
                'response' =>[
                    'attributes' => $option
                ]
            ]
        ));
    }

    public function setZone()
    {


        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');

        $error = $this->valid();
        if ($error != null) {
            $this->response->setOutput(json_encode(['version' => $this->API_VERSION,
                'error' => $error, 'error_code' => $this->auth['code'],
                'status' => false]));
            return;
        }

        $id_country = $_REQUEST['country_id'];

        $this->load->model('extension/module/apimodule');
        $option = $this->model_extension_module_apimodule->getZone($id_country);


        $this->response->setOutput(json_encode([
                'version' => $this->API_VERSION,
                'status' => true,
                'response' =>[
                    'attributes' => $option
                ]
            ]
        ));
    }


    public function getMethodPayment()
    {

        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');

        $error = $this->valid('', 'sale/order');
        if ($error != null) {
            $this->response->setOutput(json_encode(['version' => $this->API_VERSION,
                'error' => $error, 'error_code' => $this->auth['code'],
                'status' => false]));
            return;
        }


        $this->load->language('checkout/checkout');

        // Totals
        $totals = array();
        $taxes = $this->cart->getTaxes();
        $total = 0;

        // Because __call can not keep var references so we put them into an array.
        $total_data = array(
            'totals' => &$totals,
            'taxes'  => &$taxes,
            'total'  => &$total
        );

        $this->load->model('extension/extension');

        $sort_order = array();

        $results = $this->model_extension_extension->getExtensions('total');

        foreach ($results as $key => $value) {
            $sort_order[$key] = $this->config->get('total_' . $value['code'] . '_sort_order');
        }

        array_multisort($sort_order, SORT_ASC, $results);


        foreach ($results as $result) {
            if ($this->config->get('extension_total_' . $result['code'] . '_status')) {
                $this->load->model('extension/total/' . $result['code']);

                // We have to put the totals in an array so that they pass by reference.
                $this->{'model_extension_total_' . $result['code']}->getTotal($total_data);
            }
        }

        // Payment Methods
        $method_data = array();

        $this->load->model('extension/extension');

        $results = $this->model_extension_extension->getExtensions('payment');

        $recurring = $this->cart->hasRecurringProducts();

        foreach ($results as $result) {



            $this->load->model('extension/payment/' . $result['code']);
            $address = array();

            $address = [
                'country_id' => 222,
                'zone_id' => 0
            ];

            $total = 11;


            $method = $this->{'model_extension_payment_' . $result['code']}->getMethod($address, $total);


            if ($method) {

                $method_data[] = $method;
            }
        }


        $sort_order = array();

        foreach ($method_data as $key => $value) {

            $sort_order[$key] = $value['sort_order'];
        }



        $this->response->setOutput(json_encode([
                'version' => $this->API_VERSION,
                'status' => true,
                'response' =>[
                    'attributes' => $method_data
                ]
            ]
        ));

    }

    public function getMethodShipping()
    {
        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');

        $error = $this->valid('', 'sale/order');
        if ($error != null) {
            $this->response->setOutput(json_encode(['version' => $this->API_VERSION,
                'error' => $error, 'error_code' => $this->auth['code'],
                'status' => false]));
            return;
        }

        $this->load->language('checkout/checkout');


        // Shipping Methods
        $method_data = array();

        $this->load->model('extension/extension');

        $results = $this->model_extension_extension->getExtensions('shipping');

        foreach ($results as $result) {

            $this->load->model('extension/shipping/' . $result['code']);

            $quote = $this->{'model_extension_shipping_' . $result['code']}->getQuote('ул. Каштановая, 35');






            $method_data[] = $quote['quote']['flat'];


        }





        $this->response->setOutput(json_encode([
                'version' => $this->API_VERSION,
                'status' => true,
                'response' =>[
                    'attributes' => $method_data
                ]
            ]
        ));
    }

    public function getClient()
    {


        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');

        $error = $this->valid('', 'customer/customer');
        if ($error != null) {
            $this->response->setOutput(json_encode(['version' => $this->API_VERSION,
                'error' => $error, 'error_code' => $this->auth['code'],
                'status' => false]));
            return;
        }


        $client_info = $_REQUEST['store_id'];


        $this->load->model('extension/module/apimodule');
        $option = $this->model_extension_module_apimodule->getClientStore($client_info);


        $this->response->setOutput(json_encode([
                'version' => $this->API_VERSION,
                'status' => true,
                'response' =>[
                    'attributes' => $option
                ]
            ]
        ));
    }



    public function newOrder()
    {

        header("Access-Control-Allow-Origin: *");
        $this->response->addHeader('Content-Type: application/json');

        // auth first: nothing is written before the token is checked
        $error = $this->valid('sale/order');
        if ($error != null) {
            $this->response->setOutput(json_encode(['version' => $this->API_VERSION, 'error' => $error, 'error_code' => $this->auth['code'], 'status' => false]));
            return;
        }

        $this->load->model('checkout/order');

        $order_data = array();
        $totals = array();

        $order_data['invoice_prefix'] = $this->config->get('config_invoice_prefix');
        $order_data['store_id'] = $this->config->get('config_store_id');
        $order_data['store_name'] = $this->config->get('config_name');

        if ($order_data['store_id']) {
            $order_data['store_url'] = $this->config->get('config_url');
        } else {
            if ($this->request->server['HTTPS']) {
                $order_data['store_url'] = HTTPS_SERVER;
            } else {
                $order_data['store_url'] = HTTP_SERVER;
            }
        }

        $this->load->model('account/customer');

        $order_customer = $_REQUEST['client'];

        $order_customer_data = $_REQUEST['client'];



        if (isset($order_customer_data)) {
            $customer_info = $this->model_account_customer->getCustomer($order_customer['customer_id']);


            if(isset($customer_info) && !empty($customer_info) ) {
                $order_data['customer_id'] = $customer_info['customer_id'];
                $order_data['customer_group_id'] = $customer_info['customer_group_id'];
                $order_data['firstname'] = $customer_info['firstname'];
                $order_data['lastname'] = $customer_info['lastname'];
                $order_data['email'] = $customer_info['email'];
                $order_data['telephone'] = $customer_info['telephone'];
                $order_data['custom_field'] = json_decode($customer_info['custom_field'], true);
            } else {
                $order_data['customer_id'] = $order_customer['customer_id'];
                $order_data['customer_group_id'] = $order_customer['customer_group_id'];
                $order_data['firstname'] = $order_customer['firstname'];
                $order_data['lastname'] = $order_customer['lastname'];
                $order_data['email'] = $order_customer['email'];
                $order_data['telephone'] = $order_customer['telephone'];
                $order_data['custom_field'] = json_decode($order_customer['custom_field'], true);
            }

        } elseif (isset($this->session->data['guest'])) {
            $order_data['customer_id'] = 0;
            $order_data['customer_group_id'] = $this->session->data['guest']['customer_group_id'];
            $order_data['firstname'] = $this->session->data['guest']['firstname'];
            $order_data['lastname'] = $this->session->data['guest']['lastname'];
            $order_data['email'] = $this->session->data['guest']['email'];
            $order_data['telephone'] = $this->session->data['guest']['telephone'];
            $order_data['custom_field'] = $this->session->data['guest']['custom_field'];
        }



        $payment_data = $_REQUEST['payment'];

        $order_data['payment_firstname'] = $payment_data['payment_firstname'];
        $order_data['payment_lastname'] = $payment_data['payment_lastname'];
        $order_data['payment_company'] = 'TEst';
        $order_data['payment_address_1'] = $payment_data['payment_address_1'];
        $order_data['payment_address_2'] = 'ул, Чкалова';
        $order_data['payment_city'] = 'Дніпро';
        $order_data['payment_postcode'] = (empty($payment_data['payment_postcode'])) ? 'ул, Чкалова 74' : $payment_data['payment_postcode'];
        $order_data['payment_zone'] = $payment_data['payment_zone'];
        $order_data['payment_zone_id'] = $payment_data['payment_zone_id'];
        $order_data['payment_country'] = $payment_data['payment_country'];
        $order_data['payment_country_id'] = $payment_data['payment_country_id'];
        $order_data['payment_address_format'] = (empty($payment_data['payment_address_format']))?'' : $payment_data['payment_address_format'];
        $order_data['payment_custom_field'] = (isset($this->session->data['payment_address']['custom_field']) ? $this->session->data['payment_address']['custom_field'] : array());


        if (isset($payment_data['payment_method'])) {
            $order_data['payment_method'] = $payment_data['payment_method'];
        } else {
            $order_data['payment_method'] = '';
        }

        if (isset($pyment_order['payment_code'])) {
            $order_data['payment_code'] = $pyment_order['payment_code'];
        } else {
            $order_data['payment_code'] = '';
        }

        $shipping_order = $_REQUEST['shipping'];



        if (isset($shipping_order)) {
            $order_data['shipping_firstname'] = $shipping_order['shipping_firstname'];
            $order_data['shipping_lastname'] = $shipping_order['shipping_lastname'];
            $order_data['shipping_company'] = (empty($shipping_order['shipping_company']))?'Flas':$shipping_order['shipping_company'];
            $order_data['shipping_address_1'] = $shipping_order['shipping_address_1'];
            $order_data['shipping_address_2'] = (empty($shipping_order['shipping_address_2']))?'add.34 frrr':$shipping_order['shipping_address_2'];
            $order_data['shipping_city'] = $shipping_order['shipping_city'];
            $order_data['shipping_postcode'] = (empty($shipping_order['shipping_postcode']))?'24214':$shipping_order['shipping_postcode'];
            $order_data['shipping_zone'] = $shipping_order['shipping_zone'];
            $order_data['shipping_zone_id'] = $shipping_order['shipping_zone_id'];
            $order_data['shipping_country'] = $shipping_order['shipping_country'];
            $order_data['shipping_country_id'] = $shipping_order['shipping_country_id'];
            $order_data['shipping_address_format'] = (empty($shipping_order['shipping_address_format']))?'syst':$shipping_order['shipping_address_format'];
            $order_data['shipping_custom_field'] = (empty($shipping_order['shipping_custom_field']))?'4gsertgd':$shipping_order['shipping_custom_field'];

            if (isset($shipping_order['shipping_method'])) {
                $order_data['shipping_method'] = $shipping_order['shipping_method'];
            } else {
                $order_data['shipping_method'] = '';
            }

            if (isset($shipping_order['shipping_code'])) {
                $order_data['shipping_code'] = $shipping_order['shipping_code'];
            } else {
                $order_data['shipping_code'] = '';
            }
        } else {
            $order_data['shipping_firstname'] = '';
            $order_data['shipping_lastname'] = '';
            $order_data['shipping_company'] = '';
            $order_data['shipping_address_1'] = '';
            $order_data['shipping_address_2'] = '';
            $order_data['shipping_city'] = '';
            $order_data['shipping_postcode'] = '';
            $order_data['shipping_zone'] = '';
            $order_data['shipping_zone_id'] = '';
            $order_data['shipping_country'] = '';
            $order_data['shipping_country_id'] = '';
            $order_data['shipping_address_format'] = '';
            $order_data['shipping_custom_field'] = array();
            $order_data['shipping_method'] = '';
            $order_data['shipping_code'] = '';
        }

        $order_product = array();

        $order_product['products'] = $_REQUEST['products'];

        //  $order_products = json_decode($order_product, true);

//        var_dump(json_decode($order_product, true));
//
//        var_dump($order_product);


//        foreach ($order_product['products'] as $key => $product) {
//            foreach ($product['option'] as $option) {
//
//
//                $option_data[] = array(
//                    'product_option_id'       => $option['product_option_id'],
//                    'product_option_value_id' => $option['product_option_value_id'],
//                    'option_id'               => $option['option_id'],
//                    'option_value_id'         => $option['option_value_id'],
//                    'name'                    => $option['name'],
//                    'value'                   => $option['value'],
//                    'type'                    => $option['type']
//                );
//            }
//
////            $order_product['product'][] = array(
////                'product_id' => $product['product_id'],
////                'name'       => $product['name'],
////                'model'      => $product['model'],
////                'option'     => $option_data,
////                'download'   => $product['download'],
////                'quantity'   => $product['quantity'],
////                'subtract'   => $product['subtract'],
////                'price'      => $product['price'],
////                'total'      => $product['total'],
////                'tax'        => $this->tax->getTax($product['price'], $product['tax_class_id']),
////                'reward'     => $product['reward']
////            );
//
//
//        }
        $order_data['products'] = $_REQUEST['products'];
//        var_dump($order_data['products']);
//        die();


        // Gift Voucher
        $order_data['vouchers'] = array();

        if (!empty($this->session->data['vouchers'])) {
            foreach ($this->session->data['vouchers'] as $voucher) {
                $order_data['vouchers'][] = array(
                    'description'      => $voucher['description'],
                    'code'             => token(10),
                    'to_name'          => $voucher['to_name'],
                    'to_email'         => $voucher['to_email'],
                    'from_name'        => $voucher['from_name'],
                    'from_email'       => $voucher['from_email'],
                    'voucher_theme_id' => $voucher['voucher_theme_id'],
                    'message'          => $voucher['message'],
                    'amount'           => $voucher['amount']
                );
            }
        }

        $order_data['comment'] = $_REQUEST['comment'];

        $sub_total = $_REQUEST['total'];


        $totals[0] = [
            'code' => 'sub_total',
            'title' => 'Sub-Total',
            'value' => $sub_total,
            'sort_order' => 1
        ];

        $totals[1] = [
            'code' => 'shipping',
            'title' => 'Flat Shipping Rate',
            'value' => (empty($_REQUEST['total_ship']))?'0':$_REQUEST['total_ship'],
            'sort_order' => 3
        ];

        $totals[2] = [
            'code' => 'total',
            'title' => 'Total',
            'value' => $_REQUEST['total'],
            'sort_order' => 9
        ];


        $order_data['totals'] = $totals;
        $order_data['total'] = $_REQUEST['total'];


        if (isset($this->request->cookie['tracking'])) {
            $order_data['tracking'] = $this->request->cookie['tracking'];

            $subtotal = $this->cart->getSubTotal();

            // Affiliate
            $affiliate_info = $this->model_account_customer->getAffiliateByTracking($this->request->cookie['tracking']);

            if ($affiliate_info) {
                $order_data['affiliate_id'] = $affiliate_info['customer_id'];
                $order_data['commission'] = ($subtotal / 100) * $affiliate_info['commission'];
            } else {
                $order_data['affiliate_id'] = 0;
                $order_data['commission'] = 0;
            }

            // Marketing
            $this->load->model('checkout/marketing');

            $marketing_info = $this->model_checkout_marketing->getMarketingByCode($this->request->cookie['tracking']);

            if ($marketing_info) {
                $order_data['marketing_id'] = $marketing_info['marketing_id'];
            } else {
                $order_data['marketing_id'] = 0;
            }
        } else {
            $order_data['affiliate_id'] = 0;
            $order_data['commission'] = 0;
            $order_data['marketing_id'] = 0;
            $order_data['tracking'] = '';
        }

        $order_data['order_status_id'] = $_REQUEST['status_id'];
        $order_data['language_id'] = $this->config->get('config_language_id');
        $order_data['currency_id'] = $this->currency->getId($this->session->data['currency']);
        $order_data['currency_code'] = $this->session->data['currency'];
        $order_data['currency_value'] = $this->currency->getValue($this->session->data['currency']);
        $order_data['ip'] = $this->request->server['REMOTE_ADDR'];

        if (!empty($this->request->server['HTTP_X_FORWARDED_FOR'])) {
            $order_data['forwarded_ip'] = $this->request->server['HTTP_X_FORWARDED_FOR'];
        } elseif (!empty($this->request->server['HTTP_CLIENT_IP'])) {
            $order_data['forwarded_ip'] = $this->request->server['HTTP_CLIENT_IP'];
        } else {
            $order_data['forwarded_ip'] = '';
        }

        if (isset($this->request->server['HTTP_USER_AGENT'])) {
            $order_data['user_agent'] = $this->request->server['HTTP_USER_AGENT'];
        } else {
            $order_data['user_agent'] = '';
        }

        if (isset($this->request->server['HTTP_ACCEPT_LANGUAGE'])) {
            $order_data['accept_language'] = $this->request->server['HTTP_ACCEPT_LANGUAGE'];
        } else {
            $order_data['accept_language'] = '';
        }






        $order_info = $this->model_extension_module_apimodule->addOrder($order_data);


        $data_history = [
            'order_id' => $order_info,
            'order_status_id' => $order_data['order_status_id'],
            'notify' => 0,
            'comment' => $order_data['comment'],
            'date_added' => date("Y-m-d H:i:s"),
        ];


        $add_hisory_order = $this->model_extension_module_apimodule->historyorder($data_history);


        $this->response->setOutput(json_encode([
                'version' => $this->API_VERSION,
                'status' => true,
                'response' =>[
                    'attributes' => $order_info,
                    'history' => $add_hisory_order,
                ]
            ]
        ));
    }

    private function getBaseUrl()
    {
        $protocol = 'http' . (empty($_SERVER['HTTPS']) ? '' : 's');
        if ($protocol == 'http') {
            $base_url = HTTP_SERVER;
        } else {
            $base_url = HTTPS_SERVER;    
        }

        return rtrim($base_url, '/');
    }

    private function getAccessKey()
    {
        // Pinta push backend key: define('PINTA_MOBILE_API_KEY', '...') in config.php; without it push notifications and the device list are off
        return defined('PINTA_MOBILE_API_KEY') ? (string)PINTA_MOBILE_API_KEY : '';
    }

    public function sendNotifications($data = array()) 
    {
        // routable from outside with no arguments: only the internal OCMOD calls pass an action
        if (!is_array($data) || empty($data['action'])) {
            return;
        }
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

        switch ($data['action']) {
            case 'place_new_order' :
                $total = $this->currency->format($data['order_info']['total'], $data['order_info']['currency_code'], $data['order_info']['currency_value']);
                $body = 'You have a new order! ' . $total;
                $data_field = [
                    'order_id' => $data['order_info']['order_id'],
                    'total' => $total,
                    'currency_code' => $data['order_info']['currency_code'],
                    'site_url' => $this->getBaseUrl()
                ];
                break;
            case 'order_status_changed' :
                $order = $this->model_checkout_order->getOrder($data['order_id']);
                $body = $order['order_status'];
                $data_field = [
                    'order_id' => $data['order_id'],
                    'order_status_id' => $order['order_status'],
                    'site_url' => $this->getBaseUrl()
                ];
                break;
            case 'new_customer' :
                $body = $data['customer_firstname'] . ' ' . $data['customer_lastname'];
                $data_field = [
                    'customer_id' => $data['customer_id'],
                    'customer_firstname' => $data['customer_firstname'],
                    'customer_lastname' => $data['customer_lastname'],
                    'site_url' => $this->getBaseUrl()
                ];
                break;
                case 'new_review' :
                $product_id = $data['product_id'];
                $this->load->model('catalog/product');
                $product = $this->model_catalog_product->getProduct($product_id);
                $body = $product['name'];
                $data_field = [
                    'product_id' => $product_id,
                    'product_name' => $product['name'],
                    'site_url' => $this->getBaseUrl()
                ];
                break;
            case 'daily_summary' :
            case 'low_stock' :
                $body = $data['body'];
                $data_field = $data['data'];
                break;

        }

        $msg_data = [
            'action' => $data['action'],
            'body' => $body,
            'data' => $data_field
        ];

        $msg_ios = $this->createMessageIos($msg_data);
        $msg_android = $this->createMessageAndroid($msg_data);

        if (!$is_limit_exeded) {
            foreach ($devices as $device) {
                $fields = ['message' => $device['platform'] == 'ios' ? $msg_ios : $msg_android];
                $fields['message']['token'] = $device['fcm_token'];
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
        if ($this->getAccessKey() === '') {
            return false;
        }
        $url = $this->get_site_info_url . '?url=' . $this->getBaseUrl();

        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->getAccessKey()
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
                foreach ($result['data'][0]['devices'] as $device) {
                    $devices[] = [
                        'fcm_token' => $device['fcmToken'],
                        'platform' => $device['platform'],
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
            'Authorization: Bearer ' . $this->getAccessKey()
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
            'Authorization: Bearer ' . $this->getAccessKey()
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
        if ($this->getAccessKey() === '') {
            return false;
        }
        $url = $this->get_push_limit_url . '?id=' . $site_id;

        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->getAccessKey()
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

    // ---- AI daily summary ------------------------------------------------

    private function summaryReply($http, $payload)
    {
        $this->response->addHeader('Content-Type: application/json');
        // Contract: always HTTP 200, the app branches on status/error_code ($http is kept for call sites only)
        $this->response->setOutput(json_encode($payload, JSON_UNESCAPED_UNICODE));
    }

    private function summaryFail($http, $code, $message)
    {
        $this->summaryReply($http, array('version' => $this->API_VERSION, 'status' => false, 'error_code' => $code, 'error' => $message));
    }

    private function summaryParam($name)
    {
        return (isset($_REQUEST[$name]) && is_string($_REQUEST[$name])) ? trim($_REQUEST[$name]) : '';
    }

    /** Same checks as every other endpoint (module enabled, strict token compare, user group "access" for the Sales report). */
    private function summaryAuthorized()
    {
        return $this->valid('', 'report/sale_order') === null;
    }

    /**
     * @api {post} index.php?route=extension/module/apimodule/dailysummary  AI daily summary
     * @apiDescription Daily store summary (metrics + 4-6 text bullets). See docs/ai-daily-summary-api.md.
     * @apiParam {String} token   Mobile API token.
     * @apiParam {String} [date]  YYYY-MM-DD in the store timezone, default yesterday.
     * @apiParam {String} [lang]  uk|ru|en.
     * @apiParam {Number} [store_id] default 0.
     * @apiParam {Number} [refresh]  1 = bypass cache.
     */
    public function dailysummary()
    {
        if (!$this->summaryAuthorized()) {
            return $this->summaryFail($this->auth['http'], $this->auth['code'], $this->auth['error']);
        }
        if (!$this->config->get('apimodule_summary_status')) {
            return $this->summaryFail(403, 'feature_disabled', 'AI daily summary is disabled in the module settings.');
        }
        $this->load->model('extension/module/apimodule_summary');
        $m = $this->model_extension_module_apimodule_summary;
        $store_id = $this->summaryParam('store_id') === '' ? 0 : $this->summaryParam('store_id');
        if (!ctype_digit((string)$store_id) || ((int)$store_id > 0 && !$this->db->query("SELECT `store_id` FROM `" . DB_PREFIX . "store` WHERE `store_id` = " . (int)$store_id)->num_rows)) {
            return $this->summaryFail(400, 'bad_store', 'Unknown store_id.');
        }
        $date = $this->summaryParam('date') === '' ? $m->yesterday() : $this->summaryParam('date');
        if (!$m->validDate($date)) {
            return $this->summaryFail(400, 'bad_date', 'date must be YYYY-MM-DD and not in the future.');
        }
        $lang = $this->summaryParam('lang') === '' ? $m->defaultLang() : $m->normalizeLang($this->summaryParam('lang'));
        if (!$lang) {
            return $this->summaryFail(400, 'bad_lang', 'lang must be uk, ru or en.');
        }
        try {
            $data = $m->get((int)$store_id, $date, $lang, $this->summaryParam('refresh') === '1');
        } catch (\Exception $e) {
            return $this->summaryFail(500, 'internal_error', 'Could not build the summary.');
        } catch (\Throwable $e) {
            return $this->summaryFail(500, 'internal_error', 'Could not build the summary.');
        }
        $this->summaryReply(200, array('version' => $this->API_VERSION, 'status' => true, 'response' => $data));
    }

    /**
     * Cron entry point: pre-generates yesterday's summary for each enabled store and sends one push per day.
     * index.php?route=extension/module/apimodule/summarycron&cron_token=SECRET [&force=1] [&push=0]
     */
    public function summarycron()
    {
        $secret = (string)$this->config->get('apimodule_summary_cron_token');
        if ($secret === '' || !(function_exists('hash_equals') ? hash_equals($secret, $this->summaryParam('cron_token')) : $secret === $this->summaryParam('cron_token'))) {
            return $this->summaryFail(403, 'forbidden', 'Invalid cron token.');
        }
        if (!$this->config->get('apimodule_status')) {
            return $this->summaryFail(403, 'module_disabled', 'You do not activated module');
        }
        if (!$this->config->get('apimodule_summary_status')) {
            return $this->summaryReply(200, array('version' => $this->API_VERSION, 'status' => true, 'skipped' => 'feature_disabled'));
        }
        $this->load->model('extension/module/apimodule_summary');
        $m = $this->model_extension_module_apimodule_summary;
        $force = $this->summaryParam('force') === '1';
        $time = (string)$this->config->get('apimodule_summary_time');
        $now = new \DateTime('now', $m->tz());
        if (!$force && preg_match('/^\d{2}:\d{2}$/', $time) && $now->format('H:i') < $time) {
            return $this->summaryReply(200, array('version' => $this->API_VERSION, 'status' => true, 'skipped' => 'too_early', 'summary_time' => $time));
        }
        $date = $m->yesterday();
        $lang = $m->defaultLang();
        $stores = (array)$this->config->get('apimodule_store');
        if (!$stores) {
            $stores = array(0);
        }
        $results = array();
        foreach ($stores as $store_id) {
            $store_id = (int)$store_id;
            $r = array('store_id' => $store_id, 'date' => $date, 'lang' => $lang);
            try {
                $pushed = $m->isPushed($store_id, $date, $lang);
                if (!$force && $pushed) {
                    $r['result'] = 'already_done';
                } else {
                    $data = $m->get($store_id, $date, $lang, $force);
                    $r['result'] = 'generated';
                    $r['source'] = $data['text']['source'];
                    if (!$pushed && $this->summaryParam('push') !== '0') { // at most one push per store/date/lang, even with force=1
                        $this->sendNotifications(array(
                            'action' => 'daily_summary',
                            'body' => $data['text']['bullets'][0],
                            'data' => array('date' => $date, 'store_id' => $store_id, 'lang' => $lang, 'site_url' => $this->getBaseUrl())
                        ));
                        $m->markPushed($store_id, $date, $lang);
                        $r['push'] = 'attempted';
                    }
                }
            } catch (\Exception $e) {
                $r['result'] = 'error';
            } catch (\Throwable $e) {
                $r['result'] = 'error';
            }
            $results[] = $r;
        }
        $this->summaryReply(200, array('version' => $this->API_VERSION, 'status' => true, 'results' => $results));
    }

    // ---- Scan lookup -----------------------------------------------------

    /**
     * @api {post} index.php?route=extension/module/apimodule/scan  Scan lookup
     * @apiDescription Find products / orders by a scanned code (SKU, model, EAN / UPC / ISBN, order number). See docs/mobile-scan-api.md.
     * @apiParam {String} token   Mobile API token.
     * @apiParam {String} code    1..64 characters: letters, digits, space and . _ - / # : +
     * @apiParam {String} [type]  auto|sku|ean|upc|isbn|order, default auto.
     */
    public function scan()
    {
        // products need the "access" permission for catalog/product, orders for sale/order; the user may hold either
        $can_products = $this->valid('', 'catalog/product') === null;
        if (!$can_products && $this->auth['code'] !== 'forbidden') {
            return $this->summaryFail($this->auth['http'], $this->auth['code'], $this->auth['error']);
        }
        $can_orders = $this->valid('', 'sale/order') === null;
        if (!$can_orders && $this->auth['code'] !== 'forbidden') {
            return $this->summaryFail($this->auth['http'], $this->auth['code'], $this->auth['error']);
        }
        if (!$can_products && !$can_orders) {
            return $this->summaryFail(403, 'forbidden', 'You have no permission to view products or orders.');
        }
        $this->load->model('extension/module/apimodule_scan');
        $m = $this->model_extension_module_apimodule_scan;
        $type = $this->summaryParam('type') === '' ? 'auto' : strtolower($this->summaryParam('type'));
        try {
            $res = $m->lookup($this->summaryParam('code'), $type, $can_products, $can_orders);
        } catch (\Exception $e) {
            return $this->summaryFail(500, 'internal_error', 'Could not look the code up.');
        } catch (\Throwable $e) {
            return $this->summaryFail(500, 'internal_error', 'Could not look the code up.');
        }
        if (!$res['ok']) {
            return $this->summaryFail(400, $res['code'], $res['error']);
        }
        $this->summaryReply(200, array('version' => $this->API_VERSION, 'status' => true, 'response' => array(
            'code' => $this->summaryParam('code'), 'type' => $type, 'count' => count($res['items']), 'items' => $res['items']
        )));
    }

    // ---- Low stock -------------------------------------------------------

    /**
     * @api {post} index.php?route=extension/module/apimodule/lowstock  Low stock
     * @apiDescription Products (and tracked option values) with quantity at or below the configured threshold. See docs/mobile-low-stock-api.md.
     * @apiParam {String} token   Mobile API token.
     * @apiParam {Number} [page]  1-based, default 1.
     * @apiParam {Number} [limit] 1..100, default 20.
     * @apiParam {String} [sort]  asc|desc by quantity, default asc.
     * @apiParam {Number} [store_id] only products of this store; 0/omitted = all.
     */
    public function lowstock()
    {
        if ($this->valid('', 'catalog/product') !== null) {
            return $this->summaryFail($this->auth['http'], $this->auth['code'], $this->auth['error']);
        }
        $this->load->model('extension/module/apimodule_lowstock');
        $m = $this->model_extension_module_apimodule_lowstock;
        if (!$m->enabled()) {
            return $this->summaryFail(403, 'feature_disabled', 'Low stock is disabled in the module settings.');
        }
        $page = $this->summaryParam('page') === '' ? '1' : $this->summaryParam('page');
        if (!ctype_digit($page) || strlen($page) > 9 || (int)$page < 1) {
            return $this->summaryFail(400, 'bad_page', 'page must be a whole number of at least 1.');
        }
        $limit = $this->summaryParam('limit') === '' ? '20' : $this->summaryParam('limit');
        if (!ctype_digit($limit) || ltrim($limit, '0') === '') {
            return $this->summaryFail(400, 'bad_limit', 'limit must be a whole number from 1 to 100.');
        }
        $sort = $this->summaryParam('sort') === '' ? 'asc' : $this->summaryParam('sort');
        if ($sort !== 'asc' && $sort !== 'desc') {
            return $this->summaryFail(400, 'bad_sort', 'sort must be asc or desc.');
        }
        $store_id = $this->summaryParam('store_id') === '' ? '0' : $this->summaryParam('store_id');
        if (!ctype_digit($store_id) || strlen($store_id) > 9) {
            return $this->summaryFail(400, 'bad_store_id', 'store_id must be a whole number.');
        }
        if ((int)$store_id > 0 && !$this->db->query("SELECT `store_id` FROM `" . DB_PREFIX . "store` WHERE `store_id` = " . (int)$store_id)->num_rows) {
            return $this->summaryFail(400, 'bad_store', 'Unknown store_id.');
        }
        $limit = strlen($limit) > 9 ? 100 : min(100, (int)$limit); // anything bigger than 100 is clamped
        try {
            $list = $m->getList((int)$page, $limit, $sort === 'desc', (int)$store_id);
        } catch (\Exception $e) {
            return $this->summaryFail(500, 'internal_error', 'Could not read the stock.');
        } catch (\Throwable $e) {
            return $this->summaryFail(500, 'internal_error', 'Could not read the stock.');
        }
        $this->summaryReply(200, array('version' => $this->API_VERSION, 'status' => true, 'response' => array(
            'threshold' => $m->threshold(), 'total' => $list['total'], 'page' => (int)$page, 'limit' => $limit, 'items' => $list['items']
        )));
    }

    // catalog/model/checkout/order/addOrderHistory/after: any order history can move stock (and restock on cancel)
    public function afterOrderStock(&$route = '', &$args = array(), &$output = null)
    {
        if (empty($args[0])) {
            return;
        }
        $this->load->model('extension/module/apimodule_lowstock');
        $m = $this->model_extension_module_apimodule_lowstock;
        $this->lowStockPush($m, $m->orderProductIds((int)$args[0]));
    }


    /** Pushes the items a stock check just claimed. Never throws and never prints: it runs inside checkout / product save. */
    private function lowStockPush($m, $ids)
    {
        ob_start();
        try {
            if ($m->enabled()) {
                foreach ($m->claim($ids) as $item) {
                    $this->sendNotifications($m->message($item, $this->getBaseUrl()));
                }
            }
        } catch (\Exception $e) {
            $this->log->write('apimodule low stock: ' . $e->getMessage());
        } catch (\Throwable $e) {
            $this->log->write('apimodule low stock: ' . $e->getMessage());
        }
        ob_end_clean();
    }
}
