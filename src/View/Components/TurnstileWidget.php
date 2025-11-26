<?php

namespace DanieleDeSantis\LaravelTurnstile\View\Components;

use Illuminate\View\Component;

class TurnstileWidget extends Component
{
    public string $sitekey;

    public string $theme;

    public string $size;

    public string $fieldName;

    public ?string $callback;

    public ?string $errorCallback;

    public ?string $expiredCallback;

    /**
     * Create a new component instance.
     */
    public function __construct(
        ?string $sitekey = null,
        string $theme = 'auto',
        string $size = 'normal',
        string $fieldName = 'cf-turnstile-response',
        ?string $callback = null,
        ?string $errorCallback = null,
        ?string $expiredCallback = null
    ) {
        $this->sitekey = $sitekey ?? config('turnstile.sitekey');
        $this->theme = $theme;
        $this->size = $size;
        $this->fieldName = $fieldName;
        $this->callback = $callback;
        $this->errorCallback = $errorCallback;
        $this->expiredCallback = $expiredCallback;
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render()
    {
        return view('turnstile::components.turnstile-widget');
    }

    /**
     * Determine if Turnstile is enabled.
     */
    public function isEnabled(): bool
    {
        return config('turnstile.enabled') && ! empty($this->sitekey);
    }
}
