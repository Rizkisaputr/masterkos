<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cetak Akses Tenant Portal — KosManager</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #eef2ff; color: #172554; font-family: Arial, sans-serif; }
        .toolbar { padding: 16px; text-align: center; }
        .print-button { min-height: 44px; padding: 10px 20px; border: 0; border-radius: 10px; background: #1d4ed8; color: white; font-weight: 700; cursor: pointer; }
        .card { width: min(100% - 32px, 520px); margin: 0 auto 24px; padding: 32px; border: 1px solid #c7d2fe; border-radius: 18px; background: white; box-shadow: 0 10px 30px rgba(30, 64, 175, .12); }
        .brand { color: #1d4ed8; font-size: 24px; font-weight: 800; }
        h1 { margin: 8px 0 24px; font-size: 19px; }
        dl { display: grid; gap: 13px; margin: 0; }
        dt { color: #64748b; font-size: 12px; }
        dd { margin: 3px 0 0; overflow-wrap: anywhere; font-size: 15px; font-weight: 700; }
        .credential { margin-top: 4px; padding: 10px 12px; border: 1px dashed #818cf8; border-radius: 10px; background: #eef2ff; font-family: Consolas, monospace; font-size: 18px; letter-spacing: .04em; }
        .instruction, .warning { text-align: center; line-height: 1.5; }
        .warning { margin-top: 16px; padding: 12px; border-radius: 10px; background: #fff7ed; color: #9a3412; font-size: 13px; }
        @media print { body { background: white; } .toolbar { display: none; } .card { width: 100%; margin: 0; border: 0; box-shadow: none; } }
        @media (max-width: 430px) { .card { padding: 22px; } }
    </style>
</head>
<body>
    <div class="toolbar"><button class="print-button" type="button" onclick="window.print()">Cetak Akses</button></div>
    <main class="card">
        <div class="brand">KosManager</div>
        <h1>Akses Portal Penghuni</h1>
        <dl>
            <div><dt>Nama Kos</dt><dd>{{ $property?->name ?? $company?->name ?? '-' }}</dd></div>
            <div><dt>Nama Tenant</dt><dd>{{ $tenant->name }}</dd></div>
            <div><dt>Kamar</dt><dd>{{ $room?->name ?: ($room?->code ?? '-') }}</dd></div>
            <div><dt>Login</dt><dd>{{ $login }}</dd></div>
            <div><dt>Password Awal</dt><dd class="credential">{{ $initialPassword }}</dd></div>
        </dl>
        <p class="instruction">Gunakan data di atas untuk masuk ke Portal Penghuni KosManager.</p>
        <p class="warning">Simpan informasi akses ini dengan aman. Password ini tidak dapat dilihat kembali oleh Admin setelah halaman ditutup.</p>
    </main>
</body>
</html>
