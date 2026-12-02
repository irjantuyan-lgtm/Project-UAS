<?php

test('returns a successful response', function () {
    $response = $this->get(route('home'));

    $response->assertOk();
});

test('desta page displays its own view', function () {
    $response = $this->get(route('desta'));

    $response->assertOk()
        ->assertSee('Ini adalah halaman Laravel pertama Desta.');
});
