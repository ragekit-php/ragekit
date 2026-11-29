<?php

declare(strict_types=1);

namespace RageKit\Cli\Slint;

use RageKit\Cli\Rageblade\Node;
use RageKit\Cli\Templates\Element;
use RageKit\Cli\Templates\TemplateException;

/**
 * The arguments of a method shown in a template ({{ running('staging') }}): literals only, checked
 * against the method's parameters at build time, since the generated code calls the method with
 * them as written (PHP's own type rules: an int fits a float parameter, nothing else converts).
 */
final class LiteralArgs
{
    /**
     * @param string $label how the template wrote the call, e.g. running() or $store->jobs->count()
     * @param list<Node> $nodes
     * @param array{return: string, params: list<string>, names: list<string>, required: int} $method
     * @return list<string|int|float|bool>
     */
    public static function check(string $label, array $nodes, array $method, Element $at): array
    {
        $values = [];
        foreach ($nodes as $node) {
            $values[] = self::literal($node)
                ?? throw TemplateException::at($at, "$label: templates pass only literal arguments (strings, numbers, true/false)");
        }
        $params = $method['params'];
        if (count($values) < $method['required'] || count($values) > count($params)) {
            $required = $method['required'];
            $takes = $required === count($params) ? (string) $required : "$required to " . count($params);
            throw TemplateException::at($at, "$label takes $takes argument(s), the template passes " . count($values));
        }
        foreach ($values as $i => $value) {
            $type = ltrim($params[$i], '?');
            $fits = match ($type) {
                'string' => is_string($value),
                'int' => is_int($value),
                'float' => is_int($value) || is_float($value),
                'bool' => is_bool($value),
                'mixed' => true,
                default => false,
            };
            if (!$fits) {
                $name = isset($method['names'][$i]) ? '$' . $method['names'][$i] : (string) ($i + 1);
                throw TemplateException::at($at, "$label: argument " . ($i + 1) . ' is ' . self::shown($value) . ", the parameter $name is " . ($type === 'int' ? 'an' : 'a') . " $type");
            }
            if ($type === 'float' && is_int($value)) {
                $values[$i] = (float) $value;
            }
        }
        return $values;
    }

    /** The arguments as PHP source: var_export'ed literals, so TypePHP sees plain constants. */
    public static function php(array $args): string
    {
        return implode(', ', array_map(fn($value) => is_float($value) ? self::float($value) : var_export($value, true), $args));
    }

    /** A binding/field key suffix: one binding per argument list. */
    public static function key(array $args): string
    {
        return $args === [] ? '' : '(' . json_encode($args, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR) . ')';
    }

    private static function literal(Node $node): string|int|float|bool|null
    {
        return match ($node->kind) {
            'string' => (string) $node->value,
            'int' => (int) $node->value,
            'float' => (float) $node->value,
            'bool' => (bool) $node->value,
            'neg' => in_array($node->children[0]->kind, ['int', 'float'], true) ? -self::literal($node->children[0]) : null,
            default => null,
        };
    }

    private static function float(float $value): string
    {
        $text = var_export($value, true);
        return str_contains($text, '.') || str_contains($text, 'E') || str_contains($text, 'N') ? $text : "$text.0";
    }

    private static function shown(string|int|float|bool $value): string
    {
        return match (true) {
            is_string($value) => "the text '$value'",
            is_bool($value) => $value ? 'true' : 'false',
            default => (string) $value,
        };
    }
}
