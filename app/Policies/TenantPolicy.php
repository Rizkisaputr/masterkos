<?php
namespace App\Policies;
use App\Models\{Tenant,User}; use App\Services\CompanyContext;
class TenantPolicy {
 public function __construct(private CompanyContext $context) {} public function viewAny(User $u): bool{return(bool)$this->context->current();}
 public function view(User $u,Tenant $r):bool{return $r->company_id===$this->context->current()?->id;} public function create(User $u):bool{return $this->viewAny($u);}
 public function update(User $u,Tenant $r):bool{return $this->view($u,$r);} public function delete(User $u,Tenant $r):bool{return $this->view($u,$r);}
 public function viewPortal(User $u,Tenant $r):bool{return $r->user_id===$u->id && $r->id===app(\App\Services\TenantPortalContext::class)->currentTenant()?->id;}
}
