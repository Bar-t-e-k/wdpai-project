<?php

declare(strict_types=1);

namespace App\Service;

use PHPMailer\PHPMailer\Exception as MailerException;
use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;

final class MailService
{
    public function sendWelcomeEmail(string $recipient, string $name): void
    {
        $host = $this->requiredEnvironmentVariable('MAIL_HOST');
        $port = filter_var(
            $this->requiredEnvironmentVariable('MAIL_PORT'),
            FILTER_VALIDATE_INT,
        );

        if ($port === false || $port < 1 || $port > 65535) {
            throw new RuntimeException('MAIL_PORT must be a valid TCP port.');
        }

        $fromAddress = $this->requiredEnvironmentVariable('MAIL_FROM');
        $fromName = $this->requiredEnvironmentVariable('MAIL_FROM_NAME');

        $mailer = new PHPMailer(true);

        try {
            $mailer->isSMTP();
            $mailer->Host = $host;
            $mailer->Port = $port;
            $mailer->SMTPAuth = false;
            $mailer->Timeout = 5;
            $mailer->CharSet = PHPMailer::CHARSET_UTF8;
            $mailer->isHTML(false);
            $mailer->setFrom($fromAddress, $fromName);
            $mailer->addAddress($recipient);
            $mailer->Subject = 'Witamy w Radarze Ciszy';
            $mailer->Body = sprintf(
                "Cześć %s,\n\n"
                    . "Twoje konto w Radarze Ciszy jest gotowe. "
                    . "Możesz teraz odkrywać i dodawać ciche miejsca.\n",
                $name,
            );
            $mailer->send();
        } catch (MailerException $exception) {
            throw new RuntimeException(
                'Nie udało się wysłać wiadomości powitalnej.',
                0,
                $exception,
            );
        }
    }

    private function requiredEnvironmentVariable(string $name): string
    {
        $value = getenv($name);

        if ($value === false || $value === '') {
            throw new RuntimeException(
                sprintf('Brak wymaganej zmiennej środowiskowej %s.', $name),
            );
        }

        return $value;
    }
}
