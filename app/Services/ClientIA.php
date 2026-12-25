<?php

namespace App\Services;

/**
 * Appel d'un service d'intelligence artificielle (format « chat completions », accepté par
 * Gemini, OpenAI, Groq, Ollama en local…). Le service se choisit dans .env, sans toucher au code :
 *   MAHARA_IA_URL     adresse du service
 *   MAHARA_IA_CLE     clé secrète (reste sur le serveur, jamais envoyée au navigateur)
 *   MAHARA_IA_MODELE  nom du modèle
 * Sans configuration, l'assistant fonctionne quand même avec ses réponses intégrées.
 */
final class ClientIA
{
    private string $url;
    private string $cle;
    private string $modele;

    public function __construct()
    {
        $config = new SmtpMailer();                         // même lecture du fichier .env que les emails
        $this->url    = $config->configValue('MAHARA_IA_URL');
        $this->cle    = $config->configValue('MAHARA_IA_CLE');
        $this->modele = $config->configValue('MAHARA_IA_MODELE');
    }

    /** Une clé est obligatoire, sauf pour un modèle installé sur l'ordinateur (localhost) */
    public function disponible(): bool
    {
        $hote = (string) parse_url($this->url, PHP_URL_HOST);
        $local = in_array($hote, ['localhost', '127.0.0.1'], true);
        $schema = (string) parse_url($this->url, PHP_URL_SCHEME);
        return $this->modele !== '' && function_exists('curl_init')
            && (($local && $schema === 'http') || ($schema === 'https' && $this->cle !== ''));
    }

    /**
     * Envoie la conversation ; renvoie le texte de la réponse, ou null si le service ne répond pas.
     * @param array<int, array{role: string, content: string}> $messages
     */
    public function repondre(array $messages, int $maxJetons = 3000): ?string
    {
        if (!$this->disponible()) {
            return null;
        }
        $entetes = ['Content-Type: application/json'];
        if ($this->cle !== '') {
            $entetes[] = 'Authorization: Bearer ' . $this->cle;
        }
        $ch = curl_init($this->url);
        $options = [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $entetes,
            CURLOPT_POSTFIELDS     => json_encode(
                ['model' => $this->modele, 'messages' => $messages, 'max_tokens' => $maxJetons],
                JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
            ),
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT        => 45,
            CURLOPT_FOLLOWLOCATION => false,
        ];
        // XAMPP sous Windows : certificats racine fournis par Windows si php.ini n'en indique aucun
        if (defined('CURLSSLOPT_NATIVE_CA') && !ini_get('curl.cainfo') && PHP_OS_FAMILY === 'Windows') {
            $options[CURLOPT_SSL_OPTIONS] = CURLSSLOPT_NATIVE_CA;
        }
        curl_setopt_array($ch, $options);
        $corps = curl_exec($ch);
        $code  = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        if ($corps === false || $code !== 200) {
            error_log('Assistant Mahara : service IA indisponible (HTTP ' . $code . ') ' . curl_error($ch));
            return null;
        }
        $donnees = json_decode((string) $corps, true);
        $texte = $donnees['choices'][0]['message']['content'] ?? null;
        return is_string($texte) && trim($texte) !== '' ? trim($texte) : null;
    }
}
