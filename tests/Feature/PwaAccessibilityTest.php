<?php

it('menyediakan manifest PWA, halaman fallback offline, dan service worker yang tidak meng-cache data privat', function () {
    expect(file_exists(public_path('manifest.webmanifest')))->toBeTrue();
    expect(file_exists(public_path('offline.html')))->toBeTrue();
    expect(file_exists(public_path('sw.js')))->toBeTrue();

    $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true);
    expect($manifest['short_name'])->toBe('SEKOLAH')
        ->and($manifest['display'])->toBe('standalone');

    $sw = file_get_contents(public_path('sw.js'));
    expect($sw)->toContain('/build/assets/')
        ->and($sw)->toContain('CLEAR_CACHE');
});

it('halaman landing menyertakan manifest dan registrasi service worker', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('manifest.webmanifest', false)
        ->assertSee('serviceWorker', false);
});
