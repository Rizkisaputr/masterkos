<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Announcement\StoreAnnouncementRequest;
use App\Http\Requests\Announcement\UpdateAnnouncementRequest;
use App\Models\Property;
use App\Services\AnnouncementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AnnouncementController extends Controller
{
    public function __construct(private AnnouncementService $announcementService) {}

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'target_type', 'is_active', 'sort_field', 'sort_direction']);
        return Inertia::render('Announcements/Index', [
            'announcements' => $this->announcementService->getAll($filters),
            'filters' => $filters,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Announcements/Create', [
            'properties' => Property::select('id', 'name')->get(),
        ]);
    }

    public function store(StoreAnnouncementRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = $request->user()->id;
        $this->announcementService->create($data);
        return redirect()->route('announcements.index')->with('success', 'Pengumuman berhasil dibuat.');
    }

    public function show(int $id): Response
    {
        return Inertia::render('Announcements/Show', [
            'announcement' => $this->announcementService->findById($id),
        ]);
    }

    public function edit(int $id): Response
    {
        $announcement = $this->announcementService->findById($id);
        return Inertia::render('Announcements/Edit', [
            'announcement' => $announcement,
            'properties' => Property::select('id', 'name')->get(),
        ]);
    }

    public function update(UpdateAnnouncementRequest $request, int $id): RedirectResponse
    {
        $this->announcementService->update($id, $request->validated());
        return redirect()->route('announcements.index')->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->announcementService->delete($id);
        return redirect()->back()->with('success', 'Pengumuman berhasil dihapus.');
    }
}
