<?php

namespace MorningMedley\Rest\Console;

use Illuminate\Console\GeneratorCommand;
use Illuminate\Console\ManuallyFailedException;
use Illuminate\Contracts\Console\PromptsForMissingInput;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Support\Str;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

use function Laravel\Prompts\select;

#[AsCommand(name: 'make:rest-controller')]
class RestMakeCommand extends GeneratorCommand implements PromptsForMissingInput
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
     * @throws FileNotFoundException
     */
    protected function buildClass($name)
    {
        $contents = parent::buildClass($name);
        $resourceName = Str::slug(implode(' ', Str::ucsplit($this->getNameInput()))); // kebab-case version of name

        if ($this->getControllerType() === 'model') {
            $model = $this->option('model');

            $contents = str_replace(
                ['{{ modelnamespace }}', '{{ modelname }}'],
                [$this->qualifyModel($model), $model],
                $contents,
            );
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
    protected function getPath($name): string
    {
        return $this->controllerPath($this->getClassName() . '.php');
    }

    /**
     * Get the destination directory path.
     *
     * @param  string  $file
     * @return string
     */
    protected function controllerPath(string $file = ''): string
    {
        $basePath = $this->laravel['config']['rest.paths'][0][1] ?? 'app/Http/Rest';

        $file = implode(DIRECTORY_SEPARATOR, [$basePath, $file]);

        return $this->getLaravel()->basePath($file ? DIRECTORY_SEPARATOR.$file : $file);
    }

    /**
     * Get the full namespace for a given class, without the class name.
     *
     * @param  string  $name
     * @return string
     */
    protected function getNamespace($name): string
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
    protected function getNameInput(): string
    {
        $name = trim($this->argument('name'));
        if (str_ends_with($name, 'Controller')) {
            $name = substr($name, 0, -10);
        }

        return $name;
    }

    /**
     * Get the stub file for the generator.
     *
     * @return string
     */
    protected function getStub(): string
    {
        return match ($this->getControllerType()) {
            'basic' => $this->resolveStubPath('/stubs/basic-controller.stub'),
            'model' => $this->resolveStubPath('/stubs/model-controller.stub'),
            default => $this->resolveStubPath('/stubs/resource-controller.stub'),
        };
    }

    /**
     * Perform actions after the user was prompted for missing arguments.
     *
     * @param  InputInterface  $input
     * @param  OutputInterface  $output
     * @return void
     */
    protected function afterPromptingForMissingArguments(InputInterface $input, OutputInterface $output): void
    {
        $type = $input->getOption('type');

        if (! in_array($type, ['basic', 'model', 'resource'], true)) {
            $type = select('Which REST controller type would you like?', [
                'basic' => 'Basic',
                'model' => 'Model Resource',
                'resource' => 'Generic Resource',
            ]);

            $input->setOption('type', $type);
        }

        if ($type !== 'model') {
            return;
        }

        $model = $input->getOption('model');

        if (! empty($model)) {
            return;
        }

        $availableModels = $this->findAvailableModels();

        if ($availableModels === []) {
            throw new ManuallyFailedException('No models were found.');
        }

        $input->setOption('model', select(
            'Which model should this controller use?',
            array_combine($availableModels, $availableModels),
        ));
    }

    /**
     * Get the controller type from the input options, defaulting to "basic" if not provided or invalid.
     *
     * @return string
     */
    protected function getControllerType(): string
    {
        $type = $this->option('type');

        if (in_array($type, ['basic', 'resource', 'model'], true)) {
            return $type;
        }

        return 'basic';
    }

    /**
     * Resolve the fully-qualified path to the stub.
     *
     * @param  string  $stub
     * @return string
     */
    protected function resolveStubPath(string $stub): string
    {
        return file_exists($customPath = $this->laravel->basePath(trim($stub, '/')))
            ? $customPath
            : __DIR__.$stub;
    }

    /**
     * Get the console command arguments.
     *
     * @return array
     */
    protected function getOptions(): array
    {
        return [
            ['force', 'f', InputOption::VALUE_NONE, 'Create the controller even if the controller already exists.'],
            ['type', 't', InputOption::VALUE_OPTIONAL, 'The controller stub type to use (basic, resource, model).'],
            ['model', 'm', InputOption::VALUE_OPTIONAL, 'Create REST controller for a model. Uses "name" if short syntax is used.', false],
        ];
    }
}
