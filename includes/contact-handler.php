<?php
/**
 * Shared contact-form handler — used by contact.php and index.php.
 *
 * Before including, the host page must have:
 *   - loaded connect.php ($conn, MAIL_* constants)
 *   - started the session (the anti-bot token lives there)
 *   - set $zfContactTable to the table it historically wrote to
 * Sets $statusMsg for includes/contact-section.php to display.
 *
 * Protection layers:
 *   1. Honeypot field (bots fill it; humans never see it)
 *   2. Session token copied in by JS on real interaction (blocks direct
 *      POSTs, CSRF and headless bots) + minimum fill time
 *   3. Per-IP rate limit (5 messages per hour)
 *   4. Strict validation + length limits; email address validated so it
 *      can't inject mail headers via Reply-To
 *   5. Prepared statement for the database insert
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

require_once dirname(__DIR__) . '/PHPMailer-master/src/Exception.php';
require_once dirname(__DIR__) . '/PHPMailer-master/src/PHPMailer.php';
require_once dirname(__DIR__) . '/PHPMailer-master/src/SMTP.php';

$statusMsg = $statusMsg ?? '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['submit'])) {

    $honeypotHit = !empty($_POST['website']);

    $postedToken = (string) ($_POST['cf_js'] ?? '');
    $tokenOk = !empty($_SESSION['cf_token']) && $postedToken !== ''
        && hash_equals((string) $_SESSION['cf_token'], $postedToken);

    $elapsed = time() - (int) ($_SESSION['cf_time'] ?? 0);
    $timeOk  = $elapsed >= 5 && $elapsed <= 21600;

    $allowedInterests = ['Scholarship Information', 'Web Designing and Development', 'Travel Assistance', 'Other Inquiry'];
    $allowedTables    = ['contact_messages', 'contact_messagess'];

    if ($honeypotHit) {
        // Only a bot fills the hidden field — pretend success, send nothing
        $statusMsg = "✅ Message sent successfully. We will contact you soon.";
    } elseif (!$tokenOk || !$timeOk) {
        // Direct POST without loading the page / running JS, or inhumanly fast
        $statusMsg = "⚠️ We couldn't verify your submission. Please try sending your message again.";
    } elseif (zf_throttle_blocked($conn, 'contact-ip', zf_client_ip(), 5, 3600)) {
        $statusMsg = "⚠️ You've sent several messages recently. Please wait a while before sending another.";
    } else {
        $name     = zf_post_str('name', 100);
        $email    = zf_post_str('email', 150);
        $interest = zf_post_str('interest', 60);
        $message  = zf_post_str('message', 5000);

        // Strip line breaks from single-line fields (no header/subject injection)
        $name = str_replace(["\r", "\n"], ' ', $name);

        if ($name === '' || $email === '' || $interest === '' || $message === '') {
            $statusMsg = "⚠️ All fields are required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $statusMsg = "⚠️ Please enter a valid email address.";
        } elseif (!in_array($interest, $allowedInterests, true)) {
            $statusMsg = "⚠️ Please choose what you're interested in.";
        } else {
            zf_throttle_hit($conn, 'contact-ip', zf_client_ip(), 3600);
            unset($_SESSION['cf_token']);   // one submission per rendered form

            $table = in_array($zfContactTable ?? '', $allowedTables, true) ? $zfContactTable : 'contact_messagess';

            /* ===== INSERT INTO DATABASE (prepared statement) ===== */
            $saved = false;
            try {
                /* The two tables differ: contact_messagess has `interest`, the homepage's
                   contact_messages only has `subject`. Inserting `interest` into the
                   homepage table failed silently (enquiry lost, no email), so store the
                   chosen interest in whichever column the table actually has. */
                $col = 'interest';
                if ($chk = $conn->query("SELECT * FROM `$table` LIMIT 0")) {   // metadata only, no temp table
                    if (!in_array('interest', array_column($chk->fetch_fields(), 'name'), true)) {
                        $col = 'subject';
                    }
                    $chk->close();
                }
                $stmt = $conn->prepare("INSERT INTO `$table` (name, email, `$col`, message) VALUES (?, ?, ?, ?)");
                if ($stmt) {
                    $stmt->bind_param('ssss', $name, $email, $interest, $message);
                    $saved = $stmt->execute();
                    $stmt->close();
                }
            } catch (Throwable $e) {
                error_log('Contact form insert failed: ' . $e->getMessage());
            }

            if ($saved) {
                /* ===== SEND EMAIL TO ADMIN ===== */
                $mail = new PHPMailer(true);
                try {
                    $mail->isSMTP();
                    $mail->Host       = MAIL_HOST;
                    $mail->SMTPAuth   = true;
                    $mail->Username   = MAIL_USER;
                    $mail->Password   = CONTACT_MAIL_PASS;   // stored outside web root
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port       = MAIL_PORT;
                    $mail->CharSet    = 'UTF-8';

                    $mail->setFrom(MAIL_USER, 'Website Contact');
                    $mail->addAddress(MAIL_ADMIN_INBOX);     // admin inbox (receiving only)
                    $mail->addReplyTo($email, $name);

                    $mail->isHTML(false);              // plain text: no HTML injection possible
                    $mail->Subject = "New Contact Form Submission";
                    $mail->Body =
"New message received from website contact form.

Name: $name
Email: $email
Interest: $interest

Message:
$message
";
                    $mail->send();
                    $statusMsg = "✅ Message sent successfully. We will contact you soon.";
                } catch (PHPMailerException $e) {
                    error_log('Contact form email failed: ' . $mail->ErrorInfo);
                    $statusMsg = "⚠️ Message saved, but email failed.";
                }
            } else {
                $statusMsg = "❌ Database error. Please try again.";
            }
        }
    }
}
