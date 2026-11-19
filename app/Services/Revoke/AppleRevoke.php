<?php

namespace App\Services\Revoke;

use Illuminate\Support\Facades\Http;

class AppleRevoke implements ProviderRevoke
{
    public function apply()
    {
        $grant_type = "refresh_token";
        $refresh_token = auth()->user()->refresh_token;
      
    }
}