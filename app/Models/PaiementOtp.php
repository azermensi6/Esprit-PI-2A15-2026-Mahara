<?php

namespace App\Models;

use App\Services\Courriel;
use PDO;
use PDOException;

/**
 * P4 · Paiement sécurisé par code OTP (One-Time Password) envoyé par email.
 *
 *   - code aléatoire à 6 chiffres (random_int), stocké haché (password_hash) : la base ne contient jamais le code ;
 *   - valable 5 minutes, utilisable une seule fois, le nouveau code remplace l'ancien ;
 *   - 2 codes faux => blocage temporaire de 15 minutes (pour ce client, sur tous ses paiements) ;
 *   - limite des demandes : 1 code par minute, 5 codes par heure au plus ;
 *   - chaque étape est écrite dans le journal de sécurité (JournalSecurite).
 *
 * Mode test : si aucun serveur SMTP n'est configuré (.env), le code est affiché sur la page de paiement
 * avec un bandeau « mode test », pour pouvoir présenter le projet sur XAMPP sans email.
 * Sur le site en ligne, ce mode est coupé (paiement refusé) sauf si MAHARA_OTP_TEST=1 est réglé exprès pour une démonstration.
 *
 * Toutes les comparaisons de dates se font avec NOW() de MySQL (pas d'écart de fuseau horaire entre PHP et la base).
 */
class PaiementOtp extends Model
{
    public const LONGUEUR            = 6;
    public const VALIDITE_MINUTES    = 5;
    public const TENTATIVES_MAX      = 2;
    public const BLOCAGE_MINUTES     = 15;
    public const DELAI_ENTRE_ENVOIS  = 60;     // secondes
    public const ENVOIS_PAR_HEURE    = 5;

    /** La table existe-t-elle ? (base pas encore mise à jour = paiement impossible, avec un message clair) */
    public static function disponible(): bool
    {
        try {
            self::db()->query('SELECT 1 FROM otp_paiement LIMIT 1');
            return true;
        } catch (PDOException) {
            return false;
        }
    }

    /** Fin du blocage en cours ('2026-12-25 14:32:00') ou null si le client n'est pas bloqué */
    public static function bloqueJusqua(int $idUtilisateur): ?string
    {
        $stmt = self::db()->prepare(
            'SELECT MAX(bloque_jusqua) FROM otp_paiement WHERE id_utilisateur = :u AND bloque_jusqua > NOW()'
        );
        $stmt->execute(['u' => $idUtilisateur]);
        $fin = $stmt->fetchColumn();
        return $fin ?: null;
    }

