<?php

namespace App\Jobs;

use App\Mail\MassCommunicationMail;
use App\Models\Communication;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendMassCommunicationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * The number of seconds to wait before retrying the job.
     */
    public int $backoff = 60;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Communication $communication,
        public string $email,
        public string $recipientName
    ) {
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            Mail::to($this->email)
                ->send(new MassCommunicationMail($this->communication, $this->recipientName));

            // Increment sent count
            $this->communication->increment('sent_count');

            Log::info('Mass communication email sent', [
                'communication_id' => $this->communication->id,
                'email' => $this->email,
            ]);

        } catch (\Exception $e) {
            Log::error('Mass communication email failed', [
                'communication_id' => $this->communication->id,
                'email' => $this->email,
                'error' => $e->getMessage(),
            ]);

            $this->communication->increment('failed_count');
            throw $e; // Re-throw for retry
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Mass communication job permanently failed', [
            'communication_id' => $this->communication->id,
            'email' => $this->email,
            'error' => $exception->getMessage(),
        ]);
    }
}
