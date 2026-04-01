<?php

namespace MorningMedley\Rest\Classes;

use Illuminate\Contracts\Foundation\Application;
use MorningMedley\Rest\Contracts\RestController;

class RestCollection
{
    /**
     * @var string[]
     */
    private array $controllers = [];

    private bool $loaded = false;

    public function __construct(protected Application $app)
    {

    }

    /**
     * Add one or more classes for Hooking
     *
     * @param  string|string[]  $classes
     * @return void
     */
    public function add(string|array $classes): void
    {
        if ($this->loaded) {
            $this->loadControllers((array) $classes);
        }

        $this->controllers = [...$this->controllers, ...(array) $classes];
    }

    /**
     * Get current Hook list
     *
     * @return string[]
     */
    public function controllers(): array
    {
        return $this->controllers;
    }

    /**
     * Load and clear Hooks
     *
     * @return bool
     */
    public function load(): bool
    {
        if ($this->loaded) {
            return false;
        }

        $this->loadControllers($this->controllers());

        $this->loaded = true;

        return true;
    }

    public function loadControllers(array $classes): void
    {
        foreach ($classes as $class) {
            if (class_exists($class)) {
                try {
                    $this->app->make($class)?->registerRoutes();
                } catch (\Throwable $e) {

                }
            }
        }
    }
}
