<?php
// Guildes · e-mails : file d'attente en base (guilde_journal, type « email »), vidée par la tâche planifiée.
// Réglage par variables d'environnement :
//   YQ_MAIL_MODE = simulation (par défaut : rien n'est envoyé, l'e-mail est marqué « simule ») | mail | smtp
//   YQ_MAIL_DE, et pour smtp : YQ_SMTP_HOTE, YQ_SMTP_PORT, YQ_SMTP_TLS (0/1), YQ_SMTP_UTILISATEUR, YQ_SMTP_MOT_DE_PASSE
require_once __DIR__ . '/guildeMetierC.php';

class GuildeEmailC extends GuildeMetierC
{
    private const ESSAIS_MAX = 3;

    private static function env(string $cle, string $defaut): string
    {
        $v = getenv($cle);
        return $v === false || $v === '' ? $defaut : $v;
    }

    public function ajouter(int $idU, string $sujet, string $corps): void
    {
        $this->addJournal(new GuildeJournal('email', null, $idU, null, mb_substr(preg_replace('/[\r\n]+/', ' ', $sujet), 0, 200), $corps, 0, 0, 'en_attente'));
    }

    // Tâche planifiée. Renvoie le nombre d'e-mails traités.
    public function executerTache(): int
    {
        $mode = self::env('YQ_MAIL_MODE', 'simulation');
        $emails = $this->q("SELECT e.id_journal, e.titre, e.contenu, e.tentatives, u.mail FROM guilde_journal e JOIN utilisateur u ON u.id_utilisateur = e.id_utilisateur
                            WHERE e.type = 'email' AND e.statut = 'en_attente' ORDER BY e.id_journal LIMIT 50")->fetchAll();
        foreach ($emails as $e) {
            $statut = 'simule';
            if ($mode !== 'simulation') {
                try {
                    if (filter_var($e['mail'], FILTER_VALIDATE_EMAIL) === false) {
                        throw new RuntimeException('adresse invalide');
                    }
                    $mode === 'smtp' ? $this->smtp($e['mail'], $e['titre'], $e['contenu']) : $this->mail($e['mail'], $e['titre'], $e['contenu']);
                    $statut = 'envoye';
                } catch (Throwable $x) {
                    error_log('E-mail guilde ' . $e['id_journal'] . ' : ' . $x->getMessage());
                    $statut = (int) $e['tentatives'] + 1 >= self::ESSAIS_MAX ? 'echec' : 'en_attente';
                }
            }
            $this->q('UPDATE guilde_journal SET statut = ?, tentatives = tentatives + 1 WHERE id_journal = ?',
                [$statut, $e['id_journal']]);
        }
        return count($emails);
    }

    private static function sujet(string $s): string
    {
        return '=?UTF-8?B?' . base64_encode($s) . '?=';
    }

    private static function entetes(): array
    {
        return ['From: YallaQuest <' . self::env('YQ_MAIL_DE', 'no-reply@yallaquest.test') . '>', 'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8', 'Content-Transfer-Encoding: base64'];
    }

    private function mail(string $a, string $sujet, string $corps): void
    {
        if (!mail($a, self::sujet($sujet), chunk_split(base64_encode($corps)), implode("\r\n", self::entetes()))) {
            throw new RuntimeException('mail() a échoué');
        }
    }

    private function smtp(string $a, string $sujet, string $corps): void
    {
        $hote = self::env('YQ_SMTP_HOTE', 'localhost');
        $port = (int) self::env('YQ_SMTP_PORT', '587');
        $c = @stream_socket_client(($port === 465 ? 'ssl://' : 'tcp://') . "$hote:$port", $n, $err, 10);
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
        try {
            $dire(null, 220);
            $dire('EHLO yallaquest', 250);
            if ($port !== 465 && self::env('YQ_SMTP_TLS', '1') === '1') {
                $dire('STARTTLS', 220);
                if (!stream_socket_enable_crypto($c, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('SMTP : TLS refusé');
                }
                $dire('EHLO yallaquest', 250);
            }
            $u = self::env('YQ_SMTP_UTILISATEUR', '');
            if ($u !== '') {
                $dire('AUTH LOGIN', 334);
                $dire(base64_encode($u), 334);
                $dire(base64_encode(self::env('YQ_SMTP_MOT_DE_PASSE', '')), 235);
            }
            $dire('MAIL FROM:<' . self::env('YQ_MAIL_DE', 'no-reply@yallaquest.test') . '>', 250);
            $dire("RCPT TO:<$a>", 250);
            $dire('DATA', 354);
            $dire(implode("\r\n", array_merge(self::entetes(), ["To: <$a>", 'Subject: ' . self::sujet($sujet), 'Date: ' . date(DATE_RFC2822)]))
                . "\r\n\r\n" . chunk_split(base64_encode($corps)) . '.', 250);
            fwrite($c, "QUIT\r\n");
        } finally {
            fclose($c);
        }
    }
}
