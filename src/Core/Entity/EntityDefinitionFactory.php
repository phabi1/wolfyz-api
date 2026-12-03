<?php

namespace App\Core\Entity;

use App\Core\PhpFileCache;

class EntityDefinitionFactory
{
    public static function create()
    {
        // include, not include_once: a second call must get the definitions too.
        $definitions = PhpFileCache::remember('entities.php', fn () => include CONFIG_DIR . '/entities.php');
        $entityDefinition = new EntityDefinition();
        foreach ($definitions as $name => $definition) {
            $entityDefinition->register($name, $definition);
        }
        return $entityDefinition;
    }
}