<?php

namespace App\Services;

use App\Models\Paiement;

/**
 * P4 · Facture PDF téléchargeable, générée en PHP pur (aucune bibliothèque à installer : XAMPP n'a pas Composer).
 *
 * Un PDF est un fichier texte structuré : des « objets » numérotés (catalogue, page, polices, contenu)
 * puis une table d'adresses (xref). Le contenu de la page est une suite d'instructions de dessin :
 *   BT /F1 12 Tf 50 780 Td (Bonjour) Tj ET   => écrire « Bonjour » en Helvetica 12 aux coordonnées (50, 780)
 * Les polices standard Helvetica / Helvetica-Bold sont intégrées à tous les lecteurs PDF ;
 * l'encodage WinAnsi (Windows-1252) permet les accents français.
 * Origine (0, 0) en bas à gauche, format A4 = 595 x 842 points.
 */
final class FacturePdf
{
    private const BLEU   = [0.11, 0.20, 0.37];   // #1C335F (couleurs Mahara)
    private const ORANGE = [0.95, 0.52, 0.17];   // #F3852C
    private const GRIS   = [0.42, 0.47, 0.55];
    private const CLAIR  = [0.94, 0.96, 0.98];

    /** Largeurs Helvetica (millièmes de la taille) des caractères utiles à l'alignement à droite des montants */
    private const LARGEURS = ['0' => 556, '1' => 556, '2' => 556, '3' => 556, '4' => 556, '5' => 556, '6' => 556, '7' => 556,
                              '8' => 556, '9' => 556, ' ' => 278, ',' => 278, '.' => 278, '-' => 333, '%' => 889,
                              'T' => 611, 'N' => 722, 'D' => 722];

    private array $ops = [];

