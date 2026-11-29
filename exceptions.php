<?php

function detectSqlInjectionScenario(string $value): ?string
{
    $scenarios = [
        'union_query' => '/\bunion\b[\s\S]{0,40}\bselect\b/i',
        'boolean_condition' => '/\b(?:or|and)\b\s+(?:\d+|[\'"][^\'"]*[\'"])\s*=\s*(?:\d+|[\'"][^\'"]*[\'"])/i',
        'stacked_query' => '/;\s*(?:select|insert|update|delete|drop|alter|create|call|execute)\b/i',
        'time_delay' => '/\b(?:sleep|benchmark|pg_sleep)\s*\(|\bwaitfor\s+delay\b/i',
        'error_based' => '/\b(?:extractvalue|updatexml)\s*\(/i',
        'metadata_probe' => '/\b(?:information_schema|mysql\.user|pg_catalog|sqlite_master)\b/i',
        // Require a SQL-like boundary before an opening block comment. This avoids
        // treating common media ranges such as "*/*" as an SQL comment.
        'sql_comment' => '/(?:--(?:\s|$)|#(?:\s|$)|(?:^|[\s\'\"])\/\*)/i',
    ];

    foreach ($scenarios as $name => $pattern) {
        if (preg_match($pattern, $value) === 1) {
            return $name;
        }
    }

    return null;
}

/** Append each request containing a detected SQL injection pattern to exceptions.log. */
function logSqlInjectionMatches(array $matches): void
{
    if ($matches === []) {
        return;
    }

    $entry = [
        'timestamp' => date(DATE_ATOM),
        'method' => $_SERVER['REQUEST_METHOD'] ?? '',
        'uri' => $_SERVER['REQUEST_URI'] ?? '',
        'remote_addr' => $_SERVER['REMOTE_ADDR'] ?? '',
        'matches' => $matches,
    ];
    $line = json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($line !== false) {
        file_put_contents(__DIR__ . '/exceptions.log', $line . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}

function obfuscateSqlInjectionValues(mixed $value, array &$matches, string $path = '$'): mixed
{
    if (is_string($value)) {
        $scenario = detectSqlInjectionScenario($value);
        if ($scenario !== null) {
            $matches[] = [
                'path' => $path,
                'scenario' => $scenario,
                'original' => $value,
            ];

            return '[' . $scenario . ']';
        }

        return $value;
    }

    if (is_array($value)) {
        $obfuscated = [];
        foreach ($value as $key => $item) {
            $obfuscated[$key] = obfuscateSqlInjectionValues($item, $matches, $path . '.' . (string) $key);
        }

        return $obfuscated;
    }

    if (is_object($value)) {
        $obfuscated = clone $value;
        foreach (get_object_vars($value) as $key => $item) {
            $obfuscated->{$key} = obfuscateSqlInjectionValues($item, $matches, $path . '.' . $key);
        }

        return $obfuscated;
    }

    return $value;
}
