<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../../PHPMailer/src/Exception.php';
require_once __DIR__ . '/../../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../../PHPMailer/src/SMTP.php';

class MailService
{
    // ── Configuration Gmail ─────────────────────────────────────────
    // Remplace ces valeurs par ton email Gmail et ton mot de passe d'application
    private const GMAIL_USER = 'yassinejoudi4@gmail.com';          // ← ton email Gmail
    private const GMAIL_PASSWORD = 'tamu ptie cejc vpbn';        // ← mot de passe d'application
    private const FROM_NAME = 'CROUS Versailles';
    private const SMTP_DEBUG = 0; // Met à 2 pour avoir les logs détaillés dans le terminal (en dev)

    /**
     * Envoie un email via Gmail SMTP (PHPMailer)
     */
    public static function send(string $to, string $subject, string $htmlBody): bool
    {
        $mail = new PHPMailer(true);
        try {
            // Serveur SMTP
            $mail->SMTPDebug = self::SMTP_DEBUG;
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = self::GMAIL_USER;
            $mail->Password = self::GMAIL_PASSWORD;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;
            $mail->CharSet = 'UTF-8';

            // Options SSL pour corriger l'erreur 'failed loading cafile stream'
            $mail->SMTPOptions = [
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                ]
            ];

            // Expéditeur / destinataire
            $mail->setFrom(self::GMAIL_USER, self::FROM_NAME);
            $mail->addAddress($to);

            // Contenu HTML
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = self::wrapHtml($subject, $htmlBody);
            $mail->AltBody = strip_tags($htmlBody);

            $mail->send();
            return true;

        } catch (Exception $e) {
            // Log l'erreur sans crasher l'application
            $logDir = __DIR__ . '/../../logs';
            if (!is_dir($logDir))
                mkdir($logDir, 0755, true);
            file_put_contents(
                "$logDir/mail_errors.log",
                "[" . date('Y-m-d H:i:s') . "] ERREUR envoi vers $to : " . $mail->ErrorInfo . "\n",
                FILE_APPEND
            );
            return false;
        }
    }

    /**
     * Email de confirmation de compte
     */
    public static function sendConfirmation(string $to, string $prenom, string $token): void
    {
        $baseUrl = self::getBaseUrl();
        $link = "$baseUrl/index.php?page=confirm_email&token=$token";

        $html = "
            <p>Bonjour <strong>$prenom</strong>,</p>
            <p>Merci de vous être inscrit sur la plateforme <strong>CROUS Versailles</strong>.</p>
            <p>Cliquez sur le bouton ci-dessous pour activer votre compte :</p>
            <p style='text-align:center; margin:30px 0;'>
                <a href='$link' style='background:#E30613;color:white;padding:14px 28px;border-radius:10px;text-decoration:none;font-weight:700;font-size:16px;'>
                    ✅ Activer mon compte
                </a>
            </p>
            <p style='color:#888;font-size:13px;'>Ce lien est valable <strong>24 heures</strong>.<br>
            Si le bouton ne fonctionne pas, copiez ce lien : <br><a href='$link'>$link</a></p>
            <p style='color:#888;font-size:13px;'>Si vous n'êtes pas à l'origine de cette inscription, ignorez cet email.</p>
        ";

        $sent = self::send($to, "Activez votre compte CROUS Versailles", $html);

        // Toujours sauvegarder le lien dans le log (utile en dev)
        $logDir = __DIR__ . '/../../logs';
        if (!is_dir($logDir))
            mkdir($logDir, 0755, true);
        file_put_contents(
            "$logDir/emails.log",
            "[" . date('Y-m-d H:i:s') . "] CONFIRMATION → $to | Envoyé: " . ($sent ? 'OUI' : 'NON') . "\nLien: $link\n\n",
            FILE_APPEND
        );
    }

    /**
     * Email de réinitialisation de mot de passe
     */
    public static function sendPasswordReset(string $to, string $prenom, string $token): void
    {
        $baseUrl = self::getBaseUrl();
        $link = "$baseUrl/index.php?page=reset_password&token=$token";

        $html = "
            <p>Bonjour <strong>$prenom</strong>,</p>
            <p>Vous avez demandé la réinitialisation de votre mot de passe sur <strong>CROUS Versailles</strong>.</p>
            <p>Cliquez sur le bouton ci-dessous pour choisir un nouveau mot de passe :</p>
            <p style='text-align:center; margin:30px 0;'>
                <a href='$link' style='background:#E30613;color:white;padding:14px 28px;border-radius:10px;text-decoration:none;font-weight:700;font-size:16px;'>
                    🔐 Réinitialiser mon mot de passe
                </a>
            </p>
            <p style='color:#888;font-size:13px;'>Ce lien expire dans <strong>1 heure</strong>.<br>
            Si le bouton ne fonctionne pas, copiez ce lien : <br><a href='$link'>$link</a></p>
            <p style='color:#888;font-size:13px;'>Si vous n'avez pas fait cette demande, ignorez cet email.</p>
        ";

        $sent = self::send($to, "Réinitialisation de votre mot de passe CROUS Versailles", $html);

        $logDir = __DIR__ . '/../../logs';
        if (!is_dir($logDir))
            mkdir($logDir, 0755, true);
        file_put_contents(
            "$logDir/emails.log",
            "[" . date('Y-m-d H:i:s') . "] RESET MDP → $to | Envoyé: " . ($sent ? 'OUI' : 'NON') . "\nLien: $link\n\n",
            FILE_APPEND
        );
    }

    // ── Template HTML email ─────────────────────────────────────────
    private static function wrapHtml(string $title, string $body): string
    {
        return "<!DOCTYPE html><html lang='fr'><head><meta charset='UTF-8'>
        <title>$title</title></head>
        <body style='margin:0;padding:0;background:#f4f6f8;font-family:Arial,sans-serif;'>
        <table width='100%' cellpadding='0' cellspacing='0' style='background:#f4f6f8;padding:40px 20px;'>
          <tr><td align='center'>
            <table width='560' cellpadding='0' cellspacing='0' style='background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,0.08);'>
              <tr><td style='background:#E30613;padding:24px 32px;text-align:center;'>
                <h1 style='color:#fff;margin:0;font-size:22px;'>🍽️ CROUS Versailles</h1>
                <p style='color:rgba(255,255,255,0.85);margin:6px 0 0;font-size:13px;'>Plateforme de commande de repas</p>
              </td></tr>
              <tr><td style='padding:32px;color:#1f2937;font-size:15px;line-height:1.7;'>
                $body
              </td></tr>
              <tr><td style='background:#f9fafb;padding:20px 32px;text-align:center;color:#9ca3af;font-size:12px;border-top:1px solid #e5e7eb;'>
                © " . date('Y') . " CROUS Versailles — Cet email a été envoyé automatiquement, merci de ne pas y répondre.
              </td></tr>
            </table>
          </td></tr>
        </table></body></html>";
    }

    private static function getBaseUrl(): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $dir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
        return rtrim("$scheme://$host$dir", '/');
    }
}
