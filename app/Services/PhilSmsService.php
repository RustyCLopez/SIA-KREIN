<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class PhilSmsService
{
    public function send(string $phone, string $message): void
    {
        $token = config('services.philsms.token');
        $sender = config('services.philsms.sender_id');
        if (! $token || ! $sender) {
            throw new RuntimeException('PhilSMS configuration is missing.');
        }
        if (! preg_match('/^\+?[0-9 ()-]+$/', $phone)) {
            throw new InvalidArgumentException('The customer phone number is invalid. Update it in Customers before sending.');
        }
        $digits = preg_replace('/\D/', '', $phone);
        if (preg_match('/^09\d{9}$/', $digits)) {
            $digits = '63'.substr($digits, 1);
        } elseif (preg_match('/^9\d{9}$/', $digits)) {
            $digits = '63'.$digits;
        }
        if (! preg_match('/^639\d{9}$/', $digits)) {
            throw new InvalidArgumentException('Use a Philippine mobile number such as 09171234567 or +639171234567. Update it in Customers before sending.');
        }

        $response = Http::withToken($token)->acceptJson()->connectTimeout(8)->timeout(25)
            ->post('https://app.philsms.com/api/v3/sms/send', [
                'recipient' => $digits,
                'sender_id' => $sender,
                'type' => 'unicode',
                'message' => $message,
            ]);
        if (! $response->successful() || $response->json('status') !== 'success') {
            throw new RuntimeException('PhilSMS did not accept the message.');
        }
    }
}
