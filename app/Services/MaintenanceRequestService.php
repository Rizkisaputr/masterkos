<?php

namespace App\Services;

use App\Models\MaintenanceRequest;
use App\Notifications\MaintenanceStatusNotification;
use Illuminate\Support\Facades\DB;

class MaintenanceRequestService
{
    public function __construct(private readonly CompanyContext $companyContext){}
    private function query(){ $id=$this->companyContext->current()?->id??abort(403); return MaintenanceRequest::query()->whereHas('property',fn($q)=>$q->where('company_id',$id)); }
    public function getAll(array $filters = [], int $perPage = 15)
    {
        return $this->query()
            ->with(['property', 'room', 'tenant', 'assignedTo', 'createdBy'])
            ->when($filters['search'] ?? null, fn($q, $s) => $q->where(function($q) use ($s) {
                $q->where('request_number', 'like', "%{$s}%")
                  ->orWhere('title', 'like', "%{$s}%");
            }))
            ->when($filters['status'] ?? null, fn($q, $v) => $q->where('status', $v))
            ->when($filters['priority'] ?? null, fn($q, $v) => $q->where('priority', $v))
            ->when($filters['property_id'] ?? null, fn($q, $v) => $q->where('property_id', $v))
            ->when($filters['sort_field'] ?? null, fn($q, $f) => $q->orderBy($f, $filters['sort_direction'] ?? 'asc'))
            ->latest()
            ->paginate($perPage);
    }

    public function findById(int $id): MaintenanceRequest
    {
        return $this->query()->with(['property', 'room', 'tenant', 'assignedTo', 'createdBy', 'maintenanceAttachments'])->findOrFail($id);
    }

    public function create(array $data): MaintenanceRequest
    {
        return DB::transaction(function () use ($data) {
            $this->validateOwnership($data);
            $data['request_number'] = $data['request_number'] ?? 'MTN-' . strtoupper(uniqid());
            $data['reported_at'] = $data['reported_at'] ?? now();
            return MaintenanceRequest::create($data);
        });
    }

    public function update(int $id, array $data): MaintenanceRequest
    {
        return DB::transaction(function () use ($id, $data) {
            $request = $this->query()->findOrFail($id); $this->validateOwnership($data);
            $oldStatus = $request->status;
            $request->update($data);
            $request = $request->fresh();

            // Notify if status changed
            if ($oldStatus !== $request->status) {
                $companyId=$this->companyContext->current()?->id??abort(403);
                $users = \App\Models\User::where('is_active',true)->whereHas('companies',fn($q)=>$q->where('companies.id',$companyId)->where('company_users.status','active'))->get();
                foreach ($users as $user) {
                    $user->notify(new MaintenanceStatusNotification($request));
                }

                // Notify the tenant who reported
                if ($request->tenant?->user) {
                    $request->tenant->user->notify(new MaintenanceStatusNotification($request));
                }
            }

            return $request;
        });
    }

    public function delete(int $id): void
    {
        $this->query()->findOrFail($id)->delete();
    }

    public function getStats(): array
    {
        return [
            'total' => $this->query()->count(),
            'open' => $this->query()->whereIn('status', ['reported', 'scheduled', 'in_progress', 'waiting_material'])->count(),
            'completed' => $this->query()->where('status', 'completed')->count(),
            'urgent' => $this->query()->where('priority', 'urgent')->whereIn('status', ['reported', 'scheduled', 'in_progress', 'waiting_material'])->count(),
        ];
    }
    public function getOptions():array { $id=$this->companyContext->current()?->id??abort(403); return ['properties'=>\App\Models\Property::where('company_id',$id)->get(['id','name']),'rooms'=>\App\Models\Room::whereHas('property',fn($q)=>$q->where('company_id',$id))->get(['id','property_id','name']),'tenants'=>\App\Models\Tenant::where('company_id',$id)->get(['id','name']),'staff'=>\App\Models\User::where('is_active',true)->whereHas('companies',fn($q)=>$q->where('companies.id',$id)->where('company_users.status','active'))->get(['id','name'])]; }
    private function validateOwnership(array $data):void { $id=$this->companyContext->current()?->id??abort(403); \App\Models\Property::where('company_id',$id)->findOrFail($data['property_id']); if(!empty($data['room_id'])) \App\Models\Room::where('property_id',$data['property_id'])->findOrFail($data['room_id']); if(!empty($data['tenant_id'])) \App\Models\Tenant::where('company_id',$id)->findOrFail($data['tenant_id']); if(!empty($data['assigned_to'])&&!\App\Models\CompanyUser::where('company_id',$id)->where('user_id',$data['assigned_to'])->where('status','active')->exists()) throw \Illuminate\Validation\ValidationException::withMessages(['assigned_to'=>'Petugas tidak memiliki membership aktif pada Company.']); }
}
