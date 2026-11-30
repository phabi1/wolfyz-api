<?php

namespace App\Test\Membership;

use App\File\Presign\PresignedUrlService;
use App\Membership\SubscriptionFile;
use PHPUnit\Framework\TestCase;

class SubscriptionFileTest extends TestCase
{
    public function testKeyHasTheCampaignAndTheType(): void
    {
        $files = new PresignedUrlService('https://files.test', 'membership', 'FKTEST', 'secret');

        $this->assertMatchesRegularExpression(
            '#^12/medical_certificate/[0-9a-f]{12}-certificat médical\.pdf$#',
            SubscriptionFile::key($files, 12, 'medical_certificate', 'certificat médical.pdf'),
        );
        // Website name of the health questionnaire
        $this->assertMatchesRegularExpression(
            '#^12/medical_form/[0-9a-f]{12}-questionnaire\.pdf$#',
            SubscriptionFile::key($files, 12, 'health_questionnaire', '../questionnaire.pdf'),
        );
        $this->assertNotSame(
            SubscriptionFile::key($files, 12, 'identity_photo', 'photo.jpg'),
            SubscriptionFile::key($files, 12, 'identity_photo', 'photo.jpg'),
        );
    }

    public function testUnknownType(): void
    {
        $this->assertNull(SubscriptionFile::normalizeType('passport'));
        $this->assertNull(SubscriptionFile::normalizeType(null));

        $this->expectException(\InvalidArgumentException::class);
        SubscriptionFile::key(new PresignedUrlService('https://files.test', 'membership', 'FKTEST', 'secret'), 12, 'passport', 'a.pdf');
    }
}
