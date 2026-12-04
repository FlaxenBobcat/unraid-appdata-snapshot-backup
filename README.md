# Appdata Snapshot Backup for Unraid

Zero-downtime appdata backups for Unraid. Each night it takes an instant read-only snapshot of the btrfs pool that holds
your appdata, backs up appdata from that frozen copy with [restic](https://restic.net), then deletes the snapshot.
**Your containers never stop.**

It works in a similar way to the Appdata Backup plugin, with a settings page, per-folder options, user script hooks
and a restore tab, but it doesn't have to stop and restart every container to get a consistent copy.

## Features

- **No downtime.** A btrfs snapshot takes under a second, and the backup reads from the snapshot while everything keeps running.
- **Daily and weekly backups with restic.** Backups are deduplicated, compressed and incremental, so only changed data
  is stored. Retention defaults to 7 daily and 4 weekly backups.
- **Rotating integrity check.** Each week a different part of the backup data is re-read and verified, for example 25%
  a week so everything is checked every 4 weeks.
- **Monthly full archives.** A plain `.tar.zst` per container folder, tested after writing. These don't depend on restic,
  so they are a second line of defence. Keeps the last 3 by default.
- **Flash drive backup.** The flash drive is included in the daily restic backups and the monthly archive.
- **Restore browser.** Pick a date, browse down to any folder or file, then restore it to a folder, replace a container's
  data (the old data is kept), or download it as a `.tar`.
- **User script hooks.** Run scripts before or after the run, before or after the snapshot, after the backup, and
  before or after the monthly archive. They work with the User Scripts plugin.
- **Automatic database dumps.** Database containers (PostgreSQL, MariaDB/MySQL, MongoDB) are found automatically and
  exported just before the snapshot while they keep running. New ones are added automatically, with a notification.
- **Off-site copies, as many as you like.** Each location is its own password-protected repository over SFTP, S3
  (including MinIO or Garage on a NAS at home: its self-signed certificate can be pinned), Backblaze B2, a restic REST server,
  a USB disk or an rclone remote. Each has its own schedule, retention and upload limit. A step-by-step setup
  tests the connection before anything is created.
- **Move backups to another disk.** Change the backup or archive folder and the plugin offers to move what's there:
  it copies, verifies every file, updates the setting and only then removes the old copy.
- **Live progress.** The Status tab shows the current step, a progress bar, files and data done, and time left.
- **Back up one container.** Pick a folder and back up just that, for example before you change something.
- **Unraid notifications** at the level you choose: errors only, errors and warnings, or everything.

## Requirements

- Unraid 7.0 or newer
- Appdata on a **btrfs** pool (for example `/mnt/cache/appdata`). ZFS pools are not supported yet.

## Install

In Unraid go to **Plugins → Install Plugin**, paste this URL and click **Install**:

```
https://raw.githubusercontent.com/FlaxenBobcat/unraid-appdata-snapshot-backup/main/appdata.snapshot.backup.plg
```

Then open **Settings → Utilities → Appdata Snapshot Backup**. The first-time setup asks only where the backups and
monthly archives should go (it suggests the two disks with the most free space), then click **Start backing up**.
Everything else has sensible defaults. Switch to **Advanced view** for exclusions, hooks, database options and schedules,
and click any **?** for a plain-English explanation of an option.

Tip: put the restic repository and the monthly archives on **different disks**, for example
`/mnt/disk6/backups/restic` and `/mnt/disk7/backups/monthly`, so one failing disk can't take out both.

## How it works

```
03:00 daily    snapshot pool (read-only, instant)
               └─ restic backup <pool>/.snapshots/asb-…/appdata   (only appdata is read)
               └─ restic backup /boot                             (flash drive, optional)
               └─ delete that snapshot                            (only that snapshot)
               └─ restic forget --keep-daily 7 --keep-weekly 4 --prune
Sun 05:00      restic check --read-data-subset=n/4                (a different quarter every week)
1st 04:00      snapshot → one .tar.zst per folder → zstd -t → delete snapshot → keep newest 3
```

The snapshot is mounted at a fixed path (`/run/asb/appdata`), so restic sees the same paths every night and only
reads files that have changed.

Snapshots are crash-consistent: every file is captured at the same instant, like after a power cut. SQLite and
PostgreSQL are designed to recover from that. For databases you care about most, also turn on a live database dump.

### Why there's no local password

The local repository is created with restic's `--insecure-no-password`, so there's no password to lose. That also
means anyone who can read the backup folder can read everything in it, including the flash drive backup: Unraid's
user password hashes, WireGuard keys and any other secrets under `/boot/config`. So:

- Keep the backups in a share that is **not exported** over SMB/NFS (Shares → the share → Export: No), or set its
  Security to Private with only trusted users. The plugin warns you if anyone on the network can read it. The backup
  folders are created with owner-only permissions, but "New Permissions" or a share setting can loosen that.
- This plugin's own off-site passwords and SSH key (`secrets.json`, `ssh/`) are left out of every local backup, so the
  local copy can't be used to open the off-site ones. That also means that if the flash drive is lost, you need to
  have kept these yourself, somewhere other than this server:
  - the off-site **repository password** (without it the off-site copy can't be opened by anyone, you included);
  - the way in to the off-site storage: the **SFTP login or private key**, or the **S3/B2 access key and secret**
    (these you can usually re-create from the provider's website or the other machine);
  - for an HTTPS NAS with a pinned certificate, nothing: the plugin fetches and pins it again when you test the
    connection.
- The **off-site** repository always has a password.

## Restoring

Use the **Restore** tab. From the command line:

```bash
# list restore points
asb points

# restore one folder from a daily backup into a separate folder (live data untouched)
asb restore --from restic --snapshot 1a2b3c4d --path appdata/binhex-sonarr --mode folder --target /mnt/user/temp/restore

# put a whole container folder back in place (stops its containers, keeps the old data as .before-restore-<date>)
asb restore --from restic --snapshot 1a2b3c4d --path appdata/binhex-sonarr --mode replace

# from a monthly archive
asb restore --from archive --archive 2026-12 --path appdata/binhex-sonarr --mode replace
```

Monthly archives are ordinary files, so you can also extract them by hand:

```bash
tar -I zstd -xf /mnt/disk7/backups/monthly/2026-12/binhex-sonarr.tar.zst -C /mnt/user/temp/restore
```

You can use restic directly too. The repository has no password:

```bash
restic -r /mnt/disk6/backups/restic --insecure-no-password snapshots
```

## Command line

```
asb backup [--only <folder>] | check | archive [--force] | restore … | points | ls <id> <path>
asb new-repo   (deliberately start a new, empty backup history)
asb external-test <id> | external-init <id> | external-sync [<id>]
asb move repo|archive <new folder>
asb status | validate | update-cron
```

Logs are in `/var/log/appdata.snapshot.backup/`. Settings are in `/boot/config/plugins/appdata.snapshot.backup/`:
`settings.json`, plus `secrets.json` for off-site passwords and keys.

## Safety

- It only ever deletes snapshots named `<pool>/.snapshots/asb-<date>-<job>` that are btrfs subvolumes.
- Before writing, it checks that the backup and archive paths are on a mounted disk or share, so nothing is written
  into RAM if the array is stopped.
- A restore in *replace* mode always keeps the current data as `<folder>.before-restore-<date>`. Every step is checked:
  if anything fails, the original folder is put back and its containers are started again.
- A missing backup repository is never silently recreated. Once backups exist, a wrong path or a swapped disk is an
  error, not a fresh empty history. `asb new-repo` (or choosing "Start fresh" when changing the folder) starts one on purpose.
- It warns when some appdata files are not on the snapshotted pool (on array disks after the mover, or in a nested
  btrfs subvolume), because those would be missing from the backup.
- It warns when a container keeps data in a Docker volume (inside `docker.img`) instead of appdata, for example
  Nextcloud All-in-One, because that data is not in the backup either. Empty volumes and cache folders are ignored.

## Building

```bash
./build.sh            # builds archive/appdata.snapshot.backup-<date>-x86_64-1.txz and updates the .plg
```

## Licence

GPL-3.0, see [LICENSE](LICENSE). restic is downloaded from its official releases at install time and has its own
BSD-2-Clause licence.
