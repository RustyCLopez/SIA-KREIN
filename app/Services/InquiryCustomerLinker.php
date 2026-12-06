<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\SolarInquiry;

class InquiryCustomerLinker
{
    /** Link an inquiry without overwriting details already maintained by an admin. */
    public function link(SolarInquiry $inquiry): Customer
    {
        if ($inquiry->customer_id && ($customer = $inquiry->customer)) {
            return $customer;
        }

        $email = trim((string) $inquiry->email);
        $emailOwner = $email === '' ? null : Customer::whereRaw('LOWER(email) = ?', [mb_strtolower($email)])->first();
        $phone = $this->phoneKey($inquiry->phone);

        // An email alone is not enough to identify a customer: inquiry forms are public.
        $customer = $emailOwner && $phone !== '' && $this->phoneKey($emailOwner->phone) === $phone
            ? $emailOwner : null;

        if (! $customer && $phone !== '') {
            $candidates = Customer::where('full_name', trim($inquiry->full_name))->get()->filter(function (Customer $candidate) use ($email, $phone) {
                $candidateEmail = trim((string) $candidate->email);
                $compatibleEmail = $email === '' || $candidateEmail === '' || mb_strtolower($email) === mb_strtolower($candidateEmail);
                return $compatibleEmail && $this->phoneKey($candidate->phone) === $phone;
            });
            if ($candidates->count() === 1) {
                $customer = $candidates->first();
            }
        }

        if (! $customer) {
            $customer = Customer::create([
                'full_name' => trim($inquiry->full_name),
                'phone' => $inquiry->phone,
                // Preserve a conflicting email on the inquiry; do not overwrite another customer.
                'email' => $email !== '' && ! $emailOwner ? $email : null,
                'address' => $inquiry->address,
                'electric_provider' => $inquiry->provider,
                'monthly_bill' => $inquiry->monthly_bill,
                'status' => 'Inquiry',
            ]);
        }

        $inquiry->update(['customer_id' => $customer->id]);

        return $customer;
    }

    private function phoneKey(string $phone): string
    {
        $phone = trim($phone);
        if (! preg_match('/^\+?[0-9 ()-]+$/', $phone)) {
            return mb_strtolower($phone);
        }

        $digits = preg_replace('/\D/', '', $phone);
        if (preg_match('/^639\d{9}$/', $digits)) return substr($digits, 2);
        if (preg_match('/^09\d{9}$/', $digits)) return substr($digits, 1);
        return $digits;
    }
}
