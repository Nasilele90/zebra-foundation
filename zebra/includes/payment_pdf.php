<?php
/**
 * System-generated payment receipt PDF (one A4 page, invoice style).
 * Same public API as before: payment_pdf_txt() and zfms_build_receipt_pdf(array $d) returning raw bytes,
 * so generating, previewing, emailing and verification are unaffected. Only the drawing changed.
 */
require_once __DIR__ . '/payment_helpers.php';
require_once __DIR__ . '/../fpdf.php';

/** Convert DB (UTF-8) text to FPDF's native CP1252 so accents/punctuation render correctly. */
function payment_pdf_txt(?string $value): string
{
    $value = trim((string) $value);
    if ($value === '') {
        return '';
    }
    $converted = @iconv('UTF-8', 'CP1252//TRANSLIT//IGNORE', $value);
    return $converted !== false ? $converted : $value;
}

class ReceiptPDF extends FPDF
{
    public array $forest = [12, 47, 29];
    public array $green  = [31, 122, 63];
    public array $mint   = [236, 246, 239];
    public array $ink    = [22, 30, 25];
    public array $muted  = [104, 116, 108];
    public array $hair   = [218, 227, 221];

    public string $receiptNumber = '';
    public string $subline = '';
    public string $dateLabel = '';
    public bool $isPreview = false;

    function Header()
    {
        // Deep-green header band
        $this->SetFillColor(...$this->forest);
        $this->Rect(0, 0, 210, 46, 'F');
        $this->SetFillColor(...$this->green);
        $this->Rect(0, 46, 210, 1.6, 'F');

        // Logo on a white chip
        $this->SetFillColor(255, 255, 255);
        $this->RoundRect(15, 11, 34, 24, 3, 'F');
        try {
            $this->Image(__DIR__ . '/../../assets/img/logo-green.png', 18, 13, 28);
        } catch (Exception $e) {
            // no logo available - continue without it
        }
        $this->SetXY(55, 13);
        $this->SetFont('Arial', 'B', 14);
        $this->SetTextColor(255, 255, 255);
        $this->Cell(80, 7, 'ZEBRA FOUNDATION', 0, 2);
        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(190, 226, 202);
        $this->Cell(80, 4.5, 'Scholarship & Admissions Office', 0, 2);
        $this->Cell(80, 4.5, 'Official payment receipt', 0, 0);

        // Title + numbers on the right
        $this->SetXY(120, 11);
        $this->SetFont('Arial', 'B', 20);
        $this->SetTextColor(255, 255, 255);
        $this->Cell(75, 9, 'RECEIPT', 0, 2, 'R');
        $this->SetFont('Courier', 'B', 10);
        $this->SetTextColor(198, 243, 107);
        $this->Cell(75, 5.5, payment_pdf_txt($this->receiptNumber), 0, 2, 'R');
        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(190, 226, 202);
        $this->Cell(75, 4.5, payment_pdf_txt($this->subline), 0, 2, 'R');
        $this->Cell(75, 4.5, payment_pdf_txt($this->dateLabel), 0, 0, 'R');

        if ($this->isPreview) {
            $this->SetFillColor(228, 88, 62);
            $this->Rect(0, 47.6, 210, 7, 'F');
            $this->SetFont('Arial', 'B', 8);
            $this->SetTextColor(255, 255, 255);
            $this->SetXY(0, 47.6);
            $this->Cell(210, 7, 'PREVIEW  -  NOT A VALID RECEIPT', 0, 0, 'C');
        }
    }

    function Footer()
    {
        $this->SetDrawColor(...$this->hair);
        $this->SetLineWidth(0.2);
        $this->Line(15, 279, 195, 279);
        $this->SetXY(15, 281);
        $this->SetFont('Arial', '', 7);
        $this->SetTextColor(...$this->muted);
        $this->Cell(90, 4, 'Generated ' . date('M j, Y g:i A') . '  ' . chr(183) . '  computer-generated document', 0, 0, 'L');
        $this->Cell(90, 4, 'Zebra Foundation  ' . chr(183) . '  thank you for your payment', 0, 0, 'R');
    }

    /** Small uppercase label. */
    function Label(string $t, float $x, float $y, float $w)
    {
        $this->SetXY($x, $y);
        $this->SetFont('Arial', 'B', 6.8);
        $this->SetTextColor(...$this->muted);
        $this->Cell($w, 4, strtoupper($t), 0, 0);
    }

