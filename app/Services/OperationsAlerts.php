<?php

namespace App\Services;

use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Mail\Message;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Throwable;

class OperationsAlerts
{
    private bool $sending = false;

    public function logged(MessageLogged $event): void
    {
        if (! config('salon.alert_email') || $this->sending || ! in_array($event->level, ['emergency', 'alert', 'critical', 'error'], true)) {
            return;
        }
        $error = $event->context['exception'] ?? null;
        if ($error instanceof Throwable) {
            $this->exception($error);

            return;
        }
        foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS) as $frame) {
            $file = $frame['file'] ?? '';
            if (str_starts_with($file, app_path().DIRECTORY_SEPARATOR) && $file !== __FILE__) {
                $this->alert('LogError', $file, $frame['line'] ?? 0);

                return;
            }
        }
        $this->alert('LogError', __FILE__, 0);
    }

    public function scheduled(ScheduledTaskFailed $event): void
    {
        $this->exception($event->exception);
    }

    public function failedJob(JobFailed $event): void
    {
        $this->exception($event->exception);
    }

    private function exception(Throwable $error): void
    {
        $this->alert((new \ReflectionClass($error))->isAnonymous() ? 'Exception' : $error::class, $error->getFile(), $error->getLine());
    }

    private function alert(string $type, string $file, int $line): void
    {
        if (! config('salon.alert_email') || $this->sending) {
            return;
        }
        $this->sending = true;
        try {
            $location = basename($file).':'.$line;
            if (Cache::store('file')->add('salon-alert:'.hash('sha256', $type.$file.':'.$line), true, now()->addMinutes(10))) {
                $this->send(__('operations.alert'), implode("\n", [$type, $location, now()->toIso8601String(), parse_url(config('app.url'), PHP_URL_HOST)]));
            }
        } catch (Throwable $failure) {
            error_log('SzalonPRO alert delivery failed: '.$failure::class);
        } finally {
            $this->sending = false;
        }
    }

    public function send(string $subject, string $body): void
    {
        Mail::raw($body, fn (Message $message) => $message->to(config('salon.alert_email'))->subject($subject));
    }
}
