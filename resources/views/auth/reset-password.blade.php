<x-layouts.public title="Choose a new password — {{ config('app.name', 'TechAsset Manager') }}">
    <section class="section auth-section">
        <div class="container auth-container">
            <div class="auth-card">
                <p class="eyebrow">Account recovery</p>
                <h1 class="auth-title">Choose a new password</h1>
                <p class="muted">Set a new password for your account.</p>

                @if ($errors->any())
                    <div class="alert alert-error" role="alert">
                        <p class="alert-title">The password could not be reset.</p>
                        <ul class="alert-list">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('password.update') }}" class="form" novalidate>
                    @csrf

                    <input type="hidden" name="token" value="{{ $token }}">

                    <div class="field">
                        <label class="label" for="email">Email address</label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            class="input @error('email') input-error @enderror"
                            value="{{ old('email', $email) }}"
                            required
                            autocomplete="username"
                            autocapitalize="none"
                            spellcheck="false"
                        >
                        @error('email')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field">
                        <label class="label" for="password">New password</label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            class="input @error('password') input-error @enderror"
                            required
                            autocomplete="new-password"
                        >
                        @error('password')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field">
                        <label class="label" for="password_confirmation">Confirm new password</label>
                        <input
                            id="password_confirmation"
                            name="password_confirmation"
                            type="password"
                            class="input"
                            required
                            autocomplete="new-password"
                        >
                    </div>

                    <button type="submit" class="button button-primary button-block">Reset password</button>
                </form>

                <p class="auth-note"><a class="link" href="{{ route('login') }}">Back to sign in</a></p>
            </div>
        </div>
    </section>
</x-layouts.public>
