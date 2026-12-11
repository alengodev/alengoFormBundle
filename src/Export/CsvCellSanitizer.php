<?php

declare(strict_types=1);

/*
 * This file is part of Alengo\Bundle\AlengoFormBundle.
 *
 * (c) alengo
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Alengo\Bundle\AlengoFormBundle\Export;

/**
 * Submissions are written by anonymous visitors and exported by editors who open the CSV in a spreadsheet. A cell that
 * starts with "=", "+", "-", "@", a tab or a carriage return is evaluated there as a formula
 * (`=HYPERLINK("https://…","Details")`): such cells get a leading apostrophe, which spreadsheets show as plain text.
 */
final class CsvCellSanitizer
{
    private const FORMULA_TRIGGERS = "=+-@\t\r";

    public static function sanitize(mixed $value): mixed
    {
        if (!\is_string($value) || '' === $value || !\str_contains(self::FORMULA_TRIGGERS, \substr($value, 0, 1))) {
            return $value;
        }

        return "'" . $value;
    }

    /**
     * @param array<mixed> $row
     *
     * @return array<mixed>
     */
    public static function sanitizeRow(array $row): array
    {
        return \array_map(self::sanitize(...), $row);
    }
}
