<?php

namespace App;

class ImapClient
{
    private $connection;
    private array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function connect(): void
    {
        $mailbox = sprintf(
            '{%s:%d/imap/ssl}INBOX',
            $this->config['host'],
            $this->config['port']
        );

        $this->connection = imap_open(
            $mailbox,
            $this->config['username'],
            $this->config['password']
        );

        if (!$this->connection) {
            throw new \RuntimeException('IMAP connection failed: ' . imap_last_error());
        }
    }

    public function disconnect(): void
    {
        if ($this->connection) {
            imap_close($this->connection);
        }
    }

    public function getEmails(int $limit = 10): array
    {
        $totalMessages = imap_num_msg($this->connection);
        $start = max(1, $totalMessages - $limit + 1);

        $emails = [];

        for ($i = $totalMessages; $i >= $start; $i--) {
            $header = imap_headerinfo($this->connection, $i);

            $emails[] = [
                'number'  => $i,
                'from'    => $this->decodeHeader($header->fromaddress ?? 'Unknown'),
                'subject' => $this->decodeHeader($header->subject ?? '(No subject)'),
                'date'    => $header->date ?? '',
            ];
        }

        return $emails;
    }

    public function getEmailBody(int $number): array
    {
        $header = imap_headerinfo($this->connection, $number);
        $body   = imap_fetchbody($this->connection, $number, 1);

        $encoding = $header->encoding ?? 0;
        if ($encoding === 4) {
            $body = quoted_printable_decode($body);
        } elseif ($encoding === 3) {
            $body = base64_decode($body);
        }

        $body = mb_convert_encoding($body, 'UTF-8', 'UTF-8');

        return [
            'from'    => $this->decodeHeader($header->fromaddress ?? 'Unknown'),
            'subject' => $this->decodeHeader($header->subject ?? '(No subject)'),
            'date'    => $header->date ?? '',
            'body'    => $body,
        ];
    }

    private function decodeHeader(string $value): string
    {
        $decoded = imap_mime_header_decode($value);
        $result  = '';

        foreach ($decoded as $part) {
            $charset = $part->charset === 'default' ? 'UTF-8' : $part->charset;
            $result .= mb_convert_encoding($part->text, 'UTF-8', $charset);
        }

        return $result;
    }
}
