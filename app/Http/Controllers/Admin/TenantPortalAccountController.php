<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\TenantPortalAccountService;
use App\Services\TenantService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TenantPortalAccountController extends Controller
{
    public function __construct(
        private TenantService $tenants,
        private TenantPortalAccountService $accounts,
    ) {}

    public function activate(Request $request, int $tenant): RedirectResponse
    {
        $access = $this->accounts->activateAutomatically($this->tenants->findById($tenant));
        $this->rememberPrintableCredential($request, $tenant, $access);

        return back()->with('success', 'Portal Tenant berhasil diaktifkan.')
            ->with('portal_access', $this->publicCredential($access));
    }

    public function resetPassword(Request $request, int $tenant): RedirectResponse
    {
        $access = $this->accounts->resetPassword($this->tenants->findById($tenant));
        $this->rememberPrintableCredential($request, $tenant, $access);

        return back()->with('success', 'Password Tenant berhasil direset.')
            ->with('portal_access', $this->publicCredential($access));
    }

    public function deactivate(int $tenant): RedirectResponse
    {
        $this->accounts->deactivate($this->tenants->findById($tenant));
        return back()->with('success', 'Akses portal berhasil dinonaktifkan.');
    }

    public function reactivate(int $tenant): RedirectResponse
    {
        $this->accounts->reactivate($this->tenants->findById($tenant));
        return back()->with('success', 'Akses portal berhasil diaktifkan kembali.');
    }

    public function printAccess(Request $request, int $tenant): View
    {
        $data = $request->validate([
            'login' => ['required', 'email', 'max:255'],
            'initial_password' => ['required', 'string', 'max:64'],
        ]);
        $tenantRecord = $this->tenants->findById($tenant);
        abort_unless($tenantRecord->user, 404);
        $expectedFingerprint = (string) $request->session()->pull('tenant_portal_print_fingerprint', '');
        abort_unless(
            hash_equals(strtolower($tenantRecord->user->email), strtolower($data['login']))
            && $expectedFingerprint !== ''
            && hash_equals($expectedFingerprint, $this->credentialFingerprint($tenant, $data)),
            403
        );

        $readiness = $this->accounts->readiness($tenantRecord);
        $contract = $readiness['contract'];

        return view('tenants.portal-access-print', [
            'tenant' => $tenantRecord,
            'company' => $tenantRecord->company,
            'property' => $contract?->property,
            'room' => $contract?->room,
            'login' => $tenantRecord->user->email,
            'initialPassword' => $data['initial_password'],
        ]);
    }

    /** @param array{login: string, initial_password: string} $access */
    private function rememberPrintableCredential(Request $request, int $tenantId, array $access): void
    {
        $request->session()->put('tenant_portal_print_fingerprint', $this->credentialFingerprint($tenantId, $access));
    }

    /** @param array{login: string, initial_password: string} $access */
    private function credentialFingerprint(int $tenantId, array $access): string
    {
        return hash('sha256', $tenantId."\0".strtolower($access['login'])."\0".$access['initial_password']);
    }

    /** @param array{login: string, initial_password: string} $access */
    private function publicCredential(array $access): array
    {
        return ['login' => $access['login'], 'initial_password' => $access['initial_password']];
    }
}
