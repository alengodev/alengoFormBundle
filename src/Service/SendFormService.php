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
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;

class SendFormService implements SendFormInterface
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly ?string $defaultSenderName = null,
        private readonly ?string $defaultSenderMail = null,
    ) {
    }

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
    ): bool|string {
        // Submitted data: only a string is used as the reply address, anything else falls back to the sender.
        $userMail = $formData->getData()['email'] ?? null;

        $message = (new TemplatedEmail())
            ->from(new Address($this->defaultSenderMail ?? '', $this->defaultSenderName ?? ''))
            ->to(new Address($receiverMail))
            ->replyTo(\is_string($userMail) ? $userMail : $this->defaultSenderMail ?? '')
            ->subject($title)
            ->htmlTemplate($template)
            ->context([
                'formData' => $formData,
                'data' => $formData->getData(),
                'additionalData' => $additionalData,
            ]);

        if (null !== $xmlTemplate) {
            $message->textTemplate($xmlTemplate);
        }

        if (null !== $files) {
            foreach ($files as $attachment) {
                $message->attachFromPath($this->localFile($attachment));
            }
        }

        try {
            $this->mailer->send($message);

            return true;
        } catch (TransportExceptionInterface $e) {
            return $e->getMessage();
        }
    }

    /**
     * Attachments are read on the server: only existing regular local files. A stream wrapper ("http://", "phar://",
     * "php://filter") would turn a path that reached the caller from outside into a server-side request or file read.
     */
    private function localFile(mixed $path): string
    {
        if (!\is_string($path) || \str_contains($path, '://') || !\is_file($path)) {
            throw new \InvalidArgumentException(\sprintf('Attachment "%s" is not a local file.', \is_string($path) ? $path : \get_debug_type($path)));
        }

        return $path;
    }
}
