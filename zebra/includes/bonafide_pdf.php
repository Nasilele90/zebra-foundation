<?php
/**
 * Bonafide certificate PDF (formal, one A4 page).
 * Same public API as before: bonafide_pdf_txt() and zfms_build_certificate_pdf(array $d) returning raw bytes,
 * so issuing, emailing, previews and verification are unaffected. Only the drawing changed.
 */
require_once __DIR__ . '/bonafide_helpers.php';
require_once __DIR__ . '/../fpdf.php';

/** Convert DB (UTF-8) text to FPDF's native CP1252 so accents/punctuation render correctly. */
function bonafide_pdf_txt(?string $value): string
{
    $value = trim((string) $value);
    if ($value === '') {
        return '';
    }
    $converted = @iconv('UTF-8', 'CP1252//TRANSLIT//IGNORE', $value);
    return $converted !== false ? $converted : $value;
}

class CertificatePDF extends FPDF
{
    public array $forest = [12, 47, 29];     // deep green
    public array $green  = [31, 122, 63];    // brand green
    public array $mint   = [236, 246, 239];  // panels
    public array $gold   = [176, 133, 46];   // ornament
    public array $ink    = [22, 30, 25];
    public array $muted  = [104, 116, 108];
    public array $hair   = [214, 224, 217];

    public string $certNumber = '';
    public string $subline = '';
    public bool $isPreview = false;

    /* ---------------- frame, watermark, header ---------------- */
    function Header()
    {
        $W = 210; $H = 297;

        // Outer deep-green band + gold inner rule (classic certificate frame)
        $this->SetFillColor(...$this->forest);
        $this->Rect(0, 0, $W, $H, 'F');
        $this->SetFillColor(255, 255, 255);
        $this->Rect(9, 9, $W - 18, $H - 18, 'F');
        $this->SetDrawColor(...$this->gold);
        $this->SetLineWidth(0.6);
        $this->Rect(13, 13, $W - 26, $H - 26);
        $this->SetLineWidth(0.2);
        $this->Rect(15, 15, $W - 30, $H - 30);

        // Corner ornaments (small gold diamonds)
        foreach ([[15, 15], [$W - 15, 15], [15, $H - 15], [$W - 15, $H - 15]] as [$cx, $cy]) {
            $this->Diamond($cx, $cy, 3.2);
        }

        // Faint watermark seal in the middle of the page
        $this->SetDrawColor(232, 241, 235);
        $this->SetLineWidth(1.4);
        $this->Circle(105, 160, 52);
        $this->SetLineWidth(0.5);
        $this->Circle(105, 160, 46);
        $this->SetFont('Times', 'B', 64);
        $this->SetTextColor(240, 246, 242);
        $this->SetXY(0, 150);
        $this->Cell($W, 22, 'ZF', 0, 0, 'C');

        // Preview ribbon
        if ($this->isPreview) {
            $this->SetFillColor(228, 88, 62);
            $this->Rect(15, 15, $W - 30, 7, 'F');
            $this->SetFont('Arial', 'B', 8);
            $this->SetTextColor(255, 255, 255);
            $this->SetXY(15, 15);
            $this->Cell($W - 30, 7, 'PREVIEW  -  NOT A VALID CERTIFICATE', 0, 0, 'C');
        }

        // Logo + organisation, centred
        try {
            $this->Image(__DIR__ . '/../../assets/img/logo-green.png', 92, 26, 26);
        } catch (Exception $e) {
            // no logo available - continue without it
        }
        $this->SetXY(0, 45);
        $this->SetFont('Arial', 'B', 13);
        $this->SetTextColor(...$this->forest);
        $this->Cell($W, 6, 'ZEBRA FOUNDATION', 0, 1, 'C');
        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(...$this->muted);
        $this->Cell($W, 4.5, 'Scholarship & Admissions Office', 0, 1, 'C');

        // Certificate number, top-right inside the frame
        if ($this->certNumber !== '') {
            $this->SetXY(122, 25);
            $this->SetFont('Arial', 'B', 7);
            $this->SetTextColor(...$this->muted);
            $this->Cell(68, 4, 'CERTIFICATE NO.', 0, 2, 'R');
            $this->SetFont('Courier', 'B', 10);
            $this->SetTextColor(...$this->green);
            $this->Cell(68, 5, bonafide_pdf_txt($this->certNumber), 0, 2, 'R');
            $this->SetFont('Arial', '', 7);
            $this->SetTextColor(...$this->muted);
            $this->Cell(68, 4, bonafide_pdf_txt($this->subline), 0, 0, 'R');
        }
    }

