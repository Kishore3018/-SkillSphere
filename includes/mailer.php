<?php
declare(strict_types=1);

function send_mail(string $to, string $subject, string $html): bool
{
    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (file_exists($autoload)) {
        require_once $autoload;
    }

    if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        $mailer = new \PHPMailer\PHPMailer\PHPMailer(true);
        try {
            $mailer->isSMTP();
            $mailer->Host = MAIL_HOST;
            $mailer->SMTPAuth = true;
            $mailer->Username = MAIL_USER;
            $mailer->Password = MAIL_PASS;
            $mailer->SMTPSecure = MAIL_ENCRYPTION;
            $mailer->Port = MAIL_PORT;
            $mailer->setFrom(MAIL_FROM, MAIL_FROM_NAME);
            $mailer->addAddress($to);
            $mailer->isHTML(true);
            $mailer->Subject = $subject;
            $mailer->Body = $html;
            return $mailer->send();
        } catch (Throwable $e) {
            return false;
        }
    }

    $headers = [
        'MIME-Version: 1.0',
        'Content-type:text/html;charset=UTF-8',
        'From: ' . MAIL_FROM_NAME . ' <' . MAIL_FROM . '>',
    ];

    return mail($to, $subject, $html, implode("\r\n", $headers));
}
