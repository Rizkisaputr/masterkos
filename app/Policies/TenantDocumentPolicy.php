<?php

namespace App\Policies;

use App\Models\TenantDocument;
use App\Models\User;
use App\Services\CompanyContext;
use App\Services\TenantPortalContext;

class TenantDocumentPolicy
{
    public function __construct(private CompanyContext $companyContext) {}

    public function viewAny(User $user): bool { return (bool) $this->companyContext->current(); }
    public function view(User $user, TenantDocument $document): bool { return $document->tenant()->where('company_id', $this->companyContext->current()?->id)->exists(); }
    public function download(User $user, TenantDocument $document): bool { return $this->view($user, $document); }
    public function create(User $user): bool { return $this->viewAny($user); }
    public function update(User $user, TenantDocument $document): bool { return $this->view($user, $document); }
    public function delete(User $user, TenantDocument $document): bool { return $this->view($user, $document); }

    public function viewPortal(User $user, TenantDocument $document): bool
    {
        $tenant = app(TenantPortalContext::class)->currentTenant();

        return $tenant?->user_id === $user->id && $document->tenant_id === $tenant->id;
    }
}
