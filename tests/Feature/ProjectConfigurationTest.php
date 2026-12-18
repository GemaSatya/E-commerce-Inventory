<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProjectConfigurationTest extends TestCase
{
    public function test_feature_tests_run_on_isolated_sqlite_memory_and_jakarta_timezone(): void
    {
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
    }

    public function test_swagger_ui_and_generated_openapi_document_are_available(): void
    {
        $this->get('/api/documentation')
            ->assertOk()
            ->assertSee('swagger-ui');

        $this->get('/docs')
            ->assertOk()
            ->assertJsonPath('info.title', 'E-commerce Inventory API')
            ->assertJsonStructure([
                'paths' => [
                    '/products',
                    '/products/search',
                    '/products/update-stock',
                    '/inventory/value',
                ],
            ]);
    }
}
