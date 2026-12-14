<?php

use Inertia\Testing\AssertableInertia as Assert;

it('renders the public landing page without authenticated user data', function () {
    $response = $this->get(route('home'));

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('welcome')
            ->where('auth.user', null)
            ->etc());
});

it('renders a public entry page for each module', function (string $routeName, string $moduleCode) {
    $response = $this->get(route($routeName));

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('modules/entry')
            ->has('module', fn (Assert $page) => $page
                ->where('code', $moduleCode)
                ->has('name')
                ->has('description'))
            ->where('auth.user', null)
            ->etc());
})->with([
    'PKL portal' => ['pkl.entry', 'pkl'],
    'LMS portal' => ['lms.entry', 'lms'],
]);

it('renders the public SPMB dashboard', function () {
    $this->get(route('spmb.entry'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('spmb/index')
            ->where('filters.application_number', '')
            ->where('result', null)
            ->where('auth.user', null)
            ->etc());
});