    /** Construit le PDF complet d'une facture (ligne renvoyée par Paiement::findInvoiceForUser) */
    public static function generer(array $f): string
    {
        $pdf = new self();
        $tnd = fn($m) => number_format((float) $m, 2, ',', ' ') . ' TND';

        $numero = 'MAH-' . str_pad((string) $f['id_paiement'], 6, '0', STR_PAD_LEFT);
        $date   = !empty($f['date_paiement']) ? date('d/m/Y H:i', strtotime($f['date_paiement'])) : '-';
        // montants figés au moment du paiement (sinon recalculés comme la page HTML)
        $prix  = (float) (($f['prix_etudiant'] ?? null) ?: ($f['prix_propose'] ?? $f['montant']));
        $net   = (float) (($f['montant_net_etudiant'] ?? null) ?: ($prix - (float) ($f['commission'] ?? 0)));
        $frais = (float) ($f['frais_urgence'] ?? 0);

        // ---- En-tête : bandeau bleu
        $pdf->rect(0, 742, 595, 100, self::BLEU);
        $pdf->texte(50, 795, 'MAHARA', 26, true, [1, 1, 1]);
        $pdf->texte(50, 775, 'Votre mahara, votre avenir. Plateforme freelance des étudiants tunisiens', 9.5, false, [0.85, 0.89, 0.95]);
        $pdf->texteDroite(545, 798, 'FACTURE', 20, true, self::ORANGE);
        $pdf->texteDroite(545, 778, 'N° ' . $numero, 10, false, [1, 1, 1]);
        $pdf->texteDroite(545, 763, 'Date : ' . $date, 10, false, [1, 1, 1]);

        // ---- Parties
        $y = 705;
        $pdf->texte(50, $y, 'CLIENT', 9, true, self::GRIS);
        $pdf->texte(310, $y, 'ÉTUDIANT FREELANCE', 9, true, self::GRIS);
        $pdf->texte(50, $y - 18, trim(($f['prenom_client'] ?? '') . ' ' . ($f['nom_client'] ?? '')), 12, true);
        $pdf->texte(310, $y - 18, trim(($f['prenom_etudiant'] ?? '') . ' ' . ($f['nom_etudiant'] ?? '')), 12, true);
        if (!empty($f['email_client'])) {
            $pdf->texte(50, $y - 34, (string) $f['email_client'], 10, false, self::GRIS);
        }

        // ---- Transaction (informations conservées)
        $y = 630;
        $pdf->rect(50, $y - 62, 495, 76, self::CLAIR);
        $infos = [
            ['Référence de transaction', $f['reference_transaction'] ?: $numero],
            ['Mode de paiement', Paiement::MODES[$f['mode_paiement']] ?? (string) $f['mode_paiement']],
            ['Statut du paiement', Paiement::STATUTS[$f['paiement_statut']] ?? (string) $f['paiement_statut']],
            ['Candidature', '#' . (int) $f['id_candidature'] . (!empty($f['confirme_biometrie']) ? '  ·  confirmé par Face ID / empreinte' : '')],
        ];
        foreach ($infos as $i => [$libelle, $valeur]) {
            $pdf->texte(64, $y - $i * 17, $libelle, 9.5, false, self::GRIS);
            $pdf->texte(220, $y - $i * 17, (string) $valeur, 10, true);
        }

        // ---- Détail de la prestation
        $y = 530;
        $pdf->texte(50, $y, 'Détails de la prestation', 13, true);
        $y -= 22;
        $pdf->rect(50, $y - 6, 495, 22, self::BLEU);
        $pdf->texte(62, $y, 'Désignation', 10, true, [1, 1, 1]);
        $pdf->texteDroite(533, $y, 'Montant', 10, true, [1, 1, 1]);

        $lignes = [['Mission : ' . self::couper((string) $f['mission_titre'], 62), $tnd($prix)]];
        if ($frais > 0) {
            $lignes[] = ['Frais d\'urgence (mission prioritaire, ' . (int) Paiement::TAUX_URGENCE . ' %)', $tnd($frais)];
        }
        foreach ($lignes as [$libelle, $montant]) {
            $y -= 26;
            $pdf->texte(62, $y, $libelle, 10.5);
            $pdf->texteDroite(533, $y, $montant, 10.5);
            $pdf->ligne(50, $y - 9, 545, $y - 9, [0.85, 0.88, 0.93]);
        }

        // ---- Total
        $y -= 42;
        $pdf->rect(300, $y - 10, 245, 32, self::ORANGE);
        $pdf->texte(314, $y, 'TOTAL PAYÉ', 12, true, [1, 1, 1]);
        $pdf->texteDroite(533, $y, $tnd($f['montant']), 13, true, [1, 1, 1]);

        // ---- Répartition du paiement
        $y -= 50;
        $pdf->texte(50, $y, 'Répartition du paiement', 13, true);
        $taux = rtrim(rtrim(number_format((float) ($f['taux_commission'] ?? 0), 2, ',', ''), '0'), ',');
        $repartition = [
            ['Commission Mahara (' . $taux . ' %, prélevée sur la part de l\'étudiant)', $tnd($f['commission'] ?? 0)],
            ['Montant net versé à l\'étudiant', $tnd($net)],
        ];
        if ($frais > 0) {
            $repartition[] = ['Frais d\'urgence conservés par Mahara', $tnd($frais)];
        }
        foreach ($repartition as [$libelle, $montant]) {
            $y -= 20;
            $pdf->texte(62, $y, $libelle, 10);
            $pdf->texteDroite(533, $y, $montant, 10, true);
        }

        // ---- Séquestre et mentions
        $y -= 44;
        $pdf->ligne(50, $y + 14, 545, $y + 14, self::ORANGE, 1.5);
        $mentions = [
            'Paiement sécurisé (séquestre) : le montant est bloqué chez Mahara pendant la mission, puis versé à',
            'l\'étudiant quand le client valide le travail. En cas de problème, un administrateur Mahara tranche.',
            '',
            'Facture générée automatiquement le ' . date('d/m/Y à H:i') . ' par la plateforme Mahara.',
            'Projet Technologies Web 2A · Esprit · simulation : aucun montant réel n\'est encaissé.',
        ];
        foreach ($mentions as $i => $texte) {
            $pdf->texte(50, $y - $i * 14, $texte, 9, false, self::GRIS);
        }
        $pdf->texte(50, 40, 'Merci d\'avoir utilisé Mahara !', 10, true, self::BLEU);
        $pdf->texteDroite(545, 40, $numero, 9, false, self::GRIS);

        return $pdf->rendu();
    }

