<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\Seo\SeoRenderer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function __construct(private readonly SeoRenderer $seo) {}

    public function request(): View
    {
        return view('site.account.forgot-password', [
            'seo' => $this->seo->utility('Parola sıfırlama', '/hesabim/parola/'),
        ]);
    }

    public function email(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        Password::broker('customers')->sendResetLink($request->only('email'));

        return back()->with('status', 'Bu e-posta kayıtlıysa parola sıfırlama bağlantısı hazırlanır.');
    }

    public function reset(Request $request, string $token): View
    {
        return view('site.account.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
            'seo' => $this->seo->utility('Yeni parola', '/hesabim/parola/sifirla/'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ], [
            'password.confirmed' => 'Parola tekrarı eşleşmiyor.',
        ]);

        $status = Password::broker('customers')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (Customer $customer, string $password): void {
                $customer->forceFill([
                    'password' => $password,
                    'legacy_password_hash' => null,
                    'password_needs_rehash' => false,
                    'remember_token' => Str::random(60),
                ])->save();
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => 'Bağlantı geçersiz veya süresi dolmuş.']);
        }

        return redirect()->route('account.login')->with('status', 'Parolanız güncellendi. Giriş yapabilirsiniz.');
    }
}
