<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateSettingRequest;
use App\Services\SettingService;
use Inertia\Inertia;
class SettingController extends Controller
{
    private const TITLES=['business-profile'=>'Profil Bisnis','payment-accounts'=>'Rekening Pembayaran','contract-template'=>'Template Kontrak','late-fee'=>'Pengaturan Denda'];
    public function __construct(private readonly SettingService $service) {}
    public function edit(string $group) { abort_unless(isset(self::TITLES[$group]),404); return Inertia::render('Settings/Edit',['group'=>$group,'title'=>self::TITLES[$group],'settings'=>$this->service->get($group)]); }
    public function update(UpdateSettingRequest $request, string $group) { $this->service->update($group,$request->validated()); return back()->with('success','Pengaturan berhasil disimpan.'); }
}
