# CompanyLens

CompanyLens is a simple Laravel 11 app for public-source company discovery.

The app accepts a company name, such as `stripe` or `haksec`, then searches free public sources to return up to five likely company or organization matches. Each result includes evidence links, source status, confidence, likely domains, and contact information found from public website pages.

## What It Does

- Searches public company and organization sources:
  - SEC EDGAR company data
  - Wikidata
  - GitHub public organizations
  - DNS and RDAP domain records
- Adds reproducible public lookup links for:
  - Google, Google Maps, Bing, DuckDuckGo
  - SEC Form D
  - BBB, Yelp, Yellow Pages
  - Crunchbase preview
  - WHOIS, certificate transparency, Hunter public search
  - public social and package-platform searches
  - selected state business registries
- Extracts contact data from likely company websites:
  - addresses
  - emails
  - phone numbers
  - contact pages
- Shows a console-style progress box while enrichment runs.

The app does not use paid enrichment providers and does not scrape LinkedIn.

## Requirements

- PHP 8.2+
- Composer
- MySQL for normal local usage
- Node is not required for the current Blade/Tailwind CDN setup

Required PHP extensions include `curl`, `dom`, `json`, `mbstring`, and database extensions such as `pdo_mysql`.

## Local Setup

Install dependencies:

```bash
composer install
```

Create your environment file:

```bash
cp .env.example .env
php artisan key:generate
```

Create a MySQL database:

```sql
CREATE DATABASE company_lens;
```

Update `.env` if needed:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=company_lens
DB_USERNAME=root
DB_PASSWORD=
```

Run migrations:

```bash
php artisan migrate
```

Start the app:

```bash
php artisan serve
```

Open:

```text
http://127.0.0.1:8000
```

## Running Tests

```bash
php artisan test
```

Tests use SQLite in memory through `phpunit.xml`, so they do not require MySQL.

## Notes

- External lookup failures are logged to Laravel logs and shown to users only as standard source statuses.
- Website contact extraction is limited to a small public page set:
  - `/`
  - `/contact`
  - `/contact-us`
  - `/about`
  - `/about-us`
  - `/support`
  - `/help`
- Results are capped to the top five matches.
- Confidence is calculated per result based on source strength, identifiers, evidence links, and contact evidence.
