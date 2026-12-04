<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Shift;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShiftFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function makeKasir(string $email = 'kasir@test.com'): User
    {
        return User::factory()->create([
            'email' => $email,
            'role' => 'kasir',
        ]);
    }

    private function makeProduct(int $stock = 10, float $price = 10000): Product
    {
        $category = Category::create(['name' => 'Umum']);

        return Product::create([
            'category_id' => $category->id,
            'name' => 'Produk Test',
            'sku' => 'SKU-' . uniqid(),
            'buy_price' => 5000,
            'sell_price' => $price,
            'stock' => $stock,
        ]);
    }

    public function test_kasir_can_open_shift(): void
    {
        $kasir = $this->makeKasir();

        $response = $this->actingAs($kasir)->post('/shifts/open', [
            'opening_cash' => 100000,
        ]);

        $response->assertRedirect(route('shifts.index'));
        $this->assertDatabaseHas('shifts', [
            'user_id' => $kasir->id,
            'opening_cash' => 100000.00,
            'closed_at' => null,
        ]);
    }

    public function test_kasir_cannot_open_second_active_shift(): void
    {
        $kasir = $this->makeKasir();
        Shift::create([
            'user_id' => $kasir->id,
            'opening_cash' => 50000,
            'opened_at' => now(),
        ]);

        $response = $this->actingAs($kasir)->post('/shifts/open', [
            'opening_cash' => 100000,
        ]);

        $response->assertRedirect(route('shifts.index'));
        $this->assertEquals(1, Shift::where('user_id', $kasir->id)->whereNull('closed_at')->count());
    }

    public function test_transaction_requires_active_shift(): void
    {
        $kasir = $this->makeKasir();
        $product = $this->makeProduct();

        $response = $this->actingAs($kasir)->postJson('/transactions', [
            'items' => [['product_id' => $product->id, 'qty' => 1]],
            'payment_method' => 'cash',
            'paid_amount' => 10000,
        ]);

        $response->assertStatus(422);
        $response->assertJson(['success' => false]);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_transaction_is_attached_to_active_shift(): void
    {
        $kasir = $this->makeKasir();
        $product = $this->makeProduct();
        $shift = Shift::create([
            'user_id' => $kasir->id,
            'opening_cash' => 50000,
            'opened_at' => now(),
        ]);

        $response = $this->actingAs($kasir)->postJson('/transactions', [
            'items' => [['product_id' => $product->id, 'qty' => 2]],
            'payment_method' => 'cash',
            'paid_amount' => 20000,
        ]);

        $response->assertOk();
        $response->assertJson(['success' => true]);

        $transaction = Transaction::first();
        $this->assertNotNull($transaction);
        $this->assertEquals($shift->id, $transaction->shift_id);
        $this->assertEquals($kasir->id, $transaction->user_id);
    }

    public function test_close_shift_calculates_expected_cash_and_difference(): void
    {
        $kasir = $this->makeKasir();
        $product = $this->makeProduct(20, 10000);
        $shift = Shift::create([
            'user_id' => $kasir->id,
            'opening_cash' => 100000,
            'opened_at' => now()->subHours(2),
        ]);

        $this->actingAs($kasir)->postJson('/transactions', [
            'items' => [['product_id' => $product->id, 'qty' => 2]],
            'payment_method' => 'cash',
            'paid_amount' => 20000,
        ])->assertOk();

        $this->actingAs($kasir)->postJson('/transactions', [
            'items' => [['product_id' => $product->id, 'qty' => 1]],
            'payment_method' => 'qris',
            'paid_amount' => 10000,
        ])->assertOk();

        $response = $this->actingAs($kasir)->post('/shifts/close', [
            'closing_cash' => 118000,
            'closing_note' => 'selisih kecil',
        ]);

        $response->assertRedirect(route('shifts.index'));
        $shift->refresh();
        $this->assertNotNull($shift->closed_at);
        $this->assertEquals(120000.00, (float) $shift->expected_cash);
        $this->assertEquals(-2000.00, (float) $shift->cash_difference);
        $this->assertEquals(30000.00, (float) $shift->total_sales);
        $this->assertEquals(20000.00, (float) $shift->cash_sales);
        $this->assertEquals(10000.00, (float) $shift->noncash_sales);
        $this->assertEquals(2, $shift->transaction_count);
    }

    public function test_shift_report_is_scoped_to_selected_shift(): void
    {
        $kasir = $this->makeKasir();
        $product = $this->makeProduct(20, 10000);

        $shift1 = Shift::create(['user_id' => $kasir->id, 'opening_cash' => 0, 'opened_at' => now()->subDay(), 'closed_at' => now()->subDay()->addHours(8)]);
        $shift2 = Shift::create(['user_id' => $kasir->id, 'opening_cash' => 0, 'opened_at' => now()]);

        Transaction::create(['user_id' => $kasir->id, 'shift_id' => $shift1->id, 'subtotal' => 10000, 'discount_amount' => 0, 'tax_amount' => 0, 'total' => 10000, 'payment_method' => 'cash', 'paid_amount' => 10000, 'change_amount' => 0]);
        Transaction::create(['user_id' => $kasir->id, 'shift_id' => $shift2->id, 'subtotal' => 20000, 'discount_amount' => 0, 'tax_amount' => 0, 'total' => 20000, 'payment_method' => 'cash', 'paid_amount' => 20000, 'change_amount' => 0]);

        $response = $this->actingAs($kasir)->get(route('shifts.report', ['shift_id' => $shift1->id]));

        $response->assertOk();
        $response->assertViewHas('shift', fn ($shift) => $shift->id === $shift1->id);
        $response->assertViewHas('transactions', fn ($transactions) => $transactions->count() === 1 && $transactions->first()->id !== null);
    }

    public function test_kasir_cannot_view_other_users_shift_report(): void
    {
        $kasirA = $this->makeKasir('a@test.com');
        $kasirB = $this->makeKasir('b@test.com');
        $shiftB = Shift::create(['user_id' => $kasirB->id, 'opening_cash' => 0, 'opened_at' => now(), 'closed_at' => now()]);

        $response = $this->actingAs($kasirA)->get(route('shifts.report', ['shift_id' => $shiftB->id]));

        $response->assertOk();
        $response->assertViewHas('shift', fn ($shift) => $shift === null || $shift->id !== $shiftB->id);
    }
}
