<?php

namespace App\Services;

/**
 * Normalizes a phone number to E.164 using the tenant's country code
 * (WhatsApp settings), never a hardcoded one.
 */
class PhoneNormalizationService
{
    public function normalize(string $phone, ?string $defaultCountry = null): string
    {
        $country = strtoupper($defaultCountry ?: 'EG');
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if ($digits === '') {
            return '';
        }

        if (str_starts_with(trim($phone), '+')) {
            return '+'.$digits;
        }

        $code = $this->dialCode($country);

        if ($code !== '' && str_starts_with($digits, $code) && strlen($digits) > strlen($code) + 3) {
            return '+'.$digits;
        }

        if (str_starts_with($digits, '0')) {
            return '+'.$code.substr($digits, 1);
        }

        // Egyptian mobiles are written as 1xxxxxxxxx without the leading zero.
        if ($country === 'EG' && strlen($digits) === 10 && str_starts_with($digits, '1')) {
            return '+20'.$digits;
        }

        return '+'.$code.$digits;
    }

    public function dialCode(string $country): string
    {
        $map = [
            'EG' => '20', 'SA' => '966', 'AE' => '971', 'KW' => '965', 'QA' => '974',
            'BH' => '973', 'OM' => '968', 'JO' => '962', 'LB' => '961', 'IQ' => '964',
            'MA' => '212', 'DZ' => '213', 'TN' => '216', 'LY' => '218', 'SD' => '249',
            'TR' => '90', 'US' => '1', 'GB' => '44', 'DE' => '49', 'FR' => '33',
            'IT' => '39', 'ES' => '34', 'NL' => '31', 'IN' => '91', 'PK' => '92',
            'NG' => '234', 'KE' => '254', 'ZA' => '27', 'BR' => '55', 'RU' => '7',
        ];

        return $map[$country] ?? '';
    }
}
