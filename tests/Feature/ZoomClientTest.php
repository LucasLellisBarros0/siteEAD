<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Zoom\Services\ZoomClient;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ZoomClientTest extends TestCase
{
    public function test_create_meeting_sends_the_expected_payload(): void
    {
        Http::fake([
            'zoom.us/oauth/token' => Http::response(['access_token' => 'fake-token', 'expires_in' => 3600]),
            'api.zoom.us/v2/users/*/meetings' => Http::response(['id' => 123, 'join_url' => 'https://zoom.us/j/123']),
        ]);

        $client = new ZoomClient('acc', 'client', 'secret');
        $data = $client->createMeeting('prof@univagead.com.br', 'Aula 1', true, ['coord@univagead.com.br'], "Curso: X\nProfessor: Y");

        $this->assertSame(123, $data['id']);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/users/prof@univagead.com.br/meetings')
                && $request['type'] === 3
                && $request['settings']['alternative_hosts'] === 'coord@univagead.com.br';
        });
    }

    public function test_not_configured_throws_before_any_request(): void
    {
        $this->expectException(\App\Domain\Zoom\Exceptions\ZoomApiException::class);

        (new ZoomClient(null, null, null))->getAccessToken();
    }
}
