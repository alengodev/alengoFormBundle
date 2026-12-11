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

namespace Alengo\Bundle\AlengoFormBundle\Tests\Unit\Export;

use Alengo\Bundle\AlengoFormBundle\Export\CsvCellSanitizer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(CsvCellSanitizer::class)]
final class CsvCellSanitizerTest extends TestCase
{
    #[DataProvider('formulas')]
    public function testCellsASpreadsheetWouldEvaluateAreTurnedIntoText(string $cell): void
    {
        self::assertSame("'" . $cell, CsvCellSanitizer::sanitize($cell));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function formulas(): iterable
    {
        yield 'formula' => ['=HYPERLINK("https://evil.example/","Details")'];
        yield 'plus' => ['+1+1'];
        yield 'minus' => ['-2+3'];
        yield 'at (Lotus)' => ['@SUM(A1:A2)'];
        yield 'tab' => ["\t=1+1"];
        yield 'carriage return' => ["\r=1+1"];
    }

    public function testOtherValuesAreKept(): void
    {
        self::assertSame(
            ['id' => 7, 'userMail' => 'applicant@example.com', 'data' => 'name: A = B', 'locale' => '', 'created' => null],
            CsvCellSanitizer::sanitizeRow(['id' => 7, 'userMail' => 'applicant@example.com', 'data' => 'name: A = B', 'locale' => '', 'created' => null]),
        );
    }

    public function testEveryCellOfARowIsChecked(): void
    {
        self::assertSame(
            ['locale' => "'=1+1", 'webspaceKey' => "'@x", 'title' => 'Contact'],
            CsvCellSanitizer::sanitizeRow(['locale' => '=1+1', 'webspaceKey' => '@x', 'title' => 'Contact']),
        );
    }
}
