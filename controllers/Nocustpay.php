<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Nocustpay extends App_Controller
{
    public function ipn(): void
    {
        $response = $this->gateway()->ipnHandler()->handle(
            (string) $this->input->raw_input_stream,
            $this->input->get_request_header('X-Webhook-Signature')
        );

        $this->output
            ->set_status_header($response->status)
            ->set_content_type('text/plain', 'utf-8')
            ->set_output($response->body);
    }

    public function return(): void
    {
        redirect($this->gateway()->returnHandler()->handle(
            $this->queryText('invoice'),
            $this->queryText('hash'),
            $this->queryText('session_id')
        ));
    }

    private function queryText(string $key): string
    {
        $value = $this->input->get($key);

        return is_string($value) ? $value : '';
    }

    private function gateway(): Nocustpay_gateway
    {
        $this->load->library('nocustpay/nocustpay_gateway');

        return $this->nocustpay_gateway;
    }
}
