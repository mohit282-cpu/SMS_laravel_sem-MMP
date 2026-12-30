<?php

namespace App\Logging;

/**
 * Monolog processor that recursively redacts sensitive credentials, tokens,
 * and payment fields before log records are written to disk or shipped.
 */
class RedactSensitiveDataProcessor
{
    /** @var array<int, string> */
    private array $sensitiveKeys = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'token',
        'access_token',
        'refresh_token',
        'api_key',
        'apikey',
        'secret',
        'client_secret',
        'authorization',
        'cookie',
        'set-cookie',
        'credit_card',
        'card_number',
        'cvv',
        'cvc',
        'pin',
        'vapid_private_key',
    ];

    /**
     * @param  array<string, mixed>  $record
     * @return array<string, mixed>
     */
    public function __invoke(array $record): array
    {
        if (isset($record['context']) && is_array($record['context'])) {
            $record['context'] = $this->redact($record['context']);
        }
        if (isset($record['extra']) && is_array($record['extra'])) {
            $record['extra'] = $this->redact($record['extra']);
        }

        // Attach consistent structured service metadata
        $record['extra']['service'] = config('app.name', 'sms');
        $record['extra']['environment'] = app()->environment();

        return $record;
    }

    /**
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    private function redact(array $data): array
    {
        $clean = [];
        foreach ($data as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), $this->sensitiveKeys, true)) {
                $clean[$key] = '[REDACTED]';
                continue;
            }
            if (is_array($value)) {
                $clean[$key] = $this->redact($value);
                continue;
            }
            $clean[$key] = $value;
        }
        return $clean;
    }
}