    function Footer()
    {
        $this->SetXY(18, 272);
        $this->SetFont('Arial', '', 6.8);
        $this->SetTextColor(...$this->muted);
        $this->Cell(87, 4, 'Generated ' . date('M j, Y g:i A'), 0, 0, 'L');
        $this->Cell(87, 4, 'Verify authenticity at the address printed above', 0, 0, 'R');
    }

    /* ---------------- building blocks ---------------- */
    function Centered(string $text, float $h, ?float $y = null)
    {
        if ($y !== null) $this->SetY($y);
        $this->SetX(0);
        $this->Cell(210, $h, $text, 0, 1, 'C');
    }

    /** "~~~ • ~~~" divider in gold, centred at the current Y. */
    function Divider(float $halfWidth = 26)
    {
        $y = $this->GetY();
        $this->SetDrawColor(...$this->gold);
        $this->SetLineWidth(0.4);
        $this->Line(105 - $halfWidth, $y, 103, $y);
        $this->Line(107, $y, 105 + $halfWidth, $y);
        $this->SetFillColor(...$this->gold);
        $this->Diamond(105, $y, 1.6, true);
    }

    /** Centred certifying sentence: plain text with bold runs, wrapped to a column. */
    function RichCentered(array $runs, float $width, float $lh, float $size)
    {
        // Measure words (keeping each run's style) and lay them out in centred lines.
        $words = [];
        foreach ($runs as [$text, $bold]) {
            foreach (preg_split('/(\s+)/', $text, -1, PREG_SPLIT_NO_EMPTY) as $w) {
                $words[] = [$w, $bold];
            }
        }
        $lines = []; $line = []; $lineW = 0;
        foreach ($words as $wd) {
            $this->SetFont('Times', $wd[1] ? 'B' : '', $size);
            $ww = $this->GetStringWidth($wd[0]);
            $glue = preg_match('/^[,.;:!?)]/', $wd[0]);
            $sp = ($line && !$glue) ? $this->GetStringWidth(' ') : 0;
            if ($line && $lineW + $sp + $ww > $width) { $lines[] = [$line, $lineW]; $line = []; $lineW = 0; $sp = 0; }
            $line[] = [$wd[0], $wd[1], $ww, $glue]; $lineW += $sp + $ww;
        }
        if ($line) $lines[] = [$line, $lineW];
        foreach ($lines as [$ln, $lw]) {
            $x = (210 - $lw) / 2; $y = $this->GetY();
            foreach ($ln as $i => [$t, $b, $ww, $g]) {
                $this->SetFont('Times', $b ? 'B' : '', $size);
                $this->SetTextColor(...($b ? $this->forest : $this->ink));
                if ($i && !$g) $x += $this->GetStringWidth(' ');
                $this->SetXY($x, $y);
                $this->Cell($ww, $lh, $t);
                $x += $ww;
            }
            $this->SetY($y + $lh);
        }
    }

