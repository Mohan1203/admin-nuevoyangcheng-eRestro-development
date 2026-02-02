<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Wompi {

    private $public_key = "";
    private $private_key = "";
    private $url = "";
    private $webhook_key = "";
    private $currency_code = "";
    private $CI;

    function __construct() {
        $this->CI = &get_instance();
        $this->CI->load->helper('url');
        $this->CI->load->helper('form');

        $settings = get_settings('payment_method', true);
        $system_settings = get_settings('system_settings', true);

        $this->public_key = (isset($settings['wompi_public_key'])) ? $settings['wompi_public_key'] : "";
        $this->private_key = (isset($settings['wompi_private_key'])) ? $settings['wompi_private_key'] : "";
        $this->webhook_key = (isset($settings['wompi_webhook_key'])) ? $settings['wompi_webhook_key'] : "";
        $this->url = ($settings['yappy_payment_mode'] == "SANDBOX") ? "https://api-sandbox.wompi.pa/v1/payment_links" : "https://api.wompi.pa/v1/payment_links";
        $this->currency_code = (isset($settings['wompi_currency_code'])) ? $settings['wompi_currency_code'] : "USD";

                // $settings = get_settings('payment_method', true);
        // $system_settings = get_settings('system_settings', true);

        // $this->public_key = (isset($settings['wompi_public_key'])) ? $settings['wompi_public_key'] : "";
        // $this->private_key = (isset($settings['wompi_private_key'])) ? $settings['wompi_private_key'] : "";
        // $this->url = ($settings['wompi_payment_mode'] == "sandbox") ? "https://api-sandbox.wompi.pa/v1/" : "https://api.wompi.pa/v1/";
        // $this->events_key = "test_events_Eqzfcv6zGtX2mhQlFkEnpIKfWF9Pplk2";
        // $this->integrity_secret = "test_integrity_uSmfZf0bnZ8qLDlBqzTMeFjpMLkAAJkA";

    }
    public function get_credentials() {
        $data['private_key'] = $this->private_key;
        $data['public_key'] = $this->public_key;
        $data['webhook_key'] = $this->webhook_key;
        $data['currency_code'] = $this->currency_code;
        $data['url'] = $this->url;
        return $data;
    }

    public function createOrder($order_id, $amount, $customer_number, $type = "transaction", $platform = 'web'){
        // echo  $order_id . " " . $amount . " " . $customer_number;
        // die;
        $wompi_credentials = $this->get_credentials();
        // print_r($wompi_credentials);
        // die;
        $private_key = $wompi_credentials['private_key'];
        $url = $wompi_credentials['url'];
        // $amountInCents = 10000 * 100; // 10000 COP (must be in cents)
        $app_url = base_url('app/v1/api/wompi_payment_redirection?status=pending');
        
            $data = [
                "name"            => $type == "transaction" ? "Food Order" : "Wallet recharge",
                "description"     => $type == "transaction" ? "Thank You for Your Order Payment" : "Thank You for Your Wallet Recharge",
                "collect_shipping"=> false,               // required
                "single_use"      => false,
                "currency"        => "USD",               // must match your account setup
                // "amount_in_cents" => $amount * 100,          // 5000 COP in cents
                "amount_in_cents" => $this->amount_in_cents($amount),          // 5000 COP in cents
                "reference"       => $order_id,
                "redirect_url"    => $platform == 'app' ? $app_url :  base_url('app/v1/api/wompi_payment_status'),
                // "expires_at"      => date('Y-m-d H:i:s', strtotime('+1 day')),
                "expires_at"      => gmdate('c', strtotime('+1 day')), // ISO 8601 format in UTC
                // "redirect_url"    => 'https://nuevoyangcheng.com/payment-status',
                // "sku"             => 123456789,
            ];
            
            
            // "meta"   => [
            //     "name"     => $order_id,
            //     "source"   => "mobile_app"
            // ]
            // print_r($data);
            // die;

            $response = $this->curl($url, 'POST', $data, $private_key);
            // print_r($response);
            // print_r($response['http_code']);
            // die;
            $result = json_decode($response['body'], true);
            // print_r($result);
            // die;
            if($response['http_code'] != 200 && $response['http_code'] != 201){
                $result = [
                    // 'body' => [],
                    'http_code' => $response['http_code'],
                    'error' => true,
                    'message' => "Wompi Payment failed"
                    // 'message' => $response['body']
                ];
            }
            
          
            // $result['error'] = false;
            // $result['message'] = "Transaction Initiated Successfully";
            return $result;

    }

    // specific for wompi
    public function curl($url, $method = 'GET', $data = [], $authToken = null) {
        $headers = ['content-type: application/json'];
        if (!empty($authToken)) {
            $headers[] = 'Authorization: Bearer ' . $authToken;
            $headers[] = "Content-Type: application/json";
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


    /**
     * Convert a decimal amount to cents for Wompi API
     *
     * @param float $amount Decimal amount (e.g., 49.99)
     * @return int Amount in cents (e.g., 4999)
     */
    function amount_in_cents($amount) {
        // Ensure we handle floats correctly
        return (int) round($amount * 100);
    }
/*
    Dhiraj Sir method starts
    // 🔑 Step 1: Get acceptance token
    public function get_acceptance_token() {
        $url = $this->url . 'merchants/' . $this->public_key;

        $headers = [
            'Authorization: Bearer ' . $this->public_key
        ];
        
        $response = $this->curl($url, 'GET', [], $headers);
        
        if (isset($response['error'])) {
            return false;
        }
        
        if ($response['http_code'] !== 200) {
            return false;
        }
        
        $body = json_decode($response['body'], true);
        
        if (isset($body['data']['presigned_acceptance']['acceptance_token'])) {
            return $body['data']['presigned_acceptance']['acceptance_token'];
        }
        
        return false;
    }

    // 🔑 Step 2: Get ID token for CLAVE
    public function get_id_token($clave_data) {
        $url = $this->url . 'tokens/clave';
        
        $headers = [
            'Authorization: Bearer ' . $this->public_key
        ];
        
        $response = $this->curl($url, 'POST', $clave_data, $headers);
        
        if (isset($response['error'])) {
            return false;
        }
        
        if ($response['http_code'] !== 200) {
            return false;
        }
        
        $body = json_decode($response['body'], true);
        
        if (isset($body['data']['id'])) {
            return $body['data']['id'];
        }
        
        return false;
    }

    // 🔑 Step 3: Create payment source for CLAVE
    public function create_payment_source($id_token, $customer_email, $acceptance_token, $signature) {
        $post_data = [
            "type" => "CLAVE",
            "token" => $id_token,
            "customer_email" => $customer_email,
            "acceptance_token" => $acceptance_token,
            "signature" => $signature
        ];

        return $this->request('POST', 'payment_sources', $post_data, true);
    }

    // 🔑 Step 4: Create first transaction with CLAVE
    public function create_transaction($data) {
        $acceptance_token = $this->get_acceptance_token();
        if (!$acceptance_token) {
            return ['error' => 'Failed to get acceptance token'];
        }

        $signature = $this->generate_signature($data['reference'], $this->amount_in_cents($data['amount_in_cents']), $this->currency_code);

        // Get ID token for CLAVE
        $clave_data = [
            "phone_number" => $data['phone_number'],
            "redirect_url" => $data['redirect_url']
        ];
        
        $id_token = $this->get_id_token($clave_data);
        if (!$id_token) {
            return ['error' => 'Failed to get ID token for CLAVE'];
        }

        // Create payment source
        $payment_source = $this->create_payment_source($id_token, $data['customer_email'], $acceptance_token, $signature);
        if (isset($payment_source['error'])) {
            return $payment_source;
        }

        $payment_source_id = $payment_source['data']['id'];

        // Create transaction
        $transactionData = [
            "acceptance_token" => $acceptance_token,
            "amount_in_cents" => $this->amount_in_cents($data['amount_in_cents']),
            "currency" => $this->currency_code,
            "customer_email" => $data['customer_email'],
            "reference" => $data['reference'],
            "payment_method" => [
                "type" => "CLAVE",
                "payment_source_id" => $payment_source_id
            ],
            "signature" => $signature
        ];

        return $this->request('POST', 'transactions', $transactionData, true);
    }

    // 🔍 Step 5 & 7: Check transaction status (with polling)
    public function get_transaction($id) {
        return $this->request('GET', 'transactions/' . $id, [], true);
    }

    // 🔄 Monitor transaction status until final state
    public function monitor_transaction($transaction_id, $max_attempts = 30, $interval = 2) {
        $attempts = 0;
        
        while ($attempts < $max_attempts) {
            $transaction = $this->get_transaction($transaction_id);
            
            if (isset($transaction['error'])) {
                return $transaction;
            }
            
            $status = $transaction['data']['status'];
            
            // Check if transaction is in final state
            if (in_array($status, ['APPROVED', 'DECLINED', 'VOIDED', 'ERROR'])) {
                return $transaction;
            }
            
            // Check if we have a redirect URL (for CLAVE interaction)
            if (isset($transaction['data']['redirect_url']) && !empty($transaction['data']['redirect_url'])) {
                return [
                    'status' => 'pending_clave',
                    'redirect_url' => $transaction['data']['redirect_url'],
                    'transaction' => $transaction
                ];
            }
            
            sleep($interval);
            $attempts++;
        }
        
        return ['error' => 'Transaction monitoring timeout'];
    }

    // 🔄 Step 8: Create automatic recurring transaction
    public function create_recurring_transaction($data) {
        $acceptance_token = $this->get_acceptance_token();
        if (!$acceptance_token) {
            return ['error' => 'Failed to get acceptance token'];
        }

        $signature = $this->generate_signature($data['reference'], $this->amount_in_cents($data['amount_in_cents']), $this->currency_code);

        $transactionData = [
            "acceptance_token" => $acceptance_token,
            "amount_in_cents" => $this->amount_in_cents($data['amount_in_cents']),
            "currency" => $this->currency_code,
            "customer_email" => $data['customer_email'],
            "reference" => $data['reference'],
            "payment_method" => [
                "type" => "CLAVE",
                "payment_source_id" => $data['payment_source_id']
            ],
            "signature" => $signature
        ];

        return $this->request('POST', 'transactions', $transactionData, true);
    }

    // 🔄 Step 9: Monitor automatic transaction status
    public function monitor_recurring_transaction($transaction_id, $max_attempts = 30, $interval = 2) {
        return $this->monitor_transaction($transaction_id, $max_attempts, $interval);
    }

    // Complete CLAVE payment flow (Steps 1-7)
    public function process_clave_payment($payment_data) {
        // Step 1: Get acceptance token (already done in create_transaction)
        // Steps 2-7: Create transaction and monitor
        $transaction = $this->create_transaction($payment_data);
        
        if (isset($transaction['error'])) {
            return $transaction;
        }
        
        $transaction_id = $transaction['data']['id'];
        
        // Monitor transaction status
        return $this->monitor_transaction($transaction_id);
    }

    // Process recurring payment (Steps 8-9)
    public function process_recurring_payment($payment_data) {
        $transaction = $this->create_recurring_transaction($payment_data);
        
        if (isset($transaction['error'])) {
            return $transaction;
        }
        
        $transaction_id = $transaction['data']['id'];
        
        // Monitor transaction status
        return $this->monitor_recurring_transaction($transaction_id);
    }

    public function generate_signature($reference, $amount_in_cents, $currency)
    {
        $integrity_secret = $this->integrity_secret; // from config/wompi.php

        $string = $reference . $amount_in_cents . $currency . $integrity_secret;

        return hash('sha256', $string);
    }

     */
}
