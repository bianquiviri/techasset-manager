<x-layouts.public title="Sign in — {{ config('app.name', 'TechAsset Manager') }}">
    <section class="section auth-section">
        <div class="container auth-container">
            <div class="auth-card">
                <p class="eyebrow">Workspace access</p>
                <h1 class="auth-title">Sign in</h1>
                <p class="muted">Use the account provisioned by your administrator.</p>

                @if (session('status'))
                    <div class="alert alert-success" role="status">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-error" role="alert">
                        <p class="alert-title">Sign-in could not be completed.</p>
                        <ul class="alert-list">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}" class="form" novalidate>
                    @csrf

                    <div class="field">
                        <label class="label" for="email">Email address</label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            class="input @error('email') input-error @enderror"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            autocomplete="username"
                            autocapitalize="none"
                            spellcheck="false"
                            inputmode="email"
                        >
                        @error('email')
                            <p class="field-error" id="email-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field">
                        <div class="field-row">
                            <label class="label" for="password">Password</label>
                            @if (Route::has('password.request'))
                                <a class="link-muted" href="{{ route('password.request') }}">Forgot password?</a>
                            @endif
                        </div>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            class="input @error('password') input-error @enderror"
                            required
                            autocomplete="current-password"
                        >
                        @error('password')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field field-check">
                        <label class="check-label" for="remember">
                            <input id="remember" name="remember" type="checkbox" class="checkbox" value="1" @checked(old('remember'))>
                            <span>Remember me on this device</span>
                        </label>
                    </div>

                    <button type="submit" class="button button-primary button-block">Sign in</button>
                </form>

                <p class="auth-note muted">No account? Contact your administrator. Public registration is disabled.</p>
            </div>
        </div>
    </section>
</x-layouts.public>
