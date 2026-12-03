<?php

namespace App\Event\Print;

use Fpdf\Fpdf;

class ParticipantList
{
    /** Widest column of a session (day) to tick, in mm. */
    const DAY_WIDTH = 18;

    /** Narrowest name column, in mm: the session columns shrink to keep it. */
    const MIN_NAME_WIDTH = 50;

    private $participants = [];
    private $days = 1;

    /**
     * Header of each session column: ['day' => 'lun. 28/12', 'time' => ?'10:00'].
     * @var array<int, array{day: string, time: ?string}>
     */
    private $sessions = [];

    private $title = 'Participant List';

    /** Participant field (type "phone") whose value is printed. */
    private $phoneFieldId = null;

    /** Phone of the payer of each registration: checkout id => phone. */
    private $payerPhones = [];

    public function setPayerPhones(array $payerPhones)
    {
        $this->payerPhones = $payerPhones;
        return $this;
    }

    public function setPhoneFieldId($phoneFieldId)
    {
        $this->phoneFieldId = $phoneFieldId;
        return $this;
    }

    /**
     * Phone to call for a participant: the payer's, otherwise the phone field
     * of the participant (values of the fields are keyed by field id,
     * "telephone": registrations older than the configurable fields).
     */
    public function phoneOf($participant): string
    {
        $payerPhone = $this->payerPhones[$participant->checkout_id ?? null] ?? null;
        if (is_string($payerPhone) && $payerPhone !== '') {
            return $payerPhone;
        }

        $fields = (array) ($participant->fields ?? []);
        $phone = $this->phoneFieldId !== null ? ($fields[(string) $this->phoneFieldId] ?? null) : null;
        $phone = $phone ?? $fields['telephone'] ?? '';
        return is_scalar($phone) ? (string) $phone : '';
    }

    public function getParticipants()
    {
        return $this->participants;
    }

    public function setParticipants($participants)
    {
        $this->participants = $participants;
        return $this;
    }

    /**
     * Sessions of the event, one column each.
     *
     * @param array<int, array{day: string, time: ?string}> $sessions
     */
    public function setSessions(array $sessions)
    {
        $this->sessions = array_values($sessions);
        $this->days = max(1, count($this->sessions));
        return $this;
    }

    public function getDays()
    {
        return $this->days;
    }

    public function setDays($days)
    {
        $this->days = $days;
        return $this;
    }

    public function getTitle()
    {
        return $this->title;
    }

    public function setTitle($title)
    {
        $this->title = $title;
        return $this;
    }


    public function render()
    {

        $pdf = new Fpdf();

        $pageWidth = $pdf->GetPageWidth() - 20; // 10mm margin on each side
        $phoneWidth = 34; // Width of the phone column (+33 numbers included)
        $dayWidth = min(self::DAY_WIDTH, ($pageWidth - $phoneWidth - self::MIN_NAME_WIDTH) / $this->days);
        $dayTotalWidth = $this->days * $dayWidth;
        $nameWidth = $pageWidth - $dayTotalWidth - $phoneWidth;

        $pdf->AddPage();
        $pdf->SetFont('Arial', 'B', 16);
        $pdf->Cell(0, 10, $this->decodeString($this->title), 0, 1, 'C');
        $pdf->Ln(10);

        $this->renderHeader($pdf, $nameWidth, $phoneWidth, $dayWidth);

        $pdf->SetFont('Arial', '', 12);
        foreach ($this->participants as $participant) {
            $name = $this->decodeString($participant->firstname . ' ' . $participant->lastname);
            $phone = $this->decodeString($this->phoneOf($participant));
            
            $pdf->Cell($nameWidth, 10, $name, 1);
            $pdf->Cell($phoneWidth, 10, $phone, 1);

            for ($i = 1; $i <= $this->days; $i++) {
                $pdf->Cell($dayWidth, 10, '', 1);
            }

            $pdf->Ln();
        }

        return $pdf->Output('S');
    }

    /** Column titles: name, phone and the day (and time) of each session. */
    private function renderHeader(Fpdf $pdf, float $nameWidth, float $phoneWidth, float $dayWidth): void
    {
        $height = 12;
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetFillColor(241, 245, 249);
        $pdf->Cell($nameWidth, $height, $this->decodeString('Nom'), 1, 0, 'L', true);
        $pdf->Cell($phoneWidth, $height, $this->decodeString('Téléphone'), 1, 0, 'L', true);

        $pdf->SetFont('Arial', 'B', 7);
        for ($i = 0; $i < $this->days; $i++) {
            $session = $this->sessions[$i] ?? null;
            $x = $pdf->GetX();
            $y = $pdf->GetY();
            $pdf->Cell($dayWidth, $height, '', 1, 0, 'C', true);
            if ($session !== null) {
                $hasTime = !empty($session['time']);
                $pdf->SetXY($x, $y + ($hasTime ? 2 : 4));
                $pdf->Cell($dayWidth, 4, $this->decodeString($session['day']), 0, 0, 'C');
                if ($hasTime) {
                    $pdf->SetXY($x, $y + 6);
                    $pdf->Cell($dayWidth, 4, $this->decodeString($session['time']), 0, 0, 'C');
                }
            }
            $pdf->SetXY($x + $dayWidth, $y);
        }
        $pdf->Ln($height);
        $pdf->SetFont('Arial', '', 12);
    }

    private function decodeString($string)
    {
        return mb_convert_encoding($string, 'ISO-8859-1', 'UTF-8');
    }
}