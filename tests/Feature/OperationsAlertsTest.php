<?php

namespace Tests\Feature;

use App\Models\Salon;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OperationsAlertsTest extends TestCase
{
    use RefreshDatabase;

    public function test_failures_are_redacted_deduplicated_and_opt_in(): void
    {
        config(['cache.stores.file.driver' => 'array', 'mail.default' => 'array']);
        $messages = Mail::mailer()->getSymfonyTransport()->messages();
        $error = new \RuntimeException('private@example.test token=secret');
        report($error);
        $this->assertCount(0, $messages);
        config(['salon.alert_email' => 'ops@example.test']);
        Event::dispatch(new ScheduledTaskFailed(app(Schedule::class)->command('salon:doctor'), $error));
        Event::dispatch(new JobFailed('sync', $this->mock(Job::class), $error));
        report($error);
        $this->assertCount(1, $messages);
        $body = $messages->first()->getOriginalMessage()->getTextBody();
        $this->assertStringContainsString('RuntimeException', $body);
        $this->assertStringNotContainsString('secret', $body);
        Log::error('secret booking');
        $this->assertCount(2, $messages);
    }

    public function test_digest_and_support_require_configuration(): void
    {
        Salon::factory()->create();
        config(['mail.default' => 'array', 'salon.backup_directory' => storage_path('framework/testing/'.uniqid())]);
        $messages = Mail::mailer()->getSymfonyTransport()->messages();
        $this->artisan('salon:operations-summary')->assertSuccessful();
        $this->assertCount(0, $messages);
        $this->get('/elfelejtett-jelszo')->assertOk()->assertDontSee('support-contact');
        config(['salon.alert_email' => 'ops@example.test', 'salon.alert_summary' => true, 'salon.support_email' => 'help@example.test', 'salon.support_phone' => '+36 1 555 1234']);
        $this->get('/elfelejtett-jelszo')->assertSee('mailto:help@example.test')->assertSee('tel:+3615551234');
        $this->artisan('salon:operations-summary')->assertSuccessful();
        $this->assertStringContainsString(__('operations.stale'), $messages->last()->getOriginalMessage()->getTextBody());
    }
}
