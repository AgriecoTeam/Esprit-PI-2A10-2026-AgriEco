<?php

require_once __DIR__ . '/../libs/PHPMailer/src/Exception.php';
require_once __DIR__ . '/../libs/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../libs/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;

class MailService
{
    private $config;

    public function __construct(?array $config = null)
    {
        if ($config !== null) {
            $this->config = $config;
            return;
        }

        $fichierLocal = __DIR__ . '/../config/mail.php';
        $fichierExemple = __DIR__ . '/../config/mail.example.php';

        if (is_file($fichierLocal)) {
            $this->config = require $fichierLocal;
        } elseif (is_file($fichierExemple)) {
            $this->config = require $fichierExemple;
        } else {
            $this->config = [];
        }
    }

    /**
     * Envoie un e-mail HTML via SMTP (avec pièces jointes en mémoire facultatives).
     * Retourne true si l'envoi a réussi, false sinon (ne bloque jamais l'application).
     */
    public function envoyer($a, $sujet, $html, array $piecesJointes = [])
    {
        $destinataire = trim((string) $a);
        $utilisateur = trim((string) ($this->config['username'] ?? ''));
        $motDePasse = (string) ($this->config['password'] ?? '');
        $hote = trim((string) ($this->config['host'] ?? ''));

        if ($destinataire === '' || $hote === '' || $utilisateur === '' || $motDePasse === '') {
            return false;
        }

        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $hote;
            $mail->SMTPAuth = true;
            $mail->Username = $utilisateur;
            $mail->Password = $motDePasse;
            $mail->SMTPSecure = (($this->config['encryption'] ?? 'tls') === 'ssl')
                ? PHPMailer::ENCRYPTION_SMTPS
                : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = (int) ($this->config['port'] ?? 587);
            $mail->CharSet = 'UTF-8';
            $mail->Timeout = 8;

            $expediteur = trim((string) ($this->config['from_email'] ?? '')) ?: $utilisateur;
            $nomExpediteur = trim((string) ($this->config['from_name'] ?? 'AgriEco'));
            $mail->setFrom($expediteur, $nomExpediteur);
            $mail->addAddress($destinataire);

            foreach ($piecesJointes as $piece) {
                if (!empty($piece['contenu']) && !empty($piece['nom'])) {
                    $mail->addStringAttachment(
                        $piece['contenu'],
                        $piece['nom'],
                        'base64',
                        $piece['mime'] ?? 'application/octet-stream'
                    );
                }
            }

            $mail->isHTML(true);
            $mail->Subject = (string) $sujet;
            $mail->Body = (string) $html;
            $mail->AltBody = trim(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</li>'], "\n", (string) $html)));

            $mail->send();
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }
}
