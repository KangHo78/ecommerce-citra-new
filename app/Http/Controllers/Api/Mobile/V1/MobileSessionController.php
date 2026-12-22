<?php

namespace App\Http\Controllers\Api\Mobile\V1;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class MobileSessionController extends Controller
{
    public function bootstrap(Request $request): JsonResponse
    {
        return response()->json([
            'data' => [
                'app' => [
                    'name' => (string) config('app.name'),
                    'version' => (string) config('mobile-spa.version'),
                    'locale' => (string) app()->getLocale(),
                    'pilot' => (bool) config('mobile-spa.pilot'),
                ],
                'user' => $this->userData($request->user()),
            ],
        ]);
    }

    public function show(Request $request): JsonResponse
    {
        return response()->json([
            'data' => [
                'user' => $this->userData($request->user()),
            ],
        ]);
    }

    public function login(Request $request): JsonResponse
    {
        abort_unless($request->hasSession(), 419, 'Session same-origin diperlukan.');

        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
            'return_url' => ['nullable', 'string', 'max:2048', 'regex:#^/app(?:/.*)?$#'],
        ]);

        $credentials = [
            'email' => strtolower(trim((string) $validated['email'])),
            'password' => (string) $validated['password'],
        ];

        if (! Auth::guard('web')->attempt($credentials, (bool) ($validated['remember'] ?? false))) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password tidak valid.',
            ]);
        }

        $request->session()->regenerate();

        return response()->json([
            'data' => [
                'user' => $this->userData($request->user()),
                'return_url' => $validated['return_url'] ?? '/app',
            ],
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        abort_unless($request->hasSession(), 419, 'Session same-origin diperlukan.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (User::query()->whereRaw('LOWER(email) = ?', [strtolower(trim((string) $value))])->exists()) {
                        $fail('Email sudah terdaftar. Silakan masuk ke akun Anda.');
                    }
                },
            ],
            'password' => ['required', 'confirmed', Password::min(6)],
            'checkout_order' => ['nullable', 'string', 'max:100'],
            'return_url' => ['nullable', 'string', 'max:2048', 'regex:#^/app(?:/.*)?$#'],
        ]);

        $email = strtolower(trim($validated['email']));
        $claimableOrders = $this->claimableGuestOrders($request, (string) ($validated['checkout_order'] ?? ''), $email);

        $user = DB::transaction(function () use ($validated, $email, $claimableOrders) {
            $user = User::query()->create([
                'name' => trim($validated['name']),
                'email' => $email,
                'password' => $validated['password'],
                'role' => 'user',
            ]);

            if ($claimableOrders !== []) {
                Transaction::query()
                    ->whereNull('user_id')
                    ->where('source', Transaction::SOURCE_CHECKOUT)
                    ->whereIn('order_id', $claimableOrders)
                    ->whereRaw('LOWER(manual_customer_email) = ?', [$email])
                    ->update(['user_id' => $user->id]);
            }

            return $user;
        });

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        if ($claimableOrders !== []) {
            $request->session()->forget(['guest_owned_orders', 'verified_orders']);
        }

        return response()->json([
            'data' => [
                'user' => $this->userData($user),
                'return_url' => $validated['return_url'] ?? '/app',
            ],
        ], 201);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(null, 204);
    }

    /**
     * Pesanan tamu milik sesi ini yang boleh dipindah ke akun baru (aturan sama dengan AuthController::register).
     *
     * @return array<int, string>
     */
    private function claimableGuestOrders(Request $request, string $orderId, string $email): array
    {
        $orderId = strtoupper(trim($orderId));
        if ($orderId === '') {
            return [];
        }

        $sessionOrders = array_values(array_unique([
            ...(array) $request->session()->get('guest_owned_orders', []),
            ...(array) $request->session()->get('verified_orders', []),
        ]));
        $transaction = in_array($orderId, $sessionOrders, true)
            ? Transaction::query()
                ->whereNull('user_id')
                ->where('source', Transaction::SOURCE_CHECKOUT)
                ->where('order_id', $orderId)
                ->first()
            : null;

        if (! $transaction) {
            throw ValidationException::withMessages(['checkout_order' => 'Sesi checkout tidak valid. Buka kembali halaman pesanan Anda.']);
        }
        if (strtolower(trim((string) $transaction->manual_customer_email)) !== $email) {
            throw ValidationException::withMessages(['email' => 'Gunakan email yang sama dengan email pemesan.']);
        }

        return $sessionOrders;
    }

    /** @return array{id: int, name: string, email: string}|null */
    private function userData(?User $user): ?array
    {
        if (! $user) {
            return null;
        }

        return [
            'id' => (int) $user->id,
            'name' => (string) $user->name,
            'email' => (string) $user->email,
        ];
    }
}
