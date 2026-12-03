<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

use function Splicewire\Beam\Testing\flow;

/*
 * Base-flow AUTH surface — owned by splicewire/laravel-beam-accounts (the account engine).
 * These tests ship with the package and run inside the consuming satellite via
 * `pest --group=browser`. Fortify owns the routes; here we verify each entry page renders and
 * capture a screenshot.
 *
 * The unauthenticated entry pages need no seeded database — they prove the surface is present
 * and rendering. Authenticated account pages are covered per-role in ../account.
 *
 * browser-journeys 10: each test names its flow through `flow()` (skip on a covering Deviation with its
 * reason, record a FlowResultData row, name the screenshot). These are guest flows (no role). 10 adds
 * `auth.login` to AccountFlows so login names a flow too (the gap 08's deviation-focused logic left).
 *
 * browser-journeys 33: each case asserts its own path and one hook only its page ships (the shared
 * @splicewire/beam-inertia auth pages), before the screenshot. A host that redirects the path, or answers
 * it with a shell or an error page that logs nothing to the console, now fails instead of passing.
 */

// These guest pages seed nothing, but flow() requires the host test case to carry one of Laravel's
// four reset traits (FlowRun::assertResetTrait); no host supplies one, so declare it here.
uses(RefreshDatabase::class);

it('renders the login page', function () {
    $flow = flow('auth.login');

    visit('/login')
        ->assertPathIs('/login')
        ->assertVisible('[data-test="login-button"]')
        ->assertNoConsoleLogs()
        ->screenshot(filename: $flow->name());
})->group('browser');

it('renders the registration page', function () {
    $flow = flow('auth.register');

    visit('/register')
        ->assertPathIs('/register')
        ->assertVisible('[data-test="register-user-button"]')
        ->assertNoConsoleLogs()
        ->screenshot(filename: $flow->name());
})->group('browser');

it('renders the forgot-password page', function () {
    $flow = flow('auth.forgot-password');

    visit('/forgot-password')
        ->assertPathIs('/forgot-password')
        ->assertVisible('[data-test="email-password-reset-link-button"]')
        ->assertNoConsoleLogs()
        ->screenshot(filename: $flow->name());
})->group('browser');
