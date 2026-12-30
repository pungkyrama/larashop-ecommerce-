<?php

use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    Queue::fake();
    Storage::fake('public');
    Storage::fake('local');

    $this->customer = User::factory()->customer()->create();
    $this->order = placeOrder($this->customer, Product::factory()->create(['stock' => 10]));
    $this->proofUrl = "/api/v1/orders/{$this->order->id}/payment/proof";
});

function sendProof($test, array $overrides = [])
{
    return $test->actingAs($test->customer, 'sanctum')
        ->postJson("/api/v1/orders/{$test->order->id}/payment", [
            'bank_name' => 'BCA',
            'account_name' => 'Budi Santoso',
            'proof' => UploadedFile::fake()->image('transfer.jpg'),
            ...$overrides,
        ]);
}

it('stores the proof on the private disk and does not expose its location', function () {
    $response = sendProof($this)->assertOk()->assertJsonPath('data.payment.has_proof', true);

    $path = $this->order->payment()->value('proof');

    Storage::disk('local')->assertExists($path);
    Storage::disk('public')->assertMissing($path);
    expect($response->getContent())->not->toContain(basename($path));
    $this->get("/storage/{$path}")->assertForbidden();
});

it('lets the owner and the shop team open the proof without shared caching', function () {
    sendProof($this)->assertOk();

    $response = $this->actingAs($this->customer, 'sanctum')->get($this->proofUrl)->assertOk();
    expect($response->headers->get('Cache-Control'))->toContain('no-store')->toContain('private')
        ->and($response->headers->get('Content-Type'))->toBe('image/jpeg');

    foreach (['admin', 'staff'] as $role) {
        $this->actingAs(User::factory()->{$role}()->create(), 'web')
            ->get(route('admin.orders.payment.proof', $this->order))
            ->assertOk();
    }
});

it('forbids other customers from opening the proof', function () {
    sendProof($this)->assertOk();
    $other = User::factory()->customer()->create();

    $this->actingAs($other, 'sanctum')->getJson($this->proofUrl)->assertForbidden();
    $this->actingAs($other, 'web')->get(route('admin.orders.payment.proof', $this->order))->assertForbidden();
});

it('returns 401 to guests who open the proof', function () {
    $this->getJson($this->proofUrl)->assertUnauthorized();
    $this->get(route('admin.orders.payment.proof', $this->order))->assertRedirect(route('login'));
});

it('returns 404 when no proof was uploaded', function () {
    $this->actingAs($this->customer, 'sanctum')->getJson($this->proofUrl)->assertNotFound();
});

it('replaces the old proof only after the new one is accepted', function () {
    sendProof($this)->assertOk();
    $old = $this->order->payment()->value('proof');

    sendProof($this, ['proof' => UploadedFile::fake()->create('bukti.pdf', 20, 'application/pdf')])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('proof');
    Storage::disk('local')->assertExists($old);

    sendProof($this)->assertOk();
    $new = $this->order->payment()->value('proof');

    expect($new)->not->toBe($old);
    Storage::disk('local')->assertMissing($old);
    Storage::disk('local')->assertExists($new);
});

it('shows the rejection reason and the new deadline until a new proof is sent', function () {
    $this->freezeSecond();
    config(['shop.payment_deadline_minutes' => 60]);
    sendProof($this)->assertOk()->assertJsonPath('data.payment_deadline', null);

    app(OrderService::class)->rejectPayment($this->order, User::factory()->admin()->create(), 'Nominal tidak terbaca');

    $this->actingAs($this->customer, 'sanctum')
        ->getJson("/api/v1/orders/{$this->order->id}")
        ->assertOk()
        ->assertJsonPath('data.payment.status', 'rejected')
        ->assertJsonPath('data.payment.rejection_reason', 'Nominal tidak terbaca')
        ->assertJsonPath('data.payment_deadline', now()->addMinutes(60)->toJSON());

    sendProof($this)
        ->assertOk()
        ->assertJsonPath('data.payment.status', 'pending')
        ->assertJsonPath('data.payment.rejection_reason', null);
});