    /** A row of tinted detail tiles. */
    function Tiles(array $items, float $y, float $x0 = 24, float $total = 162)
    {
        $gap = 4; $n = count($items); $w = ($total - $gap * ($n - 1)) / $n; $h = 15;
        foreach ($items as $i => [$label, $value]) {
            $x = $x0 + $i * ($w + $gap);
            $this->SetFillColor(...$this->mint);
            $this->SetDrawColor(...$this->hair);
            $this->SetLineWidth(0.2);
            $this->Rect($x, $y, $w, $h, 'DF');
            $this->SetFillColor(...$this->green);
            $this->Rect($x, $y, 1.2, $h, 'F');
            $this->SetXY($x + 4, $y + 2.6);
            $this->SetFont('Arial', 'B', 6.4);
            $this->SetTextColor(...$this->muted);
            $this->Cell($w - 6, 3.6, strtoupper($label), 0, 2);
            $this->SetFont('Arial', 'B', 9.6);
            $this->SetTextColor(...$this->ink);
            $v = $value !== '' ? $value : '-';
            while ($this->GetStringWidth($v) > $w - 7 && strlen($v) > 4) $v = substr($v, 0, -2);
            if ($v !== ($value !== '' ? $value : '-')) $v = rtrim($v) . '...';
            $this->Cell($w - 6, 6, $v, 0, 0);
        }
    }

    function PhotoFrame(?string $absPath, string $initials, float $x, float $y)
    {
        $w = 28; $h = 34;
        $this->SetDrawColor(...$this->gold);
        $this->SetLineWidth(0.5);
        $this->Rect($x - 1.5, $y - 1.5, $w + 3, $h + 3);
        if ($absPath && file_exists($absPath) && @getimagesize($absPath)) {
            $this->Image($absPath, $x, $y, $w, $h);
        } else {
            $this->SetFillColor(...$this->mint);
            $this->Rect($x, $y, $w, $h, 'F');
            $this->SetFont('Times', 'B', 20);
            $this->SetTextColor(...$this->green);
            $this->SetXY($x, $y + $h / 2 - 5);
            $this->Cell($w, 10, $initials, 0, 0, 'C');
        }
    }

    /** Circular green seal with gold rings. */
    function Seal(float $cx, float $cy)
    {
        $this->SetFillColor(...$this->green);
        $this->Circle($cx, $cy, 15, 'F');
        $this->SetDrawColor(...$this->gold);
        $this->SetLineWidth(0.8);
        $this->Circle($cx, $cy, 13.2);
        $this->SetLineWidth(0.3);
        $this->Circle($cx, $cy, 11.6);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial', 'B', 5.4);
        $this->SetXY($cx - 12, $cy - 7.4);
        $this->Cell(24, 3, 'ZEBRA FOUNDATION', 0, 2, 'C');
        $this->SetFont('Times', 'B', 13);
        $this->Cell(24, 6.5, 'ZF', 0, 2, 'C');
        $this->SetFont('Arial', 'B', 5.4);
        $this->Cell(24, 3, 'VERIFIED', 0, 0, 'C');
    }

    function Diamond(float $cx, float $cy, float $r, bool $filled = false)
    {
        $k = $this->k; $h = $this->h;
        $this->_out(sprintf('%.2F %.2F m %.2F %.2F l %.2F %.2F l %.2F %.2F l h %s',
            $cx * $k, ($h - ($cy - $r)) * $k, ($cx + $r) * $k, ($h - $cy) * $k,
            $cx * $k, ($h - ($cy + $r)) * $k, ($cx - $r) * $k, ($h - $cy) * $k,
            $filled ? 'f' : 'S'));
    }

    function Circle(float $cx, float $cy, float $r, string $style = 'D')
    {
        $this->Ellipse($cx, $cy, $r, $r, $style);
    }

