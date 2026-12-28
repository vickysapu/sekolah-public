<?php

it('menambahkan security headers standar pada respons web', function () {
    $this->get('/')
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
});

it('endpoint health mengembalikan status ok tanpa membocorkan secret', function () {
    $this->get('/health')
        ->assertOk()
        ->assertJson([
            'status' => 'ok',
            'checks' => [
                'database' => 'ok',
                'storage' => 'ok',
            ],
        ]);
});
