<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TenantDocumentTest extends TestCase
{
    use RefreshDatabase, \Tests\Concerns\SetsCompanyContext;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $this->actingAsCompanySuperAdmin();
    }

    public function test_tenant_document_can_be_created(): void
    {
        Storage::fake('local');
        $tenant = Tenant::factory()->create();

        $response = $this->post(route('tenant-documents.store'), [
            'tenant_id' => $tenant->id,
            'document_type' => 'identity_card',
            'document_number' => '1234567890',
            'file' => UploadedFile::fake()->create('ktp.pdf', 100),
            'expired_at' => '2025-12-31',
            'notes' => 'KTP penghuni',
        ]);

        $response->assertRedirect(route('tenant-documents.index'));
        $this->assertDatabaseCount('tenant_documents', 1);
        $this->assertDatabaseHas('tenant_documents', [
            'tenant_id' => $tenant->id,
            'document_type' => 'identity_card',
            'document_number' => '1234567890',
        ]);
    }

    public function test_tenant_document_list_is_displayed(): void
    {
        TenantDocument::factory()->count(3)->create();

        $response = $this->get(route('tenant-documents.index'));

        $response->assertSuccessful();
        $response->assertInertia(function ($page) {
            $page->component('Tenants/Documents/Index')
                ->has('documents.data', 3);
        });
    }

    public function test_identity_card_type_is_rendered_as_ktp_in_list_and_detail(): void
    {
        $document = TenantDocument::factory()->create(['document_type' => 'identity_card']);

        $this->get(route('tenant-documents.index'))
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page
                ->where('documents.data.0.document_type', 'identity_card')
                ->where('documents.data.0.document_type_label', 'KTP'));

        $this->get(route('tenant-documents.show', $document->id))
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page
                ->where('document.document_type', 'identity_card')
                ->where('document.document_type_label', 'KTP'));
    }

    public function test_tenant_document_detail_is_displayed(): void
    {
        $document = TenantDocument::factory()->create();

        $response = $this->get(route('tenant-documents.show', $document->id));

        $response->assertSuccessful();
        $response->assertInertia(function ($page) {
            $page->component('Tenants/Documents/Show')
                ->has('document');
        });
    }

    public function test_tenant_document_can_be_updated(): void
    {
        Storage::fake('local');
        $document = TenantDocument::factory()->create();

        $response = $this->put(route('tenant-documents.update', $document->id), [
            'tenant_id' => $document->tenant_id,
            'document_type' => 'tax_number',
            'document_number' => '0987654321',
            'file' => UploadedFile::fake()->create('npwp.pdf', 100),
            'expired_at' => '2026-12-31',
            'notes' => 'NPWP diperbarui',
        ]);

        $response->assertRedirect(route('tenant-documents.index'));
        $this->assertDatabaseHas('tenant_documents', [
            'id' => $document->id,
            'document_type' => 'tax_number',
            'document_number' => '0987654321',
            'notes' => 'NPWP diperbarui',
        ]);
    }

    public function test_tenant_document_can_be_deleted(): void
    {
        Storage::fake('public');
        $document = TenantDocument::factory()->create();

        $response = $this->delete(route('tenant-documents.destroy', $document->id));

        $response->assertRedirect();
        $this->assertSoftDeleted('tenant_documents', ['id' => $document->id]);
    }

    public function test_tenant_document_search_works(): void
    {
        TenantDocument::factory()->create(['document_type' => 'identity_card']);
        TenantDocument::factory()->create(['document_type' => 'tax_number']);

        $response = $this->get(route('tenant-documents.index', ['search' => 'identity_card']));

        $response->assertSuccessful();
        $response->assertInertia(function ($page) {
            $page->component('Tenants/Documents/Index')
                ->has('documents.data', 1);
        });
    }
}
