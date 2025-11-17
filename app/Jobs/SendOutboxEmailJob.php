<?php 

namespace App\Jobs;

use App\Models\NotificationsMail\OutboxEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

class SendOutboxEmailJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $outboxId) {}

    public function handle(): void
    {
        $email = OutboxEmail::find($this->outboxId);
        if (!$email || $email->status !== 'queued') return;

         $email->update([
        'status'   => 'sending',
        'attempts' => ($email->attempts ?? 0) + 1,
    ]);

        try {
            Mail::html($email->body_html, function ($m) use ($email) {
            $m->to($email->to_email)
              ->subject($email->subject);

            //  enviar CC/BCC
            if (!empty($email->cc))  { $m->cc((array) $email->cc); }
            if (!empty($email->bcc)) { $m->bcc((array) $email->bcc); }
        });

            $email->update([
                'status'   => 'sent',
                'sent_at'  => now(),
                'attempts' => $email->attempts + 1,
            ]);
        } catch (\Throwable $e) {
            $email->update([
                'status'     => 'failed',
                'last_error' => mb_strimwidth($e->getMessage(), 0, 1000),
                'attempts'   => $email->attempts + 1,
            ]);
            throw $e; // deja que la cola haga retry
        }
    }
}