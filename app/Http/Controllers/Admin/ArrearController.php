<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Services\ArrearService;
use App\Services\PropertyService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ArrearController extends Controller
{
    public function __construct(private ArrearService $arrearService, private PropertyService $propertyService) {}

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'property_id']);

        return Inertia::render('Arrears/Index', [
            'arrears' => $this->arrearService->getAll($filters),
            'summary' => $this->arrearService->summary(),
            'filters' => $filters,
            'properties' => $this->propertyService->getActiveList(),
        ]);
    }
}
