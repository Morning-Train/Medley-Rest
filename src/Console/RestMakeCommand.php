<?php

namespace MorningMedley\Rest\Console;

use Illuminate\Console\Concerns\CreatesMatchingTest;
use Illuminate\Console\GeneratorCommand;
use Illuminate\Console\ManuallyFailedException;
use Illuminate\Support\Str;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputOption;
use function Laravel\Prompts\confirm;

#[AsCommand(name: 'make:rest-controller')]
class RestMakeCommand extends GeneratorCommand
{
    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a new REST controller';

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $name = 'make:rest-controller';

    /**
     * The type of file being generated.
     *
     * @var string
     */
    protected $type = 'RestController';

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
        $contents = parent::buildClass($name);
        $resourceName = Str::slug(implode(' ', Str::ucsplit($this->getNameInput()))); // kebab-case version of name

        if ($this->option('model') !== false) {
            $contents = $this->replaceModelVarsInStub($contents);
        }

        return str_replace(
            ['{{ classname }}', '{{ resourcename }}'],
            [$this->getClassName(), $resourceName],
            $contents,
        );
    }

    /**
     * Get the file destination path.
     *
     * @param  string  $name
     * @return string
     */
    protected function getPath($name)
    {
        return $this->controllerPath(
            $this->getClassName() . '.php',
        );
    }

    /**
     * Get the destination directory path.
     *
     * @param  string  $file
     *
     * @return string
     */
    protected function controllerPath($file = '')
    {
        $basePath = $this->laravel['config']['rest.paths'][0][1] ?? 'app/Http/Rest';

        $file = implode(DIRECTORY_SEPARATOR, [$basePath, $file]);

        return $this->getLaravel()->basePath($file ? DIRECTORY_SEPARATOR . $file : $file);
    }

    /**
     * Get the full namespace for a given class, without the class name.
     *
     * @param  string  $name
     * @return string
     */
    protected function getNamespace($name)
    {
        return $this->laravel['config']['rest.paths'][0][0] ?? 'Http/Rest';
    }

    /**
     * Get the rest controller class name
     *
     * @return string
     */
    protected function getClassName(): string
    {
        return $this->getNameInput() . 'Controller';
    }

    /**
     * Get the desired resource name from the input without "Controller".
     *
     * @return string
     */
    protected function getNameInput()
    {
        $name = trim($this->argument('name'));
        if (str_ends_with($name, 'Controller')) {
            $name = substr($name, -10, strlen($name) - 10);
        }

        return $name;
    }

    protected function replaceModelVarsInStub(string $contents): string
    {
        $model = $this->option('model');
        if ($model === null) {
            $availableModels = $this->findAvailableModels();
            $name = $this->getNameInput();

            // Allow making rest controller for non-existing model if --force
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
            ['force', 'f', InputOption::VALUE_NONE, 'Create the controller even if the controller already exists.'],
            [
                'model',
                'm',
                InputOption::VALUE_OPTIONAL,
                'Create REST controller for a model. Uses "name" if short syntax is used.',
                false,
            ],
        ];
    }
}

