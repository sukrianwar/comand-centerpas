<?php

namespace App\Jobs;

use App\Services\FonnteClient;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class SendWhatsAppMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 10;

    public int $timeout = 20;

    public function __construct(
        public readonly string $target,
        public readonly string $message,
    ) {}

    public function handle(FonnteClient $client): void
    {
        if (! $client->send($this->target, $this->message)) {
            throw new RuntimeException("Gagal mengirim pesan WhatsApp ke {$this->target}.");
        }
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Job pengiriman WhatsApp gagal permanen.', [
            'target' => $this->target,
            'error' => $exception?->getMessage(),
        ]);
    }
}
