<?php

namespace App\Http\Requests\Concerns;

use App\Services\CompanyContext;
use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rule;

trait ValidatesCompanyOwnership
{
    protected function currentCompanyId(): int
    {
        $company = app(CompanyContext::class)->current();
        abort_unless($company, 403, 'Company context diperlukan.');

        return $company->getKey();
    }

    protected function currentCompanyPropertyRule()
    {
        return Rule::exists('properties', 'id')
            ->where('company_id', $this->currentCompanyId())
            ->whereNull('deleted_at');
    }

    protected function currentCompanyBuildingRule(bool $matchInputProperty = false)
    {
        $companyId = $this->currentCompanyId();

        return Rule::exists('buildings', 'id')
            ->whereNull('deleted_at')
            ->when($matchInputProperty, fn ($rule) => $rule->where('property_id', $this->input('property_id')))
            ->where(fn (Builder $query) => $query->whereExists(fn (Builder $properties) => $properties
                ->selectRaw('1')
                ->from('properties')
                ->whereColumn('properties.id', 'buildings.property_id')
                ->where('properties.company_id', $companyId)
                ->whereNull('properties.deleted_at')));
    }

    protected function currentCompanyFloorRule(bool $matchInputBuilding = false)
    {
        $companyId = $this->currentCompanyId();

        return Rule::exists('floors', 'id')
            ->whereNull('deleted_at')
            ->when($matchInputBuilding, fn ($rule) => $rule->where('building_id', $this->input('building_id')))
            ->where(fn (Builder $query) => $query->whereExists(fn (Builder $buildings) => $buildings
                ->selectRaw('1')
                ->from('buildings')
                ->join('properties', 'properties.id', '=', 'buildings.property_id')
                ->whereColumn('buildings.id', 'floors.building_id')
                ->where('properties.company_id', $companyId)
                ->whereNull('buildings.deleted_at')
                ->whereNull('properties.deleted_at')));
    }

    protected function currentCompanyRoomTypeRule()
    {
        return Rule::exists('room_types', 'id')
            ->where('company_id', $this->currentCompanyId())
            ->whereNull('deleted_at');
    }

    protected function currentCompanyFacilityRule()
    {
        return Rule::exists('facilities', 'id')
            ->where('company_id', $this->currentCompanyId())
            ->whereNull('deleted_at');
    }

    protected function currentCompanyTenantRule()
    {
        return Rule::exists('tenants', 'id')->where('company_id', $this->currentCompanyId())->whereNull('deleted_at');
    }

    protected function currentCompanyProspectiveTenantRule(?string $propertyInput = null)
    {
        $companyId = $this->currentCompanyId();
        return Rule::exists('prospective_tenants', 'id')
            ->whereNull('deleted_at')
            ->when($propertyInput, fn ($rule) => $rule->where('property_id', $this->input($propertyInput)))
            ->where(fn (Builder $query) => $query->whereExists(fn (Builder $properties) => $properties
                ->selectRaw('1')->from('properties')
                ->whereColumn('properties.id', 'prospective_tenants.property_id')
                ->where('properties.company_id', $companyId)->whereNull('properties.deleted_at')));
    }

    protected function currentCompanyRoomRule(?string $propertyInput = null)
    {
        $companyId = $this->currentCompanyId();
        return Rule::exists('rooms', 'id')->whereNull('deleted_at')
            ->when($propertyInput, fn ($rule) => $rule->where('property_id', $this->input($propertyInput)))
            ->where(fn (Builder $query) => $query->whereExists(fn (Builder $properties) => $properties
                ->selectRaw('1')->from('properties')
                ->whereColumn('properties.id', 'rooms.property_id')
                ->where('properties.company_id', $companyId)->whereNull('properties.deleted_at')));
    }

    protected function currentCompanyReservationRule()
    {
        $companyId = $this->currentCompanyId();
        return Rule::exists('reservations', 'id')->whereNull('deleted_at')
            ->where(fn (Builder $query) => $query->whereExists(fn (Builder $properties) => $properties
                ->selectRaw('1')->from('properties')
                ->whereColumn('properties.id', 'reservations.property_id')
                ->where('properties.company_id', $companyId)->whereNull('properties.deleted_at')));
    }

    protected function currentCompanyContractRule()
    {
        $companyId = $this->currentCompanyId();
        return Rule::exists('rental_contracts', 'id')->whereNull('deleted_at')
            ->where(fn (Builder $query) => $query->whereExists(fn (Builder $properties) => $properties
                ->selectRaw('1')->from('properties')
                ->whereColumn('properties.id', 'rental_contracts.property_id')
                ->where('properties.company_id', $companyId)->whereNull('properties.deleted_at')));
    }

    protected function currentCompanyBillRule()
    {
        $companyId = $this->currentCompanyId();
        return Rule::exists('bills', 'id')->whereNull('deleted_at')->where(fn (Builder $query) => $query
            ->whereExists(fn (Builder $properties) => $properties->selectRaw('1')->from('properties')
                ->whereColumn('properties.id', 'bills.property_id')->where('properties.company_id', $companyId)->whereNull('properties.deleted_at')));
    }

    protected function currentCompanyPaymentMethodRule()
    {
        return Rule::exists('payment_methods', 'id')->where('company_id', $this->currentCompanyId())->whereNull('deleted_at');
    }

    protected function currentCompanyExpenseCategoryRule()
    {
        return Rule::exists('expense_categories', 'id')->where('company_id', $this->currentCompanyId())->whereNull('deleted_at');
    }

    protected function currentCompanyBillCategoryRule()
    {
        return Rule::exists('bill_categories', 'id')->where('company_id', $this->currentCompanyId())->whereNull('deleted_at');
    }

    protected function currentCompanyUserRule()
    {
        $companyId=$this->currentCompanyId();
        return Rule::exists('users','id')->where('is_active',true)->where(fn(Builder $query)=>$query->whereExists(fn(Builder $memberships)=>$memberships
            ->selectRaw('1')->from('company_users')->whereColumn('company_users.user_id','users.id')->where('company_users.company_id',$companyId)->where('company_users.status','active')));
    }
}
