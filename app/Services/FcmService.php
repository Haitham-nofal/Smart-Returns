<?php

namespace App\Services;

use App\Models\DeviceToken;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmService
{
    public function sendPush(array $tokens, array $payload): array
    {
        if (empty($tokens)) {
            return ['success' => 0, 'failure' => 0, 'tokens_count' => 0];
        }

        $credentialsPath = config('services.firebase.credentials');
        if ($credentialsPath && file_exists($credentialsPath)) {
            return $this->sendViaHttpV1($tokens, $payload, $credentialsPath);
        }

        Log::info('[FCM Push Notification Simulated]', [
            'recipient_tokens_count' => count($tokens),
            'title'                  => $payload['title'] ?? '',
            'body'                   => $payload['body'] ?? '',
            'action_url'             => $payload['action_url'] ?? null,
            'event_type'             => $payload['event_type'] ?? null,
        ]);

        return [
            'success'      => count($tokens),
            'failure'      => 0,
            'tokens_count' => count($tokens),
            'simulated'    => true,
        ];
    }

    protected function sendViaHttpV1(array $tokens, array $payload, string $credentialsPath): array
    {
        $credentials = json_decode(file_get_contents($credentialsPath), true);
        if (! isset($credentials['project_id'], $credentials['client_email'], $credentials['private_key'])) {
            Log::error('[FCM] Invalid Firebase credentials JSON format.');
            return ['success' => 0, 'failure' => count($tokens), 'error' => 'Invalid credentials'];
        }

        $accessToken = $this->getAccessToken($credentials);
        if (! $accessToken) {
            Log::error('[FCM] Failed to generate OAuth2 access token from service account.');
            return ['success' => 0, 'failure' => count($tokens), 'error' => 'Authentication failed'];
        }

        $projectId = $credentials['project_id'];
        $url = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";

        $success = 0;
        $failure = 0;
        $invalidTokens = [];

        foreach (array_unique($tokens) as $token) {
            $body = [
                'message' => [
                    'token'        => $token,
                    'notification' => [
                        'title' => (string) ($payload['title'] ?? 'New Notification'),
                        'body'  => (string) ($payload['body'] ?? ''),
                    ],
                    'data' => [
                        'click_action' => (string) ($payload['action_url'] ?? '/'),
                        'event_type'   => (string) ($payload['event_type'] ?? 'general'),
                    ],
                ],
            ];

            $response = Http::withToken($accessToken)->post($url, $body);

            if ($response->successful()) {
                $success++;
            } else {
                $failure++;
                $status = $response->status();
                $respBody = $response->json();
                $errorCode = $respBody['error']['details'][0]['errorCode'] ?? null;

                if ($status === 404 || $errorCode === 'UNREGISTERED') {
                    $invalidTokens[] = $token;
                }

                Log::error('[FCM v1 Error]', [
                    'token'  => substr($token, 0, 15) . '...',
                    'status' => $status,
                    'body'   => $response->body(),
                ]);
            }
        }

        if (! empty($invalidTokens)) {
            DeviceToken::whereIn('token', $invalidTokens)->delete();
        }

        return [
            'success'      => $success,
            'failure'      => $failure,
            'tokens_count' => count($tokens),
        ];
    }

    protected function getAccessToken(array $credentials): ?string
    {
        return Cache::remember('fcm_v1_access_token', 3300, function () use ($credentials) {
            $header = rtrim(strtr(base64_encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])), '+/', '-_'), '=');

            $now = time();
            $claims = rtrim(strtr(base64_encode(json_encode([
                'iss'   => $credentials['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud'   => 'https://oauth2.googleapis.com/token',
                'exp'   => $now + 3600,
                'iat'   => $now,
            ])), '+/', '-_'), '=');

            $dataToSign = $header . '.' . $claims;
            $signature = '';
            openssl_sign($dataToSign, $signature, $credentials['private_key'], 'SHA256');
            $encodedSignature = rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');

            $jwt = $dataToSign . '.' . $encodedSignature;

            $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion'  => $jwt,
            ]);

            return $response->successful() ? $response->json('access_token') : null;
        });
    }

    protected function cleanupInvalidTokens(array $tokens, array $results): void
    {
        $invalidTokens = [];

        foreach ($results as $index => $res) {
            $error = $res['error'] ?? null;
            if (in_array($error, ['NotRegistered', 'InvalidRegistration', 'MismatchSenderId'], true)) {
                if (isset($tokens[$index])) {
                    $invalidTokens[] = $tokens[$index];
                }
            }
        }

        if (! empty($invalidTokens)) {
            DeviceToken::whereIn('token', $invalidTokens)->delete();
        }
    }
}
