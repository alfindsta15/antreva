<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\QueueTicket;
use App\Services\CheckInCode;
use App\Services\QueueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\CreatesFixtures;
use Tests\TestCase;

class CheckInTest extends TestCase
{
    use CreatesFixtures, RefreshDatabase;

    private function take($customer, array $w): int
    {
        Sanctum::actingAs($customer);

        return $this->postJson('/api/v1/queues', ['branch_id' => $w['branch']->id, 'service_id' => $w['service']->id])->json('data.id');
    }

    private function payload(array $w): array
    {
        return ['branch_id' => $w['branch']->id, 'service_id' => $w['service']->id];
    }

    public function test_cannot_call_ticket_that_has_not_checked_in(): void
    {
        $w = $this->makeQueueWorld();
        $this->take($this->makeUser(RoleName::Customer), $w);

        Sanctum::actingAs($this->makeStaff($w['branch']));
        $this->postJson('/api/v1/staff/queues/next', $this->payload($w))->assertStatus(409);
    }

    public function test_customer_checks_in_with_daily_code(): void
    {
        $w = $this->makeQueueWorld();
        $c = $this->makeUser(RoleName::Customer);
        $id = $this->take($c, $w);

        $this->postJson("/api/v1/queues/$id/check-in", ['code' => '0000'])->assertStatus(422);
        $this->assertNull(QueueTicket::find($id)->arrived_at);

        $this->postJson("/api/v1/queues/$id/check-in", ['code' => CheckInCode::forBranch($w['branch'])])
            ->assertOk()->assertJsonPath('data.arrived', true);
        $this->postJson("/api/v1/queues/$id/check-in", ['code' => CheckInCode::forBranch($w['branch'])])->assertStatus(409);
    }

    public function test_other_customer_cannot_check_in_someone_elses_ticket(): void
    {
        $w = $this->makeQueueWorld();
        $id = $this->take($this->makeUser(RoleName::Customer), $w);

        Sanctum::actingAs($this->makeUser(RoleName::Customer));
        $this->postJson("/api/v1/queues/$id/check-in", ['code' => CheckInCode::forBranch($w['branch'])])->assertForbidden();
    }

    public function test_staff_can_mark_present_and_show_daily_code(): void
    {
        $w = $this->makeQueueWorld();
        $id = $this->take($this->makeUser(RoleName::Customer), $w);

        Sanctum::actingAs($this->makeStaff($w['branch']));
        $this->getJson('/api/v1/staff/checkin-code?branch_id='.$w['branch']->id)
            ->assertOk()->assertJsonPath('data.code', CheckInCode::forBranch($w['branch']));
        $this->postJson("/api/v1/staff/queues/$id/check-in")->assertOk()->assertJsonPath('data.arrived', true);
        $this->postJson('/api/v1/staff/queues/next', $this->payload($w))->assertOk()->assertJsonPath('data.id', $id);
    }

    public function test_arrived_ticket_is_called_before_earlier_absent_one_and_absent_one_is_marked_passed(): void
    {
        $w = $this->makeQueueWorld();
        $absent = $this->take($this->makeUser(RoleName::Customer), $w);
        $present = $this->take($this->makeUser(RoleName::Customer), $w);
        QueueTicket::whereKey($present)->update(['arrived_at' => now()]);

        Sanctum::actingAs($this->makeStaff($w['branch']));
        $this->postJson('/api/v1/staff/queues/next', $this->payload($w))->assertOk()->assertJsonPath('data.id', $present);

        $this->assertNotNull(QueueTicket::find($absent)->passed_at);
    }

    public function test_sweep_cancels_passed_ticket_after_grace_and_expired_tickets(): void
    {
        $w = $this->makeQueueWorld();
        $absent = $this->take($this->makeUser(RoleName::Customer), $w);
        $stillOk = $this->take($this->makeUser(RoleName::Customer), $w);
        $old = $this->take($this->makeUser(RoleName::Customer), $w);

        QueueTicket::whereKey($absent)->update(['passed_at' => now()->subMinutes(16)]);
        QueueTicket::whereKey($stillOk)->update(['passed_at' => now()->subMinutes(5)]);
        QueueTicket::whereKey($old)->update(['queue_date' => now('Asia/Jakarta')->subDay()->toDateString()]);

        $this->assertSame(2, app(QueueService::class)->sweep());

        $this->assertSame('cancelled', QueueTicket::find($absent)->status->value);
        $this->assertStringStartsWith('Tidak hadir', QueueTicket::find($absent)->cancel_reason);
        $this->assertSame('waiting', QueueTicket::find($stillOk)->status->value);
        $this->assertSame('cancelled', QueueTicket::find($old)->status->value);
    }

    public function test_arrived_ticket_is_never_swept_even_if_passed(): void
    {
        $w = $this->makeQueueWorld();
        $id = $this->take($this->makeUser(RoleName::Customer), $w);
        QueueTicket::whereKey($id)->update(['arrived_at' => now(), 'passed_at' => now()->subHour()]);

        $this->assertSame(0, app(QueueService::class)->sweep());
    }
}
