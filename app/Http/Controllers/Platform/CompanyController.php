<?php

namespace App\Http\Controllers\Platform;

use App\Enums\CompanyStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\StoreCompanyRequest;
use App\Models\Company;
use App\Services\PlatformCompanyService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CompanyController extends Controller
{
    public function __construct(private readonly PlatformCompanyService $companies) {}

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status', 'plan_id']);
        return Inertia::render('Platform/Companies/Index', [
            'companies' => $this->companies->paginate($filters, $request->integer('per_page', 20)),
            'filters' => $filters,
            'plans' => $this->companies->activePlans(),
            'statuses' => collect(CompanyStatus::cases())->map(fn ($status) => ['value' => $status->value, 'label' => ucfirst($status->value)]),
        ]);
    }

    public function show(Company $company): Response
    {
        return Inertia::render('Platform/Companies/Show', [
            ...$this->companies->detail($company),
            'plans' => $this->companies->activePlans(),
            'availableUsers' => $this->companies->availableUsers($company),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Platform/Companies/Create', [
            'plans' => $this->companies->activePlans(),
            'users' => $this->companies->activeUsers(),
            'statuses' => collect(CompanyStatus::cases())->map(fn ($status) => ['value' => $status->value, 'label' => ucfirst($status->value)]),
        ]);
    }

    public function store(StoreCompanyRequest $request): RedirectResponse
    {
        $company = $this->companies->create($request->validated(), $request->user());

        return redirect()->route('platform.companies.show', $company)->with('success', 'Company berhasil ditambahkan.');
    }
}
