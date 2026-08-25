<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\BoardingRule\StoreBoardingRuleRequest;
use App\Http\Requests\BoardingRule\UpdateBoardingRuleRequest;
use App\Models\Property;
use App\Services\BoardingRuleService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BoardingRuleController extends Controller
{
    public function __construct(private BoardingRuleService $service) {}
    public function index(Request $request) { $filters = $request->only(['search', 'property_id', 'is_active']); return Inertia::render('BoardingRules/Index', ['rules' => $this->service->getAll($filters), 'filters' => $filters, 'properties' => $this->properties()]); }
    public function create() { return Inertia::render('BoardingRules/Create', ['properties' => $this->properties()]); }
    public function store(StoreBoardingRuleRequest $request) { $this->service->create($request->validated()); return redirect()->route('boarding-rules.index')->with('success', 'Data berhasil ditambahkan'); }
    public function show(int $id) { return Inertia::render('BoardingRules/Show', ['rule' => $this->service->findById($id)]); }
    public function edit(int $id) { return Inertia::render('BoardingRules/Edit', ['rule' => $this->service->findById($id), 'properties' => $this->properties()]); }
    public function update(UpdateBoardingRuleRequest $request, int $id) { $this->service->update($id, $request->validated()); return redirect()->route('boarding-rules.index')->with('success', 'Data berhasil diperbarui'); }
    public function destroy(int $id) { $this->service->delete($id); return back()->with('success', 'Data berhasil dihapus'); }
    private function properties() { return Property::where('company_id', app(\App\Services\CompanyContext::class)->current()?->id ?? abort(403))->orderBy('name')->get(['id', 'name']); }
}
