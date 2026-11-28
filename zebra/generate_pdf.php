<?php
/**
 * Generates the formal "Application PDF" for one student_applications row.
 * Accessible to admins (any application) and to the student who owns it
 * (their own application only) — students download this from
 * applications_sholarship.php ("My applications").
 */
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/connect.php';

zfms_session_start();

$isAdmin   = isset($_SESSION['admin_email'], $_SESSION['admin_id']);
$isStudent = isset($_SESSION['user_email'], $_SESSION['user_id']);

if (!$isAdmin && !$isStudent) {
    header('Location: User.php');
    exit;
}

require('fpdf.php');

/** Convert DB (UTF-8) text to FPDF's native CP1252 so accents/punctuation render correctly. */
function pdf_txt(?string $value): string
{
    $value = trim((string) $value);
    if ($value === '') {
        return '';
    }
    $converted = @iconv('UTF-8', 'CP1252//TRANSLIT//IGNORE', $value);
    return $converted !== false ? $converted : $value;
}

class ApplicationPDF extends FPDF
{
    private array $brandDark   = [14, 59, 44];
    private array $brandGreen  = [23, 100, 72];
    private array $brandLight  = [234, 243, 238];
    private array $grayText    = [110, 110, 110];
    private array $inkText     = [30, 30, 30];
    private array $lineGray    = [222, 222, 222];

    public string $refNo   = '';
    public string $subline = '';

    function Header()
    {
        $this->SetFillColor(...$this->brandGreen);
        $this->Rect(0, 0, 210, 3, 'F');

        try {
            $this->Image('assets/imgg/zebra.png', 15, 9, 18);
        } catch (Exception $e) {
            // no logo available — continue without it
        }

        $this->SetXY(38, 9);
        $this->SetFont('Arial', 'B', 15);
        $this->SetTextColor(...$this->brandDark);
        $this->Cell(0, 7, 'ZEBRA FOUNDATION', 0, 1);

        $this->SetX(38);
        $this->SetFont('Arial', '', 9);
        $this->SetTextColor(...$this->grayText);
        $this->Cell(0, 5, 'Scholarship & Admissions Office', 0, 1);

        if ($this->refNo !== '') {
            $this->SetFont('Arial', 'B', 9);
            $this->SetTextColor(...$this->brandGreen);
            $this->SetXY(120, 10);
            $this->Cell(75, 5, $this->refNo, 0, 1, 'R');
            $this->SetFont('Arial', '', 8);
            $this->SetTextColor(...$this->grayText);
            $this->SetX(120);
            $this->Cell(75, 5, $this->subline, 0, 1, 'R');
        }

        $this->SetDrawColor(...$this->brandGreen);
        $this->SetLineWidth(0.6);
        $this->Line(15, 27, 195, 27);
        $this->SetY(34);
    }

    function Footer()
    {
        $this->SetDrawColor(...$this->lineGray);
        $this->SetLineWidth(0.2);
        $this->Line(15, $this->GetY(), 195, $this->GetY());

        $this->SetY(-18);
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(...$this->grayText);
        $this->Cell(90, 8, 'Confidential - generated ' . date('M j, Y g:i A'), 0, 0, 'L');
        $this->Cell(90, 8, 'Page ' . $this->PageNo() . ' of {nb}', 0, 0, 'R');
    }

    /** Numbered section banner, e.g. "1  APPLICANT INFORMATION" with an underline. */
    function SectionTitle(string $num, string $title)
    {
        if ($this->GetY() > 250) {
            $this->AddPage();
        }
        $y = $this->GetY();
        $this->SetFillColor(...$this->brandGreen);
        $this->Rect(15, $y, 7, 8, 'F');
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial', 'B', 10);
        $this->SetXY(15, $y);
        $this->Cell(7, 8, $num, 0, 0, 'C');

        $this->SetTextColor(...$this->inkText);
        $this->SetFont('Arial', 'B', 12);
        $this->SetXY(25, $y);
        $this->Cell(0, 8, $title, 0, 1);

        $this->SetDrawColor(...$this->brandGreen);
        $this->SetLineWidth(0.3);
        $this->Line(15, $y + 9, 195, $y + 9);
        $this->SetY($y + 13);
    }

