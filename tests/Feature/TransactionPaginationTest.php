<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_long_lists_link_to_the_next_page(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 31) as $number) {
            Transaction::create([
                'type' => 'sale',
                'transaction_date' => '2026-12-22',
                'amount' => 10,
                'category' => "Sale number {$number}.",
                'payment_method' => 'Cash',
                'created_by' => $user->id,
            ]);
        }

        $this->actingAs($user)
            ->get(route('transactions.index', 'sale'))
            ->assertOk()
            ->assertSee('class="pagination"', false)
            ->assertDontSee('Sale number 1.');

        $this->get(route('transactions.index', ['type' => 'sale', 'page' => 2]))
            ->assertOk()
            ->assertSee('Sale number 1.');
    }
}
