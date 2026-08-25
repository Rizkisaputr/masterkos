<?php

namespace App\Http\Middleware;

use App\Services\TenantPortalContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireTenantPortalContext
{
    public function __construct(private readonly TenantPortalContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->context->resolve($request->user());

        try {
            return $next($request);
        } finally {
            $this->context->clear();
        }
    }
}
