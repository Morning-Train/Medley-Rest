<?php

namespace MorningMedley\Facades;

use Illuminate\Support\Facades\Facade;
use MorningMedley\Rest\Classes\RestCollection;

/**
 * @method static void register(string $namespace, string $path)    // Register a namespace and path containing rest controllers
 * @method static void locate()                                     // Locate rest controllers in paths
 * @method static array controllers()                               // Get rest controllers from collection
 * @method static RestCollection restCollection()              // Get collection instance
 * @method static string getCachePath()                             // Get path to cache file
 * @method static bool controllersAreCached()                       // Cache file exists
 * @method static void load()                                       // Load all rest controller classes
 */
class Rest extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \MorningMedley\Rest\RestManager::class;
    }
}
