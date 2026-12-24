# Biodata Reader

Employment agencies receive worker biodata as Word files, spreadsheets, PDFs and scans, and type it into their system by hand. This demo reads the form, finds each answer and saves it as a record.

Live: https://demo-scan-word-pdf.nterco.id (choose "Try the demo", no account needed)

## What it does

- Reads `.docx`, `.xlsx`, `.csv` and `.pdf` files, including the photo in Word files and in most PDFs.
- Reads scans and photos of a form with OCR. This happens in the visitor's browser, so the scan is never uploaded, only its text.
- Copes with forms that lost their spaces, use one or two tick box columns, or skip questions.
- Does not guess: when a tick box cannot be read, the record says so.

## Privacy

- Visitors see the three made-up examples and their own uploads, nothing else. The admin does not see visitors' uploads either.
- Visitors' uploads are deleted after 24 hours, or at once when they leave.
- The uploaded file is not kept. Answers are encrypted in the database, and photos are outside the public folder.
- No CDN, analytics or other third party is used.

## Run it

Needs PHP 8.2 or newer (with `gd` and `zip`), Composer, and Node 22.

```bash
composer install && npm install && npm run build
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate --seed
php artisan serve
```

Tests: `php artisan test`

Create an admin, or reset the password: `php artisan admin:invite <username>` prints a link that works once.

## Where things are

| Path | What |
| --- | --- |
| `app/Biodata/DocumentReader.php` | File to plain text and photo |
| `app/Biodata/FormParser.php` | Plain text to answers |
| `resources/js/ocr.js` | OCR in the browser |
| `app/Support/Visitor.php` | Who may see which record |
| `database/seeders` | The made-up examples |

## Deploy to shared hosting

1. Pull the code and run `composer install --no-dev -o`.
2. Run `npm run build` elsewhere and upload `public/build`, because the server has no Node.
3. In `.env`, set `APP_ENV=production`, `APP_DEBUG=false` and `ASSET_URL=https://<domain>/public`.
4. Run `php artisan migrate --force` and `php artisan optimize`.
5. Add an hourly cron job for `php artisan biodata:prune`.
