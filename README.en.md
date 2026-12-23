<img src="public/img/crewgate.svg" alt="" width="72" height="72">

# CrewGate – Community Edition

[Deutsch](README.md) · **English**

[![Latest version](https://img.shields.io/github/v/release/steffenmai-maidigital/crewgate?label=version&color=2b6cb0)](https://github.com/steffenmai-maidigital/crewgate/releases/latest)
[![Licence: AGPL-3.0-or-later](https://img.shields.io/badge/licence-AGPL--3.0--or--later-2b6cb0)](LICENSE)
[![Docker: amd64, arm64](https://img.shields.io/badge/Docker-amd64%20%C2%B7%20arm64-2b6cb0)](https://github.com/steffenmai-maidigital/crewgate/pkgs/container/crewgate)

**Onboarding, job changes and exits as a traceable workflow: HR opens the case, the departments acknowledge, HR closes
it.**

- **Clear process:** the supervisor prepares the case, then IT, purchasing and all other departments involved get their
  tasks at the same time. CrewGate sends reminders for due dates by e-mail.
- **Need-to-know:** each department sees only its own fields and what has been shared with it, in e-mails as well.
- **Evidence:** every step is recorded in a log with a SHA-256 hash chain, with CSV and PDF export. CrewGate can delete
  closed cases after a period you set.

One Docker image with SQLite on your own server. Sign in with local accounts and, if you like, with Active Directory or
LDAP as well. The interface is in English and German.

![The HR overview in CrewGate: tasks, open cases and overdue deadlines](docs/images/crewgate-uebersicht-en.webp)

More pictures: [www.mai-digital.de/crewgate.html](https://www.mai-digital.de/crewgate.html)

## Try it in two minutes

You need Docker. The command downloads the ready-made image (just over 250 MB) and starts it with sample cases:

```bash
docker run --rm --name crewgate-demo -p 127.0.0.1:7101:80 -e DEMO_MODE=true ghcr.io/steffenmai-maidigital/crewgate:latest
```

Then open <http://localhost:7101> and sign in as `anna.hr` (HR), `petra.chef` (supervisor), `tim.it` (IT) or `max.admin`
(administrator), password `demo` for all of them. The demo sends no e-mails. `Ctrl + C` stops it and deletes its data.

To run it permanently, see [Quick start](#quick-start). All guides: [Guides](#guides).

## Good to know

- CrewGate guides you through the process and records it. It does not create or lock accounts in your directory; IT does
  that and acknowledges it.
- CrewGate is not a personnel file and not a time-tracking system.
- There is no hosted service; CrewGate runs in your own network, ideally behind a reverse proxy with HTTPS.
- Fixes are provided for the latest version. GitHub can notify you by e-mail: **Watch → Custom → Releases**.

## Why?

Every joiner and leaver means work for many people: create the account, order
the notebook, set up the desk, revoke access. Without a fixed process things
get lost in e-mails and nobody knows what has already been done. CrewGate
makes it a traceable workflow:

- **Sign-in with or without Active Directory**: the administrator maintains
  own accounts in the interface; in addition every employee can sign in with
  their Windows account (LDAP bind, CrewGate stores no passwords). Both work
  at the same time.
- **Permissions come from groups or from the user management**: roles are
  departments — mapped to AD groups for directory accounts, ticked per own
  account.
- **Need-to-know**: each department only sees its own fields and what was
  explicitly shared with it — in the UI and in e-mails.
- **Tamper-evident audit log** with a SHA-256 hash chain, CSV
  and PDF export, optional monthly audit report to the auditors.
- **Automatic deletion** of closed cases after a configurable period. Names and field
  values then also disappear from the audit log and the mail log; the hash chain stays
  verifiable.

## Features

| Area | What it does |
|---|---|
| Process types | onboarding, position change, offboarding and master data change built in; own types (e.g. "apprentice takeover") with a shortened workflow — departments not involved are neither notified nor asked to acknowledge |
| Workflow | roles with a sort order; preparation by the line manager with save-as-draft, then notification of the departments; acknowledge right from the task list; HR close; routing slip on the case page: who acknowledged when and where the case is |
| Line managers | HR enters the manager, the department is read from AD (`department`) or the manager's CrewGate account; managers see their cases in full and fill in the steps of all departments during preparation. Colleagues of the same department only see the header data |
| Fields | per role and process: select, multi-select, checkbox, date, product selection and free text with regex; HR intake fields; "visible to all departments" |
| Product catalogue | products with image, price, article and manufacturer number; categories with colour and order; maintained by the responsible role itself |
| Visibility | per role "sees data of"; HR, admins, auditors and managers see the whole case; accounts without a relation to the case get no access |
| E-mails | e-mail (designed and as plain text) to the central address of the next role with the data visible to it; never direct links, only a generic portal link; templates (DE/EN) editable; mail log with full text and status |
| Deadlines | due dates for managers and departments, automatic reminders |
| Bulk import | CSV import for many cases at once (e.g. an apprentice intake) |
| API v2 | create cases (validated like the form), read status and values — for HR and ITSM systems ([docs/API.md](docs/API.md)) |
| Audit log | who filled in, acknowledged, sent or changed what and when; hash chain; CSV and PDF export; "auditor" role with read-only access |
| Deletion | switchable, 1–120 months after closing, daily at 02:00; every deletion is logged |
| Languages | German and English; English labels for fields, products, categories, processes and roles; e-mails and exports bilingual |
| Branding | company name, logo, header, accent and footer colour, footer text; light and dark |
| Imprint and privacy | can be switched on individually, as your own text or a link to the company website; reachable without login, with a template for the privacy notice |
| Help | version, licence, manuals and change history right in the app (footer → **Help**) |
| Sign-in | own accounts (menu **Users**) always; directory optional (Active Directory, Samba AD, OpenLDAP, Univention) with “Test connection”; groups as DN or name (a name is resolved unambiguously to its DN when saving), nested AD groups; initial passwords must be changed; emergency access via `php artisan crewgate:admin-password` (also `--disable-2fa`) |
| Two-factor | TOTP with authenticator app; per group mandatory, optional or off, directory groups with mandatory, exception per user; recovery codes; reset by administrators |
| Operations | Docker, SQLite, nightly backup with checksum and key, safe updates with downgrade protection, test system marker (`TEST_MODE`), demo mode without a directory |
| Security | security headers (CSP, HSTS), password-guessing brake, proxy headers only trusted from internal networks; locking ends running sessions at once, a new password the other ones; uploads delivered as images only; CSV export with formula protection |

## Roles

| Role | May |
|---|---|
| **HR** | create (single or CSV), close, cancel and delete cases; maintain process types and HR intake fields; read the audit log |
| **Creator group** | create cases in addition to HR |
| **Line manager** | see, prepare and submit the cases in which they are entered as the supervisor |
| **Department** (role) | work on and acknowledge its own steps; maintain its own fields and products |
| **Admin** | roles, fields, categories, settings, mail log, API token, licence |
| **Auditor** | read and export the audit log, nothing else |

Own accounts get their roles in the **Users** menu, directory accounts from their
groups (**Settings → Permissions**, initial values from `AD_GROUP_HR` and
`AD_GROUP_ADMIN`). The full permission matrix is
in [docs/SECURITY.md](docs/SECURITY.md) (German).

## Guides

- [Installing with Docker](installation/en/docker.md) — Linux server, mini PC, Docker Desktop
- [Installing on Synology (Container Manager) and QNAP (Container Station)](installation/en/synology.md)
- [Running behind a reverse proxy](installation/en/reverse-proxy.md) — HTTPS, `APP_URL`, nginx
- [Operations](installation/en/operations.md) — updates, backups, restore, test system
- Manuals (German): [users](docs/USER-GUIDE.md) · [administrators](docs/ADMIN-GUIDE.md) · [architecture](docs/ARCHITECTURE.md) · [security](docs/SECURITY.md)

## Quick start

You need Docker with Compose. One file is enough; the program is in the ready-made
image:

```bash
mkdir -p crewgate/backups && cd crewgate
curl -fLO https://raw.githubusercontent.com/steffenmai-maidigital/crewgate/main/docker-compose.yml
docker compose up -d --wait
docker compose logs app | grep -A1 "Erstes Admin"
```

CrewGate is then available at <http://localhost:7101>. The last line shows the randomly
generated initial password for `admin` (the container log is in German); it must be
changed at the first sign-in. To choose your own, enter it as `ADMIN_PASSWORD` in
`docker-compose.yml` before the first start. Port and address are set there too.

**Update:** `docker compose pull && docker compose up -d`. GitHub rebuilds the image every
Monday with current patches, so updating is worthwhile even without a new version number.
More in the guide [Operations](installation/en/operations.md).

**Built it yourself so far?** Up to version 26112001 that was the usual way. Your data is
kept when you
[switch to the ready-made image](installation/en/operations.md#switching-from-a-self-built-installation).

**Just trying it out:** this command starts a demo on your own machine. Its data is lost
when you stop it with **Ctrl+C**.

```bash
docker run --rm -p 127.0.0.1:7101:80 -e DEMO_MODE=true ghcr.io/steffenmai-maidigital/crewgate:latest
```

You then get eight demo accounts with sample cases, no directory is needed, e-mails go
to the log instead of a mail server.

| Account | Password | Role |
|---|---|---|
| `anna.hr` | `demo` | HR — creates cases |
| `max.admin` | `demo` | admin |
| `petra.chef` | `demo` | line manager (sales) |
| `karl.chef` | `demo` | line manager (production) |
| `rita.audit` | `demo` | auditor (reads cases and the log) |
| `tim.it` | `demo` | IT department |
| `eva.einkauf` | `demo` | purchasing department |
| `frank.facility` | `demo` | facility department |

With Compose it works the same way: `DEMO_MODE: "true"` in `docker-compose.yml`. Rebuild
the demo data: `docker exec crewgate php artisan demo:seed --fresh`.

### Production

1. `DEMO_MODE` stays `"false"` (the default). No `.env` file is
   needed. On the first start CrewGate creates the administrator `admin` as
   an own account; the initial password is printed in the container log
   (`docker compose logs app`) or set beforehand as `ADMIN_PASSWORD`.
   If demo mode ran on the same volumes before, the demo accounts get new
   initial passwords on the first start in normal operation (also in the
   container log, e.g. for `max.admin`); demo accounts without the admin
   right are locked. Starting with an empty database is cleaner
   ([installation/en/docker.md](installation/en/docker.md), `FRESH_DB`).
2. Sign in as `admin`: an initial password from the log must first be
   replaced by your own under **My account**. Then create further accounts
   under **Users** (HR, departments, supervisors; they also change their
   initial password at the first sign-in) — or enter the directory (Active
   Directory, Samba AD, OpenLDAP, Univention) under **Settings → 3 ·
   Sign-in**, save and “Test connection”. Afterwards every employee signs in
   with their company account; permissions come from the groups under
   **Settings → 4**.
3. **Settings**: company, e-mail with portal link, send a test mail.
4. **Roles**: create manually or “Import groups from the directory”, add
   roles to the workflow, set order and central e-mail address. Own accounts
   are assigned to their departments under **Users**.
5. Create **fields** and **products** per role.
6. Create the first case as HR.

Nobody gets locked out: `docker exec crewgate php artisan crewgate:admin-password`
creates an own admin account or resets its password at any time (an initial
password); `--disable-2fa` also resets that account's two-factor sign-in.

CrewGate generates the `APP_KEY` itself on the first start and stores it in
`/data/.app_key`. Step by step: [installation/en/docker.md](installation/en/docker.md).

Behind a reverse proxy also set `APP_URL` to the public address, see
[installation/en/reverse-proxy.md](installation/en/reverse-proxy.md).

### Settings (environment variables)

| Variable | Default | Meaning |
|---|---|---|
| `DEMO_MODE` | false | `true` = demo accounts and sample data, no directory; for trying it out only |
| `ADMIN_USERNAME` / `ADMIN_PASSWORD` | admin / *(empty = random, printed in the log)* | first administrator as own account, only on the very first start |
| `TEST_MODE` | false | shows "TESTSYSTEM" as a banner, on the support page and on all exports |
| `APP_URL` | http://localhost:7101 | public address; if it starts with `https://`, all links are generated with https |
| `APP_KEY` | *(empty = generated on first start, stored in `/data/.app_key`)* | only set it if a specific key is required |
| `TRUSTED_PROXIES` | internal networks | reverse proxies whose `X-Forwarded-*` headers are trusted; `*` = all (not recommended) |
| `APP_TIMEZONE` | Europe/Berlin | time zone for times and nightly tasks; the same for both services |
| `BACKUP_PATH` | /backups | folder for the nightly backup (`./backups` in Compose) |
| `BACKUP_KEEP_DAYS` | 14 | how long nightly backups are kept (at least 4) |
| `SOURCE_URL` | *(empty)* | link to the source code in the footer; point it to your own repo if you change the code (AGPL) |
| `GITHUB_URL`, `PROJECT_URL` | GitHub project, www.mai-digital.de | links under **Help** and in the footer |
| `DB_DATABASE` | /data/database.sqlite | database file in the `app-data` volume |
| `LDAP_HOST`, `LDAP_PORT`, `LDAP_SSL`, `LDAP_TLS` | — | optional initial values for the directory (otherwise everything under **Settings → Sign-in**); a set host enables directory sign-in |
| `LDAP_BASE_DN`, `LDAP_USERNAME`, `LDAP_PASSWORD` | — | search base and service account (initial values) |
| `LDAP_ENABLED`, `LDAP_USER_ATTRIBUTE`, `LDAP_USER_FILTER`, `LDAP_BIND_TEMPLATE`, `LDAP_VERIFY_CERT`, `LDAP_TIMEOUT` | — | further initial values, see `.env.example` |
| `AD_GROUP_HR`, `AD_GROUP_ADMIN` | — | initial HR and admin groups (afterwards in the settings) |
| `FRESH_DB` | 0 | `1` deletes the database at start. Set it back to `0` right away |

SMTP, search base, groups, retention and branding are maintained in the UI
after the first start; the values there take precedence.

### Data and backups

- `./backups` (folder, create it before the first start, administrators
  only): every night at 02:30 a ZIP with the database, the key `.app_key` and
  uploads plus a SHA-256 checksum; manual backups ("Back up now" under
  **Settings**) in `./backups/manual`. With the key, the service account
  password and two-factor secrets can be read after a move.
- `app-data` (volume): database `database.sqlite`, key `.app_key` and the
  backups taken before every update under `/data/backups/` (the 10 newest are kept)
- `app-storage` (volume): sessions, logs, cache
- `app-uploads` (volume): company logo and product images

Regular backups, restore and moving: see [installation/en/operations.md](installation/en/operations.md).

### Scheduled tasks

The second container `crewgate-scheduler` runs:

| Time | Command | Task |
|---|---|---|
| daily 02:00 | `onboarding:purge` | deletion after the retention period |
| daily 02:30 | – | backup to `./backups` |
| daily 03:00 | `ad:sync-groups` | sync roles from AD groups |
| daily 07:00 | `reminders:send` | deadline reminders |
| monthly on the 1st, 06:00 | `audit:report` | audit report by e-mail (if enabled) |

Manually: `docker exec crewgate php artisan <command>`.

### Editions and licence

| Edition | What |
|---|---|
| **Community Edition** | the open-source version. Complete, without restrictions and without expiry. |
| **Supported Edition** | the same software with a maintained support licence (Standard or Enterprise). |

The licence is **purely informational and has no functional effect**. Admins
enter it under **Settings → Licence**: licensee and a 20-character key. It is
shown under **Help** in the footer; expired support appears in
red, the application keeps running without restrictions.

| Position | Meaning | Example |
|---|---|---|
| 1 | `1` = Standard, `2` = Enterprise | `1` |
| 2–9 | customer number (8 letters/digits) | `MUSTER01` |
| 10–15 | end of support as `YYMMDD` | `270731` |
| 16–20 | licence count (5 digits, `99999` = unlimited) | `00500` |

## Safe updates

When the app container starts, `php artisan app:upgrade` runs automatically:

1. **Version check** — a downgrade is refused, the container does not start
   and the data stays untouched.
2. **Backup** of the database to `/data/backups/`.
3. **Migrations** and version-specific **conversions**, each exactly once.
4. Version, build and time are recorded and logged.

Procedure and rollback: [installation/en/operations.md](installation/en/operations.md).

## Versions and Docker images

Version numbers follow the scheme **YYMMDDNN**: date plus a running number for that
day. `26101701` is the first version on 17 October 2026. Older states
carried the number 1.0 with a build timestamp (see [CHANGELOG](CHANGELOG.md), in German).

The image is available for Intel/AMD and ARM:

| Name | Content |
|---|---|
| `ghcr.io/steffenmai-maidigital/crewgate:latest` | the newest version |
| `ghcr.io/steffenmai-maidigital/crewgate:<version>` | a specific version, e.g. `:26112001` |

GitHub rebuilds the newest version every Monday so that it contains the current patches
for PHP, Debian and the PHP packages. The rebuild does not change the program. How to pin
a version or go back is explained under
[Operations](installation/en/operations.md#versions), how to check an image in
[SECURITY.md](SECURITY.md#checking-the-image). What changes in each version is listed in
the [CHANGELOG](CHANGELOG.md) (in German).

## Development

```bash
docker build --pull -t crewgate:dev .
docker run --rm -p 7101:80 -e DEMO_MODE=true -e APP_DEBUG=true crewgate:dev
```

Layout:

```
app/Models            Onboarding (case), OnboardingStep, OnboardingValue, Role,
                      CustomField, Process, Product, ProductCategory, ActivityLog, MailLog, Setting
app/Services          WorkflowService (state machine), LdapService (user search, groups),
                      DemoDirectory, MailService, ReportService (PDF), UpgradeService, LicenseService
app/Support           Directory (LDAP integration, shared building block), ProductInfo, LegalPages, ErrorPage, Mfa
app/Http/Controllers  cases, roles, fields, products, settings, audit log, API v2
app/Console/Commands  purge, ad:sync-groups, reminders:send, audit:report, demo:seed, app:upgrade
resources/views       Blade UI, a single stylesheet in public/css/app.css
lang/en.json          English translation (German strings are the keys)
docs/                 manuals (also shown in the app under "Help")
installation/         guides: Docker, Synology, reverse proxy, operations (en/ = English)
```

No build step: no Node and no npm.

### Translating

All UI strings are written in German and serve as keys. The English strings
live in `lang/en.json`. Please add new strings to
`lang/en.json` right away and keep placeholders such as `:name`; before each
version the maintainers check that everything is translated.
Missing strings fall back to German.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Please do not report security issues
publicly, see [SECURITY.md](SECURITY.md).

## Licence

[GNU Affero General Public License v3.0](LICENSE) (AGPL-3.0-or-later).

You may use, modify and share CrewGate freely. If you run a **modified**
version as a web service for others, you must offer its users the source code
of that version.

**Third-party components** and their licences are listed in
[THIRD-PARTY-NOTICES.md](THIRD-PARTY-NOTICES.md), among them the typeface of the user interface:
[Inter](https://github.com/rsms/inter) © The Inter Project Authors,
[SIL OFL 1.1](https://openfontlicense.org).

© 2026 Steffen Mai
