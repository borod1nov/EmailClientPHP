<?php

namespace App;

class Menu
{
    private ImapClient $imap;
    private SmtpClient $smtp;
    private int $emailLimit = 10;

    public function __construct(ImapClient $imap, SmtpClient $smtp)
    {
        $this->imap = $imap;
        $this->smtp = $smtp;
    }

    public function run(): void
    {
        $this->imap->connect();
        echo "Connected successfully.\n";

        while (true) {
            $this->showMainMenu();
            $choice = trim(readline('> '));

            switch ($choice) {
                case '1':
                    $this->showInbox();
                    break;
                case '2':
                    $this->composEmail();
                    break;
                case '3':
                    echo "Goodbye!\n";
                    $this->imap->disconnect();
                    exit(0);
                default:
                    echo "Unknown option. Try again.\n";
            }
        }
    }

    private function showMainMenu(): void
    {
        echo "\n=== Console Email Client ===\n";
        echo "1. Inbox\n";
        echo "2. Compose email\n";
        echo "3. Exit\n";
    }

    private function showInbox(): void
    {
        echo "\nLoading emails...\n";
        $emails = $this->imap->getEmails($this->emailLimit);

        if (empty($emails)) {
            echo "No emails found.\n";
            return;
        }

        echo "\n--- Inbox (last {$this->emailLimit}) ---\n";
        foreach ($emails as $index => $email) {
            $num = $index + 1;
            echo "[{$num}] From: {$email['from']}\n";
            echo "     Subject: {$email['subject']}\n";
            echo "     Date: {$email['date']}\n\n";
        }

        $choice = trim(readline('Enter email number to read (or 0 to go back): '));

        if ($choice === '0' || $choice === '') {
            return;
        }

        $index = (int)$choice - 1;
        if (isset($emails[$index])) {
            $this->readEmail($emails[$index]['number']);
        } else {
            echo "Invalid number.\n";
        }
    }

    private function readEmail(int $number): void
    {
        $email = $this->imap->getEmailBody($number);

        echo "\n--- Email ---\n";
        echo "From: {$email['from']}\n";
        echo "Subject: {$email['subject']}\n";
        echo "Date: {$email['date']}\n";
        echo "---\n";
        echo $email['body'] . "\n";
        echo "---\n";

        readline('Press Enter to go back...');
    }

    private function composEmail(): void
    {
        echo "\n--- Compose Email ---\n";
        $to      = trim(readline('To: '));
        $subject = trim(readline('Subject: '));
        echo "Body (end with a line containing only a dot '.'):\n";

        $lines = [];
        while (true) {
            $line = readline('');
            if ($line === '.') break;
            $lines[] = $line;
        }
        $body = implode("\n", $lines);

        try {
            $this->smtp->send($to, $subject, $body);
            echo "Email sent successfully!\n";
        } catch (\Exception $e) {
            echo "Failed to send email: " . $e->getMessage() . "\n";
        }
    }
}
