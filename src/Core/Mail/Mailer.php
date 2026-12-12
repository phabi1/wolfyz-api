<?php

namespace App\Core\Mail;

use App\Core\Config\Parameters;
use App\Core\Mvc\View\View;
use App\Notification\NotificationClient;
use App\Notification\NotificationException;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

/**
 * Emails of the API, rendered from views/mails. Queued on the notifications
 * service when it is configured (notifications.*: sent with retries), else
 * sent directly over SMTP (mail.smtp); also over SMTP when the service cannot
 * be reached.
 */
class Mailer
{
    private $view;

    private $from;

    private $smtp;

    public function __construct(View $view, Parameters $parameters, private ?NotificationClient $notifications = null)
    {
        $this->view = $view;
        $this->from = $parameters->get('mail.from');
        $this->smtp = $parameters->get('mail.smtp');
    }

    /**
     * @param string $template e.g. "membership/request-paid": views/mails/<template>.subject.php,
     *                         .html.php and .text.php
     * @param array<string, mixed> $variables
     * @param array<string, mixed> $options reply_to, cc, bcc, attachments
     */
    public function sendMail(string $to, string $template, array $variables, array $options = []): bool
    {
        ['subject' => $subject, 'html' => $html, 'text' => $text] = $this->compose($template, $variables);

        if ($this->notifications?->isConfigured()) {
            try {
                $this->queue($to, $template, $subject, $html, $text, $options);

                return true;
            } catch (NotificationException $e) {
                if (!$e->isUnreachable()) {
                    throw $e;
                }
                error_log('[mailer] ' . $e->getMessage() . ', sending over SMTP');
            }
        }

        return $this->send($to, $subject, $html, $text, $options);
    }

    /**
     * @param array<string, mixed> $options
     */
    private function queue(string $to, string $template, string $subject, string $html, string $text, array $options): void
    {
        $email = ['to' => $to, 'subject' => $subject, 'html' => $html, 'text' => $text];

        $replyTo = $options['reply_to'] ?? null;
        if (is_array($replyTo) && !empty($replyTo['email'])) {
            $email['reply_to'] = ['email' => $replyTo['email'], 'name' => $replyTo['name'] ?? ''];
        }
        foreach (['cc', 'bcc'] as $copy) {
            if (!empty($options[$copy])) {
                $email[$copy] = (array) $options[$copy];
            }
        }
        foreach ($options['attachments'] ?? [] as $attachment) {
            [$path, $name] = is_array($attachment) ? [$attachment[0], $attachment[1] ?? ''] : [$attachment, ''];
            $content = @file_get_contents($path);
            if ($content === false) {
                throw new \RuntimeException(sprintf('Cannot read the attachment "%s".', $path));
            }
            $email['attachments'][] = [
                'filename' => $name !== '' ? $name : basename($path),
                'content_type' => (function_exists('mime_content_type') ? @mime_content_type($path) : false) ?: 'application/octet-stream',
                'content' => base64_encode($content),
            ];
        }

        $this->notifications->publish([
            // e.g. "email.membership.request-paid"
            'type' => 'email.' . strtolower(str_replace('/', '.', $template)),
            'email' => $email,
        ]);
    }

    /**
     * Subject, HTML and plain-text parts of an email.
     *
     * @param array<string, mixed> $variables
     * @return array{subject: string, html: string, text: string}
     */
    public function compose(string $template, array $variables): array
    {
        return [
            'subject' => trim($this->render($template, 'subject', $variables)),
            'html' => $this->render($template, 'html', $variables),
            'text' => trim($this->render($template, 'text', $variables)),
        ];
    }

    private function send(string $to, string $subject, string $html, string $text, array $options = []): bool
    {
        $mail = new PHPMailer(true);

        $mail->isSMTP();
        $mail->Host = $this->smtp['host'];
        $mail->Port = $this->smtp['port'];                                    //TCP port to connect to; use 587 if you have set `SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS`
       
        if (!empty($this->smtp['username']) && !empty($this->smtp['password'])) {
            $mail->SMTPAuth = true;
            $mail->Username = $this->smtp['username'];
            $mail->Password = $this->smtp['password'];
        } else {
            $mail->SMTPAuth = false;
        }
        $secure = $this->smtp['encryption'];
        $mail->SMTPSecure = $secure;

        //Recipients
        $mail->setFrom($this->from['email'], $this->from['name']);
        $mail->addAddress($to);     //Add a recipient

        $replyTo = $options['reply_to'] ?? null;
        if (isset($replyTo)) {
            $mail->addReplyTo($replyTo['email'], $replyTo['name'] ?? '');
        }

        if (isset($options['cc'])) {
            $mail->addCC($options['cc']);
        }
        if (isset($options['bcc'])) {
            $mail->addBCC($options['bcc']);
        }

        //Attachments
        $attachments = $options['attachments'] ?? [];
        foreach ($attachments as $attachment) {
            if (is_array($attachment)) {
                $mail->addAttachment($attachment[0], $attachment[1] ?? '');
            } else {
                $mail->addAttachment($attachment);
            }
        }

        //Content
        $mail->CharSet = 'UTF-8';
        $mail->isHTML(true);                                  //Set email format to HTML
        $mail->Subject = $subject;
        if (!empty($html)) {
            $mail->Body = $html;
        }
        if (!empty($text)) {
            $mail->AltBody = $text;
        }

        if ($mail->send()) {
            return true;
        }
        return false;
    }

    /**
     * A missing template is an error: it would otherwise give an empty email.
     *
     * @param array<string, mixed> $variables
     */
    private function render(string $template, string $type, array $variables): string
    {
        $path = $this->getTemplatePath($template, $type);
        if (!$this->view->exists($path)) {
            throw new \RuntimeException(sprintf('Mail template "%s" not found.', $path));
        }

        return $this->view->render($path, $variables);
    }

    private function getTemplatePath(string $templateName, string $type): string
    {
        return 'mails/' . $templateName . '.' . $type;
    }
}