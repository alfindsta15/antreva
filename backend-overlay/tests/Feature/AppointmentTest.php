<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\CreatesFixtures;
use Tests\TestCase;

class AppointmentTest extends TestCase
{
    use CreatesFixtures, RefreshDatabase;

    private function slot(string $time = '09:00'): string
    {
        $d = Carbon::now('Asia/Jakarta')->addDays(3)->setTimeFromTimeString($time);

        return $d->format('Y-m-d\TH:i:sP');
    }

    private function world(int $capacity = 1): array
    {
        $w = $this->makeQueueWorld();
        foreach (range(0, 6) as $d) {
            $this->schedule($w['branch'], $w['service'], $d, $capacity);
        }

        return $w;
    }

    private function book($customer, array $w, string $startsAt)
    {
        Sanctum::actingAs($customer);

        return $this->postJson('/api/v1/appointments', ['branch_id' => $w['branch']->id, 'service_id' => $w['service']->id, 'starts_at' => $startsAt]);
    }

    public function test_booking_succeeds_inside_schedule(): void
    {
        $w = $this->world();
        $this->book($this->makeUser(RoleName::Customer), $w, $this->slot())->assertCreated()->assertJsonPath('data.status', 'booked');
    }

    public function test_full_slot_rejects_overlapping_booking(): void
    {
        $w = $this->world(1);
        $this->book($this->makeUser(RoleName::Customer), $w, $this->slot('09:00'))->assertCreated();
        $this->book($this->makeUser(RoleName::Customer), $w, $this->slot('09:00'))->assertStatus(409);
    }

    public function test_capacity_two_allows_two_but_not_three(): void
    {
        $w = $this->world(2);
        $this->book($this->makeUser(RoleName::Customer), $w, $this->slot())->assertCreated();
        $this->book($this->makeUser(RoleName::Customer), $w, $this->slot())->assertCreated();
        $this->book($this->makeUser(RoleName::Customer), $w, $this->slot())->assertStatus(409);
    }

    public function test_outside_hours_or_off_slot_is_rejected(): void
    {
        $w = $this->world();
        $c = $this->makeUser(RoleName::Customer);
        $this->book($c, $w, $this->slot('20:00'))->assertStatus(422);
        $this->book($c, $w, $this->slot('09:10'))->assertStatus(422);
    }

    public function test_customer_cannot_double_book_overlapping_times(): void
    {
        $w = $this->world(5);
        $c = $this->makeUser(RoleName::Customer);
        $this->book($c, $w, $this->slot('09:00'))->assertCreated();
        $this->book($c, $w, $this->slot('09:00'))->assertStatus(409);
    }

    public function test_cancel_frees_the_slot_and_reschedule_works(): void
    {
        $w = $this->world(1);
        $c = $this->makeUser(RoleName::Customer);
        $id = $this->book($c, $w, $this->slot('09:00'))->json('data.id');

        Sanctum::actingAs($c);
        $this->postJson("/api/v1/appointments/$id/reschedule", ['starts_at' => $this->slot('10:00')])->assertOk();
        $this->postJson("/api/v1/appointments/$id/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->book($this->makeUser(RoleName::Customer), $w, $this->slot('10:00'))->assertCreated();
    }

    public function test_other_customer_cannot_cancel_appointment(): void
    {
        $w = $this->world();
        $id = $this->book($this->makeUser(RoleName::Customer), $w, $this->slot())->json('data.id');

        Sanctum::actingAs($this->makeUser(RoleName::Customer));
        $this->postJson("/api/v1/appointments/$id/cancel")->assertForbidden();
    }
}