    /**
     * Génère et envoie un nouveau code.
     * Renvoie ['ok' => bool, 'message' => texte pour le client, 'code_test' => code si mode test, sinon null].
     */
    public static function envoyer(int $idUtilisateur, int $idCandidature, string $titreMission, float $montant): array
    {
        $fin = self::bloqueJusqua($idUtilisateur);
        if ($fin !== null) {
            JournalSecurite::ajouter('otp_bloque', $idUtilisateur, $idCandidature, 'Demande de code pendant le blocage');
            return self::echec('Trop de codes faux : les paiements sont bloqués jusqu\'à ' . date('H:i', strtotime($fin)) . '.');
        }

        // Limitation des demandes (anti abus : spam d'emails, devinette en série)
        $stmt = self::db()->prepare(
            "SELECT COUNT(*) AS heure,
                    COALESCE(MIN(TIMESTAMPDIFF(SECOND, date_creation, NOW())), 9999) AS depuis_dernier
             FROM otp_paiement WHERE id_utilisateur = :u AND date_creation > NOW() - INTERVAL 1 HOUR"
        );
        $stmt->execute(['u' => $idUtilisateur]);
        $envois = $stmt->fetch(PDO::FETCH_ASSOC);
        if ((int) $envois['depuis_dernier'] < self::DELAI_ENTRE_ENVOIS) {
            JournalSecurite::ajouter('otp_limite', $idUtilisateur, $idCandidature, 'Nouveau code demandé moins d\'une minute après le précédent');
            return self::echec('Un code vient d\'être envoyé : attendez ' . (self::DELAI_ENTRE_ENVOIS - (int) $envois['depuis_dernier']) . ' secondes avant d\'en demander un autre.');
        }
        if ((int) $envois['heure'] >= self::ENVOIS_PAR_HEURE) {
            JournalSecurite::ajouter('otp_limite', $idUtilisateur, $idCandidature, self::ENVOIS_PAR_HEURE . ' codes déjà demandés dans l\'heure');
            return self::echec('Vous avez demandé ' . self::ENVOIS_PAR_HEURE . ' codes en une heure : réessayez plus tard.');
        }

        if (!Courriel::configure() && \configValeur('MAHARA_EN_LIGNE') === '1' && \configValeur('MAHARA_OTP_TEST') !== '1') {
            JournalSecurite::ajouter('otp_envoi_echec', $idUtilisateur, $idCandidature, 'Site en ligne sans serveur email : code non créé');
            return self::echec('L\'envoi d\'emails n\'est pas configuré sur ce site : le paiement est indisponible pour le moment.');
        }

        $code = str_pad((string) random_int(0, 10 ** self::LONGUEUR - 1), self::LONGUEUR, '0', STR_PAD_LEFT);

        $db = self::db();
        // un seul code actif à la fois : les anciens codes de ce paiement ne marchent plus
        $db->prepare('UPDATE otp_paiement SET invalide = 1 WHERE id_utilisateur = :u AND id_candidature = :c AND date_utilisation IS NULL AND invalide = 0')
           ->execute(['u' => $idUtilisateur, 'c' => $idCandidature]);
        $db->prepare(
            'INSERT INTO otp_paiement (code_hash, date_expiration, id_utilisateur, id_candidature)
             VALUES (:h, NOW() + INTERVAL ' . self::VALIDITE_MINUTES . ' MINUTE, :u, :c)'
        )->execute(['h' => password_hash($code, PASSWORD_DEFAULT), 'u' => $idUtilisateur, 'c' => $idCandidature]);

        if (!Courriel::configure()) {
            JournalSecurite::ajouter('otp_test', $idUtilisateur, $idCandidature, 'SMTP non configuré : code affiché à l\'écran');
            return ['ok' => true, 'code_test' => $code,
                    'message' => 'Mode test : aucun serveur d\'email n\'est configuré, le code est affiché ci-dessous.'];
        }

        $texte = "Bonjour,\n\nVotre code de confirmation Mahara est : {$code}\n\n"
               . 'Il sert à confirmer le paiement de ' . number_format($montant, 2, ',', ' ') . " TND pour la mission « {$titreMission} ».\n"
               . 'Il est valable ' . self::VALIDITE_MINUTES . " minutes et ne peut servir qu'une fois.\n\n"
               . "Si vous n'êtes pas à l'origine de ce paiement, ignorez cet email et changez votre mot de passe.\n\nL'équipe Mahara";
        if (!Courriel::envoyerA($idUtilisateur, 'Mahara : votre code de paiement', $texte)) {
            $db->prepare('UPDATE otp_paiement SET invalide = 1 WHERE id_utilisateur = :u AND id_candidature = :c AND date_utilisation IS NULL')
               ->execute(['u' => $idUtilisateur, 'c' => $idCandidature]);
            JournalSecurite::ajouter('otp_envoi_echec', $idUtilisateur, $idCandidature, 'Le serveur SMTP a refusé l\'envoi');
            return self::echec('L\'email n\'a pas pu être envoyé. Réessayez dans un instant.');
        }

        JournalSecurite::ajouter('otp_envoye', $idUtilisateur, $idCandidature, 'Code envoyé, valable ' . self::VALIDITE_MINUTES . ' min');
        return ['ok' => true, 'code_test' => null,
                'message' => 'Un code à 6 chiffres vient d\'être envoyé à votre adresse email. Il est valable ' . self::VALIDITE_MINUTES . ' minutes.'];
    }

