<x-layouts.app title="Dashboard — {{ config('app.name', 'TechAsset Manager') }}" heading="Dashboard">
    <div class="dashboard-grid">
        <section class="panel panel-span-2">
            <p class="eyebrow">Overview</p>
            <h2 class="panel-title">Operational dashboard</h2>
            <p class="muted">
                This workspace is ready for authenticated operations. Scoped metrics and activity summaries will
                appear here when the operational dashboard scope (<a class="link" href="https://github.com/bianquiviri/techasset-manager/issues/37">#37</a>) is implemented.
            </p>
            <div class="notice notice-info">
                <p class="notice-title">No metrics displayed yet</p>
                <p class="muted">Metrics are intentionally not fabricated. This page will show real, scoped totals once the dashboard data source is delivered.</p>
            </div>
        </section>

        <section class="panel">
            <p class="eyebrow">Account</p>
            <h2 class="panel-title">Signed in</h2>
            <dl class="definition-list">
                <div>
                    <dt>Name</dt>
                    <dd>{{ auth()->user()->name }}</dd>
                </div>
                <div>
                    <dt>Email</dt>
                    <dd>{{ auth()->user()->email }}</dd>
                </div>
            </dl>
        </section>

        <section class="panel panel-span-2">
            <p class="eyebrow">Modules</p>
            <h2 class="panel-title">Application areas</h2>
            <p class="muted">Planned modules are listed below. They will become available as their approved scopes are delivered.</p>
            <div class="module-grid">
                <div class="module-card">
                    <div class="module-card-header">
                        <h3>Assets</h3>
                        <span class="badge">Planned</span>
                    </div>
                    <p class="muted">Register equipment and track lifecycle status.</p>
                </div>
                <div class="module-card">
                    <div class="module-card-header">
                        <h3>Custody</h3>
                        <span class="badge">Planned</span>
                    </div>
                    <p class="muted">Assign holders and record custody changes.</p>
                </div>
                <div class="module-card">
                    <div class="module-card-header">
                        <h3>Maintenance</h3>
                        <span class="badge">Planned</span>
                    </div>
                    <p class="muted">Track repairs, warranties, and service history.</p>
                </div>
                <div class="module-card">
                    <div class="module-card-header">
                        <h3>Reporting</h3>
                        <span class="badge">Planned</span>
                    </div>
                    <p class="muted">Review scoped operational and audit reports.</p>
                </div>
            </div>
        </section>

        <section class="panel">
            <p class="eyebrow">Next step</p>
            <h2 class="panel-title">Getting started</h2>
            <p class="muted">An administrator must provision user accounts. Public registration is disabled by design.</p>
            <p class="muted">See the project README for local administrator initialization.</p>
        </section>
    </div>
</x-layouts.app>
