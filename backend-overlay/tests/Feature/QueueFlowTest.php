<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\CreatesFixtures;
use Tests\TestCase;

class QueueFlowTest extends TestCase
{
    use CreatesFixtures, RefreshDatabase;

    /** Menandai tiket sudah hadir (check-in) agar bisa dipanggil staf. */
    private function arrive(int ...$ids): void
    {
        \App\Models\QueueTicket::whereIn('id', $ids)->update(['arrived_at' => now()]);
    }

    private function take($customer, array $w)
    {
        Sanctum::actingAs($customer);

        return $this->postJson('/api/v1/queues', ['branch_id' => $w['branch']->id, 'service_id' => $w['service']->id]);
    }

    public function test_numbers_are_sequential_and_prefixed_per_service(): void
    {
        $w = $this->makeQueueWorld();
        $a = $this->makeUser(RoleName::Customer);
        $b = $this->makeUser(RoleName::Customer);

        $this->take($a, $w)->assertCreated()->assertJsonPath('data.display_number', 'A-001');
        $this->take($b, $w)->assertCreated()->assertJsonPath('data.display_number', 'A-002');
    }

    public function test_customer_cannot_hold_two_active_tickets_for_same_service(): void
    {
        $w = $this->makeQueueWorld();
        $a = $this->makeUser(RoleName::Customer);

        $this->take($a, $w)->assertCreated();
        $this->take($a, $w)->assertStatus(409);
        $this->assertDatabaseCount('queue_tickets', 1);
    }

    public function test_sequences_are_isolated_per_branch_and_service(): void
    {
        $w1 = $this->makeQueueWorld('klinik', 'A');
        $w2 = $this->makeQueueWorld('bank', 'T');
        $c = $this->makeUser(RoleName::Customer);

        $this->take($c, $w1)->assertJsonPath('data.display_number', 'A-001');
        $this->take($c, $w2)->assertJsonPath('data.display_number', 'T-001');
    }

    public function test_full_staff_workflow_next_start_complete(): void
    {
        $w = $this->makeQueueWorld();
        $staff = $this->makeStaff($w['branch']);
        $c1 = $this->makeUser(RoleName::Customer);
        $c2 = $this->makeUser(RoleName::Customer);
        $id1 = $this->take($c1, $w)->json('data.id');
        $id2 = $this->take($c2, $w)->json('data.id');
        $this->arrive($id1, $id2);

        Sanctum::actingAs($staff);
        $payload = ['branch_id' => $w['branch']->id, 'service_id' => $w['service']->id];

        $this->postJson('/api/v1/staff/queues/next', $payload)->assertOk()
            ->assertJsonPath('data.display_number', 'A-001')->assertJsonPath('data.status', 'called');

        // tidak boleh memanggil berikutnya saat masih ada antrian yang dipanggil
        $this->postJson('/api/v1/staff/queues/next', $payload)->assertStatus(409);

        $this->postJson("/api/v1/staff/queues/$id1/recall")->assertOk()->assertJsonPath('data.recall_count', 1);
        $this->postJson("/api/v1/staff/queues/$id1/start")->assertOk()->assertJsonPath('data.status', 'serving');
        $this->postJson("/api/v1/staff/queues/$id1/complete")->assertOk()->assertJsonPath('data.status', 'completed');

        $this->postJson('/api/v1/staff/queues/next', $payload)->assertOk()->assertJsonPath('data.display_number', 'A-002');
        $this->assertDatabaseHas('queue_ticket_events', ['ticket_id' => $id1, 'to_status' => 'completed']);
    }

    public function test_skip_requires_reason_and_only_called_tickets(): void
    {
        $w = $this->makeQueueWorld();
        $staff = $this->makeStaff($w['branch']);
        $id = $this->take($this->makeUser(RoleName::Customer), $w)->json('data.id');
        $this->arrive($id);

        Sanctum::actingAs($staff);
        $this->postJson("/api/v1/staff/queues/$id/skip", ['reason' => 'Pasien tidak di loket'])->assertStatus(409); // masih waiting

        $this->postJson('/api/v1/staff/queues/next', ['branch_id' => $w['branch']->id, 'service_id' => $w['service']->id])->assertOk();
        $this->postJson("/api/v1/staff/queues/$id/skip", [])->assertStatus(422);
        $this->postJson("/api/v1/staff/queues/$id/skip", ['reason' => 'Pasien tidak di loket'])->assertOk()->assertJsonPath('data.status', 'skipped');
    }

    public function test_invalid_transition_completed_to_serving_is_rejected(): void
    {
        $w = $this->makeQueueWorld();
        $staff = $this->makeStaff($w['branch']);
        $id = $this->take($this->makeUser(RoleName::Customer), $w)->json('data.id');
        $this->arrive($id);

        Sanctum::actingAs($staff);
        $this->postJson('/api/v1/staff/queues/next', ['branch_id' => $w['branch']->id, 'service_id' => $w['service']->id]);
        $this->postJson("/api/v1/staff/queues/$id/start");
        $this->postJson("/api/v1/staff/queues/$id/complete")->assertOk();
        $this->postJson("/api/v1/staff/queues/$id/start")->assertStatus(409);
    }

    public function test_customer_can_cancel_and_then_take_a_new_ticket(): void
    {
        $w = $this->makeQueueWorld();
        $c = $this->makeUser(RoleName::Customer);
        $id = $this->take($c, $w)->json('data.id');

        Sanctum::actingAs($c);
        $this->postJson("/api/v1/queues/$id/cancel", ['reason' => 'Berubah pikiran'])->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->take($c, $w)->assertCreated()->assertJsonPath('data.display_number', 'A-002');
    }

    public function test_tracking_reports_customers_ahead_and_estimate(): void
    {
        $w = $this->makeQueueWorld();
        $this->take($this->makeUser(RoleName::Customer), $w);
        $this->take($this->makeUser(RoleName::Customer), $w);
        $mine = $this->makeUser(RoleName::Customer);
        $id = $this->take($mine, $w)->json('data.id');

        Sanctum::actingAs($mine);
        $this->getJson("/api/v1/queues/$id/tracking")->assertOk()
            ->assertJsonPath('data.customers_ahead', 2)
            ->assertJsonPath('data.estimated_wait_minutes', 20)
            ->assertJsonPath('data.your_number', 'A-003');
    }

    public function test_daily_limit_is_enforced(): void
    {
        $w = $this->makeQueueWorld();
        $w['service']->update(['max_daily_tickets' => 1]);

        $this->take($this->makeUser(RoleName::Customer), $w)->assertCreated();
        $this->take($this->makeUser(RoleName::Customer), $w)->assertStatus(409);
    }
}
