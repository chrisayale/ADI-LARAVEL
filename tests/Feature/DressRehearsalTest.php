<?php

namespace Tests\Feature;

use App\Models\LoanApplication;
use App\Models\LoanDocument;
use App\Models\PaymentTransaction;
use App\Models\Sacco;
use App\Models\SavingsTransaction;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Defects found by playing the whole life of a SACCO, role by role.
 */
class DressRehearsalTest extends TestCase
{
    use RefreshDatabase;

    private Sacco $sacco;
    private Zone $zone;
    private array $users = [];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->sacco = Sacco::forceCreate(['name' => 'SACCO Essai', 'code' => 'ESSAI1', 'status' => 'active']);
        $this->zone = Zone::forceCreate(['name' => 'Virunga', 'code' => 'VIR', 'is_active' => true, 'sacco_id' => $this->sacco->id]);

        foreach (['super_admin', 'admin', 'treasurer', 'collector', 'member'] as $role) {
            Role::findOrCreate($role, 'web');
            $this->users[$role] = User::forceCreate([
                'name' => "Essai $role",
                'email' => "$role@example.test",
                'password' => bcrypt('ancien-secret'),
                'status' => 'active',
                'sacco_id' => $role === 'super_admin' ? null : $this->sacco->id,
                'zone_id' => $role === 'member' ? $this->zone->id : null,
            ])->assignRole($role);
        }

