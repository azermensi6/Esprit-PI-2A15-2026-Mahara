<?php
namespace App\Services;

final class SmtpMailer
{
    public function configValue(string $key): string
    {
        $value = getenv($key);
        if ($value !== false && $value !== '') return $value;
        $file = dirname(__DIR__, 2) . '/.env';
        if (!is_file($file)) return '';
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) continue;
            [$name, $raw] = explode('=', $line, 2);
            if (trim($name) === $key) return trim(trim($raw), " \t\n\r\0\x0B\"'");
        }
        return '';
    }

    public function configured(): bool
    {
        return $this->configValue('MAHARA_SMTP_HOST') !== ''
            && $this->configValue('MAHARA_SMTP_FROM') !== '';
    }

    public function send(string $to, string $subject, string $body): bool
    {
        $host=$this->configValue('MAHARA_SMTP_HOST'); $from=$this->configValue('MAHARA_SMTP_FROM');
        if ($host==='' || $from==='' || !filter_var($to,FILTER_VALIDATE_EMAIL) || !filter_var($from,FILTER_VALIDATE_EMAIL)) return false;
        $port=(int)($this->configValue('MAHARA_SMTP_PORT') ?: 587); $security=strtolower($this->configValue('MAHARA_SMTP_SECURITY') ?: 'starttls');
        $username=$this->configValue('MAHARA_SMTP_USERNAME'); $password=$this->configValue('MAHARA_SMTP_PASSWORD');
        $remote=($security==='ssl'?'ssl://':'').$host.':'.$port;
        $errno=0;$error='';$socket=@stream_socket_client($remote,$errno,$error,10,STREAM_CLIENT_CONNECT);
        if(!$socket)return false;
        stream_set_timeout($socket,10);
        try {
            $this->expect($socket,[220]); $this->command($socket,'EHLO mahara.local',[250]);
            if($security==='starttls'){$this->command($socket,'STARTTLS',[220]);if(!stream_socket_enable_crypto($socket,true,STREAM_CRYPTO_METHOD_TLS_CLIENT))throw new \RuntimeException('TLS handshake failed');$this->command($socket,'EHLO mahara.local',[250]);}
            elseif(!in_array($security,['ssl','none'],true))throw new \RuntimeException('Unsupported SMTP security mode');
            if($username!=='' && $security==='none')throw new \RuntimeException('SMTP authentication requires TLS');
            if($username!=='')$this->command($socket,'AUTH PLAIN '.base64_encode("\0{$username}\0{$password}"),[235]);
            $this->command($socket,'MAIL FROM:<'.$from.'>',[250]);$this->command($socket,'RCPT TO:<'.$to.'>',[250,251]);$this->command($socket,'DATA',[354]);
            $safeSubject=trim(str_replace(["\r","\n"],' ',$subject));
            $message="From: Mahara <{$from}>\r\nTo: <{$to}>\r\nSubject: =?UTF-8?B?".base64_encode($safeSubject)."?=\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".chunk_split(base64_encode($body));
            fwrite($socket,preg_replace('/(^|\r\n)\./','$1..',$message)."\r\n.\r\n");$this->expect($socket,[250]);$this->command($socket,'QUIT',[221]);return true;
        } catch (\Throwable $e) { return false; }
        finally { fclose($socket); }
    }

    private function command($socket,string $command,array $accepted): void { fwrite($socket,$command."\r\n");$this->expect($socket,$accepted); }
    private function expect($socket,array $accepted): void
    {
        $response=''; do {$line=fgets($socket,2048);if($line===false)throw new \RuntimeException('SMTP connection closed');$response=$line;} while(strlen($line)>=4 && $line[3]==='-');
        $code=(int)substr($response,0,3);if(!in_array($code,$accepted,true))throw new \RuntimeException('SMTP rejected command: '.$code);
    }
}
