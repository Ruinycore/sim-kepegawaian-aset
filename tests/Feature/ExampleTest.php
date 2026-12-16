<?php

it('mengalihkan halaman utama ke dashboard lalu login untuk tamu', function () {
    $this->get('/')->assertRedirect('/dashboard');
    $this->get('/login')->assertOk()->assertSee('SIM Kepegawaian');
});
