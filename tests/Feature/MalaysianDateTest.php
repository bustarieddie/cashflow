<?php

namespace Tests\Feature;

use App\Models\DailyBalance;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class MalaysianDateTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        // 7:30 AM on 1 January in Malaysia, while UTC is still on 31 December.
        $this->travelTo(Carbon::parse('2026-12-31 23:30:00', 'UTC'));
        $this->user = User::factory()->create(['role' => 'admin', 'last_login_at' => now()]);
        $this->actingAs($this->user);
    }

    private function createSale(string $date, string $category): void
    {
        Transaction::create([
            'type' => 'sale',
            'transaction_date' => $date,
            'amount' => 10,
            'category' => $category,
            'payment_method' => 'Cash',
            'created_by' => $this->user->id,
        ]);
    }

    #[TestWith(['sale'])]
    #[TestWith(['expense'])]
    #[TestWith(['transfer'])]
    public function test_the_entry_form_defaults_to_the_malaysian_date(string $type): void
    {
        $this->get(route('transactions.index', $type))
            ->assertSee('name="transaction_date" value="2027-01-01"', false);
    }

    #[TestWith(['today', false])]
    #[TestWith(['week', true])]
    #[TestWith(['month', false])]
    public function test_dashboard_periods_follow_the_malaysian_date(string $period, bool $includesYesterday): void
    {
        $this->createSale('2027-01-01', 'New year sale');
        $this->createSale('2026-12-31', 'Old year sale');

        $response = $this->get(route('dashboard', ['period' => $period]))->assertSee('New year sale');

        $includesYesterday
            ? $response->assertSee('Old year sale')
            : $response->assertDontSee('Old year sale');
    }

    public function test_the_cash_drawer_uses_the_malaysian_date(): void
    {
        foreach (['2026-12-31' => 111, '2027-01-01' => 222] as $date => $opening) {
            DailyBalance::create(['balance_date' => $date, 'opening_balance' => $opening, 'updated_by' => $this->user->id]);
        }

        $this->get(route('dashboard'))
            ->assertSee('name="balance_date" value="2027-01-01"', false)
            ->assertSee('Opening RM 222.00');
    }

    public function test_last_login_is_shown_in_malaysian_time(): void
    {
        $this->get(route('users.index'))->assertSee('01 Jan 2027 07:30');
    }
}
