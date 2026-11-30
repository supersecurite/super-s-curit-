<?php

use App\Models\JobOffer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

test('contact form rejects missing recaptcha when enabled', function () {
    config([
        'recaptcha.enabled' => true,
        'recaptcha.secret_key' => 'test-secret',
    ]);

    $response = $this->post(route('contact.store'), [
        'name' => 'Client Test',
        'email' => 'client@example.com',
        'phone' => '+224621630916',
        'message' => 'Message de test.',
    ]);

    $response->assertSessionHasErrors(['g-recaptcha-response']);
});

test('contact form rejects invalid recaptcha token when enabled', function () {
    config([
        'recaptcha.enabled' => true,
        'recaptcha.secret_key' => 'test-secret',
    ]);

    Http::fake([
        'www.google.com/recaptcha/api/siteverify' => Http::response([
            'success' => false,
        ]),
    ]);

    $response = $this->post(route('contact.store'), [
        'name' => 'Client Test',
        'email' => 'client@example.com',
        'phone' => '+224621630916',
        'message' => 'Message de test.',
        'g-recaptcha-response' => 'invalid-token',
    ]);

    $response->assertSessionHasErrors(['g-recaptcha-response']);
});

test('agent application rejects missing recaptcha when enabled', function () {
    config([
        'recaptcha.enabled' => true,
        'recaptcha.secret_key' => 'test-secret',
    ]);

    $offer = JobOffer::factory()->create();

    $response = $this->post(route('carrieres.store', $offer), [
        'first_name' => 'Test',
        'last_name' => 'Agent',
        'phone' => '+224600000000',
        'commune_id' => '104',
        'consent' => '1',
    ]);

    $response->assertSessionHasErrors(['g-recaptcha-response']);
});

test('contact page shares recaptcha props when enabled', function () {
    config([
        'recaptcha.enabled' => true,
        'recaptcha.site_key' => 'site-key-for-test',
        'recaptcha.language' => 'fr',
    ]);

    $this->get(route('contact'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('recaptcha.enabled', true)
            ->where('recaptcha.siteKey', 'site-key-for-test')
            ->where('recaptcha.language', 'fr'));
});

test('contact page hides recaptcha when disabled', function () {
    config([
        'recaptcha.enabled' => false,
        'recaptcha.site_key' => 'site-key-for-test',
        'recaptcha.language' => 'fr',
    ]);

    $this->get(route('contact'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('recaptcha.enabled', false)
            ->where('recaptcha.siteKey', null));
});

test('contact form accepts valid recaptcha token when enabled', function () {
    Mail::fake();

    config([
        'recaptcha.enabled' => true,
        'recaptcha.secret_key' => 'test-secret',
    ]);

    Http::fake([
        'www.google.com/recaptcha/api/siteverify' => Http::response([
            'success' => true,
        ]),
    ]);

    $response = $this->post(route('contact.store'), [
        'name' => 'Client Test',
        'email' => 'client@example.com',
        'phone' => '+224621630916',
        'site_location' => 'Lambanyi',
        'privacy_consent' => '1',
        'message' => 'Message de test.',
        'g-recaptcha-response' => 'valid-token',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');
});