    /** Info card: title + up to 3 label/value lines. */
    function InfoCard(float $x, float $y, float $w, string $title, array $rows)
    {
        $h = 12 + count($rows) * 10;
        $this->SetFillColor(250, 252, 250);
        $this->SetDrawColor(...$this->hair);
        $this->SetLineWidth(0.25);
        $this->RoundRect($x, $y, $w, $h, 3, 'DF');
        $this->SetFillColor(...$this->green);
        $this->Rect($x, $y + 4, 1.2, 7, 'F');
        $this->SetXY($x + 5, $y + 4.5);
        $this->SetFont('Arial', 'B', 9.5);
        $this->SetTextColor(...$this->forest);
        $this->Cell($w - 10, 6, $title, 0, 0);
        $ry = $y + 13;
        foreach ($rows as [$label, $value]) {
            $this->Label($label, $x + 5, $ry, $w - 10);
            $this->SetXY($x + 5, $ry + 4);
            $this->SetFont('Arial', 'B', 9.6);
            $this->SetTextColor(...$this->ink);
            $v = $value !== '' ? $value : '-';
            while ($this->GetStringWidth($v) > $w - 10 && strlen($v) > 4) $v = substr($v, 0, -2);
            $this->Cell($w - 10, 5, $v === ($value !== '' ? $value : '-') ? $v : rtrim($v) . '...', 0, 0);
            $ry += 10;
        }
        return $y + $h;
    }

    function RoundRect(float $x, float $y, float $w, float $h, float $r, string $style = 'D')
    {
        $k = $this->k; $hp = $this->h;
        $op = $style === 'F' ? 'f' : (($style === 'FD' || $style === 'DF') ? 'B' : 'S');
        $MyArc = 4 / 3 * (sqrt(2) - 1);
        $this->_out(sprintf('%.2F %.2F m', ($x + $r) * $k, ($hp - $y) * $k));
        $xc = $x + $w - $r; $yc = $y + $r;
        $this->_out(sprintf('%.2F %.2F l', $xc * $k, ($hp - $y) * $k));
        $this->_Arc($xc + $r * $MyArc, $yc - $r, $xc + $r, $yc - $r * $MyArc, $xc + $r, $yc);
        $xc = $x + $w - $r; $yc = $y + $h - $r;
        $this->_out(sprintf('%.2F %.2F l', ($x + $w) * $k, ($hp - $yc) * $k));
        $this->_Arc($xc + $r, $yc + $r * $MyArc, $xc + $r * $MyArc, $yc + $r, $xc, $yc + $r);
        $xc = $x + $r; $yc = $y + $h - $r;
        $this->_out(sprintf('%.2F %.2F l', $xc * $k, ($hp - ($y + $h)) * $k));
        $this->_Arc($xc - $r * $MyArc, $yc + $r, $xc - $r, $yc + $r * $MyArc, $xc - $r, $yc);
        $xc = $x + $r; $yc = $y + $r;
        $this->_out(sprintf('%.2F %.2F l', $x * $k, ($hp - $yc) * $k));
        $this->_Arc($xc - $r, $yc - $r * $MyArc, $xc - $r * $MyArc, $yc - $r, $xc, $yc - $r);
        $this->_out($op);
    }

    function _Arc($x1, $y1, $x2, $y2, $x3, $y3)
    {
        $h = $this->h;
        $this->_out(sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c', $x1 * $this->k, ($h - $y1) * $this->k,
            $x2 * $this->k, ($h - $y2) * $this->k, $x3 * $this->k, ($h - $y3) * $this->k));
    }
}

/**
 * Build the receipt PDF and return the raw bytes (FPDF 'S' output).
 *
 * @param array $d Keys: receipt_number, payment_ref, verification_code, student_name, student_id,
 *                 university_name, course_name, amount, currency, payment_method, transaction_ref,
 *                 payment_date, received_by, remarks, status
 */
