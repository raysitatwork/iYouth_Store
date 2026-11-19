<?php

namespace App\Services\OTP;

use App\Contracts\SendSms;

class SslWireless implements SendSms {
  
    public function send($to, $from, $text, $template_id) {
    }
}