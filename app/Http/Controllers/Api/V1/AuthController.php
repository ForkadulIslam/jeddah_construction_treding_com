<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\DemoLoginRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use PHPOpenSourceSaver\JWTAuth\JWTGuard;

class AuthController extends Controller
{
    use ApiResponse;

    /**
     * Authenticate a user with email and password and issue a JWT token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();

        /** @var JWTGuard $guard */
        $guard = auth('api');

        if (! $token = $guard->attempt($credentials)) {
            return $this->error('Invalid email or password.', null, 401);
        }

        /** @var User $user */
        $user = $guard->user();

        return $this->success(
            $this->tokenPayload($token, $user),
            'Authenticated successfully.'
        );
    }

    /**
     * Prototype Demo Role Switcher / One-Click Demo Login.
     */
    public function demoLogin(DemoLoginRequest $request): JsonResponse
    {
        $section = $request->validated('section');

        $user = User::where('section', $section)->orderBy('id')->first();

        if (! $user) {
            return $this->error("No demo account found for section [{$section}].", null, 404);
        }

        /** @var JWTGuard $guard */
        $guard = auth('api');
        $token = $guard->login($user);

        return $this->success(
            $this->tokenPayload($token, $user),
            "Signed in with demo role: {$section}."
        );
    }

    /**
     * Return the currently authenticated user and their section capabilities.
     */
    public function me(): JsonResponse
    {
        /** @var User|null $user */
        $user = auth('api')->user();

        if (! $user) {
            return $this->error('Unauthenticated.', null, 401);
        }

        return $this->success([
            'user' => $this->transformUser($user),
            'demo_accounts' => $this->demoAccountsList(),
        ], 'Authenticated profile loaded.');
    }

    /**
     * Refresh the active JWT token.
     */
    public function refresh(): JsonResponse
    {
        /** @var JWTGuard $guard */
        $guard = auth('api');
        $token = $guard->refresh();

        /** @var User $user */
        $user = $guard->user();

        return $this->success(
            $this->tokenPayload($token, $user),
            'Token refreshed.'
        );
    }

    /**
     * Invalidate the current JWT token.
     */
    public function logout(): JsonResponse
    {
        /** @var JWTGuard $guard */
        $guard = auth('api');
        $guard->logout();

        return $this->success(null, 'Logged out successfully.');
    }

    /**
     * List available demo accounts for the login screen & switcher (no passwords returned).
     */
    public function demoRoles(): JsonResponse
    {
        if (! config('company.demo_mode', true)) {
            return $this->success(['enabled' => false, 'roles' => []], 'Demo mode disabled.');
        }

        return $this->success([
            'enabled' => true,
            'roles' => $this->demoAccountsList(),
        ], 'Demo roles loaded.');
    }

    /**
     * @return array<string, mixed>
     */
    private function tokenPayload(string $token, User $user): array
    {
        /** @var JWTGuard $guard */
        $guard = auth('api');

        return [
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => $guard->factory()->getTTL() * 60,
            'user' => $this->transformUser($user),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function transformUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'section' => $user->section,
            'phone' => $user->phone,
            'title_en' => $user->title_en,
            'title_ar' => $user->title_ar,
            'permissions' => $this->permissionsForSection($user->section),
        ];
    }

    /**
     * @return list<string>
     */
    private function permissionsForSection(string $section): array
    {
        return match ($section) {
            'admin_office' => [
                'po.review',
                'po.approve',
                'po.cancel',
                'po.receive_grn',
                'inventory.view_all',
                'reports.view',
                'inquiries.view',
            ],
            'construction' => [
                'po.create',
                'po.view_section',
                'inventory.view_section',
                'inventory.consume',
                'projects.view',
            ],
            'workshop' => [
                'po.create',
                'po.view_section',
                'inventory.view_section',
                'inventory.consume',
                'workshop.transfer_finished_goods',
            ],
            'sales' => [
                'po.create',
                'po.view_section',
                'inventory.view_section',
                'sales.create_invoice',
                'sales.view_invoices',
            ],
            default => [],
        };
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function demoAccountsList(): array
    {
        $order = ['admin_office', 'construction', 'workshop', 'sales'];

        return User::whereIn('section', $order)
            ->get(['id', 'name', 'email', 'section', 'title_en', 'title_ar'])
            ->sortBy(fn (User $u) => array_search($u->section, $order, true))
            ->values()
            ->all();
    }
}
