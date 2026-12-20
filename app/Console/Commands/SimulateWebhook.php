<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class SimulateWebhook extends Command
{
    protected $signature = 'webhook:simulate';

    protected $description = 'Send a signed payment webhook for local testing';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $payload = [
            'id' => 'evt_123',
            'type' => 'payment.succeeded',
            'created' => now()->timestamp,
            'data' => [
                'contribution_id' => 'c_456',
                'amount_cents' => 2500,
            ],
        ];

        $rawJson = json_encode($payload, JSON_THROW_ON_ERROR);
        $secret = config('services.webhook.secret');
        $signature = hash_hmac('sha256', $rawJson, is_string($secret) ? $secret : '');

        $response = Http::withHeaders([
            'X-Signature' => $signature,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ])->withBody($rawJson, 'application/json')
            ->post(config('app.url').'/webhooks/payments');

        $this->line('Status: '.$response->status());
        $this->line($response->body());

        return $response->successful() ? self::SUCCESS : self::FAILURE;
    }
}
