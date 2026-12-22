<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReceiptPrivacyTest extends TestCase
{
    use RefreshDatabase;

    private const PATH = 'receipts/2026-12-22/receipt.jpg';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    private function createTransaction(User $creator): Transaction
    {
        Storage::disk('local')->put(self::PATH, 'photo');

        return Transaction::create([
            'type' => 'expense',
            'transaction_date' => '2026-12-22',
            'amount' => 50,
            'category' => 'Other',
            'payment_method' => 'Cash',
            'receipt_path' => self::PATH,
            'receipt_original_name' => 'receipt.jpg',
            'created_by' => $creator->id,
        ]);
    }

    public function test_guests_must_log_in_to_view_a_receipt(): void
    {
        $transaction = $this->createTransaction(User::factory()->create());

        $this->get(route('transactions.receipt', $transaction))->assertRedirect(route('login'));
    }

    public function test_logged_in_users_can_view_a_receipt(): void
    {
        $user = User::factory()->create();
        $transaction = $this->createTransaction($user);

        $this->actingAs($user)
            ->get(route('transactions.index', 'expense'))
            ->assertSee(route('transactions.receipt', $transaction), false);

        $response = $this->get(route('transactions.receipt', $transaction))->assertOk();
        $this->assertSame('photo', $response->streamedContent());
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_a_missing_receipt_returns_not_found(): void
    {
        $user = User::factory()->create();
        $transaction = $this->createTransaction($user);
        Storage::disk('local')->delete(self::PATH);

        $this->actingAs($user)->get(route('transactions.receipt', $transaction))->assertNotFound();
    }

    public function test_deleting_a_transaction_deletes_its_receipt(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        $transaction = $this->createTransaction($manager);

        $this->actingAs($manager)->delete(route('transactions.destroy', $transaction))->assertRedirect();

        $this->assertModelMissing($transaction);
        Storage::disk('local')->assertMissing(self::PATH);
    }

    public function test_staff_cannot_delete_a_transaction_or_its_receipt(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $transaction = $this->createTransaction($staff);

        $this->actingAs($staff)->delete(route('transactions.destroy', $transaction))->assertForbidden();

        Storage::disk('local')->assertExists(self::PATH);
    }

    public function test_migration_moves_existing_public_receipts_to_private_storage(): void
    {
        Storage::disk('public')->put(self::PATH, 'old photo');
        Storage::disk('public')->put('other/file.txt', 'untouched');

        (require database_path('migrations/2026_12_22_000100_move_receipts_to_private_storage.php'))->up();

        $this->assertSame('old photo', Storage::disk('local')->get(self::PATH));
        Storage::disk('public')->assertMissing(self::PATH);
        Storage::disk('public')->assertExists('other/file.txt');
    }
}