        $this->users['collector']->zones()->attach($this->zone->id);
    }

    private function loan(array $values = []): LoanApplication
    {
        return LoanApplication::forceCreate($values + [
            'user_id' => $this->users['member']->id,
            'sacco_id' => $this->sacco->id,
            'amount_applied' => 100000,
            'purpose' => 'Commerce',
            'status' => 'pending',
        ]);
    }

    private function savings(string $type, int $amount, string $status = 'approved'): SavingsTransaction
    {
        return SavingsTransaction::forceCreate([
            'transaction_number' => 'SAV-' . uniqid(),
            'user_id' => $this->users['member']->id,
            'sacco_id' => $this->sacco->id,
            'transaction_type' => $type,
            'amount' => $amount,
            'transaction_date' => now()->toDateString(),
            'recorded_by' => $this->users['collector']->id,
            'status' => $status,
            'balance_after' => 0,
        ]);
    }

    public function test_a_collector_can_register_members(): void
    {
        foreach (['Jeanne', 'Paul'] as $i => $name) {
            $this->actingAs($this->users['collector'])->post(route('collector.members.store'), [
                'activity' => 'Couture', 'name' => $name, 'phone_number' => "+24397000000$i", 'zone_id' => $this->zone->id,
                'auth_method' => 'pin', 'pin' => '4826', 'pin_confirmation' => '4826', 'birth_date' => '1990-05-04',
                'gender' => 'female', 'id_document_type' => 'cnip', 'id_document_number' => "D$i",
            ])->assertSessionHas('success');

            // A deleted member keeps the number and the address
            if ($i === 0) {
                User::where('name', 'Jeanne')->first()->delete();
            }
        }

        $this->assertSame(['MEM-' . date('Y') . '-00001', 'MEM-' . date('Y') . '-00002'],
            User::withTrashed()->whereIn('name', ['Jeanne', 'Paul'])->orderBy('id')->pluck('membership_number')->all());

        $paul = User::where('name', 'Paul')->first();
        $this->assertSame('1990-05-04', $paul->birth_date->toDateString());
        $this->get(route('collector.members.show', $paul))->assertOk()->assertSee('04/05/1990');
    }

    public function test_pending_withdrawals_cannot_exceed_the_balance(): void
    {
        $this->savings('deposit', 50000);
        $first = $this->savings('withdrawal', 40000, 'pending');
        $second = $this->savings('withdrawal', 40000, 'pending');

        $this->actingAs($this->users['admin'])->post(route('admin.savings.approve', $first))->assertSessionHas('success');
        $this->post(route('admin.savings.approve', $second))->assertSessionHas('error');

        $this->assertSame('pending', $second->fresh()->status);
        $this->assertEquals(10000, $first->fresh()->balance_after);
        $this->assertEquals(10000, $this->users['member']->fresh()->total_savings);
    }

    public function test_a_disbursed_loan_cannot_go_back(): void
    {
        $admin = $this->actingAs($this->users['admin']);
        $loan = $this->loan(['status' => 'disbursed', 'amount_approved' => 100000]);

        $admin->post(route('admin.loans.reject', $loan), ['rejection_reason' => 'Non'])->assertSessionHas('error');
        $admin->post(route('admin.loans.assign-treasurer', $loan), ['treasurer_id' => $this->users['treasurer']->id])->assertSessionHas('error');
        $admin->post(route('admin.loans.verify', $loan), ['verification_notes' => 'x', 'guarantors_verified' => 1, 'collateral_verified' => 1])->assertSessionHas('error');
        $admin->post(route('admin.loans.disburse', $loan))->assertSessionHas('error');

        $this->assertSame('disbursed', $loan->fresh()->status);
        $this->assertSame(0, PaymentTransaction::allSaccos()->count());
    }

    public function test_the_member_reads_why_a_loan_was_rejected(): void
    {
        $loan = $this->loan();
        $this->actingAs($this->users['admin'])->post(route('admin.loans.reject', $loan), ['rejection_reason' => 'Dossier incomplet'])->assertSessionHas('success');
        $this->get(route('admin.loans.show', $loan))->assertOk()->assertSee('Dossier incomplet');
        $this->actingAs($this->users['member'])->get(route('member.loans.show', $loan))->assertOk()->assertSee('Dossier incomplet');
    }

    public function test_loans_can_be_assigned_together_and_verified_by_the_admin(): void
    {
        $loans = [$this->loan(), $this->loan()];
        $guarantor = $loans[0]->guarantors()->create(['sacco_id' => $this->sacco->id, 'name' => 'Garant', 'phone' => '1', 'id_number' => 'G1', 'status' => 'pending']);

        $this->actingAs($this->users['admin'])->post(route('admin.loans.bulk-assign-treasurer'), [
            'loan_ids' => [$loans[0]->id, $loans[1]->id], 'treasurer_id' => $this->users['treasurer']->id,
        ])->assertOk();
        $this->assertNotNull($loans[1]->fresh()->assigned_at);

        $this->post(route('admin.loans.verify', $loans[0]), ['verification_notes' => 'ok', 'guarantors_verified' => 1, 'collateral_verified' => 1])->assertSessionHas('success');
        $this->assertSame('approved', $guarantor->fresh()->status);
    }

    public function test_only_the_people_of_a_loan_open_its_documents(): void
    {
        $loan = $this->loan(['status' => 'under_verification', 'treasurer_id' => $this->users['treasurer']->id]);
        $path = UploadedFile::fake()->create('piece.pdf', 5, 'application/pdf')->store('loan-documents', 'public');
        $document = LoanDocument::forceCreate([
            'loan_application_id' => $loan->id, 'sacco_id' => $this->sacco->id, 'uploaded_by' => $this->users['member']->id,
            'document_name' => 'piece.pdf', 'original_name' => 'piece.pdf', 'file_path' => $path, 'file_type' => 'pdf',
            'file_size' => 5120, 'mime_type' => 'application/pdf', 'category' => 'application_form', 'verification_status' => 'pending',
        ]);
        $url = route('loans.download-document', $document);

        $this->actingAs($this->users['member'])->get(route('member.loans.show', $loan))->assertOk()->assertSee($url);
        $this->actingAs($this->users['treasurer'])->get(route('treasurer.verifications.show', $loan))->assertOk()->assertSee($url);

        foreach (['member', 'treasurer', 'admin'] as $role) {
            $this->actingAs($this->users[$role])->get($url)->assertOk()->assertDownload('piece.pdf');
        }
        $this->actingAs($this->users['collector'])->get($url)->assertRedirect()->assertSessionHas('error');
    }

    public function test_anyone_can_change_their_password_without_an_identity_card(): void
    {
        foreach (['super_admin', 'collector', 'member'] as $role) {
            $user = $this->users[$role];
            $form = ['name' => $user->name, 'email' => $user->email, 'membership_number' => 'FAUX-1'];

            $this->actingAs($user)->put(route('profile.update'), $form + ['new_password' => 'nouveau-secret', 'new_password_confirmation' => 'nouveau-secret'])
                ->assertSessionHasErrors('current_password');
            $this->put(route('profile.update'), $form + ['current_password' => 'ancien-secret', 'new_password' => 'nouveau-secret', 'new_password_confirmation' => 'nouveau-secret'])
                ->assertSessionHas('success');

            $this->assertTrue(password_verify('nouveau-secret', $user->fresh()->password));
            $this->assertNull($user->fresh()->membership_number);
        }
    }

    public function test_people_and_zones_still_in_use_cannot_be_deleted(): void
    {
        $this->savings('deposit', 5000);
        $admin = $this->actingAs($this->users['admin']);

        $admin->delete(route('admin.users.destroy', $this->users['member']))->assertSessionHas('error');
        $admin->delete(route('admin.collectors.destroy', $this->users['collector']))->assertSessionHas('warning');
        $this->users['collector']->zones()->detach();
        $admin->delete(route('admin.zones.destroy', $this->zone))->assertSessionHas('error');

        $this->assertNotNull($this->users['member']->fresh());
        $this->assertNull($this->users['collector']->fresh()->deleted_at);
        $this->assertNotNull(Zone::allSaccos()->find($this->zone->id));
    }

    public function test_a_notification_shows_its_details_in_plain_words(): void
    {
        $notification = \App\Models\MemberNotification::forceCreate([
            'user_id' => $this->users['super_admin']->id, 'title' => 'Demande', 'message' => 'Nouvelle demande',
            'type' => 'system', 'data' => ['request_sacco_name' => 'Faida'], 'sacco_id' => $this->sacco->id,
        ]);

        $this->actingAs($this->users['super_admin'])->get(route('notifications.show', $notification->id))
            ->assertOk()->assertSee('Nom de la FC')->assertSee('Faida')->assertDontSee('request_sacco_name');
    }

    public function test_the_loan_list_is_exported(): void
    {
        $completed = $this->loan(['status' => 'completed', 'amount_approved' => 100000, 'total_repayable' => 110000]);
        $pending = $this->loan();

        $csv = $this->actingAs($this->users['admin'])->get(route('admin.loans.export-report', ['type' => 'completed']))->assertOk()->streamedContent();
        $this->assertStringContainsString($completed->application_number, $csv);
        $this->assertStringNotContainsString($pending->application_number, $csv);

        $this->get('/admin/loans/inconnu')->assertNotFound();
    }

    public function test_every_text_of_the_pages_is_translated(): void
    {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));
        foreach (['fr', 'en'] as $locale) {
            $texts = json_decode(file_get_contents(lang_path("$locale.json")), true);
            $missing = [];
            foreach ($files as $file) {
                if ($file->isFile()) {
                    preg_match_all("/__\(\s*'([a-z0-9_]+)'\s*[,)]/", file_get_contents($file->getPathname()), $found);
                    $missing = array_merge($missing, array_diff($found[1], array_keys($texts)));
                }
            }
            $this->assertSame([], array_values(array_unique($missing)), $locale);
        }
    }
}