    /**
     * Vérifie le code saisi SANS le consommer (le paiement peut encore demander Face ID).
     * Renvoie ['ok' => bool, 'message' => texte, 'id_otp' => défi validé ou null].
     */
    public static function verifier(int $idUtilisateur, int $idCandidature, string $saisie): array
    {
        $saisie = trim($saisie);
        $fin = self::bloqueJusqua($idUtilisateur);
        if ($fin !== null) {
            JournalSecurite::ajouter('otp_bloque', $idUtilisateur, $idCandidature, 'Code saisi pendant le blocage');
            return self::echec('Paiements bloqués jusqu\'à ' . date('H:i', strtotime($fin)) . ' après 2 codes faux.');
        }
        if (!preg_match('/^\d{' . self::LONGUEUR . '}$/', $saisie)) {
            return self::echec('Saisissez le code à ' . self::LONGUEUR . ' chiffres reçu par email.');
        }

        $db = self::db();
        $db->beginTransaction();
        try {
            // FOR UPDATE : deux envois simultanés du formulaire ne peuvent pas tester le même code en parallèle
            $stmt = $db->prepare(
                'SELECT id_otp, code_hash, tentatives, date_expiration < NOW() AS expire
                 FROM otp_paiement
                 WHERE id_utilisateur = :u AND id_candidature = :c AND date_utilisation IS NULL AND invalide = 0
                 ORDER BY id_otp DESC LIMIT 1 FOR UPDATE'
            );
            $stmt->execute(['u' => $idUtilisateur, 'c' => $idCandidature]);
            $defi = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$defi) {
                $db->commit();
                return self::echec('Aucun code en cours : cliquez sur « Recevoir un code par email ».');
            }
            if ((int) $defi['expire'] === 1) {
                $db->prepare('UPDATE otp_paiement SET invalide = 1 WHERE id_otp = :id')->execute(['id' => $defi['id_otp']]);
                $db->commit();
                JournalSecurite::ajouter('otp_expire', $idUtilisateur, $idCandidature);
                return self::echec('Ce code a expiré (' . self::VALIDITE_MINUTES . ' minutes) : demandez-en un nouveau.');
            }
            if (password_verify($saisie, $defi['code_hash'])) {
                $db->commit();
                return ['ok' => true, 'message' => '', 'id_otp' => (int) $defi['id_otp']];
            }

            $tentatives = (int) $defi['tentatives'] + 1;
            if ($tentatives >= self::TENTATIVES_MAX) {
                $db->prepare(
                    'UPDATE otp_paiement SET tentatives = :t, invalide = 1, bloque_jusqua = NOW() + INTERVAL ' . self::BLOCAGE_MINUTES . ' MINUTE
                     WHERE id_otp = :id'
                )->execute(['t' => $tentatives, 'id' => $defi['id_otp']]);
                $db->commit();
                JournalSecurite::ajouter('otp_blocage', $idUtilisateur, $idCandidature, $tentatives . ' codes faux : blocage ' . self::BLOCAGE_MINUTES . ' min');
                Notification::envoyer($idUtilisateur, 'securite',
                    '🔒 2 codes de paiement faux : vos paiements sont bloqués ' . self::BLOCAGE_MINUTES . ' minutes. Si ce n\'était pas vous, changez votre mot de passe.',
                    'index.php?page=parametres');
                return self::echec('Code incorrect. Après ' . self::TENTATIVES_MAX . ' erreurs, les paiements sont bloqués pendant ' . self::BLOCAGE_MINUTES . ' minutes.');
            }

            $db->prepare('UPDATE otp_paiement SET tentatives = :t WHERE id_otp = :id')->execute(['t' => $tentatives, 'id' => $defi['id_otp']]);
            $db->commit();
            JournalSecurite::ajouter('otp_echec', $idUtilisateur, $idCandidature, 'Tentative ' . $tentatives . '/' . self::TENTATIVES_MAX);
            return self::echec('Code incorrect. Il vous reste ' . (self::TENTATIVES_MAX - $tentatives) . ' tentative avant le blocage temporaire.');
        } catch (PDOException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    /** Marque le code comme utilisé juste avant de créer le paiement ; faux s'il a déjà servi (envoi en double) */
    public static function consommer(int $idOtp): bool
    {
        $stmt = self::db()->prepare(
            'UPDATE otp_paiement SET date_utilisation = NOW() WHERE id_otp = :id AND date_utilisation IS NULL AND invalide = 0'
        );
        $stmt->execute(['id' => $idOtp]);
        return $stmt->rowCount() === 1;
    }

    private static function echec(string $message): array
    {
        return ['ok' => false, 'message' => $message, 'code_test' => null, 'id_otp' => null];
    }
}
