<?php

namespace App\Services;

use Database;

/**
 * P4 · Envoi d'un email à un membre (code OTP, rappel de date limite).
 * S'appuie sur SmtpMailer, configuré dans le fichier .env (voir .env.example : MAHARA_SMTP_HOST, MAHARA_SMTP_FROM…).
 * Sans SMTP configuré, configure() renvoie faux : l'appelant choisit quoi faire (mode test, notification seule).
 */
final class Courriel
{
    public static function configure(): bool
    {
        return (new SmtpMailer())->configured();
    }

    /** Envoie à l'adresse enregistrée du membre ; faux si SMTP absent, adresse invalide ou envoi refusé */
    public static function envoyerA(int $idUtilisateur, string $sujet, string $texte): bool
    {
        $mailer = new SmtpMailer();
        if (!$mailer->configured()) {
            return false;
        }
        $stmt = Database::getConnexion()->prepare('SELECT email FROM utilisateur WHERE id_utilisateur = :id');
        $stmt->execute(['id' => $idUtilisateur]);
        $email = (string) $stmt->fetchColumn();
        return $email !== '' && $mailer->send($email, $sujet, $texte);
    }
}
