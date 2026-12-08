<?php

namespace Tests\Unit\Support;

use App\Support\BaseService;
use App\Support\ServiceResponse;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tests\TestCase;

class BaseServiceTest extends TestCase
{
    private function service(): object
    {
        return new class extends BaseService {
            public function run(callable $callback, array $handlers = []): ServiceResponse
            {
                return $this->execute($callback, 'Default failure', ['ctx' => 1], $handlers, 'Done');
            }

            public function runNotFound(callable $callback): ServiceResponse
            {
                return $this->execute($callback, 'Default failure', [], $this->notFound('Missing'));
            }
        };
    }

    public function test_plain_values_are_wrapped_in_a_success(): void
    {
        $response = $this->service()->run(fn () => 42);

        $this->assertTrue($response->succeeded());
        $this->assertSame(42, $response->data);
        $this->assertSame('Done', $response->message);
    }

    public function test_a_returned_service_response_is_passed_through(): void
    {
        $response = $this->service()->run(fn () => ServiceResponse::error('Custom'));

        $this->assertTrue($response->failed());
        $this->assertSame('Custom', $response->message);
    }

    public function test_exceptions_are_logged_and_returned_as_the_default_error(): void
    {
        Log::shouldReceive('error')->once()->withArgs(fn ($message) => $message === 'Default failure');

        $response = $this->service()->run(fn () => throw new RuntimeException('boom'));

        $this->assertTrue($response->failed());
        $this->assertSame('Default failure', $response->message);
    }

    public function test_handlers_take_precedence_over_the_default_error(): void
    {
        $response = $this->service()->runNotFound(fn () => throw new ModelNotFoundException());

        $this->assertTrue($response->failed());
        $this->assertSame('Missing', $response->message);
    }
}
