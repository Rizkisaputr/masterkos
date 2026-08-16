<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MeterReading\StoreMeterReadingRequest;
use App\Http\Requests\MeterReading\UpdateMeterReadingRequest;
use App\Models\Property;
use App\Models\Room;
use App\Models\Tenant;
use App\Services\MeterReadingService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class MeterReadingController extends Controller
{
    public function __construct(private MeterReadingService $service) {}

    public function index(Request $request)
    {
        $filters = $request->only(['search', 'reading_type']);
        return Inertia::render('MeterReadings/Index', ['readings' => $this->service->getAll($filters), 'filters' => $filters]);
    }

    public function create() { return Inertia::render('MeterReadings/Create', $this->options()); }
    public function store(StoreMeterReadingRequest $request) { $this->service->create($request->validated()); return redirect()->route('meter-readings.index')->with('success', 'Data berhasil ditambahkan'); }
    public function show(int $id) { return Inertia::render('MeterReadings/Show', ['reading' => $this->service->findById($id)]); }
    public function edit(int $id) { return Inertia::render('MeterReadings/Edit', ['reading' => $this->service->findById($id), ...$this->options()]); }
    public function update(UpdateMeterReadingRequest $request, int $id) { $this->service->update($id, $request->validated()); return redirect()->route('meter-readings.index')->with('success', 'Data berhasil diperbarui'); }
    public function destroy(int $id) { $this->service->delete($id); return back()->with('success', 'Data berhasil dihapus'); }

    private function options(): array
    {
        return [
            'properties' => Property::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'rooms' => Room::where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']),
            'tenants' => Tenant::orderBy('name')->get(['id', 'name']),
        ];
    }
}
