<?php

namespace Tests\Feature;

use App\Models\OutboxMessage;
use App\Models\Salon;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\PasswordChanged;
use App\Services\NotificationSender;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SpecialtyDemoMailTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['barber', true, 0])]
    #[TestWith(['nails', true, 0])]
    #[TestWith(['demo', true, 2])]
    #[TestWith(['customer', false, 2])]
    public function test_outbox_and_direct_notifications_use_the_expected_delivery_policy(string $slug, bool $demo, int $expectedMessages): void
    {
        config(['mail.default' => 'array']);
        $transport = Mail::mailer()->getSymfonyTransport();
        $this->assertInstanceOf(ArrayTransport::class, $transport);
        $tenant = $slug === 'demo' ? Tenant::findOrFail(1) : Tenant::factory()->create(['slug' => $slug]);

        app(TenantContext::class)->run($tenant, function () use ($demo): void {
            Salon::factory()->create(['demo' => $demo]);
            $user = User::factory()->create();
            $message = OutboxMessage::factory()->create();
            $this->assertSame(1, app(NotificationSender::class)->sendDue());
            $this->assertSame('sent', $message->fresh()->status);
            $user->notify(new PasswordChanged);
        });

        $this->assertCount($expectedMessages, $transport->messages());
    }
}
