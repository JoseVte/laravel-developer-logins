<?php

namespace Josrom\LaravelDeveloperLogins\View\Components;

use Illuminate\View\Component;
use Josrom\LaravelDeveloperLogins\DeveloperLogins;

class LoginButtons extends Component
{
    public array $users = [];

    public bool $showWarning;

    public function __construct(
        protected DeveloperLogins $developerLogins
    ) {
        $this->users = $this->developerLogins->getUsers();
        $this->showWarning = config('developer-logins.show_warning', true);
    }

    public function shouldRender(): bool
    {
        return $this->developerLogins->isEnabled() && ! empty($this->users);
    }

    public function render(): \Illuminate\View\View|\Illuminate\Contracts\View\View|\Illuminate\Contracts\View\Factory
    {
        return view('developer-logins::components.login-buttons');
    }
}
