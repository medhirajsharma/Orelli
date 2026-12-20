<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Sends Meta-approved WhatsApp templates through WbJet (https://app.wbjet.com/swagger).
 */
class WbJet
{
    private const SEND_URL = 'https://app.wbjet.com/api/send/template';

    public function __construct(private string $token) {}

    /**
     * @param  string  $phone  10-digit Indian mobile number
     * @param  list<string>  $body  values for {{1}}, {{2}}... in the template text
     * @param  string|null  $button  value for {{1}} in the first button's URL (or the code of a "Copy code" button)
     *
     * @throws RuntimeException with the reason when WbJet did not accept the message
     */
    public function sendTemplate(string $phone, string $template, string $language, array $body, ?string $button = null): void
    {
        $text = fn (string $value): array => ['type' => 'text', 'text' => $value];
        $components = [['type' => 'body', 'parameters' => array_map($text, $body)]];
        if ($button !== null) {
            $components[] = ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => [$text($button)]];
        }

        try {
            $response = Http::withToken($this->token)
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(15)
                ->post(self::SEND_URL, [
                    'phone' => '+91'.$phone,
                    'template' => [
                        'name' => $template,
                        'language' => ['code' => $language],
                        'components' => $components,
                    ],
                ]);
        } catch (ConnectionException) {
            throw new RuntimeException('Could not connect to WbJet.');
        }

        // WbJet can answer HTTP 200 and still report a failure inside the body.
        if ($response->successful()
            && (int) $response->json('statusCode', 200) < 400
            && $response->json('success') !== false
            && $response->json('data.success') !== false) {
            return;
        }

        $reason = 'Unexpected reply from WbJet (HTTP '.$response->status().').';
        foreach (['data.message', 'data.error.message', 'data.error', 'message', 'error.message', 'error'] as $path) {
            $value = $response->json($path);
            if (is_string($value) && $value !== '') {
                $reason = $value;
                break;
            }
        }
        $errors = $response->json('errors');
        if (is_array($errors) && $errors !== []) {
            $reason .= ' '.json_encode($errors, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        throw new RuntimeException(Str::limit($reason, 300));
    }
}
