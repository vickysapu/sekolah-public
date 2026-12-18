<?php

use Inertia\Testing\AssertableInertia as Assert;

it('menampilkan landing page', function () {
    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Landing')
            ->where('canLogin', true));
});