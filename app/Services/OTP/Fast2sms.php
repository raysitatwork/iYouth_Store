<?php

namespace App\Services\OTP;

use App\Contracts\SendSms;

class Fast2sms implements SendSms {
    
    public function send($to, $from, $text, $template_id)
    {
     
    }
}