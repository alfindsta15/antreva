<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\CreatesFixtures;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use CreatesFixtures, RefreshDatabase;

    private function admin(array $w)
    {
        return $this->makeUser(RoleName::BusinessAdmin, $w['business']->id);
    }

    public function test_only_business_admin_can_manage_services(): void
    {
        $w = $this->makeQueueWorld();
        Sanctum::actingAs($this->makeUser(RoleName::Customer));
        $this->postJson('/api/v1/admin/services', ['name' => 'Poli Mata', 'prefix' => 'M', 'duration_minutes' => 20])->assertForbidden();

        Sanctum::actingAs($this->makeStaff($w['branch']));
        $this->getJson('/api/v1/admin/services')->assertForbidden();
    }

    public function test_admin_creates_service_attached_to_all_branches_with_validation(): void
    {
        $w = $this->makeQueueWorld();
        Sanctum::actingAs($this->admin($w));

        $this->postJson('/api/v1/admin/services', ['name' => 'Poli Mata', 'prefix' => 'm', 'duration_minutes' => 20])
            ->assertCreated()->assertJsonPath('data.prefix', 'M');
        $this->assertDatabaseHas('branch_service', ['branch_id' => $w['branch']->id, 'is_active' => true]);
        $this->assertSame(2, DB::table('branch_service')->where('branch_id', $w['branch']->id)->count());

        $this->postJson('/api/v1/admin/services', ['name' => 'Poli Lain', 'prefix' => 'M', 'duration_minutes' => 20])->assertStatus(422);
        $this->postJson('/api/v1/admin/services', ['name' => 'poli mata', 'prefix' => 'Q', 'duration_minutes' => 20])->assertStatus(422);
        $this->postJson('/api/v1/admin/services', ['name' => 'Poli X', 'prefix' => 'X', 'duration_minutes' => 2])->assertStatus(422);
    }

    public function test_prefix_cannot_change_after_tickets_exist_and_last_service_cannot_be_disabled(): void
    {
        $w = $this->makeQueueWorld();
        $admin = $this->admin($w);
        $cust = $this->makeUser(RoleName::Customer);

        Sanctum::actingAs($cust);
        $this->postJson('/api/v1/queues', ['branch_id' => $w['branch']->id, 'service_id' => $w['service']->id])->assertCreated();

        Sanctum::actingAs($admin);
        $sid = $w['service']->id;
        $this->putJson("/api/v1/admin/services/$sid", ['name' => 'Poli Umum', 'prefix' => 'Z', 'duration_minutes' => 15])->assertStatus(409);
        $this->postJson("/api/v1/admin/services/$sid/toggle")->assertStatus(409); // satu-satunya poli aktif
    }

    public function test_admin_cannot_touch_another_business(): void
    {
        $w = $this->makeQueueWorld('klinik');
        $other = $this->makeQueueWorld('bank', 'T');
        Sanctum::actingAs($this->admin($w));

        $this->putJson('/api/v1/admin/services/'.$other['service']->id, ['name' => 'Hack', 'prefix' => 'H', 'duration_minutes' => 10])->assertStatus(404);
        $this->putJson('/api/v1/admin/branches/'.$other['branch']->id.'/hours', ['hours' => []])->assertStatus(404);
    }

    public function test_branch_hours_validate_and_sync_schedules(): void
    {
        $w = $this->makeQueueWorld();
        Sanctum::actingAs($this->admin($w));
        $id = $w['branch']->id;

        $this->putJson("/api/v1/admin/branches/$id/hours", ['hours' => ['1' => [17, 9]]])->assertStatus(422);

        $this->putJson("/api/v1/admin/branches/$id/hours", ['hours' => ['0' => null, '1' => [9, 17], '2' => [9, 17]]])->assertOk();
        $this->assertSame(2, DB::table('service_schedules')->where('branch_id', $id)->count()); // 1 poli x 2 hari buka
        $this->assertDatabaseHas('service_schedules', ['branch_id' => $id, 'weekday' => 1, 'open_time' => '09:00:00']);
    }

    public function test_admin_creates_staff_who_can_login_and_deactivation_blocks_login(): void
    {
        $w = $this->makeQueueWorld();
        Sanctum::actingAs($this->admin($w));

        $res = $this->postJson('/api/v1/admin/staff', ['name' => 'Rina', 'email' => 'rina@aulya.test', 'password' => 'rahasia123', 'branch_id' => $w['branch']->id])->assertCreated();
        $uid = $res->json('data.id');
        $this->postJson('/api/v1/admin/staff', ['name' => 'Rina 2', 'email' => 'rina@aulya.test', 'password' => 'rahasia123', 'branch_id' => $w['branch']->id])->assertStatus(422);

        $this->app['auth']->forgetGuards();
        $this->postJson('/api/v1/auth/login', ['email' => 'rina@aulya.test', 'password' => 'rahasia123'])->assertOk();

        Sanctum::actingAs($this->admin($w));
        $this->deleteJson("/api/v1/admin/staff/$uid")->assertOk();
        $this->postJson('/api/v1/auth/login', ['email' => 'rina@aulya.test', 'password' => 'rahasia123'])->assertStatus(401);
    }

    public function test_report_counts_tickets_per_service(): void
    {
        $w = $this->makeQueueWorld();
        Sanctum::actingAs($this->makeUser(RoleName::Customer));
        $this->postJson('/api/v1/queues', ['branch_id' => $w['branch']->id, 'service_id' => $w['service']->id])->assertCreated();

        Sanctum::actingAs($this->admin($w));
        $this->getJson('/api/v1/admin/reports?range=all')->assertOk()
            ->assertJsonPath('data.by_service.0.total', 1)
            ->assertJsonPath('data.by_branch.0.total', 1);
    }

    public function test_superadmin_creates_tenant_and_suspension_blocks_its_users(): void
    {
        Sanctum::actingAs($this->makeUser(RoleName::SuperAdmin));
        $res = $this->postJson('/api/v1/superadmin/businesses', [
            'name' => 'Klinik Baru Sejahtera', 'category' => 'clinic', 'plan' => 'basic',
            'admin_name' => 'Admin Baru', 'admin_email' => 'admin@baru.test', 'admin_password' => 'rahasia123',
        ])->assertCreated();
        $bid = $res->json('data.id');
        $this->assertDatabaseHas('subscriptions', ['business_id' => $bid, 'plan' => 'basic']);

        $this->getJson('/api/v1/superadmin/businesses')->assertOk()->assertJsonCount(1, 'data');
        $this->putJson("/api/v1/superadmin/businesses/$bid", ['status' => 'suspended'])->assertOk();

        $this->app['auth']->forgetGuards();
        $this->postJson('/api/v1/auth/login', ['email' => 'admin@baru.test', 'password' => 'rahasia123'])->assertStatus(403);
    }

    public function test_business_admin_cannot_use_superadmin_endpoints(): void
    {
        $w = $this->makeQueueWorld();
        Sanctum::actingAs($this->admin($w));
        $this->getJson('/api/v1/superadmin/businesses')->assertForbidden();
    }
}
