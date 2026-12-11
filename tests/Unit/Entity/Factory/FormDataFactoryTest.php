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

namespace Alengo\Bundle\AlengoFormBundle\Tests\Unit\Entity\Factory;

use Alengo\Bundle\AlengoFormBundle\Entity\Factory\FormDataFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(FormDataFactory::class)]
final class FormDataFactoryTest extends TestCase
{
    public function testTheSubmittedMailIsTheMailOfTheUser(): void
    {
        $formData = (new FormDataFactory())->generateFormDataByData(['email' => 'applicant@example.com'], 'website', 'de', 'contact', 'hr@example.com');

        self::assertSame('applicant@example.com', $formData->getUserMail());
    }

    /**
     * The submitted data is whatever the visitor sent: "email[]=…" must not end in a TypeError, the submission is
     * stored without a mail of the user.
     */
    public function testASubmittedMailThatIsNoStringIsNotTaken(): void
    {
        $data = ['email' => ['applicant@example.com']];

        $formData = (new FormDataFactory())->generateFormDataByData($data, 'website', 'de', 'contact', 'hr@example.com');

        self::assertNull($formData->getUserMail());
        self::assertSame($data, $formData->getData());
    }
}
