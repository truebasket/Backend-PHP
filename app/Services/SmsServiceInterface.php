<?php

namespace App\Services;

interface SmsServiceInterface
{
    /**
     * Send OTP to phone number
     *
     * @param string $phone
     * @param string $otp
     * @return bool
     */
    public function sendOtp(string $phone, string $otp): bool;
}
