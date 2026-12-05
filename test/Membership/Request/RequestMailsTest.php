<?php

declare(strict_types=1);

namespace App\Test\Membership\Request;

use App\Core\Config\Parameters;
use App\Core\Di\Container;
use App\Core\Mail\Mailer;
use App\Membership\Request\RequestMails;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class RequestMailsTest extends TestCase
{
    private Mailer&MockObject $mailer;

    private object $campaign;

    private object $request;

    protected function setUp(): void
    {
        $this->mailer = $this->createMock(Mailer::class);
        $this->campaign = (object) ['id' => 5, 'title' => 'Saison 2026'];
        $this->request = (object) [
            'id' => 8,
            'token' => 'req-token',
            'email' => 'alice@example.com',
            'firstname' => 'Alice',
            'lastname' => 'Martin',
        ];
    }

    public function testConfirmationGivesTheEditLinkAndTheClubContact(): void
    {
        $this->mailer->expects(self::once())->method('sendMail')
            ->with('alice@example.com', 'membership/request-confirmation', [
                'editUrl' => 'https://site.example/edit?campaign_id=5&request_id=8&token=req-token',
                'contactEmail' => 'contact@club.example',
            ], ['reply_to' => ['email' => 'contact@club.example']])
            ->willReturn(true);

        self::assertTrue($this->mails([
            'site_membership_request_edit_url' => 'https://site.example/edit',
            'contact_email' => 'contact@club.example',
        ])->sendConfirmation($this->campaign, $this->request));
    }

    public function testConfirmationWithoutContactHasNoReplyTo(): void
    {
        $this->mailer->expects(self::once())->method('sendMail')
            ->with('alice@example.com', 'membership/request-confirmation', self::callback(
                fn (array $variables): bool => $variables['contactEmail'] === null,
            ), [])
            ->willReturn(true);

        $this->mails(['site_membership_request_edit_url' => 'https://site.example/edit'])
            ->sendConfirmation($this->campaign, $this->request);
    }

    public function testConfirmationNeedsTheEditPage(): void
    {
        $this->mailer->expects(self::never())->method('sendMail');
        $this->expectExceptionMessage('Membership request edit page is not configured.');

        $this->mails(['contact_email' => 'contact@club.example'])->sendConfirmation($this->campaign, $this->request);
    }

    public function testNewRequestGoesToTheClubContact(): void
    {
        $this->mailer->expects(self::once())->method('sendMail')
            ->with('contact@club.example', 'membership/new-request', [
                'campaignName' => 'Saison 2026',
                'memberName' => 'Alice Martin',
                'memberEmail' => 'alice@example.com',
                'requestId' => 8,
                'adminUrl' => 'https://club.example/membership/campaign/5/requests/8',
            ], ['reply_to' => ['email' => 'alice@example.com']])
            ->willReturn(true);

        self::assertTrue($this->mails([
            'contact_email' => 'contact@club.example',
            'club_url' => 'https://club.example/',
        ])->sendNewRequest($this->campaign, $this->request));
    }

    public function testNewRequestWithoutClubUrlHasNoLink(): void
    {
        $this->mailer->expects(self::once())->method('sendMail')
            ->with('contact@club.example', 'membership/new-request', self::callback(
                fn (array $variables): bool => $variables['adminUrl'] === null,
            ))
            ->willReturn(true);

        $this->mails(['contact_email' => 'contact@club.example'])->sendNewRequest($this->campaign, $this->request);
    }

    public function testNewRequestIsNotSentWithoutClubContact(): void
    {
        $this->mailer->expects(self::never())->method('sendMail');

        self::assertTrue($this->mails(['club_url' => 'https://club.example'])->sendNewRequest($this->campaign, $this->request));
    }

    public function testCancellationGivesTheCampaignAndTheClubContact(): void
    {
        $this->mailer->expects(self::once())->method('sendMail')
            ->with('alice@example.com', 'membership/request-cancelled', [
                'campaignName' => 'Saison 2026',
                'contactEmail' => 'contact@club.example',
            ], ['reply_to' => ['email' => 'contact@club.example']])
            ->willReturn(true);

        self::assertTrue($this->mails(['contact_email' => 'contact@club.example'])
            ->sendCancellation($this->campaign, $this->request));
    }

    public function testCancellationWithoutCampaignOrContact(): void
    {
        $this->mailer->expects(self::once())->method('sendMail')
            ->with('alice@example.com', 'membership/request-cancelled', [
                'campaignName' => null,
                'contactEmail' => null,
            ], [])
            ->willReturn(true);

        self::assertTrue($this->mails([])->sendCancellation(null, $this->request));
    }

    public function testTemplatesRender(): void
    {
        $view = $this->view();

        $confirmation = [
            'editUrl' => 'https://site.example/edit?campaign_id=5&request_id=8&token=req-token',
            'contactEmail' => 'contact@club.example',
        ];
        $html = $view->render('mails/membership/request-confirmation.html', $confirmation);
        self::assertStringContainsString('href="https://site.example/edit?campaign_id=5&amp;request_id=8&amp;token=req-token"', $html);
        self::assertStringContainsString('contactez le club à <a href="mailto:contact@club.example" style="color: #9e1c1c;">contact@club.example</a>.', $html);
        $html = $view->render('mails/membership/request-confirmation.html', ['contactEmail' => null] + $confirmation);
        self::assertStringNotContainsString('mailto', $html);

        $notice = [
            'campaignName' => 'Saison <2026>',
            'memberName' => 'Alice <b>Martin</b>',
            'memberEmail' => 'alice@example.com',
            'requestId' => 8,
            'adminUrl' => 'https://club.example/membership/campaign/5/requests/8',
        ];
        $html = $view->render('mails/membership/new-request.html', $notice);
        self::assertStringContainsString('Alice &lt;b&gt;Martin&lt;/b&gt;', $html);
        self::assertStringContainsString('"Saison &lt;2026&gt;"', $html);
        self::assertStringContainsString('href="https://club.example/membership/campaign/5/requests/8"', $html);
        $html = $view->render('mails/membership/new-request.html', ['adminUrl' => null] + $notice);
        self::assertStringNotContainsString('Voir la demande', $html);

        $cancellation = ['campaignName' => 'Saison <2026>', 'contactEmail' => 'contact@club.example'];
        $html = $view->render('mails/membership/request-cancelled.html', $cancellation);
        self::assertStringContainsString('Votre demande d\'inscription pour <strong>"Saison &lt;2026&gt;"</strong> a été annulée.', $html);
        self::assertStringContainsString('contactez le club à <a href="mailto:contact@club.example" style="color: #9e1c1c;">contact@club.example</a>.', $html);
        $html = $view->render('mails/membership/request-cancelled.html', ['campaignName' => null, 'contactEmail' => null]);
        self::assertStringContainsString('Votre demande d\'inscription a été annulée.', $html);
        self::assertStringNotContainsString('mailto', $html);
        self::assertSame('Inscription annulée', $view->render('mails/membership/request-cancelled.subject', []));
        self::assertSame(
            "Inscription annulée\n\nVotre demande d'inscription pour \"Saison <2026>\" a été annulée.\n\n"
            . "Si vous pensez qu'il s'agit d'une erreur, contactez le club à contact@club.example.\n\nL'équipe Roller Les Loups",
            $view->render('mails/membership/request-cancelled.text', $cancellation),
        );
        self::assertSame(
            "Inscription annulée\n\nVotre demande d'inscription a été annulée.\n\nL'équipe Roller Les Loups",
            $view->render('mails/membership/request-cancelled.text', ['campaignName' => null, 'contactEmail' => null]),
        );
    }

    private function mails(array $parameters): RequestMails
    {
        return new RequestMails($this->mailer, new Parameters($parameters));
    }

    private function view(): \App\Core\Mvc\View\View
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
