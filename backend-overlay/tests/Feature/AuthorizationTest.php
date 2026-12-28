<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\CreatesFixtures;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use CreatesFixtures, RefreshDatabase;

    private function ticketFor($customer, array $w): int
    {
        Sanctum::actingAs($customer);

        return $this->postJson('/api/v1/queues', ['branch_id' => $w['branch']->id, 'service_id' => $w['service']->id])->json('data.id');
    }

    public function test_customer_cannot_use_staff_endpoints(): void
    {
        $w = $this->makeQueueWorld();
        Sanctum::actingAs($this->makeUser(RoleName::Customer));

        $this->postJson('/api/v1/staff/queues/next', ['branch_id' => $w['branch']->id, 'service_id' => $w['service']->id])->assertForbidden();
        $this->getJson('/api/v1/admin/overview')->assertForbidden();
    }

    public function test_customer_cannot_view_or_cancel_someone_elses_ticket(): void
    {
        $w = $this->makeQueueWorld();
        $id = $this->ticketFor($this->makeUser(RoleName::Customer), $w);

        Sanctum::actingAs($this->makeUser(RoleName::Customer));
        $this->getJson("/api/v1/queues/$id")->assertForbidden();
        $this->getJson("/api/v1/queues/$id/tracking")->assertForbidden();
        $this->postJson("/api/v1/queues/$id/cancel")->assertForbidden();
    }

    public function test_staff_of_another_branch_cannot_operate_ticket(): void
    {
        $w = $this->makeQueueWorld('klinik');
        $other = $this->makeQueueWorld('bank', 'T');
        $id = $this->ticketFor($this->makeUser(RoleName::Customer), $w);

        Sanctum::actingAs($this->makeStaff($other['branch']));
        $this->postJson("/api/v1/staff/queues/$id/start")->assertForbidden();
        $this->postJson('/api/v1/staff/queues/next', ['branch_id' => $w['branch']->id, 'service_id' => $w['service']->id])->assertForbidden();
    }

    public function test_assigned_staff_can_view_ticket_but_admin_of_other_business_cannot(): void
    {
        $w = $this->makeQueueWorld('klinik');
        $other = $this->makeQueueWorld('bank', 'T');
        $id = $this->ticketFor($this->makeUser(RoleName::Customer), $w);

        Sanctum::actingAs($this->makeStaff($w['branch']));
        $this->getJson("/api/v1/queues/$id")->assertOk();

        Sanctum::actingAs($this->makeUser(RoleName::BusinessAdmin, $other['business']->id));
        $this->getJson("/api/v1/queues/$id")->assertForbidden();
    }

    public function test_business_admin_overview_is_scoped_to_own_business(): void
    {
        $w = $this->makeQueueWorld('klinik');
        $other = $this->makeQueueWorld('bank', 'T');
        $this->ticketFor($this->makeUser(RoleName::Customer), $w);
        $this->ticketFor($this->makeUser(RoleName::Customer), $other);

        Sanctum::actingAs($this->makeUser(RoleName::BusinessAdmin, $w['business']->id));
        $this->getJson('/api/v1/admin/overview')->assertOk()->assertJsonPath('data.active_queues', 1);
    }
}
