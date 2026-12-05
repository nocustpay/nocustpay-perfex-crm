<?php

defined('BASEPATH') or exit('No direct script access allowed');

use NoCustPayPerfex\CredentialStore;

class Nocustpay_credentials extends AdminController
{
    public function index(): void
    {
        if (! is_admin()) {
            access_denied('settings');
        }

        $credentials = new CredentialStore(get_instance());

        if ($this->input->method() === 'post') {
            $posted = $this->input->post();
            $credentials->saveFilled(is_array($posted) ? $posted : []);
            set_alert('success', 'Crypto payment credentials saved.');
            redirect(admin_url('nocustpay/nocustpay_credentials'));
        }

        $this->load->view('credentials', ['credentials' => $credentials]);
    }
}
