<?php
// See: https://github.com/FriendsOfPHP/PHP-CS-Fixer/blob/master/doc/rules/index.rst
$finder = (new PhpCsFixer\Finder())
    ->in(__DIR__)
    ->exclude('var')
    ->exclude('vendor');

return (new PhpCsFixer\Config())
    ->setRules([
        '@Symfony' => true,
        'array_indentation' => true,
        'compact_nullable_typehint' => true,
        'indentation_type' => true,
        'single_quote' => true,
        'no_spaces_around_offset' => true,
        'no_trailing_whitespace' => true,
        'space_after_semicolon' => true,
    ])
    ->setFinder($finder)
    ->setRiskyAllowed(true);
