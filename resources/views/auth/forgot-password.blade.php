<x-layouts.public title="Reset password — {{ config('app.name', 'TechAsset Manager') }}">
    <section class="section auth-section">
        <div class="container auth-container">
            <div class="auth-card">
                <p class="eyebrow">Account recovery</p>
                <h1 class="auth-title">Forgot your password?</h1>
                <p class="muted">Enter your email address and we will send a password reset link if the account exists.</p>

                @if (session('status'))
                    <div class="alert alert-success" role="status">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-error" role="alert">
                        <p class="alert-title">The request could not be completed.</p>
                        <ul class="alert-list">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('password.email') }}" class="form" novalidate>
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
                        >
                        @error('email')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="button button-primary button-block">Email password reset link</button>
                </form>

                <p class="auth-note"><a class="link" href="{{ route('login') }}">Back to sign in</a></p>
            </div>
        </div>
    </section>
</x-layouts.public>
