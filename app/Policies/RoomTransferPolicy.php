<?php
namespace App\Policies;
use App\Models\{RoomTransfer,User}; use App\Services\CompanyContext;
class RoomTransferPolicy { public function __construct(private CompanyContext $c){} public function viewAny(User $u):bool{return(bool)$this->c->current();} public function view(User $u,RoomTransfer $r):bool{return $r->rentalContract()->whereHas('property',fn($q)=>$q->where('company_id',$this->c->current()?->id))->exists();} public function create(User $u):bool{return $this->viewAny($u);} public function update(User $u,RoomTransfer $r):bool{return $this->view($u,$r);} public function delete(User $u,RoomTransfer $r):bool{return $this->view($u,$r);} public function approve(User $u,RoomTransfer $r):bool{return $this->view($u,$r);}}
