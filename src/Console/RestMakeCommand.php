<?php

namespace MorningMedley\Rest\Console;

use Illuminate\Console\Concerns\CreatesMatchingTest;
use Illuminate\Console\GeneratorCommand;
use Illuminate\Console\ManuallyFailedException;
use Illuminate\Support\Str;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputOption;
use function Laravel\Prompts\confirm;

#[AsCommand(name: 'make:rest')]
class RestMakeCommand extends GeneratorCommand
{
    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a new rest controller';

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $name = 'make:rest';

    /**
     * The type of file being generated.
     *
     * @var string
     */
    protected $type = 'Rest';

    /**
     * Build the class with the given name.
     *
     * @param  string  $name
     * @return string
     *
     * @throws \Illuminate\Contracts\Filesystem\FileNotFoundException
     */
    protected function buildClass($name)
    {
        [$className, $namespace] = $this->parseName($this->getNameInput());

        $contents = parent::buildClass($name);
        $resourcename = Str::slug(implode(' ', Str::ucsplit(str_replace('Controller', '', $className))));

        if ($this->option('model') !== false) {
            $contents = $this->replaceModelVarsInStub($contents);
        }

        return str_replace(
            ['{{ classname }}', '{{ controllernamespace }}', '{{ resourcename }}'],
            [$className, $namespace, $resourcename],
            $contents,
        );
    }

    /**
     * Get the destination view path.
     *
     * @param  string  $name
     * @return string
     */
    protected function getPath($name)
    {
        return $this->controllerPath(
            $this->trailingController($this->getNameInput()) . '.php',
        );
    }

    protected function trailingController(string $name): string
    {
        if (! str_ends_with($name, 'Controller')) {
            $name .= 'Controller';
        }

        return $name;
    }

    protected function controllerPath($path = '')
    {
        $basePath = $this->laravel['config']['rest.paths'][0][1] ?? 'app/Http/Rest';

        $path = implode(DIRECTORY_SEPARATOR, [$basePath, $path]);

        return $this->getLaravel()->basePath() . ($path ? DIRECTORY_SEPARATOR . $path : $path);
    }

    protected function parseName($name)
    {
        $name = $this->trailingController($name);
        $parts = explode('/', $name);
        $className = array_pop($parts);

        $baseNamespace = $this->laravel['config']['rest.paths'][0][0] ?? 'Http/Rest';
        $nameSpace = implode('\\', [$baseNamespace, ...$parts]);

        return [$className, $nameSpace];
    }

    /**
     * Get the desired hook name from the input.
     *
     * @return string
     */
    protected function getNameInput()
    {
        $name = trim($this->argument('name'));

        return $name;
    }

    protected function replaceModelVarsInStub(string $contents): string
    {
        $model = $this->option('model');
        if ($model === null) {
            $availableModels = $this->findAvailableModels();
            $name = $this->getNameInput();
            if (str_ends_with($name, 'Controller')) {
                // Name without "Controller"
                $name = substr($name, -10, strlen($name) - 10);
            }
            if (in_array($name, $availableModels) || $this->option('force')) {
                $model = $name;
            } else {
                throw new ManuallyFailedException('Model "' . $name . '" does not exist.');
            }
        }

        return str_replace(
            ['{{ modelnamespace }}', '{{ modelname }}'],
            [$this->qualifyModel($model), $model],
            $contents,
        );
    }

    /**
     * Get the stub file for the generator.
     *
     * @return string
     */
    protected function getStub()
    {
        if ($this->option('model') !== false) {
            return $this->resolveStubPath(
                '/stubs/model-rest-controller.stub',
            );
        }

        return $this->resolveStubPath(
            '/stubs/rest-controller.stub',
        );
    }

    /**
     * Resolve the fully-qualified path to the stub.
     *
     * @param  string  $stub
     * @return string
     */
    protected function resolveStubPath($stub)
    {
        return file_exists($customPath = $this->laravel->basePath(trim($stub, '/')))
            ? $customPath
            : __DIR__ . $stub;
    }

    /**
     * Get the console command arguments.
     *
     * @return array
     */
    protected function getOptions()
    {
        return [
            ['force', 'f', InputOption::VALUE_NONE, 'Create the controller even if the controller already exists'],
            ['model', 'm', InputOption::VALUE_OPTIONAL, 'Create controller for model. Uses name if value is not specified.', false],
        ];
    }
}