    function Ellipse(float $cx, float $cy, float $rx, float $ry, string $style = 'D')
    {
        $op = $style === 'F' ? 'f' : ($style === 'FD' || $style === 'DF' ? 'B' : 'S');
        $lx = 4 / 3 * (M_SQRT2 - 1) * $rx; $ly = 4 / 3 * (M_SQRT2 - 1) * $ry;
        $k = $this->k; $h = $this->h;
        $this->_out(sprintf('%.2F %.2F m %.2F %.2F %.2F %.2F %.2F %.2F c',
            ($cx + $rx) * $k, ($h - $cy) * $k, ($cx + $rx) * $k, ($h - ($cy - $ly)) * $k,
            ($cx + $lx) * $k, ($h - ($cy - $ry)) * $k, $cx * $k, ($h - ($cy - $ry)) * $k));
        $this->_out(sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c',
            ($cx - $lx) * $k, ($h - ($cy - $ry)) * $k, ($cx - $rx) * $k, ($h - ($cy - $ly)) * $k,
            ($cx - $rx) * $k, ($h - $cy) * $k));
        $this->_out(sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c',
            ($cx - $rx) * $k, ($h - ($cy + $ly)) * $k, ($cx - $lx) * $k, ($h - ($cy + $ry)) * $k,
            $cx * $k, ($h - ($cy + $ry)) * $k));
        $this->_out(sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c %s',
            ($cx + $lx) * $k, ($h - ($cy + $ry)) * $k, ($cx + $rx) * $k, ($h - ($cy + $ly)) * $k,
            ($cx + $rx) * $k, ($h - $cy) * $k, $op));
    }
}

/**
 * Build the bonafide certificate PDF and return the raw bytes (FPDF 'S' output).
 *
 * @param array $d Keys: cert_number, verification_code, student_name, student_id, nationality,
 *                 passport_number, university_name, course_name, intake, academic_year,
 *                 admission_number, issue_date, photo_abs_path
 */
