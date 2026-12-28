<?php

declare(strict_types = 1);

namespace Quidam\Addon;

use ReflectionClass;
use ReflectionParameter;
use ReflectionProperty;

/**
 * Element type of an array from its docblock - list<Item>, array<Item>, array<int, Item>, iterable<Item> or Item[],
 * in "@param" of the constructor or "@var" of the property. Class names are resolved like PHP does: imports of the
 * file, then the namespace.
 *
 * Returns class name, 'int', 'float', 'bool' or 'string'; null when there's no such docblock, for string keys, or for
 * types it doesn't read (unions, shapes, generics).
 *
 * @internal
 */
final class DocblockListType
{
    private const string TYPE_PATTERN = <<<'REGEX'
        (?:\??(?:non-empty-)?(?:list|array|iterable)<\s*(?:int\s*,\s*)?(?<generic>[\\\w]+)\s*>|(?<short>[\\\w]+)\[\])(?:\|null)?
        REGEX;

    /** @var array<string, array<string, string>> imports (lowercase alias => class name) by class */
    private static array $imports = [];

    public static function ofParameter(ReflectionParameter $parameter): ?string
    {
        $class = $parameter->getDeclaringClass();

        if ($class === null) {
            return null;
        }

        $docblock = (string) $parameter->getDeclaringFunction()->getDocComment();
        $type = self::find('/@param\s+' . self::TYPE_PATTERN . '\s+\$' . $parameter->getName() . '\b/', $docblock, $class);

        if ($type !== null || !$parameter->isPromoted() || !$class->hasProperty($parameter->getName())) {
            return $type;
        }

        return self::ofProperty($class->getProperty($parameter->getName()));
    }

    public static function ofProperty(ReflectionProperty $property): ?string
    {
        return self::find('/@var\s+' . self::TYPE_PATTERN . '(?=[\s*])/', (string) $property->getDocComment(), $property->getDeclaringClass());
    }

    /** @param ReflectionClass<object> $class */
    private static function find(string $pattern, string $docblock, ReflectionClass $class): ?string
    {
        if (preg_match($pattern, $docblock, $match) !== 1) {
            return null;
        }

        $type = $match['generic'] !== '' ? $match['generic'] : $match['short'] ?? '';

        return match (strtolower($type)) {
            'int', 'float', 'bool', 'string' => strtolower($type),
            'self', 'static' => $class->getName(),
            default => self::resolve($type, $class),
        };
    }

    /** @param ReflectionClass<object> $class */
    private static function resolve(string $type, ReflectionClass $class): ?string
    {
        if (str_starts_with($type, '\\')) {
            $name = substr($type, 1);
        } else {
            [$first, $rest] = [...explode('\\', $type, 2), ''];
            $import = self::imports($class)[strtolower($first)] ?? null;
            $name = match (true) {
                $import !== null => $import . ($rest !== '' ? '\\' . $rest : ''),
                $class->inNamespace() => $class->getNamespaceName() . '\\' . $type,
                default => $type,
            };
        }

        return class_exists($name) || interface_exists($name) ? $name : null;
    }

    /**
     * "use" statements above the class
     *
     * @param ReflectionClass<object> $class
     * @return array<string, string>
     */
    private static function imports(ReflectionClass $class): array
    {
        if (isset(self::$imports[$class->getName()])) {
            return self::$imports[$class->getName()];
        }

        $file = $class->getFileName();
        $lines = $file !== false && is_file($file) ? file($file) : false;
        $source = implode('', array_slice($lines !== false ? $lines : [], 0, (int) $class->getStartLine() - 1));
        preg_match_all('/^\s*use\s+(?!function\s|const\s)([^;({]+)(?:\{([^}]*)\})?\s*;/mi', $source, $statements, PREG_SET_ORDER);
        $imports = [];

        foreach ($statements as $statement) {
            // "use A\{B, C as D};" has a prefix, "use A\B, A\C;" doesn't
            $prefix = isset($statement[2]) ? trim($statement[1]) : '';

            foreach (explode(',', $statement[2] ?? $statement[1]) as $import) {
                if (preg_match('/^\s*([\\\\\w]+)(?:\s+as\s+(\w+))?\s*$/i', $import, $match) !== 1) {
                    continue;
                }

                $name = ltrim($prefix . $match[1], '\\');
                $alias = $match[2] ?? substr((string) strrchr('\\' . $name, '\\'), 1);
                $imports[strtolower($alias)] = $name;
            }
        }

        return self::$imports[$class->getName()] = $imports;
    }
}
