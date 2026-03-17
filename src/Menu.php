<?php

namespace App;

class Menu
{
    private ImapClient $imap;
    private SmtpClient $smtp;
    private int $emailLimit = 5;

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
                    $this->changeEmailLimit();
                    break;
                case '3':
                    $this->searchBySubject();
                    break;
                case '4':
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
        echo "2. Change inbox limit (current: {$this->emailLimit})\n";
        echo "3. Search by subject\n";
        echo "4. Exit\n";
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
            $this->readEmail($emails[$index]['uid']);
        } else {
            echo "Invalid number.\n";
        }
    }

    private function readEmail(string $uid): void
    {
        $email = $this->imap->getEmailBody($uid);

        echo "\n--- Email ---\n";
        echo "From: {$email['from']}\n";
        echo "Subject: {$email['subject']}\n";
        echo "Date: {$email['date']}\n";
        echo "---\n";
        echo $email['body'] . "\n";
        echo "---\n";

        readline('Press Enter to go back...');
    }

    private function searchBySubject(): void
    {
        $query = trim(readline('Enter subject to search: '));

        if ($query === '') {
            echo "Search query cannot be empty.\n";
            return;
        }

        echo "\nSearching...\n";
        $emails = $this->imap->getEmails(50);

        $results = array_filter($emails, function ($email) use ($query) {
            return stripos($email['subject'], $query) !== false;
        });

        if (empty($results)) {
            echo "No emails found matching \"{$query}\".\n";
            return;
        }

        $results = array_values($results);
        echo "\n--- Search results for \"{$query}\" ---\n";
        foreach ($results as $index => $email) {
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
        if (isset($results[$index])) {
            $this->readEmail($results[$index]['uid']);
        } else {
            echo "Invalid number.\n";
        }
    }

    private function changeEmailLimit(): void
    {
        echo "\n--- Change Inbox Limit ---\n";
        echo "1. Show 3 emails\n";
        echo "2. Show 5 emails\n";
        echo "3. Show 10 emails\n";

        $choice = trim(readline('> '));

        $limits = ['1' => 3, '2' => 5, '3' => 10];

        if (isset($limits[$choice])) {
            $this->emailLimit = $limits[$choice];
            echo "Limit set to {$this->emailLimit}.\n";
        } else {
            echo "Invalid option.\n";
        }
    }
}
