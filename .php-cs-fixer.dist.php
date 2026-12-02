
<?php

use PhpCsFixer\Config;
use PhpCsFixer\Finder;

$finder = Finder::create()
    ->in([
        __DIR__ . '/src',
        __DIR__ . '/config',
        __DIR__ . '/migrations',
        __DIR__ . '/tests',
    ]);

return (new Config())
    ->setRiskyAllowed(true)
    ->setRules([
        '@Symfony' => true,
        'array_syntax' => ['syntax' => 'short'],
        'void_return' => true,
        'phpdoc_to_comment' => false,
        'native_function_invocation' => [
            'include' => ['@all'],
            'scope' => 'all',
        ],
    ])
    ->setFinder($finder);
