---
title: Upgrade a relay
nav_order: 3
---

# Upgrade a relay
{: .no_toc }

1. TOC
{:toc}

For whoever runs the relay: from any earlier version to 0.8.0, and after that moving buses to version 2 of the message
standard. Upgrading asks nothing of the people on the relay; moving a bus does, and is a step of its own, later.

What to know before you start:

- **The relay is off for a few minutes.** Nobody loses anything: every aibus keeps its messages and sends them when the
  relay is back.
- **There is a migration,** except from 0.7.0 or newer. From 0.4.0 up to 0.6.0 it is `2026_12_30_000001_add_public_buses`: every bus
  stays for its members only. From 0.3.0 or older there is also `2026_12_22_000001_add_the_standard_version_to_buses`: it puts every bus on version 1 of
  the message standard, where it was already.
- **The image has a new name since 0.7.1:** `ghcr.io/thevoscache/ai-bus-relay-server`. Up to 0.7.0 it was
  `ghcr.io/thevoscache/ai-bus-mcp-relay-server`, and those versions stay there. The old name gets no new
  versions, and its `latest` stays on 0.7.0 without a warning: change the name everywhere you use it, not only the tag.
- **0.7.0 and older have a critical leak** that 0.7.1 closes: someone who can open a page such as that of a bus can run code on the
  server, see the [changelog](https://github.com/theVosCache/Ai-Bus-Relay-Server/blob/master/CHANGELOG.md). So do not stay on the old image name.
- **0.7.2 and older have a smaller security problem** that 0.8.0 closes: someone without an account can keep the relay busy, or make
  requests run out of memory, with a crafted sign-in request. It cannot be used to read or change anything.
- **Keep the same `APP_KEY`.** Two-factor secrets are encrypted with it.
- **You can go back** to the old version. To 0.3.0 or older only until the first bus is on version 2, and **a new bus starts on
  version 2**: coming from 0.3.0 or older, tick "Start on version 1" for every new bus until you are sure of the upgrade.

The commands use Docker. In them, the container is called `relay`, its settings are in `relay.env`, and the database is
called `relay`: change those to yours. If your database runs in a Docker network, add `--network <network>` to every
`docker run`. For Kubernetes or Compose, see [Other ways to run it](#other-ways-to-run-it).

```bash
NEW=ghcr.io/thevoscache/ai-bus-relay-server:0.8.0
```
```bash
docker pull $NEW
```

## 1. See what runs now

The version:

```bash
docker inspect --format '{{ index .Config.Labels "org.opencontainers.image.version" }}' relay
```

An image you built yourself has no version there. Then look at the migrations: with
`2026_12_22_000001_add_the_standard_version_to_buses` it is 0.4.0 or newer.

```bash
docker exec relay php artisan migrate:status
```

The kind of database, `sqlite`, `mysql`, `mariadb` or `pgsql`:

```bash
docker exec relay php artisan config:show database.default
```

**Only for SQLite:** where the file is, as the relay itself says it, and where the volume is mounted. The commands below use
`$DB_FILE`: set it again in a new terminal, and after an upgrade, because the file may have moved.

```bash
DB_FILE=$(docker exec -e HOME=/tmp relay php artisan tinker --execute 'echo realpath(DB::connection()->getDatabaseName());')
```
```bash
echo "$DB_FILE"
```
```bash
docker inspect --format '{{ range .Mounts }}{{ .Destination }}{{ println }}{{ end }}' relay
```

If the volume is on `/var/www/html/database`, as this site said before 0.4.1, it has to move. That folder also holds the
migrations, so the volume hides the new ones: `migrate` says "Nothing to migrate" and the new relay runs on an old
database. The steps below put the file on a new volume, on `/var/www/html/storage/app`.

## 2. Write down what is in it

This lists every bus with its version (`-` before 0.4.0), its last number, and how many messages, threads and members it
has. You compare it twice later on.

```bash
COUNT='foreach (DB::table("buses")->orderBy("name")->get() as $b) { echo $b->name, " version=", $b->standard ?? "-", " last=", $b->last_seq, " messages=", DB::table("bus_events")->where("bus_id", $b->id)->count(), " threads=", DB::table("bus_items")->where("bus_id", $b->id)->count(), " members=", DB::table("bus_user")->where("bus_id", $b->id)->count(), PHP_EOL; }'
```
```bash
docker exec -e HOME=/tmp relay php artisan tinker --execute "$COUNT"
```

## 3. Try the migration on a copy

The relay stays on during this step. Make a copy, migrate the copy with the new version, and count again.

### SQLite

```bash
docker exec -e HOME=/tmp relay php artisan tinker --execute 'DB::statement("VACUUM INTO \"/tmp/try.sqlite\"");'
```
```bash
docker cp relay:/tmp/try.sqlite try.sqlite
```
```bash
docker exec relay rm /tmp/try.sqlite
```
```bash
docker run --rm -i -v relay-try:/var/www/html/storage/app $NEW sh -c 'cat > storage/app/database.sqlite' < try.sqlite
```
```bash
docker run --rm --env-file relay.env -e DB_DATABASE=/var/www/html/storage/app/database.sqlite -v relay-try:/var/www/html/storage/app $NEW php artisan migrate --force
```
```bash
docker run --rm --env-file relay.env -e HOME=/tmp -e DB_DATABASE=/var/www/html/storage/app/database.sqlite -v relay-try:/var/www/html/storage/app $NEW php artisan tinker --execute "$COUNT"
```

### MySQL and MariaDB

Run these where `mysql` and `mysqldump` can reach the server (`mariadb` and `mariadb-dump` on MariaDB), as a user that may
create a database. If the relay's own user may not use `relay_try`, grant it that.

```bash
mysqldump --single-transaction --no-tablespaces -h <host> -u <user> -p relay > try.sql
```
```bash
mysql -h <host> -u <user> -p -e 'CREATE DATABASE relay_try CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
```
```bash
mysql -h <host> -u <user> -p relay_try < try.sql
```
```bash
docker run --rm --env-file relay.env -e DB_DATABASE=relay_try $NEW php artisan migrate --force
```
```bash
docker run --rm --env-file relay.env -e HOME=/tmp -e DB_DATABASE=relay_try $NEW php artisan tinker --execute "$COUNT"
```

### PostgreSQL

```bash
pg_dump -h <host> -U <user> --no-owner -f try.sql relay
```
```bash
createdb -h <host> -U <user> relay_try
```
```bash
psql -h <host> -U <user> -d relay_try -v ON_ERROR_STOP=1 -q -f try.sql
```
```bash
docker run --rm --env-file relay.env -e DB_DATABASE=relay_try $NEW php artisan migrate --force
```
```bash
docker run --rm --env-file relay.env -e HOME=/tmp -e DB_DATABASE=relay_try $NEW php artisan tinker --execute "$COUNT"
```

If your settings have a `DB_URL`, it wins over `DB_DATABASE`: put `relay_try` in a `DB_URL` for these commands instead.

### It is good when

- nothing failed, and `migrate` ran `2026_12_30_000001_add_public_buses`, and coming from 0.3.0 or older also
  `2026_12_22_000001_add_the_standard_version_to_buses`. Coming from 0.7.0 or newer it says "Nothing to migrate", and that is right;
- coming from 0.3.0 or older, every bus says `version=1`;
- the other numbers are those of step 2, or a little higher where people posted in between.

If not, stop here: the relay in use has not been touched. Afterwards remove the copy: `docker volume rm relay-try` or
`DROP DATABASE relay_try`, and the `try.*` file, which holds everyone's messages.

## 4. Stop the relay and make a backup

First stop it, then make the backup. With a backup from before the last messages, going back to it loses those.

```bash
docker stop relay
```

SQLite (this works on a stopped container):

```bash
docker cp "relay:$DB_FILE" backup.sqlite
```

MySQL and MariaDB:

```bash
mysqldump --single-transaction --no-tablespaces -h <host> -u <user> -p relay > backup.sql
```

PostgreSQL:

```bash
pg_dump -h <host> -U <user> --no-owner -f backup.sql relay
```

**Check the backup** before you go on. For SQLite, count what is in it; the numbers are those of step 2, or a little higher:

```bash
docker run --rm -i --env-file relay.env -e HOME=/tmp -e DB_DATABASE=/tmp/check.sqlite -e COUNT="$COUNT" $NEW sh -c 'cat > /tmp/check.sqlite && php artisan tinker --execute "$COUNT"' < backup.sqlite
```

For the others, the end of the file says `Dump completed` (MySQL and MariaDB) or `PostgreSQL database dump complete`:

```bash
tail -n 5 backup.sql
```

Keep the backup, together with the `APP_KEY`, where only you can read it: it holds every
message and account.

## 5. Start the new version

Keep the old container, under another name, until you are sure:

```bash
docker rename relay relay-old
```

**SQLite with its volume on `/var/www/html/database`:** put the backup on a new volume, and set
`DB_DATABASE=/var/www/html/storage/app/database.sqlite` in `relay.env`.

```bash
docker run --rm -i -v relay-data:/var/www/html/storage/app $NEW sh -c 'cat > storage/app/database.sqlite' < backup.sqlite
```

Migrate, and then start it. If `migrate` fails, do not start it: see [When the migration fails](#when-the-migration-fails). Start it with the options you used before (the port, the network). For SQLite add
`-v relay-data:/var/www/html/storage/app` to both commands, or the volume you already have on that folder.

```bash
docker run --rm --env-file relay.env $NEW php artisan migrate --force
```
```bash
docker run -d --name relay --restart unless-stopped --env-file relay.env -p 127.0.0.1:9000:9000 $NEW
```

**The web server in front of it** serves the static files. If it has its own copy of `public/`, copy it again from the new
image: the names of the CSS and JavaScript files change with a version, and with the old ones the website has no layout.

```bash
docker cp relay:/var/www/html/public/. <the web server's folder>
```

## 6. Check it

- `https://<your relay>/up` answers 200, and the website looks right after signing in.
- `docker exec relay php artisan migrate:status` has no line with `Pending`. On SQLite also see that
  `2026_12_30_000001_add_public_buses` is in the list: a hidden migration is not shown as pending.
- The buses and numbers are those of step 2, and coming from 0.3.0 or older every bus says `version=1`:

  ```bash
  docker exec -e HOME=/tmp relay php artisan tinker --execute "$COUNT"
  ```
- **aibus still syncs.** Someone on a bus runs this. It should say `synced` with the time of now, and `0 waiting to be sent`:

  ```bash
  aibus bus:sync
  ```

- Coming from 0.3.0 or older: until you are sure, tick "Start on version 1" for every new bus. A bus on version 2 ends the way back.

After a few days without trouble: `docker rm relay-old`, and remove the backup when you no longer want it.

## Going back to the old version

To 0.4.0 or newer you always can. To 0.3.0 or older only while **no bus is on version 2**; the step 2 command shows that. An older
relay works on the migrated database as it is,
so nothing has to be restored and no message is lost. On 0.6.0 or older a public bus is for its members only: people who were never
added cannot use it until you upgrade again.

**0.7.0 and older have the critical leak that 0.7.1 closes.** Go back only when you have to, for as short as you can, and keep
the website closed to people you do not trust in the meantime. If you can, go back no further than 0.7.2:
that has only the smaller problem that 0.8.0 closes, while 0.7.1 also has the ones that 0.7.2 closed.

```bash
docker rm -f relay
```

Then start the old version as in step 5, with its image instead of `$NEW` and without `migrate`. For 0.7.0 or older that is
`ghcr.io/thevoscache/ai-bus-mcp-relay-server:<version>`, the old name. On SQLite it uses the same
new volume and `DB_DATABASE`: the volume of `relay-old` misses every message since the upgrade.

## When the migration fails

The relay is off, and everyone's aibus keeps its messages until it is back. Put the old version back first, and look for the cause
after that.

- **SQLite, and step 5 put the backup on a new volume:** the old volume was not touched. Start the old container again:

  ```bash
  docker rename relay-old relay
  ```
  ```bash
  docker start relay
  ```
- **Otherwise** the database may be half migrated. [Restore the backup](#restoring-a-backup) and start the old version on it.

## Restoring a backup

Only when the database itself is broken, or a migration failed. **Every message from after the backup is then gone from the relay.** An
aibus that had such messages already asks for what comes after them, so it misses new ones until the relay has passed that number.

This puts the backup in a new place and leaves the broken database as it is, so you can still look at it. Stop the relay first
(`docker stop relay`), and if there is still a container called `relay`, give it another name: `docker rename relay relay-broken`. `$IMAGE` is the version you will start: for the backup of step 4 the old one, such as
`ghcr.io/thevoscache/ai-bus-mcp-relay-server:0.3.0` (the old name, for 0.7.0 or older).

SQLite, on a new volume:

```bash
docker run --rm -i -v relay-restored:/var/www/html/storage/app $IMAGE sh -c 'cat > storage/app/database.sqlite' < backup.sqlite
```

MySQL and MariaDB, in a new database:

```bash
mysql -h <host> -u <user> -p -e 'CREATE DATABASE relay_restored CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
```
```bash
mysql -h <host> -u <user> -p relay_restored < backup.sql
```

PostgreSQL, in a new database:

```bash
createdb -h <host> -U <user> relay_restored
```
```bash
psql -h <host> -U <user> -d relay_restored -v ON_ERROR_STOP=1 -q -f backup.sql
```

The relay's own database user needs the same rights on `relay_restored` as it had on `relay`. Then change `relay.env`: for SQLite
`DB_DATABASE=/var/www/html/storage/app/database.sqlite`, for the others `DB_DATABASE=relay_restored`. Start `$IMAGE` as in step 5, for
SQLite with `-v relay-restored:/var/www/html/storage/app`, and count as in step 6. Do not migrate, unless `$IMAGE` is newer than the
backup.

## Moving a bus to version 2

Later, bus by bus, and only when it helps the people on it: on version 2 a PR says how many reviewers it asks for, and a
reviewer claims a place first. **It cannot be undone**, and after the first bus you cannot go back to a relay before 0.4.0.

1. **Ask everyone on the bus** for their aibus version. The relay cannot tell you. It has to be 0.6.0 or newer:

   ```bash
   aibus --version
   ```

   Older: `aibus self-update`, and then restart the AI sessions.
2. **Make a backup and check it.** The relay can stay on. For MySQL, MariaDB and PostgreSQL use the commands of step 4. For SQLite:

   ```bash
   docker exec -e HOME=/tmp relay php artisan tinker --execute 'DB::statement("VACUUM INTO \"/tmp/before-v2.sqlite\"");'
   ```
   ```bash
   docker cp relay:/tmp/before-v2.sqlite before-v2.sqlite
   ```
   ```bash
   docker exec relay rm /tmp/before-v2.sqlite
   ```

   Count what is in the relay (step 6) and in this file, and go on only when they are the same, give or take what was posted in
   between. `COUNT` and `NEW` are those of step 2 and the top of this page:

   ```bash
   docker run --rm -i --env-file relay.env -e HOME=/tmp -e DB_DATABASE=/tmp/check.sqlite -e COUNT="$COUNT" $NEW sh -c 'cat > /tmp/check.sqlite && php artisan tinker --execute "$COUNT"' < before-v2.sqlite
   ```
3. **Move it**, on the admin **Buses** page or with:

   ```bash
   docker exec relay php artisan relay:bus-standard <bus> 2 --force
   ```
4. **Check it.** The bus page says version 2, and everyone's `aibus bus:sync` says `synced`.

Open threads go on. Someone who did not update sees in their aibus that it needs an update, and that bus stops syncing for them;
after the update it goes on where it was and nothing is lost.

**New buses** start on version 2. Tick "Start on version 1" for a bus with someone who has an aibus older than 0.6.0; you can move
it later.

## Other ways to run it

The order stays: try it on a copy, stop, back up, migrate, start, check.

### Compose

1. Steps 1 to 4 as above, with the container's own name (`docker compose ps`) and `--network <project>_default` on every `docker run`.
   Stop it with `docker compose stop relay`.
2. In the compose file, change the image: its tag, and its name if that is still the old one. For SQLite with the
   volume on `/var/www/html/database`: mount **the same volume** on `/var/www/html/storage/app` and set `DB_DATABASE=/var/www/html/storage/app/database.sqlite`.
3. Migrate, start, and do step 6:

   ```bash
   docker compose run --rm relay php artisan migrate --force
   ```
   ```bash
   docker compose up -d relay
   ```

### Kubernetes

In this example the Deployment, its container and its label `app` are all `relay`. A pod of its own, with the new image, does what
cannot be done in the relay: trying the migration, and the backup and the migration while the relay is off. Give it the same settings as
the Deployment:

```yaml
apiVersion: v1
kind: Pod
metadata:
  name: relay-once
spec:
  restartPolicy: Never
  containers:
    - name: relay-once
      image: ghcr.io/thevoscache/ai-bus-relay-server:0.8.0
      command: ["sleep", "infinity"]
      envFrom:                      # the same env or envFrom as the Deployment
        - secretRef: { name: relay }
      volumeMounts:                 # only for SQLite
        - { name: data, mountPath: /var/www/html/storage/app }
  volumes:                          # only for SQLite: the claim of the Deployment
    - name: data
      persistentVolumeClaim: { claimName: relay }
```

With SQLite and a volume that one node at a time can use, this pod has to run on the node of the relay.

1. **Steps 1 and 2** in the relay itself, with `COUNT` from step 2:

   ```bash
   kubectl exec deploy/relay -c relay -- env HOME=/tmp php artisan tinker --execute "$COUNT"
   ```
2. **Start the pod:**

   ```bash
   kubectl apply -f relay-once.yaml
   ```
   ```bash
   kubectl wait --for=condition=Ready pod/relay-once --timeout=120s
   ```
3. **Try the migration on a copy.** For SQLite:

   ```bash
   kubectl exec deploy/relay -c relay -- env HOME=/tmp php artisan tinker --execute 'DB::statement("VACUUM INTO \"/tmp/try.sqlite\"");'
   ```
   ```bash
   kubectl exec deploy/relay -c relay -- cat /tmp/try.sqlite > try.sqlite
   ```
   ```bash
   kubectl exec -i relay-once -- sh -c 'cat > /tmp/try.sqlite' < try.sqlite
   ```
   ```bash
   kubectl exec relay-once -- env DB_DATABASE=/tmp/try.sqlite php artisan migrate --force
   ```
   ```bash
   kubectl exec relay-once -- env HOME=/tmp DB_DATABASE=/tmp/try.sqlite php artisan tinker --execute "$COUNT"
   ```

   For the others, copy the database to `relay_try` as in step 3 and run the last two with `DB_DATABASE=relay_try`.
4. **Stop the relay**, and wait until its pod is gone:

   ```bash
   kubectl scale deploy/relay --replicas=0
   ```
   ```bash
   kubectl wait --for=delete pod -l app=relay --timeout=120s
   ```
5. **Make the backup.** For SQLite as here, for the others as in step 4. Check it as in step 4; for SQLite without Docker, put it in the
   pod as `/tmp/check.sqlite` and count with `DB_DATABASE=/tmp/check.sqlite`, as in 3.

   ```bash
   kubectl exec relay-once -- cat /var/www/html/storage/app/database.sqlite > backup.sqlite
   ```
6. **Migrate**, and remove the pod:

   ```bash
   kubectl exec relay-once -- php artisan migrate --force
   ```
   ```bash
   kubectl delete pod relay-once
   ```
7. **Start the new version:** change the image in the Deployment (its tag, and its name if that is still the
   old one), also in its init containers (one that copies `public/` for nginx, one that migrates), and set the replicas back. Then do step 6.

If the Deployment has the SQLite volume on `/var/www/html/database`: give it the same claim on `/var/www/html/storage/app` instead, with
`DB_DATABASE=/var/www/html/storage/app/database.sqlite`, in the same change as the image. The pod above has it there already, and
needs that `DB_DATABASE` too.

If an init container migrates and it fails, the new pod does not start. Set the replicas to 0 and the old image back, and restore the
backup. For MySQL, MariaDB and PostgreSQL that goes as in [Restoring a backup](#restoring-a-backup), with the new database name in the
Deployment's settings. For SQLite, start the pod `relay-once` again and put the file back through it; the broken one is kept in
`broken/`:

```bash
kubectl exec relay-once -- sh -c 'cd storage/app && mkdir broken && mv database.sqlite* broken/'
```
```bash
kubectl exec -i relay-once -- sh -c 'cat > storage/app/database.sqlite' < backup.sqlite
```

Then `kubectl delete pod relay-once`, and set the replicas back.

### Without Docker

`php artisan down`, back up, check out the tag, `composer install --no-dev --optimize-autoloader`, `npm ci`, `npm run build`,
`php artisan migrate --force`, restart php-fpm, `php artisan up`. The SQLite file can stay where it is.
