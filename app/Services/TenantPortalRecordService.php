<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\MaintenanceRequest;
use App\Models\Payment;
use App\Models\RentalContract;
use App\Models\TenantDocument;

class TenantPortalRecordService
{
    public function __construct(private readonly TenantPortalContext $context) {}

    public function contract(int $id): RentalContract
    {
        return $this->tenant()->rentalContracts()->whereKey($id)->firstOrFail();
    }

    public function bill(int $id): Bill
    {
        return $this->tenant()->bills()->whereKey($id)->firstOrFail();
    }

    public function payment(int $id): Payment
    {
        return $this->tenant()->payments()->whereKey($id)->firstOrFail();
    }

    public function document(int $id): TenantDocument
    {
        return $this->tenant()->tenantDocuments()->whereKey($id)->firstOrFail();
    }

    public function maintenanceRequest(int $id): MaintenanceRequest
    {
        return $this->tenant()->maintenanceRequests()->whereKey($id)->firstOrFail();
    }

    private function tenant()
    {
        return $this->context->currentTenant() ?? abort(403);
    }
}
