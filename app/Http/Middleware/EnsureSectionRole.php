<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSectionRole
{
    /**
     * Restrict access to users belonging to one of the allowed operational sections.
     */
    public function handle(Request $request, Closure $next, string ...$sections): Response
    {
        $user = auth('api')->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
                'data' => null,
            ], 401);
        }

        if (! empty($sections) && ! in_array($user->section, $sections, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: this action requires ['.implode(', ', $sections).'] section access.',
                'data' => [
                    'current_section' => $user->section,
                    'required_sections' => $sections,
                ],
            ], 403);
        }

        return $next($request);
    }
}
