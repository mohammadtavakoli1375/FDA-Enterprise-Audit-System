<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Set\ValueObject\LevelSetList;
use Rector\Set\ValueObject\SetList;
use Rector\TypeDeclaration\Rector\ClassMethod\AddVoidReturnTypeWhereNoReturnRector;
use Rector\TypeDeclaration\Rector\Property\TypedPropertyFromStrictConstructorRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromStrictTypedCallRector;
use Rector\TypeDeclaration\Rector\ClassMethod\AddReturnTypeDeclarationRector;
use Rector\TypeDeclaration\Rector\Param\ParamTypeDeclarationRector;
use Rector\CodeQuality\Rector\Class_\InlineConstructorDefaultToPropertyRector;
use Rector\CodeQuality\Rector\If_\SimplifyIfReturnBoolRector;
use Rector\CodeQuality\Rector\Foreach_\UnusedForeachValueToArrayKeysRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveUnusedPrivateMethodRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveUnusedPublicMethodRector;
use Rector\DeadCode\Rector\Property\RemoveUnusedPrivatePropertyRector;
use Rector\DeadCode\Rector\ClassConst\RemoveUnusedPrivateClassConstantRector;

return static function (RectorConfig $rectorConfig): void {
    // Paths to refactor
    $rectorConfig->paths([
        __DIR__ . '/backend',
        __DIR__ . '/api',
    ]);
    
    // Skip paths
    $rectorConfig->skip([
        __DIR__ . '/backend/cache',
        __DIR__ . '/backend/logs',
        __DIR__ . '/vendor',
        __DIR__ . '/node_modules',
    ]);
    
    // PHP version target
    $rectorConfig->phpVersion(\Rector\Core\ValueObject\PhpVersion::PHP_82);
    
    // Safe rule sets only (no risky transformations)
    $rectorConfig->sets([
        LevelSetList::UP_TO_PHP_82,
        SetList::CODE_QUALITY,
        SetList::DEAD_CODE,
        SetList::TYPE_DECLARATION,
        SetList::EARLY_RETURN,
        SetList::INSTANCEOF,
    ]);
    
    // Individual safe rules
    $rectorConfig->rules([
        // Type declarations (safe)
        AddVoidReturnTypeWhereNoReturnRector::class,
        TypedPropertyFromStrictConstructorRector::class,
        ReturnTypeFromStrictTypedCallRector::class,
        AddReturnTypeDeclarationRector::class,
        ParamTypeDeclarationRector::class,
        
        // Code quality improvements (safe)
        InlineConstructorDefaultToPropertyRector::class,
        SimplifyIfReturnBoolRector::class,
        UnusedForeachValueToArrayKeysRector::class,
        
        // Dead code removal (safe)
        RemoveUnusedPrivateMethodRector::class,
        RemoveUnusedPrivatePropertyRector::class,
        RemoveUnusedPrivateClassConstantRector::class,
    ]);
    
    // Skip risky rules that might break functionality
    $rectorConfig->skip([
        // Skip public method removal (might be used externally)
        RemoveUnusedPublicMethodRector::class,
        
        // Skip rules that might change behavior
        \Rector\Php80\Rector\FunctionLike\MixedTypeRector::class,
        \Rector\Php81\Rector\Property\ReadOnlyPropertyRector::class,
        \Rector\CodeQuality\Rector\ClassMethod\LocallyCalledStaticMethodToNonStaticRector::class,
        
        // Skip database-related transformations
        '*/models/*.php' => [
            \Rector\TypeDeclaration\Rector\Property\PropertyTypeDeclarationRector::class,
        ],
        
        // Skip API endpoints (might change contracts)
        '*/api/*.php' => [
            \Rector\CodeQuality\Rector\ClassMethod\LocallyCalledStaticMethodToNonStaticRector::class,
        ],
    ]);
    
    // Parallel processing
    $rectorConfig->parallel();
    
    // Cache directory
    $rectorConfig->cacheDirectory(__DIR__ . '/.rector-cache');
    
    // Import names
    $rectorConfig->importNames();
    $rectorConfig->importShortClasses(false);
    
    // File extensions
    $rectorConfig->fileExtensions(['php']);
    
    // Bootstrap files
    $rectorConfig->bootstrapFiles([
        __DIR__ . '/backend/config.php',
    ]);
};