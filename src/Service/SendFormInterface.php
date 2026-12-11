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

namespace Alengo\Bundle\AlengoFormBundle\Service;

use Alengo\Bundle\AlengoFormBundle\Entity\FormData;

interface SendFormInterface
{
    /**
     * @param array<mixed>|null $files paths of local files to attach
     * @param array<mixed>|null $additionalData
     */
    public function sendFormDataAsMail(
        FormData $formData,
        string $template,
        string $title,
        string $receiverMail,
        ?string $xmlTemplate = null,
        ?array $files = null,
        ?array $additionalData = null,
    ): bool|string;
}
