<?php
namespace App\Policies;
use App\Models\{Expense,User}; use App\Services\CompanyContext;
class ExpensePolicy { public function __construct(private CompanyContext $c){} public function viewAny(User $u):bool{return(bool)$this->c->current();} public function view(User $u,Expense $r):bool{return $r->property()->where('company_id',$this->c->current()?->id)->exists();} public function create(User $u):bool{return $this->viewAny($u);} public function update(User $u,Expense $r):bool{return $this->view($u,$r);} public function delete(User $u,Expense $r):bool{return $this->view($u,$r);} public function approve(User $u,Expense $r):bool{return $this->view($u,$r);}}
