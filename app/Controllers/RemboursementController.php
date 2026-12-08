<?php

namespace App\Controllers;

use App\Models\Remboursement;
use finfo;
use PDOException;

class RemboursementController extends Controller
{
    private const MAX_FILE = 5242880;

    public function index(): void
    {
        $this->requireFrontRole(['client'], 'remboursements');
        $user = currentUser();
        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();
            $paymentId = filter_var($_POST['id_paiement'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $reason = input($_POST, 'motif');
            $explanation = input($_POST, 'explication');
            if ($paymentId === false || !isset(Remboursement::MOTIFS[$reason])) {
                $error = 'Sélectionne une transaction et un motif valides.';
            } elseif (mb_strlen($explanation) < 20 || mb_strlen($explanation) > 2000) {
                $error = 'L’explication doit contenir entre 20 et 2000 caractères.';
            }

            $savedName = null;
            if ($error === null && isset($_FILES['justificatif'])
                && (!is_array($_FILES['justificatif']) || ($_FILES['justificatif']['error'] ?? null) !== UPLOAD_ERR_NO_FILE)) {
                $file = $_FILES['justificatif'];
                if (!is_array($file) || !isset($file['error'], $file['size'], $file['tmp_name'])
                    || !is_int($file['error']) || !is_int($file['size']) || !is_string($file['tmp_name'])
                    || $file['error'] !== UPLOAD_ERR_OK || $file['size'] < 1 || $file['size'] > self::MAX_FILE
                    || !is_uploaded_file($file['tmp_name'])) {
                    $error = 'Le document doit être valide et ne pas dépasser 5 Mo.';
                } else {
                    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
                    $extensions = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
                    if (!isset($extensions[$mime])) {
                        $error = 'Formats acceptés : PDF, JPG ou PNG.';
                    } else {
                        $savedName = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
                        $directory = dirname(__DIR__, 2) . '/uploads/refunds';
                        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
                            $error = 'Le stockage protégé des documents est indisponible.';
                        } elseif (!move_uploaded_file($file['tmp_name'], $directory . '/' . $savedName)) {
                            $error = 'Impossible d’enregistrer le document.';
                        }
                    }
                }
            }

            if ($error === null) {
                try {
                    $created = Remboursement::demander((int) $paymentId, (int) $user['id'], $reason, $explanation, $savedName);
                    if ($created > 0) {
                        setFlash('success', 'Votre demande est enregistrée et sera examinée par Mahara.');
                        $this->redirect('remboursements');
                    }
                    $error = 'Cette transaction ne peut pas faire l’objet d’une nouvelle demande.';
                } catch (PDOException $e) {
                    $error = $e->getCode() === '23000' ? 'Une demande existe déjà pour cette transaction.' : 'La demande n’a pas pu être enregistrée.';
                } finally {
                    if ($error !== null && $savedName !== null) {
                        @unlink(dirname(__DIR__, 2) . '/uploads/refunds/' . $savedName);
                    }
                }
            } elseif ($savedName !== null) {
                @unlink(dirname(__DIR__, 2) . '/uploads/refunds/' . $savedName);
            }
        }

        $this->renderFront('remboursements', [
            'paiements' => Remboursement::paiementsEligibles((int) $user['id']),
            'demandes' => Remboursement::pourClient((int) $user['id']),
            'historique' => Remboursement::historique((int) $user['id']),
            'motifs' => Remboursement::MOTIFS,
            'error' => $error,
            'flash' => takeFlash(),
        ]);
    }

    public function document(): void
    {
        $this->requireLogin('remboursements');
        $user = currentUser();
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $filename = $id ? Remboursement::documentAccessible((int) $id, (int) $user['id'], $user['role'] === 'admin') : null;
        if ($filename === null) {
            http_response_code(404);
            exit('Document introuvable.');
        }
        $path = realpath(dirname(__DIR__, 2) . '/uploads/refunds/' . $filename);
        $root = realpath(dirname(__DIR__, 2) . '/uploads/refunds');
        if ($path === false || $root === false || !str_starts_with($path, $root . DIRECTORY_SEPARATOR)) {
            http_response_code(404);
            exit('Document introuvable.');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
        if (!in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
            http_response_code(404);
            exit('Document invalide.');
        }
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: inline; filename="justificatif-' . (int) $id . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($path);
    }
}
