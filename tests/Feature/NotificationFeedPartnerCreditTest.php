<?php

namespace Tests\Feature;

use App\Models\ArbitrageKycSubmission;
use App\Models\ArbitragePartner;
use App\Models\Role;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use App\Support\Notifications\NotificationFeed;
use Carbon\Carbon;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NotificationFeedPartnerCreditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
        Carbon::setTestNow(Carbon::parse('2026-12-09 12:00', 'Africa/Lagos'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function feed(User $u): array
    {
        return NotificationFeed::forUser($u->fresh());
    }

    private function keys(User $u): array
    {
        return array_column($this->feed($u), 'key');
    }

    private function item(User $u, string $key): ?array
    {
        return collect($this->feed($u))->firstWhere('key', $key);
    }

    private function withRole(string $slug): User
    {
        $u = User::factory()->create(['is_active' => true]);
        $u->roles()->attach(Role::where('slug', $slug)->firstOrFail()->id);

        return $u;
    }

    private function partner(bool $terms = true, string $status = 'active', ?string $version = null): User
    {
        $u = $this->withRole('arbitrage-partner');
        ArbitragePartner::create([
            'user_id' => $u->id, 'status' => $status,
            'terms_version' => $terms ? ($version ?? (string) config('arbitrage.terms_version')) : null,
            'terms_accepted_at' => $terms ? now() : null,
        ]);

        return $u->fresh();
    }

    private function kyc(User $u, string $status): ArbitrageKycSubmission
    {
        $bvn = (string) random_int(10000000000, 99999999999);
        $nin = (string) random_int(10000000000, 99999999999);

        return ArbitrageKycSubmission::create([
            'user_id' => $u->id, 'revision' => 1, 'status' => $status,
            'approved_slot' => $status === 'approved' ? 1 : null,
            'legal_name' => 'Ada Obi', 'date_of_birth' => '1990-01-01', 'phone' => '+2348012345678', 'address' => '1 Test Street',
            'bvn' => $bvn, 'bvn_hash' => ArbitrageKycSubmission::hashIdentity($bvn), 'bvn_last_four' => substr($bvn, -4),
            'nin' => $nin, 'nin_hash' => ArbitrageKycSubmission::hashIdentity($nin), 'nin_last_four' => substr($nin, -4),
            'source_of_funds' => 'Salary', 'next_of_kin_name' => 'Chi Obi', 'next_of_kin_phone' => '+2348000000000',
            'next_of_kin_relationship' => 'Sibling', 'id_document_path' => 'kyc/a.jpg', 'selfie_path' => 'kyc/b.jpg',
            'consent_version' => 'draft-1', 'consented_at' => now(), 'submitted_at' => now(),
        ]);
    }

    private function store(): Store
    {
        return Store::query()->create([
            'name' => 'Credit Store '.str()->random(6),
            'code' => strtoupper(fake()->unique()->bothify('CR###??')),
            'is_active' => true,
        ]);
    }

    private function staff(Store $store, string $role): User
    {
        $u = User::factory()->create(['is_active' => true]);
        StoreStaff::query()->create([
            'store_id' => $store->id, 'user_id' => $u->id, 'role' => $role,
            'starts_at' => now()->subDay(),
        ]);

        return $u;
    }

    private function offer(Store $store, string $due, string $status = 'dispatched'): int
    {
        return DB::table('store_credit_offers')->insertGetId([
            'store_id' => $store->id, 'created_by' => User::factory()->create()->id, 'status' => $status,
            'amount' => '1000.00', 'repayable_amount' => '1000.00', 'due_date' => $due,
            'person_name' => 'Mr B', 'person_phone' => '08000000002', 'phone_normalized' => '2348000000002',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_a_partner_without_accepted_terms_is_asked_to_accept_them(): void
    {
        $u = $this->partner(false);

        $item = $this->item($u, 'partner-terms');

        $this->assertNotNull($item);
        $this->assertSame(route('arbitrage.partner.show', [], false), $item['url']);
        $this->assertNotContains('partner-kyc', $this->keys($u));
    }

    public function test_a_partner_on_outdated_terms_is_asked_again(): void
    {
        $this->assertContains('partner-terms', $this->keys($this->partner(true, 'active', 'old-version')));
    }

    public function test_a_partner_with_terms_and_no_kyc_is_asked_to_verify(): void
    {
        $u = $this->partner();

        $item = $this->item($u, 'partner-kyc');

        $this->assertNotNull($item);
        $this->assertNotContains('partner-terms', $this->keys($u));
        $this->assertSame(route('arbitrage.partner.kyc.create', [], false), $item['url']);
        $this->assertStringContainsString('Verify your identity', $item['text']);
    }

    public function test_submitted_or_approved_kyc_stops_the_prompt(): void
    {
        $waiting = $this->partner();
        $this->kyc($waiting, 'submitted');
        $approved = $this->partner();
        $this->kyc($approved, 'approved');

        $this->assertNotContains('partner-kyc', $this->keys($waiting));
        $this->assertNotContains('partner-kyc', $this->keys($approved));
    }

    public function test_a_rejected_submission_asks_the_partner_again(): void
    {
        $u = $this->partner();
        $this->kyc($u, 'rejected');

        $item = $this->item($u, 'partner-kyc');

        $this->assertNotNull($item);
        $this->assertStringContainsString('not approved', $item['text']);
    }

    public function test_suspended_partners_and_non_partners_get_no_prompts(): void
    {
        $this->assertSame([], $this->keys($this->partner(false, 'suspended')));
        $this->assertSame([], $this->keys(User::factory()->create(['is_active' => true])));
    }

    public function test_admins_see_active_partners_without_approved_kyc(): void
    {
        $approved = $this->partner();
        $this->kyc($approved, 'approved');
        $waiting = $this->partner();
        $this->kyc($waiting, 'submitted');
        $this->partner();
        $this->partner(true, 'suspended');

        foreach (['admin', 'super-admin'] as $slug) {
            $item = $this->item($this->withRole($slug), 'partners-kyc');

            $this->assertNotNull($item, $slug);
            $this->assertStringContainsString('2 partners have', $item['text']);
            $this->assertSame(route('arbitrage.partners.index', [], false), $item['url']);
        }
    }

    public function test_other_roles_do_not_see_the_partner_count(): void
    {
        $this->partner();

        foreach (['finance', 'sales'] as $slug) {
            $this->assertNotContains('partners-kyc', $this->keys($this->withRole($slug)), $slug);
        }
    }

    public function test_a_coordinator_sees_credits_due_for_their_own_store_only(): void
    {
        $a = $this->store();
        $b = $this->store();
        $coord = $this->staff($a, 'coordinator');
        $this->offer($a, '2026-12-05');
        $this->offer($b, '2026-12-05');

        $item = $this->item($coord, 'credits-due-'.$a->id);

        $this->assertNotNull($item);
        $this->assertSame(route('my-store.credit', [], false), $item['url']);
        $this->assertNotContains('credits-due-'.$b->id, $this->keys($coord));
    }

    public function test_an_assistant_does_not_see_credits(): void
    {
        $store = $this->store();
        $asst = $this->staff($store, 'assistant');
        $this->offer($store, '2026-12-05');

        $this->assertNotContains('credits-due-'.$store->id, $this->keys($asst));
    }

    public function test_the_credit_window_edge(): void
    {
        $store = $this->store();
        $coord = $this->staff($store, 'coordinator');

        $this->offer($store, '2026-12-13');
        $this->assertNotContains('credits-due-'.$store->id, $this->keys($coord));

        $this->offer($store, '2026-12-12');
        $this->assertContains('credits-due-'.$store->id, $this->keys($coord));
    }

    public function test_overdue_and_due_soon_credits_are_counted_separately(): void
    {
        $store = $this->store();
        $coord = $this->staff($store, 'coordinator');
        $this->offer($store, '2026-12-05');
        $this->offer($store, '2026-12-10');

        $item = $this->item($coord, 'credits-due-'.$store->id);

        $this->assertStringContainsString('1 overdue', $item['text']);
        $this->assertStringContainsString('1 due soon', $item['text']);
        $this->assertSame('warn', $item['level']);
    }

    public function test_offers_that_are_not_dispatched_are_ignored(): void
    {
        $store = $this->store();
        $coord = $this->staff($store, 'coordinator');
        $this->offer($store, '2026-12-05', 'settled');
        $this->offer($store, '2026-12-05', 'awaiting_person');
        $this->offer($store, '2026-12-05', 'cancelled');

        $this->assertNotContains('credits-due-'.$store->id, $this->keys($coord));
    }

    public function test_a_fully_repaid_credit_is_ignored(): void
    {
        $store = $this->store();
        $coord = $this->staff($store, 'coordinator');
        $offer = $this->offer($store, '2026-12-05');
        $day = $store->dailyCashRecords()->create([
            'business_date' => '2026-12-09', 'opening_cash' => '0.00', 'opening_bank' => '0.00', 'opened_by' => $coord->id,
        ]);

        DB::table('store_credit_repayments')->insert([
            'store_credit_offer_id' => $offer, 'store_id' => $store->id, 'store_daily_cash_record_id' => $day->id,
            'amount' => '1000.00', 'method' => 'cash', 'recorded_by' => $coord->id, 'paid_at' => now(),
        ]);

        $this->assertNotContains('credits-due-'.$store->id, $this->keys($coord));
    }

    public function test_an_admin_sees_credits_across_stores_capped_at_five(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->offer($this->store(), '2026-12-05');
        }

        $keys = $this->keys($this->withRole('admin'));
        $stores = array_filter($keys, fn ($k) => str_starts_with($k, 'credits-due-') && $k !== 'credits-due-more');
        $more = collect($this->feed($this->withRole('super-admin')))->firstWhere('key', 'credits-due-more');

        $this->assertCount(5, $stores);
        $this->assertContains('credits-due-more', $keys);
        $this->assertSame(route('store-credit.manage.index', [], false), $more['url']);
    }
}
