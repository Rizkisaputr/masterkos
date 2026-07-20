<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

try {
    $request = Illuminate\Http\Request::create(
        '/bills',
        'POST',
        [
            'tenant_id' => 1,
            'rental_contract_id' => 1,
            'property_id' => 1,
            'room_id' => 1,
            'billing_period_start' => '2026-07-01',
            'billing_period_end' => '2026-07-31',
            'bill_date' => '2026-07-14',
            'due_date' => '2026-07-21',
            'subtotal' => 1000000,
            'discount' => 0,
            'late_fee' => 0,
            'status' => 'draft',
        ]
    );
    $request->setUserResolver(function () {
        $user = new stdClass();
        $user->id = 1;
        return $user;
    });
    $kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
    $response = $kernel->handle($request);
    echo 'Status: ' . $response->getStatusCode() . PHP_EOL;
    echo 'Content: ' . substr($response->getContent(), 0, 500) . PHP_EOL;
} catch (Throwable $e) {
    echo 'Error: ' . get_class($e) . ': ' . $e->getMessage() . PHP_EOL;
    echo 'File: ' . $e->getFile() . ':' . $e->getLine() . PHP_EOL;
    echo 'Trace: ' . $e->getTraceAsString() . PHP_EOL;
}
