<?php

declare(strict_types=1);

namespace App\Test\Core\Mail;

use App\Core\Config\Parameters;
use App\Core\Di\Container;
use App\Core\Mail\Mailer;
use App\Core\Mvc\View\View;
use App\Notification\NotificationClient;
use App\Notification\NotificationException;
use PHPUnit\Framework\TestCase;

final class MailerTest extends TestCase
{
    public function testComposesTheThreeParts(): void
    {
        $mail = $this->mailer([
            'mails/test/hello.subject' => "  Bonjour\n",
            'mails/test/hello.html' => '<p>Bonjour</p>',
            'mails/test/hello.text' => "Bonjour, en texte\n",
        ])->compose('test/hello', []);

        self::assertSame(['subject' => 'Bonjour', 'html' => '<p>Bonjour</p>', 'text' => 'Bonjour, en texte'], $mail);
    }

    /**
     * A missing template would otherwise give an empty part.
     *
     * @return iterable<string, array{string}>
     */
    public static function parts(): iterable
    {
        yield 'subject' => ['subject'];
        yield 'html' => ['html'];
        yield 'text' => ['text'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('parts')]
    public function testMissingTemplateIsAnError(string $missing): void
    {
        $templates = [
            'mails/test/hello.subject' => 'Bonjour',
            'mails/test/hello.html' => '<p>Bonjour</p>',
            'mails/test/hello.text' => 'Bonjour',
        ];
        unset($templates['mails/test/hello.' . $missing]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage(sprintf('Mail template "mails/test/hello.%s" not found.', $missing));

        $this->mailer($templates)->compose('test/hello', []);
    }

    /**
     * Every email of the API has its three templates, a subject and a text
     * part with the club's signature.
     */
    public function testEveryMailTemplateComposes(): void
    {
        $mailer = new Mailer($this->view(), new Parameters([]));
        $variables = [
            'campaignName' => 'Saison 2026', 'contactEmail' => 'contact@club.example', 'contactUrl' => 'https://site.example/contact',
            'editUrl' => 'https://site.example/edit', 'paymentUrl' => 'https://site.example/pay', 'invoiceUrl' => 'https://site.example/invoice',
            'invoiceDownloadUrl' => 'https://site.example/invoice.pdf', 'invoiceAmount' => 12000, 'invoiceCurrency' => '€',
            'reason' => 'Dossier incomplet', 'firstname' => 'Alice', 'lastname' => 'Martin', 'requestId' => 8,
            'memberName' => 'Alice Martin', 'memberEmail' => 'alice@example.com', 'adminUrl' => 'https://club.example/requests/8',
        ];

        $templates = array_map(
            fn (string $file): string => preg_replace('#^.*/views/mails/(.*)\.html\.php$#', '$1', $file),
            glob(dirname(__DIR__, 3) . '/views/mails/*/*.html.php') ?: [],
        );
        self::assertNotEmpty($templates);

        foreach ($templates as $template) {
            $mail = $mailer->compose($template, $variables);
            self::assertNotSame('', $mail['subject'], $template . ': empty subject');
            self::assertStringEndsWith("L'équipe Roller Les Loups", $mail['text'], $template . ': text part');
            self::assertStringNotContainsString('<', $mail['text'], $template . ': HTML in the text part');
        }
    }

    public function testQueuesOnTheNotificationsServiceWhenConfigured(): void
    {
        $attachment = tempnam(sys_get_temp_dir(), 'mailer');
        file_put_contents($attachment, '%PDF-1.4');
        $notifications = $this->createMock(NotificationClient::class);
        $notifications->method('isConfigured')->willReturn(true);
        $notifications->expects(self::once())->method('publish')->with([
            'type' => 'email.test.hello',
            'email' => [
                'to' => 'alice@example.com',
                'subject' => 'Bonjour',
                'html' => '<p>Bonjour</p>',
                'text' => 'Bonjour',
                'reply_to' => ['email' => 'contact@club.example', 'name' => 'Club'],
                'bcc' => ['archive@club.example'],
                'attachments' => [['filename' => 'facture.pdf', 'content_type' => 'application/pdf', 'content' => base64_encode('%PDF-1.4')]],
            ],
        ])->willReturn(['success' => true]);

        try {
            self::assertTrue($this->mailer(self::HELLO, $notifications)->sendMail('alice@example.com', 'test/hello', [], [
                'reply_to' => ['email' => 'contact@club.example', 'name' => 'Club'],
                'bcc' => 'archive@club.example',
                'attachments' => [[$attachment, 'facture.pdf']],
            ]));
        } finally {
            unlink($attachment);
        }
    }

    /**
     * Refused by the service: not sent another way (it may need a fix).
     */
    public function testErrorOfTheNotificationsServiceIsThrown(): void
    {
        $notifications = $this->createMock(NotificationClient::class);
        $notifications->method('isConfigured')->willReturn(true);
        $notifications->method('publish')->willThrowException(new NotificationException('Notifications service: 400', 400));

        $this->expectException(NotificationException::class);
        $this->mailer(self::HELLO, $notifications)->sendMail('alice@example.com', 'test/hello', []);
    }

    private const HELLO = [
        'mails/test/hello.subject' => 'Bonjour',
        'mails/test/hello.html' => '<p>Bonjour</p>',
        'mails/test/hello.text' => 'Bonjour',
    ];

    /**
     * @param array<string, string> $templates rendered content of each template
     */
    private function mailer(array $templates, ?NotificationClient $notifications = null): Mailer
    {
        $view = $this->createMock(View::class);
        $view->method('exists')->willReturnCallback(fn (string $template): bool => isset($templates[$template]));
        $view->method('render')->willReturnCallback(fn (string $template): string => $templates[$template]);

        return new Mailer($view, new Parameters([]), $notifications);
    }

    private function view(): View
    {
        foreach (['APP_ENV' => 'test', 'APP_DIR' => dirname(__DIR__, 3)] as $name => $value) {
            if (!defined($name)) {
                define($name, $value);
            }
        }
        if (!defined('CONFIG_DIR')) {
            define('CONFIG_DIR', APP_DIR . '/config');
        }
        if (!defined('CACHE_DIR')) {
            define('CACHE_DIR', APP_DIR . '/cache');
        }
        $container = new Container(require APP_DIR . '/config/services.php');
        $container->get('parameters')->load(CONFIG_DIR . '/parameters.test.php');

        return $container->get('view');
    }
}
