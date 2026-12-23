<x-layouts.public title="{{ config('app.name', 'TechAsset Manager') }}">
    <section class="hero">
        <div class="container hero-inner">
            <p class="eyebrow">Asset lifecycle &middot; Custody &middot; Traceability</p>
            <h1 class="hero-title">Know where every asset is, and who is responsible for it.</h1>
            <p class="hero-lead">
                TechAsset Manager helps teams register equipment, track custody over time, and keep an
                auditable record of lifecycle events. Built for clear accountability, not guesswork.
            </p>
            <div class="hero-actions">
                @auth
                    <a class="button button-primary" href="{{ route('dashboard') }}">Go to dashboard</a>
                @else
                    <a class="button button-primary" href="{{ route('login') }}">Sign in</a>
                @endauth
                <a class="button button-secondary" href="#capabilities">See capabilities</a>
            </div>
        </div>
    </section>

    <section id="capabilities" class="section">
        <div class="container">
            <div class="section-header">
                <p class="eyebrow">What it supports</p>
                <h2>Built around the asset lifecycle</h2>
                <p class="muted">The foundation for registering assets, assigning custody, and reviewing operational history.</p>
            </div>

            <div class="feature-grid">
                <article class="card">
                    <div class="card-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="14" rx="2"/><path d="M8 20h8"/></svg>
                    </div>
                    <h3>Asset registry</h3>
                    <p>Keep a clear record of equipment and its identity so teams work from the same source of truth.</p>
                </article>

                <article class="card">
                    <div class="card-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    </div>
                    <h3>Custody tracking</h3>
                    <p>Assign responsibility explicitly and preserve who held an asset, when, and why it changed hands.</p>
                </article>

                <article class="card">
                    <div class="card-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/></svg>
                    </div>
                    <h3>Operational visibility</h3>
                    <p>Review lifecycle status and custody history to support audits, handoffs, and day-to-day decisions.</p>
                </article>
            </div>
        </div>
    </section>

    <section class="section section-muted">
        <div class="container split">
            <div>
                <p class="eyebrow">Access</p>
                <h2>Secure access for authorized users</h2>
                <p class="muted">
                    The operational workspace is protected. Sign in with an administrator-provisioned account to
                    access the dashboard and managed modules.
                </p>
            </div>
            <div class="access-card">
                <h3>Workspace access</h3>
                <ul class="check-list">
                    <li>Authentication required for operational data</li>
                    <li>Public self-registration disabled</li>
                    <li>Local-first runtime, no external services required</li>
                </ul>
                @auth
                    <a class="button button-primary button-block" href="{{ route('dashboard') }}">Open dashboard</a>
                @else
                    <a class="button button-primary button-block" href="{{ route('login') }}">Sign in to continue</a>
                @endauth
            </div>
        </div>
    </section>
</x-layouts.public>
