<?php

namespace Josrom\LaravelDeveloperLogins\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Josrom\LaravelDeveloperLogins\DeveloperLogins;
use Josrom\LaravelDeveloperLogins\Exceptions\ConfigurationException;
use Josrom\LaravelDeveloperLogins\Http\Requests\LoginAsRequest;

class DeveloperLoginsController extends Controller
{
    public function __construct(
        protected DeveloperLogins $developerLogins
    ) {
    }

    public function __invoke(LoginAsRequest $request): RedirectResponse
    {
        try {
            return $this->developerLogins->login($request->validated('credentials'));
        } catch (ConfigurationException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