function zfms_build_certificate_pdf(array $d): string
{
    $verifyUrl = zfms_verify_certificate_url((string) $d['verification_code']);
    $name      = bonafide_pdf_txt((string) $d['student_name']);
    $initials  = strtoupper(mb_substr((string) $d['student_name'], 0, 1));
    $hasPhoto  = !empty($d['photo_abs_path']);

    $pdf = new CertificatePDF();
    $pdf->certNumber = (string) $d['cert_number'];
    $pdf->subline    = 'Student #' . (string) $d['student_id'];
    $pdf->isPreview  = strtoupper((string) $d['cert_number']) === 'PREVIEW';
    $pdf->SetMargins(18, 18, 18);
    $pdf->SetAutoPageBreak(false);
    $pdf->AddPage();

    // Title
    $pdf->SetY(62);
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->SetTextColor(...$pdf->gold);
    $pdf->Centered('C E R T I F I C A T E   O F   E N R O L M E N T', 5);
    $pdf->SetFont('Times', 'B', 30);
    $pdf->SetTextColor(...$pdf->forest);
    $pdf->Centered('Bonafide Certificate', 13);
    $pdf->Ln(3);
    $pdf->Divider(30);

    // "This is to certify that" + name
    $pdf->SetY(90);
    $pdf->SetFont('Times', 'I', 12);
    $pdf->SetTextColor(...$pdf->muted);
    $pdf->Centered('This is to certify that', 7);
    $pdf->Ln(1);
    $size = 26;
    $pdf->SetFont('Times', 'B', $size);
    while ($pdf->GetStringWidth($name) > 150 && $size > 16) { $size--; $pdf->SetFont('Times', 'B', $size); }
    $pdf->SetTextColor(...$pdf->ink);
    $pdf->Centered($name, 12);
    $y = $pdf->GetY() + 1;
    $pdf->SetDrawColor(...$pdf->hair);
    $pdf->SetLineWidth(0.3);
    $pdf->Line(45, $y, 165, $y);

    // Certifying sentence
    $pdf->SetY($y + 6);
    $runs = [
        ['a citizen of ', false], [bonafide_pdf_txt((string) $d['nationality']) ?: '-', true],
        [', Student ID ', false], ['#' . $d['student_id'], true],
        [', is a bonafide student registered through Zebra Foundation for admission to ', false],
        [bonafide_pdf_txt((string) $d['university_name']) ?: '-', true],
        [' in the ', false], [bonafide_pdf_txt((string) $d['course_name']) ?: '-', true], [' programme', false],
    ];
    if (!empty($d['intake'])) { $runs[] = [' for the ', false]; $runs[] = [bonafide_pdf_txt((string) $d['intake']), true]; $runs[] = [' intake', false]; }
    $runs[] = ['.', false];
    $pdf->RichCentered($runs, 150, 6.6, 12);
    $pdf->Ln(3);
    $pdf->SetFont('Times', 'I', 10.5);
    $pdf->SetTextColor(...$pdf->muted);
    $pdf->Centered("This certificate is issued at the student's request for official purposes.", 6);

    // Details: photo (optional) + tiles
    $ty = max($pdf->GetY() + 8, 164);
    if ($hasPhoto) {
        $pdf->PhotoFrame((string) $d['photo_abs_path'], $initials, 24, $ty);
        $pdf->Tiles([['Passport number', bonafide_pdf_txt((string) $d['passport_number'])],
                     ['Admission number', bonafide_pdf_txt((string) $d['admission_number'])]], $ty, 58, 128);
        $pdf->Tiles([['Academic year', bonafide_pdf_txt((string) $d['academic_year'])],
                     ['Issue date', bonafide_pdf_txt((string) $d['issue_date'])]], $ty + 19, 58, 128);
        $after = $ty + 40;
    } else {
        $pdf->Tiles([['Passport number', bonafide_pdf_txt((string) $d['passport_number'])],
                     ['Admission number', bonafide_pdf_txt((string) $d['admission_number'])]], $ty);
        $pdf->Tiles([['Academic year', bonafide_pdf_txt((string) $d['academic_year'])],
                     ['Intake', bonafide_pdf_txt((string) ($d['intake'] ?? ''))],
                     ['Issue date', bonafide_pdf_txt((string) $d['issue_date'])]], $ty + 19);
        $after = $ty + 38;
    }

    // Verification (left) · seal (centre) · signature (right)
    $vy = max($after + 8, 222);
    $pdf->SetDrawColor(...$pdf->hair);
    $pdf->SetFillColor(250, 252, 250);
    $pdf->SetLineWidth(0.25);
    $pdf->Rect(24, $vy, 66, 30, 'DF');
    $pdf->SetXY(28, $vy + 4);
    $pdf->SetFont('Arial', 'B', 6.6);
    $pdf->SetTextColor(...$pdf->muted);
    $pdf->Cell(58, 4, 'VERIFICATION CODE', 0, 2);
    $code = (string) $d['verification_code'];
    $pretty = preg_match('/^[A-F0-9]+$/i', $code) ? trim(chunk_split($code, 4, ' ')) : $code;
    $pdf->SetFont('Courier', 'B', strlen($pretty) > 22 ? 8.6 : 10);
    $pdf->SetTextColor(...$pdf->forest);
    $pdf->Cell(58, 6, bonafide_pdf_txt($pretty), 0, 2);
    $pdf->SetFont('Arial', '', 6.4);
    $pdf->SetTextColor(...$pdf->muted);
    $pdf->Cell(58, 4, 'Check this certificate online:', 0, 2);
    $ly = $pdf->GetY();
    $pdf->SetFont('Arial', 'U', 6.6);
    $pdf->SetTextColor(...$pdf->green);
    $short = preg_replace('~^https?://~', '', strtok($verifyUrl, '?')) . '?code=...';
    $pdf->Cell(58, 4, bonafide_pdf_txt($short), 0, 0);
    $pdf->Link(28, $ly, 58, 4, $verifyUrl);

    $pdf->Seal(112, $vy + 15);

    $pdf->SetDrawColor(...$pdf->ink);
    $pdf->SetLineWidth(0.3);
    $pdf->Line(136, $vy + 20, 186, $vy + 20);
    $pdf->SetXY(136, $vy + 21.5);
    $pdf->SetFont('Arial', 'B', 8.6);
    $pdf->SetTextColor(...$pdf->ink);
    $pdf->Cell(50, 4.5, 'Authorized Signatory', 0, 2, 'C');
    $pdf->SetFont('Arial', '', 7);
    $pdf->SetTextColor(...$pdf->muted);
    $pdf->Cell(50, 4, 'Zebra Foundation', 0, 0, 'C');

    return $pdf->Output('S');
}
