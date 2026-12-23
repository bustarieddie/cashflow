<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class TransactionTimestampTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['sale', 'sale'])]
    #[TestWith(['expense', 'expense'])]
    #[TestWith(['transfer_out', 'transfer'])]
    public function test_the_recorded_time_is_shown_in_malaysian_time(string $type, string $page): void
    {
        $this->travelTo('2026-12-22 17:30:00');

        $this->actingAs(User::factory()->create())->post(route('transactions.store'), [
            'type' => $type,
            'transaction_date' => '2026-12-22',
            'amount' => '50.00',
            'category' => 'Other',
            'payment_method' => 'Cash',
            'created_at' => '2020-01-01 00:00:00',
        ])->assertSessionHasNoErrors();

        $this->get(route('transactions.index', $page))->assertOk()->assertSee("23 Dec 2026, 1:30\u{00A0}AM");
        $this->get(route('dashboard'))->assertOk()->assertSee("23 Dec 2026, 1:30\u{00A0}AM");
    }
}