    /**
     * One row of up to 3 stacked "label above value" fields, evenly spanning $totalWidth.
     * Blank values render as an em dash so the form never looks broken.
     */
    function Fields(array $items, float $totalWidth = 180)
    {
        $n = count($items);
        if ($n === 0) {
            return;
        }
        $colWidth = $totalWidth / $n;
        $y = $this->GetY();
        $x0 = $this->GetX();
        $maxBottom = $y;

        foreach ($items as $i => $item) {
            $x = $x0 + $i * $colWidth;
            $this->SetXY($x, $y);
            $this->SetFont('Arial', 'B', 8);
            $this->SetTextColor(...$this->grayText);
            $this->Cell($colWidth - 4, 4.5, strtoupper($item['label']), 0, 2);

            $this->SetX($x);
            $this->SetFont('Arial', '', 11);
            $this->SetTextColor(...$this->inkText);
            $value = $item['value'] !== '' ? $item['value'] : '-';
            $this->MultiCell($colWidth - 4, 5.5, $value);

            $maxBottom = max($maxBottom, $this->GetY());
        }

        $this->SetXY($x0, $maxBottom + 2);
        $this->SetDrawColor(...$this->lineGray);
        $this->SetLineWidth(0.15);
        $this->Line($x0, $this->GetY(), $x0 + $totalWidth, $this->GetY());
        $this->Ln(3);
    }

    /** Bordered, filled paragraph block — used for the personal statement and declaration. */
    function Paragraph(string $text, bool $italic = false)
    {
        $this->SetFont('Arial', $italic ? 'I' : '', 10.5);
        $this->SetTextColor(...$this->inkText);
        $this->SetFillColor(...$this->brandLight);
        $this->SetDrawColor(...$this->lineGray);
        $this->MultiCell(180, 6, $text !== '' ? $text : 'Not provided.', 1, 'L', true);
        $this->Ln(4);
    }

    function SignatureRow()
    {
        if ($this->GetY() > 255) {
            $this->AddPage();
        }
        $this->Ln(10);
        $y = $this->GetY();
        $this->SetDrawColor(...$this->inkText);
        $this->SetLineWidth(0.3);

        $this->Line(15, $y, 90, $y);
        $this->Line(120, $y, 195, $y);

        $this->SetFont('Arial', '', 9);
        $this->SetTextColor(...$this->grayText);
        $this->SetXY(15, $y + 2);
        $this->Cell(75, 5, "Applicant's Signature & Date", 0, 0);
        $this->SetXY(120, $y + 2);
        $this->Cell(75, 5, 'Admissions Officer & Date', 0, 0);
        $this->Ln(20);
    }
}

