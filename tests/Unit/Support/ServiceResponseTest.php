<?php

namespace Tests\Unit\Support;

use App\Support\ServiceResponse;
use PHPUnit\Framework\TestCase;

class ServiceResponseTest extends TestCase
{
    public function test_success_carries_data_message_and_meta(): void
    {
        $response = ServiceResponse::success(['id' => 1], 'Saved', ['count' => 1]);

        $this->assertTrue($response->succeeded());
        $this->assertFalse($response->failed());
        $this->assertSame(['id' => 1], $response->data);
        $this->assertSame('Saved', $response->message);
        $this->assertSame(['count' => 1], $response->meta);
    }

    public function test_error_carries_message_and_errors(): void
    {
        $response = ServiceResponse::error('Nope', ['field' => 'bad']);

        $this->assertTrue($response->failed());
        $this->assertNull($response->data);
        $this->assertSame('Nope', $response->message);
        $this->assertSame(['field' => 'bad'], $response->errors);
        $this->assertSame([
            'success' => false,
            'message' => 'Nope',
            'data' => null,
            'errors' => ['field' => 'bad'],
            'meta' => [],
        ], $response->toArray());
    }
}
