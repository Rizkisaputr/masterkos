<?php
namespace App\Policies;
use App\Models\{ProspectiveTenant,User};
use App\Services\CompanyContext;
class ProspectiveTenantPolicy {
    public function __construct(private CompanyContext $context) {}
    public function viewAny(User $user): bool { return (bool) $this->context->current(); }
    public function view(User $user, ProspectiveTenant $record): bool { return $record->property()->where('company_id', $this->context->current()?->id)->exists(); }
    public function create(User $user): bool { return $this->viewAny($user); }
    public function update(User $user, ProspectiveTenant $record): bool { return $this->view($user, $record); }
    public function delete(User $user, ProspectiveTenant $record): bool { return $this->view($user, $record); }
}
