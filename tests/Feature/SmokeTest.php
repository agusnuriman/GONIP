<?php

it('renders the inertia home page', function () {
    $this->get('/')->assertInertia(fn ($page) =>
        $page->component('Home')->where('greeting', 'GONIP'));
});
