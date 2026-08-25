<?php

namespace App\Services;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TenantInternalLoginService
{
    public function generate(Company $company, string $tenantName): string
    {
        $base = $this->usernameBase($tenantName);
        $companyCode = $this->companyCode($company->code);
        $domain = Str::lower(trim((string) config('tenant_portal.login_domain', 'tenant.masterkos')));

        if (! preg_match('/^(?=.{1,253}$)[a-z0-9](?:[a-z0-9.-]*[a-z0-9])$/', $domain)) {
            throw ValidationException::withMessages(['portal' => 'Domain login Tenant belum dikonfigurasi dengan benar.']);
        }

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $sequence = $this->allocateSequence($company->id, $base);
            $login = sprintf('%s.%s%03d@%s', $base, $companyCode, $sequence, $domain);
            if (! User::withTrashed()->whereRaw('LOWER(email) = ?', [$login])->exists()) {
                return $login;
            }
        }

        throw ValidationException::withMessages(['portal' => 'Login internal tidak dapat dialokasikan. Silakan coba lagi.']);
    }

    public function usernameBase(string $name): string
    {
        $ascii = Str::ascii(Str::lower(trim($name)));
        $tokens = preg_split('/\s+/', $ascii, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        foreach ($tokens as $token) {
            $normalized = preg_replace('/[^a-z0-9]/', '', $token) ?: '';
            if ($normalized !== '') return Str::limit($normalized, 32, '');
        }
        return 'tenant';
    }

    private function companyCode(?string $code): string
    {
        $normalized = preg_replace('/[^a-z0-9]/', '', Str::lower(Str::ascii((string) $code))) ?: '';
        if ($normalized === '') {
            throw ValidationException::withMessages(['portal' => 'Kode Company wajib diisi sebelum membuat login Tenant.']);
        }
        return Str::limit($normalized, 16, '');
    }

    private function allocateSequence(int $companyId, string $base): int
    {
        return DB::transaction(function () use ($companyId, $base): int {
            try {
                DB::table('tenant_login_sequences')->insert([
                    'company_id' => $companyId, 'username_base' => $base,
                    'next_sequence' => 2, 'created_at' => now(), 'updated_at' => now(),
                ]);
                return 1;
            } catch (QueryException $exception) {
                if (! $this->isUniqueViolation($exception)) throw $exception;
            }

            $row = DB::table('tenant_login_sequences')->where('company_id', $companyId)
                ->where('username_base', $base)->lockForUpdate()->first();
            if (! $row) throw new \RuntimeException('Tenant login sequence row was not found after collision.');
            DB::table('tenant_login_sequences')->where('id', $row->id)
                ->update(['next_sequence' => $row->next_sequence + 1, 'updated_at' => now()]);
            return (int) $row->next_sequence;
        }, 5);
    }

    private function isUniqueViolation(QueryException $exception): bool
    {
        return in_array((string) $exception->errorInfo[0], ['23000', '23505'], true);
    }
}
