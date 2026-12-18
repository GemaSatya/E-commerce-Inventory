<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class ApiExceptionHandlingTest extends TestCase
{
    public function test_api_not_found_response_is_json_without_accept_header(): void
    {
        $this->get('/api/no-such-endpoint')
            ->assertNotFound()
            ->assertHeader('content-type', 'application/json')
            ->assertExactJson([
                'success' => false,
                'message' => 'Endpoint yang diminta tidak ditemukan.',
                'data' => null,
            ]);
    }

    public function test_model_not_found_is_returned_as_api_json_404(): void
    {
        Route::get('/api/test/model-not-found', function () {
            throw (new ModelNotFoundException)
                ->setModel(Product::class, [999999]);
        });

        $this->get('/api/test/model-not-found')
            ->assertNotFound()
            ->assertJsonPath('message', 'Data yang diminta tidak ditemukan.');
    }

    public function test_authentication_and_authorization_errors_use_expected_status_codes(): void
    {
        Route::get('/api/test/unauthenticated', function () {
            throw new AuthenticationException;
        });

        Route::get('/api/test/forbidden', function () {
            throw new AuthorizationException;
        });

        $this->get('/api/test/unauthenticated')
            ->assertUnauthorized()
            ->assertJsonPath('success', false);

        $this->get('/api/test/forbidden')
            ->assertForbidden()
            ->assertJsonPath('success', false);
    }

    public function test_validation_exception_is_returned_as_api_json_422(): void
    {
        Route::get('/api/test/validation', function () {
            throw ValidationException::withMessages([
                'name' => ['Nama wajib diisi.'],
            ]);
        });

        $this->get('/api/test/validation')
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('errors.name.0', 'Nama wajib diisi.');
    }

    public function test_unexpected_api_error_hides_detail_when_debug_is_disabled(): void
    {
        config(['app.debug' => false]);

        Route::get('/api/test/unexpected', function () {
            throw new RuntimeException('internal detail');
        });

        $this->get('/api/test/unexpected')
            ->assertInternalServerError()
            ->assertJsonMissingPath('detail')
            ->assertJsonPath('message', 'Terjadi kesalahan pada server.');
    }

    public function test_unexpected_api_error_includes_detail_when_debug_is_enabled(): void
    {
        config(['app.debug' => true]);

        Route::get('/api/test/unexpected-debug', function () {
            throw new RuntimeException('debug detail');
        });

        $this->get('/api/test/unexpected-debug')
            ->assertInternalServerError()
            ->assertJsonPath('detail', 'debug detail');
    }
}
