<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Bundle;
use App\Models\Business;
use App\Models\Permission;
use App\Models\User;
use App\Services\Loyalty\LoyaltyService;
use App\Services\SubscriptionService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

/** Owner request 2026-12-23: the business owner sees every customer's name and phone, and downloads them as a file. */
class LoyaltyCustomersFileTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::factory()->superAdmin()->withTwoFactor()->create();
    }

    private function premium(array $customers): Business
    {
        $b = Business::factory()->create();
        app(SubscriptionService::class)->create($b, $this->platform(fn () => Bundle::where('key', 'premium')->first()), ['period' => 'monthly', 'amount' => 25, 'currency' => 'USD', 'starts_at' => now()->subDay(), 'expires_at' => now()->addMonth(), 'grace_days' => 3], $this->admin);
        $s = app(LoyaltyService::class);
        foreach ($customers as $i => [$name, $phone]) {
            $s->register($b, $name, $phone, '1234', $s->device($b, str_repeat((string) $i, 40)));
        }

        return $b;
    }

    private function sheet(string $bytes): string
    {
        $path = tempnam(sys_get_temp_dir(), 't');
        file_put_contents($path, $bytes);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path));
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $this->assertNotFalse(simplexml_load_string($zip->getFromIndex($i)), $zip->getNameIndex($i));
        }
        $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        unlink($path);

        return $xml;
    }

    public function test_the_owner_downloads_every_customer_of_their_own_business_only(): void
    {
        $mine = $this->premium([['رنا & Co', '+96170111222'], ['=1+1', '03123456']]);
        $this->premium([['Other shop customer', '+96170999888']]);
        $owner = User::factory()->owner($mine)->create();

        $this->actingAs($owner)->get(route('dashboard.loyalty.customers'))->assertOk()
            ->assertSee('+96170111222')->assertSee(route('dashboard.loyalty.customers.file'))->assertDontSee('+96170999888');
        $r = $this->get(route('dashboard.loyalty.customers.file'))->assertOk();
        $this->assertStringContainsString('.xlsx', $r->headers->get('Content-Disposition'));
        $xml = $this->sheet($r->getContent());
        foreach (['رنا &amp; Co', '+96170111222', '=1+1', '03123456'] as $text) {
            $this->assertStringContainsString('>'.$text.'</t>', $xml, 'written as plain text');
        }
        $this->assertStringNotContainsString('<f>', $xml);
        $this->assertStringNotContainsString('+96170999888', $xml);
        $log = AuditLog::where('action', 'loyalty.customers_downloaded')->sole();
        $this->assertSame($owner->id, $log->actor_user_id);
    }

    public function test_staff_cannot_download_the_list(): void
    {
        $b = $this->premium([['Rana', '+96170111222']]);
        $staff = User::factory()->staff($b)->create();
        $staff->permissions()->sync(Permission::where('key', 'customers.view')->pluck('id'));
        $this->actingAs($staff)->get(route('dashboard.loyalty.customers'))->assertOk()->assertDontSee(route('dashboard.loyalty.customers.file'));
        $this->get(route('dashboard.loyalty.customers.file'))->assertForbidden();
    }
}
