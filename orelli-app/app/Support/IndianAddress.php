<?php

namespace App\Support;

use App\Http\Controllers\CustomerAuthController;
use Closure;
use Illuminate\Validation\Rule;

/**
 * What a courier needs to accept an Indian delivery address.
 */
final class IndianAddress
{
    /** @var list<string> */
    public const STATES = [
        'Andaman and Nicobar Islands', 'Andhra Pradesh', 'Arunachal Pradesh', 'Assam', 'Bihar', 'Chandigarh',
        'Chhattisgarh', 'Dadra and Nagar Haveli and Daman and Diu', 'Delhi', 'Goa', 'Gujarat', 'Haryana',
        'Himachal Pradesh', 'Jammu and Kashmir', 'Jharkhand', 'Karnataka', 'Kerala', 'Ladakh', 'Lakshadweep',
        'Madhya Pradesh', 'Maharashtra', 'Manipur', 'Meghalaya', 'Mizoram', 'Nagaland', 'Odisha', 'Puducherry',
        'Punjab', 'Rajasthan', 'Sikkim', 'Tamil Nadu', 'Telangana', 'Tripura', 'Uttar Pradesh', 'Uttarakhand',
        'West Bengal',
    ];

    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        return [
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', Rule::in(self::STATES)],
            'pincode' => ['required', 'string', 'regex:/^[1-9][0-9]{5}$/'],
        ];
    }

    /**
     * Accepts "98765 43210", "+91 98765 43210" and "098765 43210".
     */
    public static function mobileRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $digits = (string) preg_replace('/\D+/', '', (string) $value);
            if (strlen($digits) > 12 || ! preg_match('/^[6-9][0-9]{9}$/', CustomerAuthController::phone10($digits))) {
                $fail('Please enter a valid 10-digit mobile number.');
            }
        };
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'state.required' => 'Please select your state.',
            'state.in' => 'Please select your state from the list.',
            'pincode.regex' => 'Please enter a valid 6-digit PIN code.',
        ];
    }
}
