
<?php

// --------------------------------------------------
// 1. LOAD REQUIRED FILES
// --------------------------------------------------

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/email.php";

// PHPMailer files are directly inside the PHPMailer folder
require_once __DIR__ . "/PHPMailer/src/Exception.php";
require_once __DIR__ . "/PHPMailer/src/PHPMailer.php";
require_once __DIR__ . "/PHPMailer/src/SMTP.php";


// --------------------------------------------------
// 2. ACCEPT POST REQUESTS ONLY
// --------------------------------------------------

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: contact.html");
    exit;
}


// --------------------------------------------------
// 3. RETRIEVE FORM INFORMATION
// --------------------------------------------------

$name = trim($_POST["name"] ?? "");
$email = trim($_POST["email"] ?? "");
$subject = trim($_POST["subject"] ?? "");
$message = trim($_POST["message"] ?? "");


// --------------------------------------------------
// 4. VALIDATE FORM INFORMATION
// --------------------------------------------------

$errors = [];

if ($name === "") {
    $errors[] = "Please enter your name.";
} elseif (strlen($name) > 100) {
    $errors[] = "Your name must not exceed 100 characters.";
}

if ($email === "") {
    $errors[] = "Please enter your email address.";
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Please enter a valid email address.";
} elseif (strlen($email) > 150) {
    $errors[] = "Your email address is too long.";
}

if ($subject === "") {
    $errors[] = "Please enter a subject.";
} elseif (strlen($subject) > 150) {
    $errors[] = "Your subject must not exceed 150 characters.";
}

if ($message === "") {
    $errors[] = "Please enter your message.";
} elseif (strlen($message) > 10000) {
    $errors[] = "Your message is too long.";
}

if (!empty($errors)) {
    showResponse("Submission Error", $errors, false);
}


// --------------------------------------------------
// 5. SAVE MESSAGE TO MYSQL
// --------------------------------------------------

try {

    $sql = "INSERT INTO contact_messages
            (name, email, subject, message)
            VALUES
            (:name, :email, :subject, :message)";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ":name" => $name,
        ":email" => $email,
        ":subject" => $subject,
        ":message" => $message
    ]);

} catch (PDOException $e) {

    error_log("Database error: " . $e->getMessage());

    http_response_code(500);

    showResponse(
        "Submission Failed",
        ["We could not save your message. Please try again later."],
        false
    );
}


// --------------------------------------------------
// 6. SEND GMAIL NOTIFICATION USING PHPMAILER
// --------------------------------------------------

$mailSent = false;

try {

    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

    // SMTP settings
    $mail->isSMTP();

    $mail->Host = SMTP_HOST;
    $mail->SMTPAuth = true;

    $mail->Username = SMTP_USERNAME;
    $mail->Password = SMTP_PASSWORD;

    $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = SMTP_PORT;

    // Sender information
    $mail->setFrom(
        MAIL_FROM_ADDRESS,
        MAIL_FROM_NAME
    );

    // Your notification inbox
    $mail->addAddress(
        MAIL_TO_ADDRESS,
        MAIL_TO_NAME
    );

    // Allow you to reply directly to the visitor
    $mail->addReplyTo($email, $name);

    // Email format
    $mail->isHTML(true);

    $mail->Subject = "New Portfolio Message: " . $subject;

    // Escape visitor information before placing it in HTML
    $safeName = htmlspecialchars($name, ENT_QUOTES, "UTF-8");
    $safeEmail = htmlspecialchars($email, ENT_QUOTES, "UTF-8");
    $safeSubject = htmlspecialchars($subject, ENT_QUOTES, "UTF-8");
    $safeMessage = nl2br(
        htmlspecialchars($message, ENT_QUOTES, "UTF-8")
    );

    // HTML email content
    $mail->Body = "
        <div style='font-family: Arial, sans-serif; max-width: 650px; margin: auto; color: #292633;'>

            <div style='background: #7950B5; padding: 25px; color: white; border-radius: 12px 12px 0 0;'>
                <h2 style='margin: 0;'>New Portfolio Message</h2>
                <p style='margin-bottom: 0;'>Someone has contacted you through Peris.dev.</p>
            </div>

            <div style='padding: 25px; background: #FAF8FF; border: 1px solid #E9DFF0;'>

                <p><strong>Sender:</strong> {$safeName}</p>

                <p><strong>Email:</strong> {$safeEmail}</p>

                <p><strong>Subject:</strong> {$safeSubject}</p>

                <hr style='border: 0; border-top: 1px solid #E9DFF0;'>

                <h3>Message</h3>

                <p style='line-height: 1.7;'>{$safeMessage}</p>

            </div>

            <div style='padding: 15px; text-align: center; color: #77717F;'>
                <p>Sent through your Peris.dev portfolio contact form.</p>
            </div>

        </div>
    ";

    // Plain-text alternative
    $mail->AltBody =
        "New Portfolio Message\n\n" .
        "Name: " . $name . "\n" .
        "Email: " . $email . "\n" .
        "Subject: " . $subject . "\n\n" .
        "Message:\n" . $message;

    // Send notification
    $mail->send();

    $mailSent = true;

} catch (\PHPMailer\PHPMailer\Exception $e) {

    error_log("Email notification failed: " . $e->getMessage());

} catch (\Throwable $e) {

    error_log("Unexpected email error: " . $e->getMessage());

}


