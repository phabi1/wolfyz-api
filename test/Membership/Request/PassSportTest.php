<?php

namespace App\Test\Membership\Request;

use App\Membership\Request\PassSport;
use PHPUnit\Framework\TestCase;

class PassSportTest extends TestCase
{
    public function testNewCodeIsPendingAndClientStatusIgnored(): void
    {
        $data = PassSport::normalizeData(['participants' => [
            ['firstname' => 'Alice', 'pass_sport_code' => ' ab12-cd ', 'pass_sport_status' => 'validated'],
            ['firstname' => 'Bob', 'pass_sport_code' => '', 'pass_sport_status' => 'validated'],
            ['firstname' => 'Carl'],
        ]]);

        $this->assertSame('AB12-CD', $data['participants'][0]['pass_sport_code']);
        $this->assertSame('pending', $data['participants'][0]['pass_sport_status']);
        $this->assertNull($data['participants'][1]['pass_sport_code']);
        $this->assertNull($data['participants'][1]['pass_sport_status']);
        $this->assertNull($data['participants'][2]['pass_sport_status']);
        $this->assertSame('Carl', $data['participants'][2]['firstname']);
    }

    public function testUpdateKeepsStatusOfUnchangedCode(): void
    {
        $previous = (object) ['participants' => [
            (object) ['pass_sport_code' => 'AB12', 'pass_sport_status' => 'validated'],
            (object) ['pass_sport_code' => 'XY99', 'pass_sport_status' => 'refused'],
        ]];

        $data = PassSport::normalizeData(['participants' => [
            ['pass_sport_code' => 'ab12', 'pass_sport_status' => 'refused'],
            ['pass_sport_code' => 'ZZ00', 'pass_sport_status' => 'validated'],
        ]], $previous);

        $this->assertSame('validated', $data['participants'][0]['pass_sport_status']);
        $this->assertSame('pending', $data['participants'][1]['pass_sport_status'], 'A changed code must be checked again');
    }

    public function testDataWithoutParticipantsIsUnchanged(): void
    {
        $this->assertSame(['contact' => ['email' => 'a@example.test']], PassSport::normalizeData(['contact' => ['email' => 'a@example.test']]));
    }
}
