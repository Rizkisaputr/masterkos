<?php
namespace App\Policies;
use App\Models\{Deposit,User}; use App\Services\CompanyContext;
class DepositPolicy { public function __construct(private CompanyContext $c){} public function viewAny(User $u):bool{return(bool)$this->c->current();} public function view(User $u,Deposit $r):bool{return $r->rentalContract()->whereHas('property',fn($q)=>$q->where('company_id',$this->c->current()?->id))->exists();} public function create(User $u):bool{return $this->viewAny($u);} public function update(User $u,Deposit $r):bool{return $this->view($u,$r);} public function delete(User $u,Deposit $r):bool{return $this->view($u,$r);} public function refund(User $u,Deposit $r):bool{return $this->view($u,$r);}}