try {
    if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
        throw new Exception('Invalid application ID');
    }

    $id = (int) $_GET['id'];
    $stmt = $conn->prepare(
        'SELECT sa.*, u.photo AS user_photo
         FROM student_applications sa
         LEFT JOIN users u ON u.id = sa.user_id
         WHERE sa.id = ?'
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        throw new Exception("No application found with ID: $id");
    }

    $data = $result->fetch_assoc();

    if (!$isAdmin) {
        $ownsApplication = (int) $data['user_id'] === (int) ($_SESSION['user_id'] ?? 0)
            || strcasecmp((string) $data['email'], (string) ($_SESSION['user_email'] ?? '')) === 0;
        if (!$ownsApplication) {
            throw new Exception("You don't have permission to view this application.");
        }
    }

    $fullName = trim($data['first_name'] . ' ' . $data['last_name']);
    $genderLabel = match ($data['gender']) {
        'm', 'M' => 'Male',
        'f', 'F' => 'Female',
        default  => $data['gender'] ? pdf_txt($data['gender']) : '',
    };

    $dobLabel = '';
    if (!empty($data['birth_date'])) {
        $dobTs = safe_strtotime($data['birth_date']);
        if ($dobTs !== false) {
            $age = floor((time() - $dobTs) / 31556926);
            $dobLabel = date('F j, Y', $dobTs) . ' (Age ' . $age . ')';
        }
    }

    $submittedLabel = format_date($data['submitted_at'] ?? null, 'F j, Y g:i A');
    $refNo = 'ZF-' . str_pad((string) $data['id'], 6, '0', STR_PAD_LEFT);

    $docFilename = $data['document_path'] ? basename((string) $data['document_path']) : '';
    $docAbsPath  = $docFilename !== '' ? __DIR__ . '/uploads/' . $docFilename : '';
    $docExists   = $docFilename !== '' && file_exists($docAbsPath);

    // Resolve the applicant's account photo (falls back to initials if not found/invalid).
    $photoAbsPath = null;
    if (!empty($data['user_photo'])) {
        $candidate = __DIR__ . '/' . ltrim((string) $data['user_photo'], '/');
        if (file_exists($candidate) && @getimagesize($candidate)) {
            $photoAbsPath = $candidate;
        }
    }
    $initials = strtoupper(substr($data['first_name'], 0, 1) . substr($data['last_name'], 0, 1));

    $pdf = new ApplicationPDF();
    $pdf->refNo   = $refNo;
    $pdf->subline = 'Submitted ' . format_date($data['submitted_at'] ?? null, 'M j, Y');
    $pdf->AliasNbPages();
    $pdf->SetMargins(15, 10, 15);
    $pdf->SetAutoPageBreak(true, 22);
    $pdf->AddPage();

    // ---- Title band -----------------------------------------------------
    $pdf->SetFont('Arial', 'B', 16);
    $pdf->SetTextColor(14, 59, 44);
    $pdf->Cell(0, 8, 'STUDENT SCHOLARSHIP APPLICATION', 0, 1, 'C');
    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(110, 110, 110);
    $pdf->Cell(0, 5, $refNo . '   |   Submitted ' . $submittedLabel, 0, 1, 'C');
    $pdf->Ln(4);

    // ---- Section I: Applicant info (with photo box top-right) ----------
    $pdf->SectionTitle('1', 'APPLICANT INFORMATION');

    $photoW = 32;
    $photoH = 38;
    $photoX = 195 - $photoW;
    $photoY = $pdf->GetY();

    if ($photoAbsPath) {
        $pdf->Image($photoAbsPath, $photoX, $photoY, $photoW, $photoH);
        $pdf->SetDrawColor(190, 190, 190);
        $pdf->SetLineWidth(0.3);
        $pdf->Rect($photoX, $photoY, $photoW, $photoH);
    } else {
        $pdf->SetFillColor(234, 243, 238);
        $pdf->Rect($photoX, $photoY, $photoW, $photoH, 'F');
        $pdf->SetDrawColor(190, 210, 200);
        $pdf->Rect($photoX, $photoY, $photoW, $photoH);
        $pdf->SetFont('Arial', 'B', 20);
        $pdf->SetTextColor(23, 100, 72);
        $pdf->SetXY($photoX, $photoY + $photoH / 2 - 6);
        $pdf->Cell($photoW, 10, $initials, 0, 0, 'C');
    }
    $photoBottom = $photoY + $photoH;
    $pdf->SetXY(15, $photoY);

    $textWidth = 140; // leaves room for the photo box on the right
    $pdf->Fields([
        ['label' => 'Full Name', 'value' => pdf_txt($fullName)],
    ], $textWidth);
    $pdf->Fields([
        ['label' => 'Date of Birth', 'value' => pdf_txt($dobLabel)],
        ['label' => 'Gender', 'value' => pdf_txt($genderLabel)],
    ], $textWidth);
    $pdf->Fields([
        ['label' => 'Email Address', 'value' => pdf_txt($data['email'])],
        ['label' => 'Phone Number', 'value' => pdf_txt($data['phone_number'])],
    ], $textWidth);
    $pdf->Fields([
        ['label' => 'Religion', 'value' => pdf_txt($data['religion'])],
    ], $textWidth);

    $pdf->SetY(max($pdf->GetY(), $photoBottom) + 6);

    // ---- Section II: Residential address --------------------------------
    $pdf->SectionTitle('2', 'RESIDENTIAL ADDRESS');
    $pdf->Fields([['label' => 'Address Line 1', 'value' => pdf_txt($data['address_line1'])]]);
    if (!empty($data['address_line2'])) {
        $pdf->Fields([['label' => 'Address Line 2', 'value' => pdf_txt($data['address_line2'])]]);
    }
    $pdf->Fields([
        ['label' => 'City', 'value' => pdf_txt($data['city'])],
        ['label' => 'Postal Code', 'value' => pdf_txt($data['postal_code'])],
        ['label' => 'Country', 'value' => pdf_txt($data['country'])],
    ]);

    // ---- Section III: Scholarship / academic details --------------------
    $pdf->SectionTitle('3', 'SCHOLARSHIP & ACADEMIC DETAILS');
    $pdf->Fields([
        ['label' => 'Degree Type', 'value' => pdf_txt($data['degree_type'])],
        ['label' => 'Admission Type', 'value' => pdf_txt($data['admission_type'])],
    ]);
    $pdf->Fields([
        ['label' => 'Country of Study', 'value' => pdf_txt(ucfirst((string) $data['admission_country']))],
        ['label' => 'Course / Program', 'value' => pdf_txt($data['course_name'])],
    ]);

    // ---- Section IV: Personal statement ---------------------------------
    $pdf->SectionTitle('4', 'PERSONAL STATEMENT');
    $pdf->Paragraph(pdf_txt($data['bio']));

    // ---- Section V: Supporting document ----------------------------------
    $pdf->SectionTitle('5', 'SUPPORTING DOCUMENT');
    $pdf->Fields([
        ['label' => 'Document Submitted', 'value' => $docExists ? pdf_txt($docFilename) : 'Not attached'],
        ['label' => 'Submitted On', 'value' => pdf_txt($submittedLabel)],
    ]);
    $pdf->SetFont('Arial', 'I', 8.5);
    $pdf->SetTextColor(110, 110, 110);
    $pdf->MultiCell(180, 5, $docExists
        ? 'The original file uploaded by the applicant is stored securely and can be reviewed in the admin console under Applications.'
        : 'No supporting document is on file for this application.');
    $pdf->Ln(4);

    // ---- Section VI: Declaration & signatures ----------------------------
    $pdf->SectionTitle('6', 'DECLARATION');
    $pdf->Paragraph(
        'I, ' . pdf_txt($fullName) . ', hereby declare that the information provided in this application '
        . 'is true, complete and accurate to the best of my knowledge. I understand that any false or '
        . 'misleading statement may result in disqualification from consideration for this scholarship.',
        true
    );
    $pdf->SignatureRow();

    $pdf->Output('D', 'Zebra_Application_' . $refNo . '.pdf');
} catch (Exception $e) {
    header('Content-Type: text/html');
    echo '<!DOCTYPE html>
    <html>
    <head>
        <title>Error Generating PDF</title>
        <style>
            body { font-family: Arial, sans-serif; background-color: #f8f9fa; color: #dc3545; }
            .error-container { max-width: 800px; margin: 50px auto; padding: 30px; background: white; border-radius: 5px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
            h1 { color: #dc3545; }
            .btn { display: inline-block; padding: 10px 15px; background: #198754; color: white; text-decoration: none; border-radius: 4px; }
        </style>
    </head>
    <body>
        <div class="error-container">
            <h1>PDF Generation Error</h1>
            <p>' . htmlspecialchars($e->getMessage()) . '</p>
            <a href="javascript:history.back()" class="btn">Go Back</a>
        </div>
    </body>
    </html>';
    exit;
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
