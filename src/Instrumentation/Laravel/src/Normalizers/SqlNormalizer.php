<?php

declare(strict_types=1);

namespace OpenTelemetry\Contrib\Instrumentation\Laravel\Normalizers;

class SqlNormalizer implements \Stringable
{
    private string $sql;

    public function __construct(string $sql)
    {
        $this->sql = $sql;
    }

    /**
     * Removes LIMIT and OFFSET values from provided SQL query, so that similar queries with different
     * pagination values are grouped together in the same span.
     */
    public function normalizePagination(): self
    {
        $this->sql = preg_replace('/\bOFFSET\s+\d+/i', 'OFFSET ?', $this->sql);
        $this->sql = preg_replace('/\bLIMIT\s+\d+/i', 'LIMIT ?', $this->sql);

        return $this;
    }

    /**
     * Collapses repeated ? placeholders so queries differing only in list/batch size group together:
     *   IN (?, ?, ?)        → IN (?)
     *   IN ((?, ?), (?, ?)) → IN (?)
     *   VALUES (?, ?), (?, ?) → VALUES (?)
     */
    public function normalizeQuestionMarkPlaceholders(): self
    {
        // IN (...): only ?, (, ), whitespace allowed inside — safe against IN (SELECT ...) subqueries
        $this->sql = (string) preg_replace('/\bIN\s*\([\s?,()]+\)/i', 'IN (?)', $this->sql);

        // VALUES (...), (...): collapse one or more row groups of ? placeholders
        $this->sql = (string) preg_replace(
            '/\bVALUES\s*\(\s*\?(?:\s*,\s*\?)*\s*\)(?:\s*,\s*\(\s*\?(?:\s*,\s*\?)*\s*\))*/i',
            'VALUES (?)',
            $this->sql
        );

        return $this;
    }

    public function __toString(): string
    {
        return $this->sql;
    }
}
