<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\Cart\CartManager;
use App\Services\Seo\SeoRenderer;
use App\Support\Dealer\DealerAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountAuthController extends Controller
{
    public function __construct(
        private readonly SeoRenderer $seo,
        private readonly CartManager $carts,
    ) {}

    public function showLogin(Request $request): View
    {
        $this->rememberIntended($request);

        return view('site.account.login', [
            'seo' => $this->seo->utility('Giriş', '/hesabim/giris/'),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $key = Str::transliterate(Str::lower($credentials['email']).'|'.$request->ip().'|customer');

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'email' => "Çok fazla deneme yapıldı. {$seconds} saniye sonra tekrar deneyin.",
            ]);
        }

        if (! Auth::guard('customer')->attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages([
                'email' => 'E-posta veya parola hatalı.',
            ]);
        }

        /** @var Customer $customer */
        $customer = Auth::guard('customer')->user();

        if (! $customer->is_active) {
            Auth::guard('customer')->logout();
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages([
                'email' => 'Hesabınız pasif durumda.',
            ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        $customer->forceFill(['last_login_at' => now()])->save();
        $this->carts->mergeOnLogin($customer);

        return redirect()->intended('/hesabim/');
    }

    public function showRegister(Request $request): View
    {
        $this->rememberIntended($request);

        return view('site.account.register', [
            'seo' => $this->seo->utility(DealerAccess::enabled() ? 'Bayi başvurusu' : 'Üye ol', '/hesabim/kayit/'),
            'dealerMode' => DealerAccess::enabled(),
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $dealerMode = DealerAccess::enabled();

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:customers,email'],
            'phone' => [$dealerMode ? 'required' : 'nullable', 'string', 'max:40'],
            'company_name' => [$dealerMode ? 'required' : 'nullable', 'string', 'max:190'],
            'tax_office' => [$dealerMode ? 'required' : 'nullable', 'string', 'max:120'],
            'tax_number' => [$dealerMode ? 'required' : 'nullable', 'string', 'regex:/^(\d{10}|\d{11})$/'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'accept_terms' => ['accepted'],
        ], [
            'email.unique' => 'Bu e-posta ile kayıtlı bir hesap var.',
            'accept_terms.accepted' => 'Üyelik sözleşmesini kabul etmelisiniz.',
            'company_name.required' => 'Firma unvanı zorunludur.',
            'tax_office.required' => 'Vergi dairesi zorunludur.',
            'tax_number.required' => 'Vergi numarası zorunludur.',
            'tax_number.regex' => 'Vergi numarası 10 haneli VKN veya 11 haneli TCKN olmalıdır.',
            'phone.required' => 'Telefon zorunludur.',
        ]);

        $customer = Customer::query()->create([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'company_name' => filled($data['company_name'] ?? null) ? trim((string) $data['company_name']) : null,
            'tax_office' => filled($data['tax_office'] ?? null) ? trim((string) $data['tax_office']) : null,
            'tax_number' => $data['tax_number'] ?? null,
            'password' => $data['password'],
            'is_active' => true,
        ]);

        if ($dealerMode) {
            $customer->forceFill(['approval_status' => Customer::APPROVAL_PENDING])->save();
        }

        Auth::guard('customer')->login($customer);
        $request->session()->regenerate();
        $this->carts->mergeOnLogin($customer);

        if ($dealerMode) {
            return redirect()->route('account.show')
                ->with('status', 'Bayi başvurunuz alındı. Hesabınız onaylandığında fiyatları görüp sipariş verebileceksiniz.');
        }

        return redirect()->intended('/hesabim/')->with('status', 'Hesabınız oluşturuldu.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('customer')->logout();
        $request->session()->regenerateToken();

        return redirect('/')->with('status', 'Çıkış yapıldı.');
    }

    private function rememberIntended(Request $request): void
    {
        $path = (string) $request->query('redirect', '');

        if ($path === '' || ! str_starts_with($path, '/') || str_starts_with($path, '//') || str_contains($path, '://')) {
            return;
        }

        foreach (['/odeme/', '/sepet/', '/hesabim/', '/teklif/'] as $allowed) {
            if ($path === rtrim($allowed, '/') || str_starts_with($path, $allowed)) {
                $request->session()->put('url.intended', $path);

                return;
            }
        }
    }
}