    // ------------------------------------------------------------------ dessin

    private function texte(float $x, float $y, string $texte, float $taille = 10, bool $gras = false, array $rgb = self::BLEU): void
    {
        $this->ops[] = sprintf('BT %s rg /%s %.1F Tf %.2F %.2F Td (%s) Tj ET',
            self::couleur($rgb), $gras ? 'F2' : 'F1', $taille, $x, $y, self::chaine($texte));
    }

    /** Texte aligné à droite sur $xDroite (largeur estimée avec les métriques Helvetica) */
    private function texteDroite(float $xDroite, float $y, string $texte, float $taille = 10, bool $gras = false, array $rgb = self::BLEU): void
    {
        $largeur = 0;
        foreach (mb_str_split($texte) as $car) {
            $largeur += self::LARGEURS[$car] ?? ($gras ? 611 : 556);
        }
        $this->texte($xDroite - $largeur * $taille / 1000, $y, $texte, $taille, $gras, $rgb);
    }

    private function rect(float $x, float $y, float $l, float $h, array $rgb): void
    {
        $this->ops[] = sprintf('%s rg %.2F %.2F %.2F %.2F re f', self::couleur($rgb), $x, $y, $l, $h);
    }

    private function ligne(float $x1, float $y1, float $x2, float $y2, array $rgb, float $epaisseur = 0.6): void
    {
        $c = sprintf('%.3F %.3F %.3F', ...$rgb);
        $this->ops[] = sprintf('%s RG %.2F w %.2F %.2F m %.2F %.2F l S', $c, $epaisseur, $x1, $y1, $x2, $y2);
    }

    private static function couleur(array $rgb): string
    {
        return sprintf('%.3F %.3F %.3F', ...$rgb);
    }

    /** UTF-8 -> Windows-1252 (accents), puis échappement des caractères spéciaux du PDF : \ ( ) */
    private static function chaine(string $texte): string
    {
        $texte = str_replace(['’', '→'], ["'", '->'], $texte);
        $texte = (string) @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $texte);
        return strtr($texte, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\r" => '', "\n" => ' ']);
    }

    private static function couper(string $texte, int $max): string
    {
        return mb_strlen($texte) > $max ? mb_substr($texte, 0, $max - 1) . '…' : $texte;
    }

    // ------------------------------------------------------------------ assemblage du fichier

    private function rendu(): string
    {
        $contenu = implode("\n", $this->ops);
        $objets = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
            6 => '<< /Length ' . strlen($contenu) . " >>\nstream\n" . $contenu . "\nendstream",
            7 => '<< /Title (' . self::chaine('Facture Mahara') . ') /Producer (Mahara) /CreationDate (D:' . date('YmdHis') . ') >>',
        ];

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $adresses = [];
        foreach ($objets as $n => $objet) {
            $adresses[$n] = strlen($pdf);
            $pdf .= $n . " 0 obj\n" . $objet . "\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objets) + 1) . "\n0000000000 65535 f \n";
        foreach ($adresses as $adresse) {
            $pdf .= sprintf("%010d 00000 n \n", $adresse);
        }
        $pdf .= 'trailer << /Size ' . (count($objets) + 1) . " /Root 1 0 R /Info 7 0 R >>\nstartxref\n" . $xref . "\n%%EOF\n";
        return $pdf;
    }
}
