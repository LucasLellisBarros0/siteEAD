<?php

declare(strict_types=1);

namespace App\Domain\Zoom\Services;

use App\Domain\Zoom\Exceptions\ZoomApiException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Server-to-Server OAuth client for the Zoom API. Direct port of the
 * legacy "zoom adm"/zoom_api.py ZoomClient, using Laravel's HTTP client
 * instead of `requests`, and the cache store instead of an instance
 * attribute for the access token (so it survives across queue workers).
 */
class ZoomClient
{
    private const TOKEN_CACHE_KEY = 'zoom:access_token';

    public function __construct(
        private readonly ?string $accountId = null,
        private readonly ?string $clientId = null,
        private readonly ?string $clientSecret = null,
    ) {
    }

    public static function fromConfig(): self
    {
        return new self(
            config('services.zoom.account_id'),
            config('services.zoom.client_id'),
            config('services.zoom.client_secret'),
        );
    }

    public function isConfigured(): bool
    {
        return (bool) ($this->accountId && $this->clientId && $this->clientSecret);
    }

    public function getAccessToken(): string
    {
        if (!$this->isConfigured()) {
            throw new ZoomApiException(
                'Credenciais Zoom ausentes. Configure ZOOM_ACCOUNT_ID, ZOOM_CLIENT_ID e ZOOM_CLIENT_SECRET no .env.'
            );
        }

        return Cache::remember(self::TOKEN_CACHE_KEY . ':' . $this->accountId, 3500, function () {
            $response = Http::asForm()
                ->withBasicAuth($this->clientId, $this->clientSecret)
                ->post('https://zoom.us/oauth/token', [
                    'grant_type' => 'account_credentials',
                    'account_id' => $this->accountId,
                ]);

            if ($response->failed()) {
                throw new ZoomApiException(
                    "Falha na autenticação Zoom (HTTP {$response->status()}): " . $this->errorMessage($response),
                    $response->status(),
                );
            }

            return $response->json('access_token');
        });
    }

    public function createMeeting(
        string $userEmail,
        string $topic,
        bool $recurring = true,
        ?array $alternativeHosts = null,
        ?string $agenda = null,
    ): array {
        $settings = [
            'host_video' => false,
            'participant_video' => false,
            'join_before_host' => false,
            'mute_upon_entry' => true,
            'waiting_room' => false,
            'meeting_authentication' => false,
            'auto_recording' => 'cloud',
        ];

        if ($alternativeHosts) {
            $settings['alternative_hosts'] = implode(',', $alternativeHosts);
        }

        $body = [
            'topic' => $topic,
            'type' => $recurring ? 3 : 1,
            'password' => '',
            'settings' => $settings,
        ];

        if ($agenda) {
            $body['agenda'] = $agenda;
        }

        return $this->withRetry(fn () => Http::withToken($this->getAccessToken())
            ->post("https://api.zoom.us/v2/users/{$userEmail}/meetings", $body))->json();
    }

    public function updateAlternativeHosts(string $meetingId, array $alternativeHosts): void
    {
        $this->withRetry(fn () => Http::withToken($this->getAccessToken())
            ->patch("https://api.zoom.us/v2/meetings/{$meetingId}", [
                'settings' => ['alternative_hosts' => implode(',', $alternativeHosts)],
            ]));
    }

    public function updateMeetingDetails(string $meetingId, string $topic, ?string $agenda): void
    {
        $this->withRetry(fn () => Http::withToken($this->getAccessToken())
            ->patch("https://api.zoom.us/v2/meetings/{$meetingId}", [
                'topic' => $topic,
                'agenda' => $agenda ?? '',
            ]));
    }

    public function deleteMeeting(string $meetingId): void
    {
        $this->withRetry(fn () => Http::withToken($this->getAccessToken())
            ->delete("https://api.zoom.us/v2/meetings/{$meetingId}"));
    }

    public function getMeeting(string $meetingId): array
    {
        return $this->withRetry(fn () => Http::withToken($this->getAccessToken())
            ->get("https://api.zoom.us/v2/meetings/{$meetingId}"))->json();
    }

    public function listUserMeetings(string $userEmail, ?string $nextPageToken = null): array
    {
        $params = ['type' => 'scheduled', 'page_size' => 300];
        if ($nextPageToken) {
            $params['next_page_token'] = $nextPageToken;
        }

        return $this->withRetry(fn () => Http::withToken($this->getAccessToken())
            ->get("https://api.zoom.us/v2/users/{$userEmail}/meetings", $params))->json();
    }

    /** Equivalent to zoom_api.py's retry loop: retries on HTTP 429 up to 3 times. */
    private function withRetry(\Closure $request, int $retries = 3): Response
    {
        for ($attempt = 1; $attempt <= $retries; $attempt++) {
            $response = $request();

            if ($response->status() === 429 && $attempt < $retries) {
                sleep((int) ($response->header('Retry-After') ?: 2 * $attempt));
                continue;
            }

            if ($response->failed()) {
                throw new ZoomApiException(
                    "HTTP {$response->status()}: " . $this->errorMessage($response),
                    $response->status(),
                );
            }

            return $response;
        }

        throw new ZoomApiException('Falha ao chamar a API Zoom após múltiplas tentativas (rate limit).');
    }

    private function errorMessage(Response $response): string
    {
        $body = $response->json();

        return $body['message'] ?? $body['reason'] ?? substr($response->body(), 0, 300);
    }
}
