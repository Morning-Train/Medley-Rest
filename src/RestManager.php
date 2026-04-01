<?php

namespace MorningMedley\Rest;

use Illuminate\Contracts\Foundation\Application;
use MorningMedley\Rest\Classes\RestCollection;
use MorningMedley\Rest\Classes\RestLocator;
use Symfony\Component\Finder\Finder;

class RestManager
{
    protected array $paths = [];
    protected RestCollection $restCollection;

    public function __construct(protected Application $app)
    {
        $this->restCollection = $this->app->make(RestCollection::class);
    }

    public function load(): void
    {
        $this->restCollection->load();
    }

    public function locate(): void
    {
        if ($this->controllersAreCached()) {
            $this->restCollection->add(require $this->getCachePath());
        } else {
            $paths = $this->app->make('config')->get('rest.paths');
            foreach ([...$paths, ...$this->paths] as $controllerPath) {
                [$namespace, $path] = $controllerPath;
                $locator = $this->app->make(RestLocator::class);
                $this->restCollection->add($locator->locate($path, $namespace, $this->app->make(Finder::class)));
            }
        }
    }

    public function register(string $namespace, string $path): void
    {
        $this->paths[] = [$namespace, $path];
    }

    public function controllers(): array
    {
        return $this->restCollection->controllers();
    }

    public function restCollection(): RestCollection
    {
        return $this->restCollection;
    }

    public function getCachePath(): string
    {
        return $this->app->bootstrapPath('cache/rest.php');
    }

    public function controllersAreCached(): bool
    {
        return file_exists($this->getCachePath());
    }
}
