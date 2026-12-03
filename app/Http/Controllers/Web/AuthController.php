<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\PasswordResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Show login form.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user());
        }

        return view('auth.login');
    }

    /**
     * Handle user/seller/admin login.
     */
    public function login(LoginRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = User::where('email', $validated['email'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return back()->withErrors([
                'email' => 'Email atau kata sandi tidak cocok.',
            ])->withInput($request->only('email'));
        }

        if ($user->is_banned) {
            return back()->withErrors([
                'email' => 'Akun Anda dinonaktifkan (banned). Silakan hubungi admin Laris Selalu Rejeki.',
            ])->withInput($request->only('email'));
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        AuditLogger::log(
            action: 'LOGIN',
            model: $user,
            newValues: ['method' => 'Web Session Login']
        );

        return $this->redirectBasedOnRole($user)->with('success', "Selamat datang kembali, {$user->name}!");
    }

    /**
     * Show user registration form.
     */
    public function showRegisterForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user());
        }

        return view('auth.register');
    }

    /**
     * Handle customer registration and auto-login.
     */
    public function register(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'phone' => $validated['phone'] ?? null,
            'role' => 'user',
            'is_banned' => false,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        AuditLogger::log(
            action: 'LOGIN',
            model: $user,
            newValues: ['method' => 'Web Registration Auto-Login']
        );

        return redirect()->route('user.shop')->with('success', "Pendaftaran berhasil! Selamat berbelanja di Laris Selalu Rejeki.");
    }

    /**
     * Show forgot password form.
     */
    public function showForgotPasswordForm(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle forgot password submission.
     */
    public function forgotPassword(ForgotPasswordRequest $request, PasswordResetService $passwordResetService): RedirectResponse
    {
        $user = User::where('email', $request->email)->firstOrFail();
        $token = $passwordResetService->issueToken($user);

        if (app()->environment('production')) {
            return redirect()->route('password.reset.form', [
                'email' => $user->email,
            ])->with('success', 'Permintaan reset password berhasil dicatat. Masukkan token reset yang telah diterbitkan untuk membuat password baru.');
        }

        return redirect()->route('password.reset.form', [
            'email' => $user->email,
            'token' => $token,
        ])->with('success', "Token reset password berhasil dibuat: {$token}. Silakan buat password baru.");
    }

    /**
     * Show reset password form.
     */
    public function showResetPasswordForm(Request $request): View
    {
        return view('auth.reset-password', [
            'email' => $request->query('email'),
            'token' => $request->query('token'),
        ]);
    }

    /**
     * Handle password reset.
     */
    public function resetPassword(ResetPasswordRequest $request, PasswordResetService $passwordResetService): RedirectResponse
    {
        $validated = $request->validated();

        $passwordResetService->consumeAndResetPassword(
            email: $validated['email'],
            plainToken: $validated['token'],
            newPassword: $validated['password']
        );

        return redirect()->route('login')->with('success', 'Password berhasil diubah. Silakan login.');
    }

    /**
     * Update user profile (Name, Email, Password).
     */
    public function updateProfile(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        if (isset($validated['phone'])) {
            $user->phone = $validated['phone'];
        }

        if (!empty($validated['password'])) {
            if (!empty($validated['current_password']) && !Hash::check($validated['current_password'], $user->password)) {
                return back()->withErrors(['current_password' => 'Password saat ini salah.']);
            }
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        return back()->with('success', 'Profil akun Anda berhasil diperbarui!');
    }

    /**
     * Logout.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah berhasil logout.');
    }

    /**
     * Redirect to Google OAuth authorization page (Login / Register for User role).
     */
    public function redirectToGoogle(Request $request): RedirectResponse
    {
        $clientId = config('services.google.client_id');
        $redirectUri = config('services.google.redirect');

        if (!$clientId || !$redirectUri) {
            return redirect()->route('login')->withErrors([
                'email' => 'Konfigurasi Google Login (Client ID / Redirect URI) belum lengkap di file .env.',
            ]);
        }

        $intent = $request->query('intent') === 'register' ? 'register' : 'login';
        $state = Str::random(40);

        session()->put('google_oauth_state', $state);
        session()->put('google_oauth_intent', $intent);

        $params = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'access_type' => 'offline',
            'prompt' => 'select_account',
            'state' => $state,
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?' . $params);
    }

    /**
     * Handle callback from Google OAuth (logs in existing user or registers new User role).
     */
    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        $intent = session()->pull('google_oauth_intent', 'login');
        $fallbackRoute = $intent === 'register' ? 'register' : 'login';

        if ($request->has('error')) {
            return redirect()->route($fallbackRoute)->withErrors([
                'email' => 'Login Google dibatalkan atau terjadi kendala: ' . $request->query('error_description', $request->query('error')),
            ]);
        }

        $state = $request->input('state');
        $savedState = session()->pull('google_oauth_state');

        if (!$state || !$savedState || $state !== $savedState) {
            return redirect()->route($fallbackRoute)->withErrors([
                'email' => 'Sesi Google OAuth tidak valid atau telah kadaluarsa. Silakan coba lagi.',
            ]);
        }

        $code = $request->input('code');
        if (!$code) {
            return redirect()->route($fallbackRoute)->withErrors([
                'email' => 'Kode otorisasi Google tidak ditemukan.',
            ]);
        }

        $tokenResponse = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'redirect_uri' => config('services.google.redirect'),
            'grant_type' => 'authorization_code',
        ]);

        if (!$tokenResponse->successful()) {
            return redirect()->route($fallbackRoute)->withErrors([
                'email' => 'Gagal verifikasi dengan Google: ' . ($tokenResponse->json('error_description') ?? 'Pastikan Client Secret dan Redirect URI sudah cocok di Google Cloud Console.'),
            ]);
        }

        $userResponse = Http::withToken($tokenResponse->json('access_token'))
            ->get('https://www.googleapis.com/oauth2/v3/userinfo');

        if (!$userResponse->successful()) {
            return redirect()->route($fallbackRoute)->withErrors([
                'email' => 'Gagal mengambil informasi profil akun Google.',
            ]);
        }

        $googleUser = $userResponse->json();
        $email = $googleUser['email'] ?? null;

        if (!$email) {
            return redirect()->route($fallbackRoute)->withErrors([
                'email' => 'Alamat email akun Google tidak ditemukan.',
            ]);
        }

        $user = User::where('email', $email)->first();
        $wasExisting = $user !== null;

        if (!$user) {
            $user = User::create([
                'name' => $googleUser['name'] ?? explode('@', $email)[0],
                'email' => $email,
                'password' => Hash::make(Str::random(32)),
                'role' => 'user',
                'is_banned' => false,
                'email_verified_at' => now(),
            ]);
        }

        if ($user->is_banned) {
            return redirect()->route('login')->withErrors([
                'email' => 'Akun Anda dinonaktifkan (banned). Silakan hubungi admin Laris Selalu Rejeki.',
            ]);
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        AuditLogger::log(
            action: 'LOGIN',
            model: $user,
            newValues: ['method' => 'Google OAuth', 'intent' => $intent, 'role' => $user->role]
        );

        if (!$wasExisting) {
            return $this->redirectBasedOnRole($user)->with('success', "Pendaftaran dengan Google berhasil! Selamat berbelanja di Laris Selalu Rejeki, {$user->name}.");
        }

        if ($intent === 'register' && $user->isUser()) {
            return redirect()->route('user.shop')->with('success', "Akun Google Anda sudah terdaftar sebagai Pelanggan. Selamat datang kembali, {$user->name}!");
        }

        return $this->redirectBasedOnRole($user)->with('success', "Selamat datang kembali melalui Google, {$user->name}!");
    }

    /**
     * Helper to route user based on role.
     */
    protected function redirectBasedOnRole(User $user): RedirectResponse
    {
        return match ($user->role) {
            'admin' => redirect()->route('admin.revenue'),
            'seller' => redirect()->route('seller.shop'),
            default => redirect()->route('user.shop'),
        };
    }
}
