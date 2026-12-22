<?php

function foundationViteManifest(): array
{
    $manifestPath = public_path('build/manifest.json');

    expect(file_exists($manifestPath))->toBeTrue(
        'The Vite production build is required; run `npm run build` first.',
    );

    return json_decode(file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);
}

it('serves the welcome page with Vite-referenced CSS and JavaScript entry points', function () {
    $manifest = foundationViteManifest();

    $cssEntry = $manifest['resources/css/app.css'] ?? null;
    $jsEntry = $manifest['resources/js/app.js'] ?? null;

    expect($cssEntry)->not->toBeNull()
        ->and($jsEntry)->not->toBeNull();

    $cssAsset = $cssEntry['file'];
    $jsAsset = $jsEntry['file'];

    expect(file_exists(public_path('build/'.$cssAsset)))->toBeTrue()
        ->and(file_exists(public_path('build/'.$jsAsset)))->toBeTrue();

    $response = $this->get('/');

    $response->assertOk()
        ->assertSee($cssAsset)
        ->assertSee($jsAsset)
        ->assertSee('rel="stylesheet"', false)
        ->assertSee('type="module"', false);
});