function zfms_build_receipt_pdf(array $d): string
{
    $amount   = number_format((float) $d['amount'], 2);
    $currency = strtoupper((string) $d['currency']);
    $status   = (string) $d['status'];
    $statusColor = match ($status) {
        'Paid'     => [31, 122, 63],
        'Failed'   => [194, 65, 56],
        'Refunded' => [47, 125, 91],
        default    => [183, 126, 28],
    };
    $verifyUrl = zfms_verify_receipt_url((string) $d['verification_code']);

    $pdf = new ReceiptPDF();
    $pdf->receiptNumber = (string) $d['receipt_number'];
    $pdf->subline   = 'Payment ' . (string) $d['payment_ref'];
    $pdf->dateLabel = 'Date: ' . (string) $d['payment_date'];
    $pdf->isPreview = strtoupper((string) $d['receipt_number']) === 'PREVIEW';
    $pdf->SetMargins(15, 15, 15);
    $pdf->SetAutoPageBreak(false);
    $pdf->AddPage();

    // Billed to / Payment for
    $y = 64;
    $b1 = $pdf->InfoCard(15, $y, 87, 'Received from', [
        ['Student name', payment_pdf_txt((string) $d['student_name'])],
        ['Student ID', '#' . (string) $d['student_id']],
    ]);
    $b2 = $pdf->InfoCard(108, $y, 87, 'Payment for', [
        ['University', payment_pdf_txt((string) ($d['university_name'] ?: ''))],
        ['Course', payment_pdf_txt((string) ($d['course_name'] ?: ''))],
    ]);

    // Line-item table
    $ty = max($b1, $b2) + 10;
    $cols = [[70, 'Description', 'L'], [34, 'Method', 'L'], [46, 'Reference', 'L'], [30, 'Amount', 'R']];
    $pdf->SetFillColor(...$pdf->forest);
    $pdf->Rect(15, $ty, 180, 9, 'F');
    $x = 15;
    $pdf->SetFont('Arial', 'B', 7.6);
    $pdf->SetTextColor(255, 255, 255);
    foreach ($cols as [$w, $t, $al]) { $pdf->SetXY($x + 3, $ty); $pdf->Cell($w - 6, 9, strtoupper($t), 0, 0, $al); $x += $w; }
    $ry = $ty + 9;
    $pdf->SetFillColor(...$pdf->mint);
    $pdf->Rect(15, $ry, 180, 13, 'F');
    $desc = 'Tuition / programme fee' . ($d['course_name'] ? ' - ' . payment_pdf_txt((string) $d['course_name']) : '');
    $vals = [$desc, payment_pdf_txt((string) $d['payment_method']), payment_pdf_txt((string) ($d['transaction_ref'] ?: '-')), $amount . ' ' . $currency];
    $x = 15;
    foreach ($cols as $i => [$w, $t, $al]) {
        $pdf->SetXY($x + 3, $ry);
        $pdf->SetFont($i === 2 ? 'Courier' : 'Arial', $i === 3 ? 'B' : '', $i === 2 ? 8.4 : 9.2);
        $pdf->SetTextColor(...$pdf->ink);
        $v = $vals[$i];
        while ($pdf->GetStringWidth($v) > $w - 6 && strlen($v) > 4) $v = substr($v, 0, -2);
        $pdf->Cell($w - 6, 13, $v === $vals[$i] ? $v : rtrim($v) . '...', 0, 0, $al);
        $x += $w;
    }
    $ry += 13;
    $pdf->SetDrawColor(...$pdf->hair);
    $pdf->SetLineWidth(0.3);
    $pdf->Line(15, $ry, 195, $ry);

    // Totals block (right) + status (left)
    $sy = $ry + 6;
    $pdf->Label('Subtotal', 120, $sy, 40);
    $pdf->SetXY(150, $sy); $pdf->SetFont('Arial', '', 9.2); $pdf->SetTextColor(...$pdf->ink);
    $pdf->Cell(45, 4, $amount . ' ' . $currency, 0, 0, 'R');
    $pdf->SetFillColor(...$pdf->green);
    $pdf->RoundRect(110, $sy + 8, 85, 18, 3, 'F');
    $pdf->SetXY(115, $sy + 10.5);
    $pdf->SetFont('Arial', 'B', 7.4); $pdf->SetTextColor(198, 243, 107);
    $pdf->Cell(75, 4, 'TOTAL ' . ($status === 'Paid' ? 'PAID' : 'AMOUNT'), 0, 2, 'L');
    $pdf->SetFont('Arial', 'B', 17); $pdf->SetTextColor(255, 255, 255);
    $pdf->Cell(75, 9, $amount . ' ' . $currency, 0, 0, 'R');

    // Status stamp
    $pdf->SetDrawColor(...$statusColor);
    $pdf->SetLineWidth(1);
    $pdf->RoundRect(15, $sy + 6, 50, 20, 3, 'D');
    $pdf->SetLineWidth(0.3);
    $pdf->RoundRect(16.6, $sy + 7.6, 46.8, 16.8, 2.4, 'D');
    $pdf->SetXY(15, $sy + 9);
    $pdf->SetFont('Arial', 'B', 16); $pdf->SetTextColor(...$statusColor);
    $pdf->Cell(50, 9, strtoupper(payment_pdf_txt($status)), 0, 2, 'C');
    $pdf->SetFont('Arial', '', 6.8);
    $pdf->Cell(50, 4, payment_pdf_txt((string) $d['payment_date']), 0, 0, 'C');
    $pdf->Label('Received by', 70, $sy + 9, 36);
    $pdf->SetXY(70, $sy + 13); $pdf->SetFont('Arial', 'B', 8.6); $pdf->SetTextColor(...$pdf->ink);
    $rb = payment_pdf_txt((string) $d['received_by']);
    while ($pdf->GetStringWidth($rb) > 36 && strlen($rb) > 4) $rb = substr($rb, 0, -2);
    $pdf->Cell(36, 5, $rb, 0, 0);

    // Remarks
    $my = $sy + 36;
    $remarks = payment_pdf_txt((string) ($d['remarks'] ?? ''));
    $pdf->Label('Remarks', 15, $my, 60);
    $pdf->SetFillColor(250, 252, 250);
    $pdf->SetDrawColor(...$pdf->hair);
    $pdf->SetLineWidth(0.25);
    $pdf->RoundRect(15, $my + 5, 180, 18, 3, 'DF');
    $pdf->SetXY(19, $my + 8);
    $pdf->SetFont('Arial', $remarks !== '' ? '' : 'I', 9.2);
    $pdf->SetTextColor(...($remarks !== '' ? $pdf->ink : $pdf->muted));
    $pdf->MultiCell(172, 5, $remarks !== '' ? (strlen($remarks) > 300 ? substr($remarks, 0, 297) . '...' : $remarks) : 'No remarks.');

    // Verification + signature
    $vy = max($my + 32, 214);
    $pdf->SetFillColor(...$pdf->mint);
    $pdf->RoundRect(15, $vy, 108, 34, 3, 'F');
    $pdf->Label('Verify this receipt', 20, $vy + 5, 98);
    $code = (string) $d['verification_code'];
    $pretty = preg_match('/^[A-F0-9]+$/i', $code) ? trim(chunk_split($code, 4, ' ')) : $code;
    $pdf->SetXY(20, $vy + 10);
    $pdf->SetFont('Courier', 'B', strlen($pretty) > 22 ? 9.6 : 11);
    $pdf->SetTextColor(...$pdf->forest);
    $pdf->Cell(98, 6, payment_pdf_txt($pretty), 0, 2);
    $pdf->SetFont('Arial', '', 7.4); $pdf->SetTextColor(...$pdf->muted);
    $pdf->Cell(98, 4.5, 'Anyone can check this receipt is genuine at:', 0, 2);
    $ly = $pdf->GetY();
    $pdf->SetFont('Arial', 'U', 7.6); $pdf->SetTextColor(...$pdf->green);
    $short = preg_replace('~^https?://~', '', strtok($verifyUrl, '?')) . '?code=...';
    $pdf->Cell(98, 4.5, payment_pdf_txt($short), 0, 0);
    $pdf->Link(20, $ly, 98, 4.5, $verifyUrl);

    $pdf->SetDrawColor(...$pdf->ink);
    $pdf->SetLineWidth(0.3);
    $pdf->Line(135, $vy + 22, 195, $vy + 22);
    $pdf->SetXY(135, $vy + 23.5);
    $pdf->SetFont('Arial', 'B', 8.6); $pdf->SetTextColor(...$pdf->ink);
    $pdf->Cell(60, 4.5, 'Authorized Signatory', 0, 2, 'C');
    $pdf->SetFont('Arial', '', 7); $pdf->SetTextColor(...$pdf->muted);
    $pdf->Cell(60, 4, 'Zebra Foundation Accounts', 0, 0, 'C');

    return $pdf->Output('S');
}
