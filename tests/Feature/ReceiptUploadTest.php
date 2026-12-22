<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ReceiptUploadTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['sale'])]
    #[TestWith(['expense'])]
    public function test_camera_is_offered_and_a_photo_is_saved(string $type): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        $this->get(route('transactions.index', $type))->assertOk()->assertSee('data-receipt-camera', false);

        $this->post(route('transactions.store'), [
            'type' => $type,
            'transaction_date' => '2026-12-22',
            'amount' => '50.00',
            'category' => 'Other',
            'payment_method' => 'Cash',
            'receipt' => UploadedFile::fake()->image('receipt-1.jpg'),
        ])->assertSessionHasNoErrors();

        $transaction = Transaction::sole();
        $this->assertSame('receipt-1.jpg', $transaction->receipt_original_name);
        Storage::disk('local')->assertExists($transaction->receipt_path);
        Storage::disk('public')->assertMissing($transaction->receipt_path);
    }

    public function test_transfers_keep_the_plain_file_upload(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('transactions.index', 'transfer'))
            ->assertOk()
            ->assertSee('name="receipt"', false)
            ->assertDontSee('data-receipt-camera', false);
    }
}
