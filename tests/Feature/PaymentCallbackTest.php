<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentCallbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_midtrans_callback_rejects_an_invalid_signature(): void
    {
        config(['midtrans.server_key' => 'test-server-key']);

        $response = $this->postJson('/midtrans/callback', [
            'order_id' => 'TRX-1-1700000000',
            'status_code' => '200',
            'gross_amount' => '100000.00',
            'signature_key' => 'not-a-valid-signature',
            'transaction_status' => 'settlement',
            'transaction_id' => 'midtrans-test-123',
        ]);

        $response->assertUnauthorized();
    }
}
