<?php

use App\Models\SystemLog;
use App\Models\Invoice;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schedule;

$logSystemEvent = function (
    string $eventType,
    string $message,
    string $logLevel = 'info',
    ?string $entityType = null,
    ?int $entityId = null
): void {
    SystemLog::query()->create([
        'event_type' => $eventType,
        'entity_type' => $entityType,
        'entity_id' => $entityId,
        'message' => $message,
        'log_level' => $logLevel,
    ]);
};

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('invoices:mark-overdue', function () use ($logSystemEvent) {
    $logSystemEvent(
        'overdue_detection_started',
        'Overdue detection job started.',
    );

    try {
        $markedInvoiceIds = Invoice::query()
            ->whereDate('expiry_date', '<=', Carbon::today())
            ->whereNotIn('status', ['draft', 'paid', 'overdue'])
            ->pluck('id')
            ->all();

        $updated = Invoice::query()
            ->whereDate('expiry_date', '<=', Carbon::today())
            ->whereNotIn('status', ['draft', 'paid', 'overdue'])
            ->update(['status' => 'overdue']);

        foreach ($markedInvoiceIds as $invoiceId) {
            $logSystemEvent(
                'invoice_overdue_detected',
                "Invoice #{$invoiceId} marked as overdue.",
                'warning',
                'invoice',
                (int) $invoiceId,
            );
        }

        $logSystemEvent(
            'overdue_detection_completed',
            "Overdue detection completed. Marked {$updated} invoice(s) as overdue.",
        );

        $this->info("Marked {$updated} invoice(s) as overdue.");

        return 0;
    } catch (\Throwable $exception) {
        $logSystemEvent(
            'overdue_detection_failed',
            'Overdue detection failed: ' . $exception->getMessage(),
            'error',
        );

        $this->error('Overdue detection failed: ' . $exception->getMessage());

        return 1;
    }
})->purpose('Mark expired invoices as overdue');

Artisan::command('invoices:notify-overdue-telegram {--test : Send a test Telegram message}', function () use ($logSystemEvent) {
    $logSystemEvent(
        'reminder_job_started',
        'Daily reminder job started.',
    );

    try {
        if (! config('services.telegram.enabled')) {
            $logSystemEvent(
                'telegram_notifications_disabled',
                'Telegram notifications are disabled in configuration.',
                'warning',
            );

            $this->warn('Telegram notifications are disabled. Set TELEGRAM_ENABLED=true in .env');

            return 0;
        }

        $botToken = (string) config('services.telegram.bot_token');
        $chatId = (string) config('services.telegram.chat_id');

        if ($botToken === '' || $chatId === '') {
            $logSystemEvent(
                'telegram_configuration_missing',
                'Missing TELEGRAM_BOT_TOKEN or TELEGRAM_CHAT_ID.',
                'error',
            );

            $this->error('Missing TELEGRAM_BOT_TOKEN or TELEGRAM_CHAT_ID in .env');

            return 1;
        }

        $endpoint = "https://api.telegram.org/bot{$botToken}/sendMessage";

        if ((bool) $this->option('test')) {
            $response = Http::asForm()
                ->timeout(15)
                ->post($endpoint, [
                    'chat_id' => $chatId,
                    'text' => 'Invoice Tracker: Telegram connection test OK.',
                ]);

            if ($response->failed()) {
                $logSystemEvent(
                    'telegram_test_failed',
                    'Telegram test message failed: ' . $response->body(),
                    'error',
                );

                $this->error('Telegram test failed: ' . $response->body());

                return 1;
            }

            $logSystemEvent(
                'telegram_test_sent',
                'Telegram test message sent successfully.',
            );

            $this->info('Telegram test message sent successfully.');

            return 0;
        }

        $query = Invoice::query()
            ->where(function ($query) {
                $query
                    ->where('status', 'overdue')
                    ->orWhereDate('expiry_date', '<=', Carbon::today());
            })
            ->whereNotIn('status', ['paid', 'cancelled']);

        $count = (clone $query)->count();
        $totalAmount = (float) (clone $query)->sum('amount');

        if ($count === 0) {
            $logSystemEvent(
                'reminder_job_completed',
                'Daily reminder job completed. No overdue invoices found.',
            );

            $this->info('No overdue invoices found. Skipping Telegram notification.');

            return 0;
        }

        $topOverdue = (clone $query)
            ->with(['project.client'])
            ->orderBy('expiry_date')
            ->limit(10)
            ->get();

        $lines = [
            'Overdue invoice alert',
            'Date: ' . Carbon::today()->toDateString(),
            "Count: {$count}",
            'Total overdue: ' . number_format($totalAmount, 2, '.', ',') . ' EUR',
            '',
            'Top overdue invoices:',
        ];

        foreach ($topOverdue as $invoice) {
            $clientName = $invoice->project?->client?->name ?: 'Unknown client';
            $expiryDate = $invoice->expiry_date ?: 'n/a';
            $lines[] = "- {$invoice->invoice_number} | {$clientName} | {$expiryDate} | " . number_format((float) $invoice->amount, 2, '.', ',') . ' EUR';
        }

        if ($count > $topOverdue->count()) {
            $lines[] = '... and ' . ($count - $topOverdue->count()) . ' more';
        }

        $response = Http::asForm()
            ->timeout(15)
            ->post($endpoint, [
                'chat_id' => $chatId,
                'text' => implode("\n", $lines),
            ]);

        if ($response->failed()) {
            $logSystemEvent(
                'reminder_job_failed',
                'Telegram reminder failed: ' . $response->body(),
                'error',
            );

            $this->error('Telegram notification failed: ' . $response->body());

            return 1;
        }

        $logSystemEvent(
            'telegram_notification_sent',
            "Daily invoice reminder sent to Telegram ({$count} invoice(s)).",
            'info',
        );

        $logSystemEvent(
            'reminder_job_completed',
            "Daily reminder job completed successfully ({$count} invoice(s)).",
        );

        $this->info("Telegram overdue summary sent ({$count} invoice(s)).");

        return 0;
    } catch (\Throwable $exception) {
        $logSystemEvent(
            'reminder_job_failed',
            'Daily reminder job failed: ' . $exception->getMessage(),
            'error',
        );

        $this->error('Daily reminder job failed: ' . $exception->getMessage());

        return 1;
    }
})->purpose('Send daily overdue invoice summary to Telegram');

Schedule::command('invoices:mark-overdue')->dailyAt('01:00');
Schedule::command('invoices:notify-overdue-telegram')->dailyAt('09:00');
