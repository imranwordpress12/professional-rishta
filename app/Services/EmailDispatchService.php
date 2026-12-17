<?php

namespace App\Services;

use App\Models\EmailLog;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class EmailDispatchService
{
    /**
     * Send an email via configured SMTP without rolling back business transactions on failure.
     * Failures are logged and stored in email_logs for observability and retry.
     */
    public function send(?User $user, string $recipientEmail, Mailable $mailable): EmailLog
    {
        $log = EmailLog::query()->create([
            'user_id' => $user?->id,
            'mailable_class' => $mailable::class,
            'recipient_email' => $recipientEmail,
            'status' => 'queued',
            'attempts' => 1,
        ]);

        try {
            Mail::to($recipientEmail)->send($mailable);
            $log->update([
                'status' => 'sent',
                'sent_at' => now(),
                'last_error' => null,
            ]);
        } catch (Throwable $exception) {
            Log::error('Email dispatch failed.', [
                'email_log_id' => $log->id,
                'mailable' => $mailable::class,
                'error' => $exception->getMessage(),
            ]);

            $log->update([
                'status' => 'failed',
                'last_error' => mb_substr($exception->getMessage(), 0, 1000),
            ]);
        }

        return $log;
    }
}
