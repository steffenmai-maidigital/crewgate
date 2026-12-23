# Running CrewGate: updates, backups, restore, emergencies

*Deutsche Fassung: [../betrieb.md](../betrieb.md)*

Applies to Docker in general and to Synology/QNAP. On the NAS via SSH, prefix
each command with `sudo`. The examples assume the Compose project is called
`crewgate` and lives in the folder `crewgate` – the volumes are then called
`crewgate_app-data` and so on (`docker volume ls` shows the actual names).

## What is where?

| Location | Content |
|---|---|
| volume `crewgate_app-data` (`/data`) | database `database.sqlite`, key `.app_key`, backups taken before every update under `backups/` |
| volume `crewgate_app-storage` | sessions, cache, logs |
| volume `crewgate_app-uploads` | company logo and product images |
| folder `./backups` | nightly backups; `manual/` for backups created by hand; each one also contains `.app_key` |
| `docker-compose.yml` | all settings, including AD credentials and SMTP |

The Compose file contains credentials. Back it up, but do not keep it in a
folder that many people can read. The database and backups contain personnel data – only give administrators access to the `backups` folder. CrewGate creates the ZIP files without read access for others (`0640`); use `sudo` to check or copy them on the host.

## Update

```bash
cd crewgate
docker compose pull
docker compose up -d
docker compose logs -f app
```

