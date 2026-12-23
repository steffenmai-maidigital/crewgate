# Installing CrewGate with Docker

*Deutsche Fassung: [../docker.md](../docker.md)*

This guide applies to any machine with Docker: a Linux server, a mini PC or –
for trying it out – Docker Desktop on Mac and Windows. There is a separate
guide for Synology and QNAP: [synology.md](synology.md).

CrewGate runs in two containers built from the same image:

| Container | Purpose |
|---|---|
| `crewgate` | web interface on port **7101** |
| `crewgate-scheduler` | scheduled tasks: nightly backup, retention, AD sync, reminders, audit report |

## Requirements

- Docker 24 or newer with Docker Compose (`docker compose version` shows the version)
- at least 1 GB of free RAM and 2 GB of disk space
- internet access to `ghcr.io` for the image (about 260 MB) and its updates.
  CrewGate does not need the internet at runtime.
- for sign-in via a directory (optional): access to a domain controller (LDAP,
  preferably LDAPS)
- a mail server (SMTP) for notifications

## 1. Get the Compose file

```bash
mkdir -p crewgate/backups
cd crewgate
curl -fLO https://raw.githubusercontent.com/steffenmai-maidigital/crewgate/main/docker-compose.yml
```

You need no other files; the program is in the ready-made image. Without `curl`,
open the [file on GitHub](https://github.com/steffenmai-maidigital/crewgate/blob/main/docker-compose.yml)
and save it to the folder with **Download raw file**.

- The nightly backups end up in `backups`.
- The folder name becomes the project name, and the volumes with your data are
  named after it. So do not rename the folder later.

## 2. Start it for a trial

CrewGate ships in normal operation (`DEMO_MODE: "false"`). To try it out, set
`DEMO_MODE: "true"` in `docker-compose.yml`; CrewGate then runs in **demo
mode**: without Active Directory, with
sample data and fixed demo accounts. E-mails are not sent but written to the log.

```bash
docker compose up -d
docker compose logs -f app
```

The first start downloads the image and takes one to two minutes. It is ready when the
log shows `resuming normal operations` (leave the log with **Ctrl+C**). Then
open <http://localhost:7101> or `http://<server-ip>:7101` in the browser.

Demo accounts (password `demo` for all):

| Account | Role |
|---|---|
| `anna.hr` | HR – creates cases |
| `max.admin` | administrator – roles, fields, settings |
| `petra.chef`, `karl.chef` | line managers (sales and production) |
| `tim.it`, `eva.einkauf`, `frank.facility` | IT, purchasing and facility departments |
| `rita.audit` | auditor – reads the audit log |

The sample data can be rebuilt at any time:
`docker exec crewgate php artisan demo:seed --fresh`.

## 3. Set it up for production

### 3.1 Adjust the Compose file

All settings are in `docker-compose.yml` under the `app` service. No `.env`
file is needed; the `scheduler` takes over the values automatically.

| Setting | What to enter |
|---|---|
| `DEMO_MODE` | `"false"` |
| `APP_URL` | the address CrewGate will be reached at, e.g. `https://onboarding.firma.de` – without a trailing slash |
| `LDAP_HOST` | name of the domain controller, e.g. `dc01.example.local` |
| `LDAP_PORT` and `LDAP_SSL` | `636` and `"true"` for LDAPS (recommended) – or `389` with `LDAP_TLS: "true"` |
| `LDAP_BASE_DN` | search base, e.g. `DC=example,DC=local` |
| `LDAP_USERNAME`, `LDAP_PASSWORD` | a service account that can only **read** the directory |
| `AD_GROUP_HR` | full DN of the HR group, e.g. `CN=HR,OU=Groups,DC=example,DC=local` |
| `AD_GROUP_ADMIN` | full DN of the CrewGate administrators group |
| Port `"7101:80"` | put another port on the left if 7101 is already in use |

The full list of settings is in the
[README](../../README.en.md#settings-environment-variables).

Nobody needs to create `APP_KEY` by hand any more: CrewGate generates it on the
first start and stores it in the data volume as `/data/.app_key`.

### 3.2 Restart

```bash
docker compose up -d
```

If you tested in demo mode before and want to start with an empty database,
set `FRESH_DB: "1"` for **one** start and change it straight back to
`FRESH_DB: "0"` – otherwise the database is wiped on every start.

Without `FRESH_DB` the demo data stays. The demo accounts then lose their
password `demo` on the first start in normal operation: admin accounts (e.g.
`max.admin`) get a new initial password, printed once in the container log
(`docker compose logs app`), which must be changed at the first sign-in; all
other demo accounts are locked.

### 3.3 Set it up in the web interface

1. Log in with an account from the administrators group. Coming with the
   initial password from the container log, the first admin `admin` sets an
   own password under **My account** first.
2. Open **Settings** and fill in, in order:
   - **Company & appearance:** company name, logo, colours
   - **E-mail:** SMTP server, sender and the **portal link** – the public
     address that appears in every e-mail. Then send a test mail under
     **Test SMTP** at the very bottom.
   - **Active Directory:** check the search base
   - **Permissions:** groups for HR, administrators and auditors (values here
     take precedence over the Compose file)
   - **Retention & automatic deletion:** agree the period with data protection
3. **Roles:** click "Import groups from the directory", add the departments involved to the
   workflow, set the order, a central e-mail address and, if needed, the
   English name per department.
4. Create **fields** and **products** per department – or let the departments
   do it themselves.
5. As an HR member, create a first case and walk through it once.

## 4. Set up HTTPS

Inside the container CrewGate only speaks HTTP. In production put a reverse proxy
with a certificate in front of it – for example nginx, Nginx Proxy Manager,
Caddy or the Synology reverse proxy. How to do this and what matters is in
[reverse-proxy.md](reverse-proxy.md).

Do not open port 7101 to the outside in your router or firewall; only the
reverse proxy should be reachable.

## 5. Checklist before going live

- [ ] `DEMO_MODE: "false"` and `APP_DEBUG: "false"`
- [ ] login with a real AD account works and the roles are correct
- [ ] CrewGate is only reachable over HTTPS, `APP_URL` starts with `https://`
- [ ] `TRUSTED_PROXIES` contains the reverse proxy's address (default: internal networks)
- [ ] after the first night there is a backup in the `backups` folder
- [ ] the `backups` folder and `docker-compose.yml` are also backed up elsewhere (e.g. to a second device)
- [ ] imprint and privacy notice are set under **Settings**, if required
- [ ] a test mail arrives and the portal link in the settings points to the HTTPS address
- [ ] the retention period under **Settings → Retention & automatic deletion** has been agreed with data protection

## Trying it without Compose

For a quick look one command is enough. The demo is only reachable from your own
machine; all data is lost when you stop it with **Ctrl+C**.

```bash
docker run --rm -p 127.0.0.1:7101:80 -e DEMO_MODE=true ghcr.io/steffenmai-maidigital/crewgate:latest
```

## Building it yourself

Only needed if you change the program yourself.

```bash
git clone https://github.com/steffenmai-maidigital/crewgate.git
cd crewgate
mkdir -p backups
docker compose -f docker-compose.yml -f docker-compose.build.yml up -d --build
```

The build downloads PHP, Laravel and other packages from the internet; the first
one takes 5 to 20 minutes depending on the machine. The image is then called
`crewgate:local`.

- **Offer the source code:** if you run a modified version for others, you must
  offer them its source code (AGPL). Set `SOURCE_URL` in `docker-compose.yml` to
  your own repo.
- **Update:** commit your changes, run `git pull`, then run the same command with
  `--build` again. Every new version also fetches the PHP packages afresh.
- **Patches between two versions:** the weekly rebuild only covers the ready-made
  image. For your own build, build once a month without the cache:

  ```bash
  docker compose -f docker-compose.yml -f docker-compose.build.yml build --no-cache
  docker compose -f docker-compose.yml -f docker-compose.build.yml up -d
  ```

## Common problems

| Problem | Solution |
|---|---|
| The image cannot be downloaded | Check that the machine can reach `ghcr.io` (firewall, proxy), then run `docker compose pull` again. |
| The container does not start, the log says "Downgrade abgelehnt" | The database comes from a newer version than the image. See [operations.md](operations.md#going-back-to-an-older-version). |
| "Server Error" in the browser | Set `APP_DEBUG: "true"` briefly, run `docker compose up -d`, read the error and make sure to set it back to `"false"`. |
| Page without styling (text only) | `APP_URL` does not match the address in the browser, see [reverse-proxy.md](reverse-proxy.md). |
| Sign-in via the directory fails | Click "Test connection" under **Settings → Sign-in**; the exact message is under **Help → Latest errors**. Common causes: wrong base DN, service account locked, the domain controller's certificate is not trusted. |
| "Too many failed attempts for this user name" | After 10 wrong passwords the name is locked for 30 minutes. Wait – or clear the cache: `docker exec crewgate php artisan cache:clear`. |