// --------------------------------------------------
// 7. DISPLAY RESULT TO VISITOR
// --------------------------------------------------

if ($mailSent) {

    showResponse(
        "Message Sent Successfully",
        [
            "Thank you, " . $name . ". Your message has been received.",
            "Your message has also been saved successfully."
        ],
        true
    );

} else {

    showResponse(
        "Message Received",
        [
            "Thank you, " . $name . ". Your message has been saved successfully.",
            "However, the email notification could not be sent at this time."
        ],
        true
    );

}


// --------------------------------------------------
// 8. RESPONSE PAGE
// --------------------------------------------------

function showResponse($title, $messages, $success) {

    $safeTitle = htmlspecialchars($title, ENT_QUOTES, "UTF-8");

    $icon = $success ? "&#10003;" : "!";

    $color = $success ? "#7950B5" : "#B54747";

    echo '<!DOCTYPE html>
    <html lang="en">

    <head>

        <meta charset="UTF-8">

        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <title>' . $safeTitle . ' | Peris.dev</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">

        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

        <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">

        <style>

            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }

            body {
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 25px;
                background: #FAF8FF;
                font-family: "DM Sans", sans-serif;
                color: #292633;
            }

            .response-card {
                width: 100%;
                max-width: 520px;
                padding: 45px 35px;
                background: #FFFFFF;
                border: 1px solid #E9DFF0;
                border-radius: 24px;
                text-align: center;
                box-shadow: 0 15px 45px rgba(70, 40, 100, 0.08);
            }

            .icon {
                width: 75px;
                height: 75px;
                margin: 0 auto 25px;
                display: flex;
                align-items: center;
                justify-content: center;
                border-radius: 50%;
                background: #E8D9FA;
                color: ' . $color . ';
                font-size: 35px;
                font-weight: 700;
            }

            h1 {
                font-family: "Manrope", sans-serif;
                font-size: 27px;
                margin-bottom: 15px;
            }

            p {
                color: #77717F;
                line-height: 1.7;
                margin-bottom: 12px;
            }

            .button {
                display: inline-block;
                margin-top: 25px;
                padding: 14px 25px;
                border-radius: 30px;
                background: #7950B5;
                color: white;
                text-decoration: none;
                font-weight: 700;
                transition: 0.3s;
            }

            .button:hover {
                background: #633C9C;
                transform: translateY(-2px);
            }

            .brand {
                margin-top: 30px;
                color: #A875D1;
                font-weight: 700;
            }

        </style>

    </head>

    <body>

        <div class="response-card">

            <div class="icon">' . $icon . '</div>

            <h1>' . $safeTitle . '</h1>';

    foreach ($messages as $item) {

        echo '<p>' .
            htmlspecialchars($item, ENT_QUOTES, "UTF-8") .
            '</p>';

    }

    echo '

            <a href="contact.html" class="button">
                Return to Contact Page
            </a>

            <div class="brand">Peris.dev</div>

        </div>

    </body>

    </html>';

    exit;
}

?>
