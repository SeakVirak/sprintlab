@extends('layouts.app')

@section('title', 'Sign in — SprintLab')

@section('content')
    @php
        // Read the demo accounts straight from the seeder so the local-only
        // fill-in buttons always match the seeded demo data.
        $demoAccounts = [];
        $demoPassword = 'password';
        $seederPath = database_path('seeders/UserSeeder.php');
        if (is_file($seederPath) && $seederContents = file_get_contents($seederPath)) {
            if (preg_match_all('/\x27name\x27\s*=>\s*\x27([^\x27]+)\x27\s*,\s*\R*\s*\x27email\x27\s*=>\s*\x27([^\x27]+)\x27/', $seederContents, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $match) {
                    $name = strtolower($match[1]);
                    $email = $match[2];
                    if (str_contains($name, 'admin')) {
                        $demoAccounts['admin'] = $email;
                    } elseif (str_contains($name, 'pm')) {
                        $demoAccounts['pm'] = $email;
                    } elseif (str_contains($name, 'developer')) {
                        $demoAccounts['developer'] = $email;
                    }
                }
            }
            if (preg_match('/Hash::make\(\x27([^\x27]+)\x27\)/', $seederContents, $passwordMatch)) {
                $demoPassword = $passwordMatch[1];
            }
        }
    @endphp

    <main class="min-h-svh flex items-center justify-center px-[16px] lg:px-6 bg-background bg-dot-pattern">
        <article class="login-card border border-border bg-card p-10 w-full max-w-[420px] mx-auto">
            <div class="flex items-center justify-between gap-2 mb-6">
                <div class="flex items-center gap-2">
                    <svg class="w-9 h-9" viewBox="0 0 32 32" aria-hidden="true">
                        <rect width="32" height="32" fill="#4f46e5" rx="6" />
                        <rect x="6" y="10" width="20" height="2" fill="#fff" rx="1" />
                        <rect x="6" y="15" width="20" height="2" fill="#fff" rx="1" />
                        <rect x="6" y="20" width="20" height="2" fill="#fff" rx="1" />
                    </svg>
                    <span class="text-xl font-bold text-text tracking-tight">SprintLab</span>
                </div>
                <button data-theme-toggle type="button" class="flex h-[36px] w-[36px] items-center justify-center rounded-[10px] border border-[rgba(148,163,184,0.35)] bg-transparent text-text p-0" aria-label="Switch to dark mode" title="Switch to dark mode">
                    <span class="icon-moon flex items-center justify-center shrink-0"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg></span>
                    <span class="icon-sun flex items-center justify-center shrink-0"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg></span>
                </button>
            </div>

            <h2 class="text-[28px] font-bold text-text text-center">Sign in</h2>
            <p class="mt-2 text-center text-sm text-muted mb-[24px]">Sign in to your team workspace.</p>

            <form method="POST" action="{{ route('login.store') }}" class="space-y-[16px]">
                @csrf

                <div class="field space-y-[6px]">
                    <label for="email" class="mb-[6px] block text-sm font-medium text-muted">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                        class="w-full h-[44px] rounded-[8px] border border-border bg-input px-3 text-sm text-text focus:border-primary"
                        placeholder="email@example.com">
                    @error('email')
                        <p class="mt-1 text-xs text-[#b91c1c]">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field relative space-y-[6px]">
                    <label for="password" class="mb-[6px] block text-sm font-medium text-muted">Password</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password"
                        class="w-full h-[44px] rounded-[8px] border border-border bg-input px-3 pr-10 text-sm text-text focus:border-primary"
                        placeholder="••••••••">
                    <button type="button" id="toggle-password" class="absolute right-3 top-1/2 -translate-y-1/2 p-1.5 text-muted hover:text-text rounded-lg" aria-label="Show password" aria-pressed="false" aria-controls="password">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                    </button>
                    @error('password')
                        <p class="mt-1 text-xs text-[#b91c1c]">{{ $message }}</p>
                    @enderror
                </div>

                <label class="mb-6 flex items-center gap-2 text-sm text-muted">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                    <span>Remember me</span>
                </label>

                <button type="submit" class="w-full h-[44px] rounded-[8px] bg-primary text-white font-semibold text-sm hover:bg-primary-hover focus-visible:outline-none">
                    Sign in
                </button>
            </form>

            @env('local')
                <div class="mt-[24px] border-t border-border pt-[24px]">
                    <p class="mb-3 text-[10px] font-semibold text-muted uppercase tracking-wider">Demo accounts</p>
                    <div class="grid grid-cols-3 gap-3">
                        @php $demoLabels = ['admin' => 'Admin', 'pm' => 'PM', 'developer' => 'Developer']; @endphp
                        @foreach ($demoLabels as $role => $label)
                            <button type="button" class="h-[44px] rounded-[8px] border border-border bg-card px-3 text-sm font-medium text-muted hover:bg-soft focus-visible:outline-none" data-email="{{ $demoAccounts[$role] ?? '' }}" data-password="{{ $demoPassword }}">
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                    <p class="mt-3 text-center text-[10px] text-muted">Fills email and password from the seeded demo accounts.</p>
                </div>
            @endenv
        </article>
    </main>

    <script>
        (function () {
            var passwordInput = document.getElementById('password');
            var toggle = document.getElementById('toggle-password');

            if (!passwordInput || !toggle) {
                return;
            }

            toggle.addEventListener('click', function () {
                var show = passwordInput.type === 'password';
                passwordInput.type = show ? 'text' : 'password';
                toggle.setAttribute('aria-pressed', String(show));
                toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                passwordInput.focus();
            });

            document.querySelectorAll('button[data-email]').forEach(function (button) {
                button.addEventListener('click', function () {
                    var emailInput = document.getElementById('email');
                    var passwordInput = document.getElementById('password');
                    if (emailInput) {
                        emailInput.value = button.getAttribute('data-email');
                    }
                    if (passwordInput) {
                        passwordInput.value = button.getAttribute('data-password');
                    }
                });
            });
        })();
    </script>
@endsection
