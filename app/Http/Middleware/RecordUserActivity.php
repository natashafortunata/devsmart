<?php

namespace App\Http\Middleware;

use App\Services\ActivityLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mencatat setiap aktivitas user ke log audit, termasuk hanya membuka menu.
 */
class RecordUserActivity
{
    public function __construct(private ActivityLogger $logger) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $userBefore = $request->user();
        $this->logger->begin($request);

        $response = $next($request);

        $this->logger->finish($request, $response, $userBefore);

        return $response;
    }
}
