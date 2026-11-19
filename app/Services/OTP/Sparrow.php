<?php

namespace App\Services\OTP;

use App\Contracts\SendSms;

class Sparrow implements SendSms {
    public function send($to, $from, $text, $template_id)
    {
      
}}