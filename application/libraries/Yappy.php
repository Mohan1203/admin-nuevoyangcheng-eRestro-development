<?php
/* 
    1. get_credentials()
    2. create_customer($customer_data)
    3. construct_event($request_body, $sigHeader, $secret,$tolerance = DEFAULT_TOLERANCE)
    4. create_payment_intent($c_data)
    5. curl($url, $method = 'GET', $data = [])
*/
const DEFAULT_TOLERANCE = 300;
class Yappy {
    private $merchant_id = "";
    private $secret_key = "";
    private $url = "";

    function __construct() {
        $this->CI = &get_instance();
        $this->CI->load->helper('url');
        $this->CI->load->helper('form');
        // $this->CI->load->config('paypal');
        $settings = get_settings('payment_method', true);
        // $system_settings = get_settings('system_settings', true);

        $this->merchant_id = (isset($settings['yappy_merchant_id'])) ? $settings['yappy_merchant_id'] : "";
        $this->secret_key = (isset($settings['yappy_secret_key'])) ? $settings['yappy_secret_key'] : "";
        $this->url = ($settings['yappy_payment_mode'] == "SANDBOX") ? "https://api-comecom-uat.yappycloud.com/" : "https://apipagosbg.bgeneral.cloud/";
    }
    public function get_credentials() {
        $data['merchant_id'] = $this->merchant_id;
        $data['secret_key'] = $this->secret_key;
        $data['url'] = $this->url;
        return $data;
    }
    public function getAuthToken() {
        $url = $this->url . 'payments/validate/merchant';
        $method = 'POST';
        $data['merchantId'] = $this->merchant_id;
        $data['urlDomain'] = "https://nuevoyangcheng.com/";

        $response = $this->curl($url, $method, $data);

        if ($response['http_code'] == 200) {
            return [
                'data' => json_decode($response['body'], true),
                'http_code' => $response['http_code'],
                'error' => false
            ];
        } else {
            return [
                'data' => [],
                'http_code' => $response['http_code'],
                'error' => true
            ];
        }
    }

    public function createOrder($order_id, $amount, $customer_number) {

        // echo $this->merchant_id . " " . $order_id . " " . $amount . " " . $customer_number;
        // die;
        $authToken = $this->getAuthToken();
        if ($authToken['error']) {
            return [
                'body' => [],
                'http_code' => $authToken['http_code'],
                'error' => true
            ];
        }
        $authResponse = $authToken['data'];
        // $authResponse['body']['token'] = "eyJzdWIiOiIzNzRlOTNmNC01NWQ5LTExZjAtODA0OS0wMmY3OWJiNjM5MWIiLCJwdXJwb3NlIjoiQVVUSCIsIm1jbSI6ImQxNGY1YmIyLWZjNTgtNDE3ZS05MThhLTNhMGI4NzdjZTQ2MyIsImRvbWFpbiI6Imh0dHBzOi8vbnVldm95YW5nY2hlbmcuY29tLyIsImlzcyI6IllBUFBZLUVDT01NRVJDRSIsImV4cCI6MTc1MTk1NDc0MywiaWF0IjoxNzUxOTUzODQzLCJqdGkiOiIwNTUyYTM1MS02MDNmLTQ1ZjMtODFiZi03OGVmMjRiNzIwNjMiLCJzaWQiOiJjNDFjYzQ5Ny01NmFjLTRiOWYtOTg3Yy00ODA0MjBhMGRiNGIifQ.pl8V1juSvGZjZ1zBCWVN7OVWu1RANw8LmcdLsLhPmK0AngOSysman4hYY_8j2_JkINVtqJALpvD_HE15YMJBFA";

        $order_data = [
            'merchantId' => $this->merchant_id,
            'orderId' => $order_id,
            'domain' => "https://nuevoyangcheng.com/",
            'paymentDate' => time() * 1000,
            'aliasYappy' => $customer_number,
            'ipnUrl' => base_url('app/v1/api/yappy_payment_webhook'),
            // 'ipnUrl' => "https://webhook.site/42140598-eea5-4f6e-9b8e-bb9607dc4fc9",
            'discount' => 0,
            'taxes' => 0,
            'subtotal' => $amount,
            'total' => $amount,
        ];
        $url = $this->url . 'payments/payment-wc';
        $method = 'POST';
        $response = $this->curl($url, $method, $order_data, $authResponse['body']['token']);
        $res = json_decode($response['body'], true);
        if ($response['http_code'] == 200) {
            $res = [
                'body' => json_decode($response['body'], true),
                'http_code' => $response['http_code'],
                'error' => false
            ];
        } else {
            $res = [
                'body' => [],
                'http_code' => $response['http_code'],
                'error' => true,
                'message' => $response
            ];
        }

        return $res;
    }

    public function curl($url, $method = 'GET', $data = [], $authToken = null) {
        $headers = ['content-type: application/json'];
        if (!empty($authToken)) {
            $headers[] = 'Authorization: ' . $authToken;
        }
        $ch = curl_init();
        $curl_options = array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => 1,
            CURLOPT_HEADER => 0,
            CURLOPT_HTTPHEADER => $headers
        );
        if (strtolower($method) == 'post') {
            $curl_options[CURLOPT_POST] = 1;
            $curl_options[CURLOPT_POSTFIELDS] = json_encode($data);
        } else {
            $curl_options[CURLOPT_CUSTOMREQUEST] = 'GET';
        }
        curl_setopt_array($ch, $curl_options);
        $result = array(
            'body' => curl_exec($ch),
            'http_code' => curl_getinfo($ch, CURLINFO_HTTP_CODE),
        );

        curl_close($ch);
        return $result;
    }
}
