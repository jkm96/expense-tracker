<?php

namespace Tests\Feature\Services;

use App\Models\AuditLog;
use App\Models\Expense;
use App\Models\User;
use App\Services\Audit\AuditLogServiceInterface;
use App\Services\Notifications\NotificationServiceInterface;
use App\Utils\Enums\NotificationType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditAndNotificationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_logs_are_scoped_to_the_user_and_hide_internal_fields(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($user);
        Expense::factory()->for($user)->create(); // observer writes an audit log

        $service = app(AuditLogServiceInterface::class);
        $logs = $service->getUserAuditLogs($user->id, ['search' => 'Expenses', 'action' => 'all', 'per_page' => 10])->data;

        $this->assertSame(1, $logs->total());

        $changes = $service->getFilteredChanges($user->id, $logs->first()->id);
        $this->assertTrue($changes->succeeded());
        $this->assertArrayHasKey('name', $changes->data);
        $this->assertArrayNotHasKey('user_id', $changes->data);

        $this->assertTrue($service->getFilteredChanges($other->id, $logs->first()->id)->failed());
    }

    public function test_notifications_lifecycle(): void
    {
        $user = User::factory()->create();
        $service = app(NotificationServiceInterface::class);

        $service->notifyUser($user->id, 'one', NotificationType::INFO);
        $service->notifyUser($user->id, 'two', NotificationType::ALERT);
        $this->assertSame(2, $service->getUnreadCount($user->id)->data);

        $first = $service->retrieveAll($user->id, 10)->data->first();
        $service->markAsRead($user->id, $first->id);
        $this->assertSame(1, $service->getUnreadCount($user->id)->data);

        $this->assertSame('Marked all notifications as read!', $service->markAllAsRead($user->id)->message);
        $this->assertSame(0, $service->getUnreadCount($user->id)->data);

        $service->deleteAll($user->id);
        $this->assertSame(0, $service->retrieveAll($user->id, 10)->data->total());

        $this->assertTrue($service->notifyUser(999999, 'x', NotificationType::INFO)->failed());
    }
}
