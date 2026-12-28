<?php

namespace Tests\Feature;

use App\Models\MemberNotification;
use App\Models\SavingsTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/** Notifications of everyone, messages of the admin, and the page of one deposit or withdrawal. */
class NotificationPagesTest extends TestCase
{
    use CreatesLoanWithUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSaccoWithLoan();
        $this->actingAs($this->users['admin']);
    }

    private function page(string $url)
    {
        $answer = $this->get($url)->assertOk();
        $this->assertDoesNotMatchRegularExpression('/\b(nt|tz|ph|sv|sn|la|ad|msg|notification_type)_[a-z_]+\b/', strip_tags(preg_replace('#<(script|style)\b.*?</\1>#s', '', $answer->getContent())), $url);

        return $answer;
    }

    private function note(string $role, array $more = []): MemberNotification
    {
        return MemberNotification::forceCreate($more + ['user_id' => $this->users[$role]->id, 'sacco_id' => $this->users[$role]->sacco_id, 'title' => 'Avis', 'message' => 'Bonjour', 'type' => 'admin_message', 'data' => []]);
    }

    private function saving(array $more = []): SavingsTransaction
    {
        return SavingsTransaction::forceCreate($more + ['transaction_number' => uniqid('SAV-'), 'user_id' => $this->users['member']->id, 'sacco_id' => $this->users['member']->sacco_id, 'amount' => 5000,
            'transaction_type' => 'deposit', 'transaction_date' => today(), 'recorded_by' => $this->users['collector']->id, 'status' => 'approved', 'balance_after' => 5000]);
    }

    public function test_each_person_only_sees_their_own_notifications(): void
    {
        $this->note('admin', ['title' => 'Pour moi', 'message' => '<b>gras</b>']);
        $this->note('admin', ['title' => 'Réunion lue', 'type' => 'meeting', 'read_at' => now()]);
        $other = $this->note('member', ['title' => 'Pour le membre']);

        $list = $this->page('/notifications')->assertSee('Pour moi')->assertSee('<b>gras</b>')->assertDontSee('Pour le membre');
        $this->assertSame(['all' => 2, 'unread' => 1, 'read' => 1], $list->viewData('counts'));
        $this->page('/notifications?filter=unread')->assertDontSee('Réunion lue');
        $this->page('/notifications?type=meeting')->assertDontSee('Pour moi');
        $this->page('/notifications?type[]=x&filter[]=y');
        $this->get("/notifications/{$other->id}")->assertNotFound();
        foreach (['member', 'treasurer', 'collector'] as $role) {
            $this->actingAs($this->users[$role]);
            $this->page('/notifications');
            $this->get('/notifications/create')->assertForbidden();
        }
    }

    public function test_the_bell_never_writes_a_message_as_html(): void
    {
        $page = $this->page('/notifications')->getContent();
        $this->assertSame(1, substr_count($page, 'notifications\/recent') + substr_count($page, "'/notifications/recent'"));
        $this->assertDoesNotMatchRegularExpression('/\$\{n\.(title|message)/', $page);
    }

    public function test_a_message_reaches_the_chosen_people_once(): void
    {
        $this->page('/notifications/create')->assertSee('Test member');
        $message = ['title' => 'Réunion', 'message' => 'Samedi à 9 h', 'type' => 'meeting'];
        $id = $this->users['member']->id;
        $this->post('/notifications/send', $message + ['recipient_type' => 'specific', 'recipients' => [$id, $id]])->assertSessionHasNoErrors();
        $this->post('/notifications/send', $message + ['recipient_type' => 'role', 'role' => 'collector'])->assertSessionHasNoErrors();
        $this->post('/notifications/send', $message + ['recipient_type' => 'role', 'role' => 'admin'])->assertSessionHasErrors('role');
        $this->post('/notifications/send', $message + ['recipient_type' => 'specific'])->assertSessionHasErrors('recipients');
        $this->assertSame(2, MemberNotification::count());

        MemberNotification::first()->markAsRead();
        $line = $this->page('/notifications/create')->viewData('sent')->sole();
        $this->assertEquals([2, 1], [$line->people, $line->opened]);
    }

    public function test_a_waiting_operation_shows_the_balance_after_the_decision(): void
    {
        $this->saving();
        $waiting = $this->saving(['amount' => 2000, 'transaction_type' => 'withdrawal', 'status' => 'pending', 'balance_after' => 99]);
        $page = $this->page("/admin/savings/{$waiting->id}")->assertSee(route('admin.savings.approve', $waiting));
        $this->assertEquals([5000, 3000], [$page->viewData('before'), $page->viewData('after')]);

        $large = $this->saving(['amount' => 9000, 'transaction_type' => 'withdrawal', 'status' => 'pending']);
        $this->page("/admin/savings/{$large->id}")->assertDontSee(route('admin.savings.approve', $large))->assertSee(route('admin.savings.reject', $large));
        $this->post("/admin/savings/{$large->id}/reject", ['rejection_reason' => 'Solde insuffisant'])->assertSessionHasNoErrors();
        $this->assertSame('Refusé : Solde insuffisant', $large->fresh()->notes);
        $this->page("/admin/savings/{$large->id}")->assertDontSee('id="refuse"', false);

        $this->post("/admin/savings/{$waiting->id}/approve")->assertSessionMissing('error');
        $page = $this->page("/admin/savings/{$waiting->id}")->assertSee($waiting->fresh()->receipt_number);
        $this->assertEquals([5000, 3000], [$page->viewData('before'), $page->viewData('after')]);
    }

    public function test_the_operation_of_a_deleted_member_still_opens(): void
    {
        $saving = $this->saving();
        $this->users['member']->delete();
        $this->assertNull(User::find($saving->user_id));
        $this->page("/admin/savings/{$saving->id}");
    }
}
