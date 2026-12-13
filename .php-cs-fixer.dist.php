<?php
declare(strict_types=1);

$finder = (new PhpCsFixer\Finder())
    ->in([
        __DIR__ . '/app',
        __DIR__ . '/core',
        __DIR__ . '/config',
    ])
    ->exclude([
        'Views',
    ])
    ->name('*.php');

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(true)
    ->setIndent('    ')
    // Indeks Git dan .editorconfig memakai LF kanonis, tetapi working tree Windows memakai CRLF via core.autocrlf=true.
    // Menonaktifkan rule line_ending mencegah php-cs-fixer bentrok dengan konversi EOL Git lintas OS.
    ->setLineEnding(PHP_EOL)
    ->setRules([
        '@PSR12' => true,
        'braces_position' => [
            'classes_opening_brace' => 'same_line',
            'functions_opening_brace' => 'same_line',
            'anonymous_classes_opening_brace' => 'same_line',
            'anonymous_functions_opening_brace' => 'same_line',
            'control_structures_opening_brace' => 'same_line',
        ],
        'blank_line_after_opening_tag' => false,
        'linebreak_after_opening_tag' => true,
        'line_ending' => false,
        'declare_strict_types' => true,
        'indentation_type' => true,
        'no_closing_tag' => true,
        'no_trailing_whitespace' => true,
        'no_trailing_whitespace_in_comment' => true,
        'no_unused_imports' => true,
        'ordered_imports' => [
            'sort_algorithm' => 'alpha',
        ],
        'single_blank_line_at_eof' => true,
        'whitespace_after_comma_in_array' => true,
    ])
    ->setFinder($finder);