`pull` downloads the newest image, `up -d` restarts both containers with it. Your
own `docker-compose.yml` stays as it is. On a Synology you can also use Container
Manager: [synology.md](synology.md#update).

Before updating, check the [CHANGELOG](../../CHANGELOG.md) (in German) under
**Geändert** (changed) for anything you need to do, e.g. a new setting.

**When there is something new:** GitHub builds the image for every new version and
also every Monday. The Monday rebuild does not change the program; it brings the
current patches for PHP, Debian and the PHP packages. So an update is worthwhile
even without a new version number, ideally once a month. The build number under
**Help** shows when the running image was built.

### Switching from a self-built installation

Up to version 26112001 every installation built the image itself. Since then
`docker-compose.yml` downloads the ready-made image. You switch once, and it takes a
few minutes. **Data, accounts and settings are kept:** they are in the volumes
`crewgate_app-data` and so on, which are named after the project folder. So stay in the
same folder.

1. **Create a backup** as described under [Backups](#backups).
2. **Keep your own Compose file:**

   ```bash
   cd crewgate
   cp docker-compose.yml docker-compose.old.yml
   ```

3. **Get the new file.** It overwrites the current one:

   ```bash
   curl -fLo docker-compose.yml https://raw.githubusercontent.com/steffenmai-maidigital/crewgate/main/docker-compose.yml
   ```

   If you installed with `git clone`, use these commands instead. Without the first
   one `git pull` stops because the file has been changed:

   ```bash
   git checkout docker-compose.yml
   git pull
   ```

4. **Transfer your values.** `diff docker-compose.old.yml docker-compose.yml` shows
   the differences. Usually these are the port, `APP_URL`, `TRUSTED_PROXIES` and
   the `LDAP_…` lines. If the old file contains an `APP_KEY`, it must come along:
   without it the service account password and two-factor secrets can no longer be read.
   Do **not** transfer `image: crewgate:latest` and `build: .`.
5. **Start:**

   ```bash
   docker compose pull
   docker compose up -d
   ```

   Docker replaces the two containers and keeps using the existing volumes.
6. **Check:** sign in and look at the version under **Help**. If CrewGate asks for a
   new initial password and is empty, the project has a different name than before:
   [empty installation after switching](#empty-installation-after-switching).
7. **Tidy up** once everything works: `docker image rm crewgate:latest` deletes the image
   you built. `docker-compose.old.yml` may contain passwords, so delete it as well.
   Only `docker-compose.yml` and `backups` are still needed in the project folder.

**In Synology Container Manager:** stop the project, rename the old
`docker-compose.yml` in File Station, upload the new one and transfer your values.
Then **Action → Clean** and **Action → Build**. The project name stays the same.

If you want to keep building it yourself, e.g. because of your own changes:
[docker.md](docker.md#building-it-yourself).

### What happens on start

On every start the app container runs `php artisan app:upgrade`:

| Step | Effect |
|---|---|
| Version check | The version stored in the database is compared with the image version. If the database is newer (**downgrade**), the container does not start – nothing is changed. |
| Backup | Before any change a copy of the database is stored in `/data/backups/` (the 10 newest are kept). |
| Migrations | New tables and columns are created. |
| Conversions | Version-specific data changes run exactly once. |
| Record | Version, build and time are then shown under **Help** and in the audit log. |

### Notes on individual updates

| From version | What to do |
|---|---|
| after 26112001 | **Ready-made image instead of your own build:** [switch](#switching-from-a-self-built-installation) once. |
| after 26112001 | **Retention:** if automatic deletion is switched on, the first nightly run also removes personal details of deleted cases from the audit log and the mail log, and deletes cancelled cases whose period has expired. This cannot be undone. If you still need the details, export the audit log first. |
| after 26112001 | **Check outgoing mail:** STARTTLS is now mandatory. Send a test mail under **Settings** after the update. Times are now in `Europe/Berlin` instead of UTC; change this with `APP_TIMEZONE`. |
| after 26101802 | All users sign in again once. If the database ran in demo mode before, the demo accounts get new passwords; the one for the administrator is in the container log. **Delete old logs:** they may contain parts of directory passwords. Command under [Troubleshooting](#troubleshooting). |

### Versions

Version numbers follow the scheme **YYMMDDNN**: date plus a running number for that
day (`26112001` = first version on 20 Nov 2026). On ghcr.io every image is available
under its number; `latest` is always the newest version.

To decide yourself when a new version arrives, enter the number instead of `latest`
for **both** services, e.g. `ghcr.io/steffenmai-maidigital/crewgate:26112001`. The Monday
patches are only available for the newest version, under `latest` and under its number.

To list the images on your machine:

```bash
docker image ls ghcr.io/steffenmai-maidigital/crewgate
```

### Going back to an older version

Because CrewGate refuses downgrades, going back also needs the database from before
the update.

1. Stop the containers: `docker compose down`
2. Find and restore the backup taken before the update. Its name contains the old
   version and the time, e.g. `backup_v26112001_…`:

   ```bash
   docker run --rm -v crewgate_app-data:/data alpine ls -1t /data/backups
   docker run --rm -v crewgate_app-data:/data alpine sh -c \
     'cp /data/backups/FILE.sqlite /data/database.sqlite && rm -f /data/database.sqlite-wal /data/database.sqlite-shm'
   ```

3. In `docker-compose.yml` enter the old number instead of `latest` for **both**
   services, e.g. `image: ghcr.io/steffenmai-maidigital/crewgate:26112001`.
4. `docker compose up -d`. If the old image is not on your machine, Docker downloads
   it from ghcr.io.

Anything entered since the update is gone afterwards. Older versions no longer get
patches; going back is only a temporary solution.

## Backups

- **Automatic:** every night at 2:30 the `crewgate-scheduler` container
  stores a ZIP with the database, the key `.app_key` and uploads, plus a
  SHA-256 checksum, in `./backups`. They are kept for `BACKUP_KEEP_DAYS` days
  (default 14, at least 4).
- **Right now, in the browser:** as administrator under **Settings →
  Backup → Back up now**. These backups are stored in `./backups/manual` and are
  never deleted automatically.
- **Keep a copy elsewhere:** regularly copy the `backups` folder and
  `docker-compose.yml` to a second device, on Synology e.g. with
  **Hyper Backup**; encrypt the target or share it with administrators only.
- There is no download of the backups in the browser; they stay on the server.

A backup contains `database/database.sqlite` (consistent copy, even while
running), `.app_key` and the folder `uploads/` (logo, product images).

**`.app_key` matters:** it encrypts the service account password and the
two-factor secrets. Every backup contains it so that a restore on new hardware
is complete. Whoever can read a backup can decrypt these details as well – make
the `backups` folder accessible to administrators only. If `APP_KEY` is set in
`docker-compose.yml`, there is no `.app_key` file; then back up the Compose file
as well.

To check a backup:

```bash
cd backups && sudo sha256sum -c FILE.zip.sha256
```

## Restore

Replace `FILE.zip` with the name of the backup (for manual backups:
`manual/FILE.zip`).

```bash
cd crewgate
docker compose stop

sudo docker run --rm -v crewgate_app-data:/data -v crewgate_app-uploads:/uploads \
  -v "$PWD/backups:/backups:ro" alpine sh -c "
  set -e; mkdir /tmp/r && cd /tmp/r && unzip -q /backups/FILE.zip
  rm -f /data/database.sqlite /data/database.sqlite-wal /data/database.sqlite-shm
  cp database/database.sqlite /data/database.sqlite
  if [ -f .app_key ]; then cp .app_key /data/.app_key && chmod 600 /data/.app_key; fi
  if [ -d uploads ]; then cp -r uploads/. /uploads/; fi
  echo restored"

docker compose start
```

CrewGate fixes the file permissions itself on start. With the key from the
backup, the service account password and two-factor sign-ins work again at
once; all users sign in once more. Older backups without `.app_key` restore the
data as well; then enter the service account password again under
**Settings → Sign-in**, and two-factor users need “Reset two-factor” under
**Users**.

**Moving to another server:** set up CrewGate there as described in the
installation guide (same `docker-compose.yml`), start it once and then run the
restore as above. Afterwards check `APP_URL` and – if used – the addresses in
the settings.

## Test system

A test system is a second, separate instance for trying out updates and
for training:

1. Create a folder `crewgate-test` with an empty folder `backups` and copy
   `docker-compose.yml` into it. The different folder name gives it its own volumes.
2. In the copy change: `container_name` to `crewgate-test` and
   `crewgate-test-scheduler`, the port to `"7102:80"`, `TEST_MODE: "true"` and
   `APP_URL` accordingly.
3. Run `docker compose up -d` in the `crewgate-test` folder (Synology: a separate
   project `crewgate-test`).
4. Point outgoing mail to a test address under **Settings** so that no real
   department receives messages.

The test system shows a red **TESTSYSTEM** banner at the top; all exports are
marked too. To test with real data, restore a production backup as described
above – but change the outgoing mail settings first.

Tip: enter a fixed version number in production and `latest` in the test system.
Every new version then runs in the test system first.

## Emergencies

### No administrator can get in

Create an own admin account or set its password anew (emergency access):

```bash
docker exec crewgate php artisan crewgate:admin-password admin
```

The command prints an initial password; a new one must be chosen at sign-in,
running sessions of this account end. If the account is missing, the command
creates it. If the phone with the authenticator app is gone, `--disable-2fa`
also resets the two-factor sign-in of this account:

```bash
docker exec crewgate php artisan crewgate:admin-password admin --disable-2fa
```

If two-factor sign-in is mandatory for administrators, it is set up again after
signing in. Every call is recorded in the audit log.

For directory accounts: the administrators group is set under **Settings**,
otherwise in `AD_GROUP_ADMIN`. Check that the account is a **direct** member of that group
(enter the full DN, e.g. `CN=CrewGate-Admins,OU=Groups,DC=example,DC=local`). Directory messages are in the
Laravel log (see [Troubleshooting](#troubleshooting)).

### A user name is locked

After 10 wrong passwords a user name is locked for 30 minutes. To lift it
immediately:

```bash
docker exec crewgate php artisan cache:clear
```

### Page without styling or "too many redirects"

See [reverse-proxy.md](reverse-proxy.md#common-mistakes).

### Troubleshooting

- Container log: `docker compose logs -f app` (Synology: **Project → Log**)
- Laravel log: `docker exec crewgate sh -c 'tail -n 100 storage/logs/laravel-*.log'`
  (one file per day, kept for 30 days)
- For a detailed error in the browser set `APP_DEBUG: "true"` briefly, restart
  and make **sure** to set it back to `"false"`.
- Delete old logs:

  ```bash
  docker exec crewgate sh -c 'rm -f storage/logs/laravel*.log'
  ```

  This is advisable once after updating from 26101802 or older. Until then the
  beginning of a directory password could end up in the log if the directory was not
  reachable during a sign-in. Delete copies of the volume `crewgate_app-storage` as well.

### Empty installation after switching

Your data is not gone; CrewGate is just using different volumes. The project name
comes from the folder name, which used to be a different one, e.g. `crewgate-main`.
To see the old name:

```bash
docker volume ls | grep app-data
```

Start again with the part before `_app-data` as the project name:

```bash
docker compose down
docker compose -p crewgate-main up -d
```

To make this permanent, add the line `name: crewgate-main` before `services:` in
`docker-compose.yml`. After that `docker compose up -d` is enough again.

### Resetting everything

`FRESH_DB: "1"` in `docker-compose.yml` deletes the database on the next
start. Set it back to `"0"` right away – otherwise it happens on every start.

## Recurring tasks

| When | What |
|---|---|
| monthly | look into the `backups` folder (is there a new backup every night?) and under **Help** |
| before every update | **Backup → Back up now**, read `CHANGELOG.md`, try the update in the test system first |
| yearly | check the groups under **Settings → Permissions** and the members of the roles |

## Useful commands

Each prefixed with `docker exec crewgate`:

| Command | Purpose |
|---|---|
| `php artisan app:upgrade` | run the version check and migrations by hand |
| `php artisan crewgate:admin-password [name] [--disable-2fa]` | emergency access: own admin account with an initial password, optionally without two-factor |
| `php artisan schedule:list` | show scheduled tasks and their next run |
| `php artisan cache:clear` | clear the cache (also lifts login locks) |
| `php artisan ad:sync-groups` | sync roles with the AD groups now |
| `php artisan onboarding:purge` | apply the retention period now |
| `php artisan reminders:send` | send reminders now |
| `php artisan audit:report` | send the audit report now |
| `php artisan audit:verify` | check the hash chain of the log, exit code 1 on error |
| `php artisan demo:seed --fresh` | rebuild demo data (demo mode **only**!) |
