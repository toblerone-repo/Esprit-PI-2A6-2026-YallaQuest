<?php
// Darine : envoi d'e-mails commun (guildes, mot de passe oublié).
// Même réglage que la vérification par e-mail de Dorra (branche Dorra, AuthController::sendEmailCode) :
// Gmail en SMTP, identifiants dans yallaquest-mail.php (emplacements : Controllers/configPrivee.php), PHPMailer s'il est installé.
declare(strict_types=1);

/* RÉGLAGE (une fois par ordinateur)
   1. Compte Gmail d'envoi : activer la validation en deux étapes, puis créer un mot de passe
      d'application (16 lettres) sur https://myaccount.google.com/apppasswords
   2. Créer le fichier yallaquest-mail.php HORS du dossier web, jamais dans Git
      (Windows : C:/xampp ; Mac : ~/.yallaquest ; liste complète dans Controllers/configPrivee.php) :
          <?php
          return [
              'email'    => 'adresse.d.envoi@gmail.com',
              'password' => 'abcd efgh ijkl mnop',   // mot de passe d'application (les espaces sont retirés)
          ];
   Sans ce fichier : mode simulation, rien n'est envoyé. Le message est écrit dans yallaquest-emails-simules.log,
   dans le dossier temporaire de PHP (C:/xampp/tmp sous XAMPP), hors du dossier web : il peut contenir des liens de réinitialisation.
   PHPMailer (composer install, branche Dorra) est utilisé s'il est présent ; sinon le client SMTP ci-dessous. */

require_once __DIR__ . '/configPrivee.php';

class Mailer
{
    private const HOTE = 'smtp.gmail.com';
    private const PORT = 587;   // STARTTLS

    private static ?array $config = null;

    // ['email' => ..., 'password' => ...] ou null si le fichier est absent / incomplet.
    private static function config(): ?array
    {
        if (self::$config === null) {
            $c = ConfigPrivee::lire('yallaquest-mail.php');
            self::$config = is_array($c) && is_string($c['email'] ?? null) && is_string($c['password'] ?? null)
                && filter_var($c['email'], FILTER_VALIDATE_EMAIL) !== false && $c['password'] !== ''
                ? ['email' => $c['email'], 'password' => str_replace(' ', '', $c['password'])]
                : [];
        }
        return self::$config ?: null;
    }

    // « smtp » si le compte Gmail est configuré, sinon « simulation ».
    public static function mode(): string
    {
        return self::config() === null ? 'simulation' : 'smtp';
    }

    // Envoie un e-mail texte. Renvoie « simule » ou « envoye » ; lève une exception en cas d'échec.
    public static function envoyer(string $a, string $sujet, string $corps): string
    {
        if (filter_var($a, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('adresse invalide');
        }
        $sujet = preg_replace('/[\r\n]+/', ' ', $sujet);
        $config = self::config();
        if ($config === null) {
            self::simuler($a, $sujet, $corps);
            return 'simule';
        }
        $autoload = __DIR__ . '/../vendor/autoload.php';
        if (is_readable($autoload)) {
            require_once $autoload;
        }
        class_exists(\PHPMailer\PHPMailer\PHPMailer::class)
            ? self::phpMailer($config, $a, $sujet, $corps)
            : self::smtp($config, $a, $sujet, $corps);
        return 'envoye';
    }

    private static function simuler(string $a, string $sujet, string $corps): void
    {
        $fichier = rtrim(ini_get('upload_tmp_dir') ?: sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'yallaquest-emails-simules.log';
        $texte = '[' . date('Y-m-d H:i:s') . "] À : $a | Sujet : $sujet\n$corps\n" . str_repeat('-', 60) . "\n";
        if (@file_put_contents($fichier, $texte, FILE_APPEND | LOCK_EX) === false) {
            error_log("[YallaQuest · e-mail simulé] $texte");
        }
    }

    // Même configuration que Dorra (sendEmailCode).
    private static function phpMailer(array $config, string $a, string $sujet, string $corps): void
    {
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);   // lève une exception en cas d'échec
        $mail->isSMTP();
        $mail->Host = self::HOTE;
        $mail->SMTPAuth = true;
        $mail->Username = $config['email'];
        $mail->Password = $config['password'];
        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = self::PORT;
        $mail->CharSet = 'UTF-8';
        $mail->setFrom($config['email'], 'YallaQuest');
        $mail->addAddress($a);
        $mail->Subject = $sujet;
        $mail->Body = $corps;
        $mail->send();
    }

    // Client SMTP minimal (STARTTLS + AUTH LOGIN), utilisé tant que PHPMailer n'est pas installé.
    private static function smtp(array $config, string $a, string $sujet, string $corps): void
    {
        $c = @stream_socket_client('tcp://' . self::HOTE . ':' . self::PORT, $n, $err, 10);
        if (!$c) {
            throw new RuntimeException("connexion SMTP : $err");
        }
        stream_set_timeout($c, 10);
        $dire = static function (?string $ligne, int $attendu) use ($c): void {
            if ($ligne !== null) {
                fwrite($c, $ligne . "\r\n");
            }
            do {
                $r = fgets($c, 600);
                if ($r === false) {
                    throw new RuntimeException('SMTP : connexion coupée');
                }
            } while (($r[3] ?? ' ') === '-');
            if ((int) substr($r, 0, 3) !== $attendu) {
                throw new RuntimeException('SMTP : ' . trim($r));
            }
        };
        $entetes = ['From: YallaQuest <' . $config['email'] . '>', "To: <$a>",
            'Subject: =?UTF-8?B?' . base64_encode($sujet) . '?=', 'Date: ' . date(DATE_RFC2822), 'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8', 'Content-Transfer-Encoding: base64'];
        try {
            $dire(null, 220);
            $dire('EHLO yallaquest', 250);
            $dire('STARTTLS', 220);
            if (!stream_socket_enable_crypto($c, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('SMTP : TLS refusé');
            }
            $dire('EHLO yallaquest', 250);
            $dire('AUTH LOGIN', 334);
            $dire(base64_encode($config['email']), 334);
            $dire(base64_encode($config['password']), 235);
            $dire('MAIL FROM:<' . $config['email'] . '>', 250);
            $dire("RCPT TO:<$a>", 250);
            $dire('DATA', 354);
            $dire(implode("\r\n", $entetes) . "\r\n\r\n" . chunk_split(base64_encode($corps)) . '.', 250);
            fwrite($c, "QUIT\r\n");
        } finally {
            fclose($c);
        }
    }
}
