<?php

$rules = ['@PSR12' => true, 'strict_param' => true];
return (new PhpCsFixer\Config())->setRiskyAllowed(true)->setRules($rules)->setFinder(
    PhpCsFixer\Finder::create()->in(__DIR__.'/src')
);
