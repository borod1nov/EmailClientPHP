# Console Email Client

A simple console-based email client written in PHP.  
Supports reading incoming emails via IMAP and sending emails via SMTP.

## Author

Vlad

## Requirements

- PHP 8.0+
- Composer
- PHP IMAP extension enabled

## Installation

```bash
composer install
cp config.example.php config.php
# Edit config.php with your email credentials
```

## Usage

```bash
php main.php
```

## Features

- View inbox (choose to display 5, 10, or 20 emails)
- Read individual emails
- Reply to emails
- Send new emails

## License

MIT
