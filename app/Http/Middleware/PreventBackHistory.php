<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class PreventBackHistory
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response instanceof BinaryFileResponse && ob_get_level() > 0) {
            $output = ob_get_contents();

            if ($output !== false && $output !== '') {
                if (trim($output) !== '') {
                    throw new RuntimeException('Unexpected output was generated before the file download.');
                }

                if (! ob_clean()) {
                    throw new RuntimeException('Unable to clear output before the file download.');
                }
            }
        }

        $response->headers->set('Cache-Control', 'no-store, private, max-age=0, must-revalidate');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');

        return $response;
    }
}
