---
tags:
- Development
---

# Command line (`bin/openmage`)

OpenMage ships a command line tool built on [Symfony Console](https://symfony.com/doc/current/components/console.html).
Its first commands keep the names of [n98-magerun](n98-magerun.md), so deployment scripts can switch with few changes.
The other ones are named as in `bin/magento` of Magento 2 when OpenMage has the same object; [Names in n98-magerun](#names-in-n98-magerun) gives the n98-magerun command of each.

## Usage

From the OpenMage root of a cloned repository:

```bash
bin/openmage list
bin/openmage cache:clean config layout
bin/openmage cache:flush
```

In a project that requires `openmage/magento-lts` with Composer, run it from `vendor/bin`.
The OpenMage root is read from `extra.magento-root-dir` of the project `composer.json`; without it, it is the project root:

```bash
vendor/bin/openmage list
```

The script of the installed package, `vendor/openmage/magento-lts/bin/openmage`, finds the project in the same way.
Both expect the `vendor` directory in the project root; the `--root-dir` option sets the OpenMage root explicitly.

`list` and `help` read the module configuration files only: they work without `app/etc/local.xml` and without database.
The `maintenance:*` commands and `setup:config:generate` only read and write files: they also work without database.
The other commands start the application.
They need an installed OpenMage, with its `app/etc/local.xml`, and a reachable database; `sys:info` also runs before installation.

The commands create cache files as the user who runs them.
With a file cache backend, run them as the web server user, e.g. `sudo -u www-data bin/openmage cache:flush`: the web server may not be able to write files created by another user.

## Available commands

| Command                       | Description                                                                 |
|-------------------------------|-----------------------------------------------------------------------------|
| `cache:clean [type...]`       | Clean the given cache types, or all of them, as "Refresh" does in the admin |
| `cache:flush`                 | Flush the whole cache storage, as "Flush Cache Storage" does in the admin   |
| `cache:list`                  | List the cache types with their status                                      |
| `cache:enable [type...]`      | Enable the given cache types, or all of them                                |
| `cache:disable [type...]`     | Disable and clean the given cache types, or all of them                     |
| `media:cache:clean`           | Clean the product image, JavaScript/CSS and swatch caches of `media`        |
| `setup:config:generate`       | Generate `app/etc/local.xml` with the database connection and the key       |
| `setup:status`                | List the setup resources with their versions and pending updates            |
| `setup:upgrade`               | Apply the pending install, upgrade and data scripts of the modules          |
| `cron:run`                    | Run the scheduled cron jobs, as `cron.php` does                             |
| `cron:list`                   | List the cron jobs with their schedule and model                            |
| `cron:history`                | List the last entries of the cron schedule                                  |
| `cron:job:run [code]`         | Run a cron job now, asks for it when none is given                          |
| `log:clean`                   | Remove the visitor, customer and URL logs older than the configured days    |
| `log:status`                  | List the log tables with their number of rows and their size                |
| `index:list`                  | List the indexes with their status and last runtime                         |
| `index:reindex [code...]`     | Reindex the given indexes, asks for them when none is given                 |
| `index:reindex:all`           | Reindex all indexes                                                         |
| `maintenance:enable`          | Enable the maintenance mode, optionally for all but the given IP addresses  |
| `maintenance:disable`         | Disable the maintenance mode                                                |
| `maintenance:status`          | Print whether the maintenance mode is enabled and the allowed IP addresses  |
| `sys:info [key]`              | Print the version, the paths, the code pools and the entity counts          |
| `admin:user:create`           | Create an admin user                                                        |
| `config:get [path]`           | Print configuration values stored in the database                           |
| `config:set <path> <value>`   | Save a configuration value in the database                                  |
| `completion [shell]`          | Print the shell completion script, a command of Symfony Console             |

`bin/openmage help <command>` lists all the arguments and options of a command.

Every command that starts the application has a `--store` option.
It sets the store the application is started in, `admin` by default, and does not filter what a command reads or writes: the `config:*` commands select a scope with `--scope` and `--scope-id`.
An unknown store code is an error.

### Errors and exit codes

A command that fails writes its error to the error output and exits with a non-zero code: 1 for the errors described on this page.
`setup:status` exits with the code 2 when setup scripts are pending.
The standard output only carries the result, so a script can capture it:

```bash
BASE_URL=$(bin/openmage config:get web/unsecure/base_url --format=json)
```

### Cache

Both commands clean as the admin flush buttons do: the configuration is rebuilt first, the cache is cleaned under the configuration cache save lock, and the configuration cache is saved before the lock is released.
Requests that miss the configuration cache meanwhile wait for it instead of rebuilding it.
`--no-reinit` only cleans.
`--reinit` is accepted and changes nothing, as in n98-magerun.

```bash
bin/openmage cache:clean config layout
bin/openmage cache:flush
```

`cache:list` prints the code, the label and the status of each cache type, and whether it is invalidated, i.e. waits for a refresh; `--format` accepts `table` (default), `json` or `csv`.
`cache:enable` and `cache:disable` save the status of the given types, or of all types when none is given, as the mass actions of the admin cache management do.
`cache:disable` also cleans the entries of the types.
An unknown type is an error, and nothing is changed.

```bash
bin/openmage cache:list
bin/openmage cache:disable block_html
bin/openmage cache:enable
```

`media:cache:clean` removes the files that the store generates in the `media` directory, as the buttons of the admin cache management do: the resized product images, the merged JavaScript and CSS files, and the resized swatch images.
`--images`, `--jscss` and `--swatches` clean one of them only, and can be combined.

```bash
bin/openmage media:cache:clean
bin/openmage media:cache:clean --jscss
```

### Local configuration

`setup:config:generate` writes `app/etc/local.xml` from `app/etc/local.xml.template`, with the values that the installer writes, e.g. to start a container from an image of an installed store:

```bash
bin/openmage setup:config:generate -n --db-host=db --db-name=shop --db-user=shop \
    --db-password="$DB_PASSWORD" --key="$CRYPT_KEY"
```

`--db-host`, `--db-name`, `--db-user` and `--db-password` are asked for when missing, the password with hidden input; with `--no-interaction` (`-n`), the command fails.
The password may be empty.
`--db-prefix` sets the table prefix (none by default), `--session-save` the session storage (`files` by default, or `db`), `--admin-frontname` the path of the admin URL (`admin` by default).
The install date is the current date: OpenMage then counts as installed.

Give `--key` the encryption key of the database: the values encrypted with another key cannot be read.
Without `--key`, a new key is generated, for a new database only.
The database is not checked.

An existing `app/etc/local.xml` is an error, before any question; `--force` overwrites it.

!!! warning
    `--db-password` and `--key` stay in the shell history and are visible in the process list: read them from a protected source, e.g. an environment variable.

### Setup scripts

OpenMage runs the install, upgrade and data scripts of the modules on the first request whose configuration is not in the cache.
`setup:upgrade` runs them from the command line, e.g. in a deployment script, before the store is opened again:

```bash
bin/openmage maintenance:enable
bin/openmage setup:upgrade
bin/openmage maintenance:disable
```

It reloads the module configuration from the files, runs the schema scripts then the data scripts of every pending resource, and cleans the cache.
It prints each upgraded resource with its old and new versions.
It runs even when `global/skip_process_modules_updates` is set in `app/etc/local.xml`.
A failing script stops the command with an error; the resources upgraded before it keep their new version.

`setup:status` compares, for each setup resource, the version of its module in the files with its schema and data versions in the `core_resource` table.
A resource is `pending` when one of them is missing or older, `database newer` when the schema version is newer than the module version.
`--pending` lists the pending resources only; `--format` accepts `table` (default), `json` or `csv`.
It exits with the code 2 when a resource is pending, so that a script can run `setup:upgrade` only when needed:

```bash
bin/openmage setup:status --pending || bin/openmage setup:upgrade
```

```text
+---------------+--------------+----------------+----------------+----------------+---------+
| resource      | module       | version        | schema         | data           | status  |
+---------------+--------------+----------------+----------------+----------------+---------+
| catalog_setup | Mage_Catalog | 1.6.0.0.19.1.8 | 1.6.0.0.19.1.7 | 1.6.0.0.19.1.7 | pending |
+---------------+--------------+----------------+----------------+----------------+---------+
```

### Logs

`log:clean` removes the visitor, customer and URL log entries older than "Save Log, Days" of System > Configuration > Advanced > System > Log Cleaning, as the `log_clean` cron job does, even when the cleaning is disabled there.
`--days` keeps the entries of the given number of days instead, as `shell/log.php clean --days` does.

```bash
bin/openmage log:clean
bin/openmage log:clean --days=30
```

`log:status` lists the log and report tables that grow with the visits, with their number of rows and the size of their data and indexes, as `shell/log.php status` does.
The table format adds a total and prints readable sizes; `--format=json` and `--format=csv` print the sizes in bytes.
For InnoDB tables, the number of rows is an estimate of the database.

```text
+-------------------------------+-------+-----------+------------+
| table                         | rows  | data_size | index_size |
+-------------------------------+-------+-----------+------------+
| log_customer                  | 0     | 16.00 KB  | 16.00 KB   |
| log_visitor                   | 9170  | 1.52 MB   | 0 B        |
| ...                           |       |           |            |
| total                         | 18417 | 2.14 MB   | 368.00 KB  |
+-------------------------------+-------+-----------+------------+
```

### Indexes

`index:list` prints the code, the status and the last runtime of each index; `--format` accepts `table` (default), `json` or `csv`.
`index:reindex` takes index codes separated by commas or spaces:

```bash
bin/openmage index:list
bin/openmage index:list --format=json
bin/openmage index:reindex catalog_product_price,catalog_url
bin/openmage index:reindex:all
```

```text
Started reindex of: catalog_product_price
Successfully re-indexed catalog_product_price (Runtime: 00:00:01)
Started reindex of: catalog_url
Successfully re-indexed catalog_url (Runtime: 00:00:01)
```

Without code, `index:reindex` lists the indexes and asks for their numbers or codes, e.g. `1,tag_summary`.
With `--no-interaction` (`-n`), it fails and prints the known codes instead.

An unknown code stops `index:reindex` before any reindex.
`index:reindex` and `index:reindex:all` write their progress to the standard output.
When an index fails or is locked, its error goes to the error output, the next indexes still run, and the command exits with the code 1.
Each index runs after the indexes it depends on, once each, even when they are not given, e.g. `cataloginventory_stock` before `catalog_product_price`.
An index whose dependency failed is not run and counts as failed.

### Maintenance mode

`maintenance:enable` creates `maintenance.flag` in the OpenMage root: `index.php` then answers every request with the 503 page.
`--ip` gives the IP addresses that still reach the store, written to `maintenance.ip`; it replaces the addresses already there.
Without `--ip`, `maintenance.ip` is kept as it is; `--ip=none` removes it.
`maintenance:disable` removes `maintenance.flag` and keeps `maintenance.ip` for the next maintenance.

```bash
bin/openmage maintenance:enable --ip=203.0.113.10 --ip=203.0.113.11
bin/openmage maintenance:status
bin/openmage maintenance:disable
```

```text
Maintenance mode is enabled.
Allowed IP addresses: 203.0.113.10, 203.0.113.11
```

An invalid IP address is an error, and nothing is changed.
Enabling or disabling the mode twice is not an error.
`index.php` reads the visitor IP address with the `remote_addr_headers` of `app/etc/local.xml`, behind a proxy too.

### Cron

`cron:run` runs the cron jobs in place of `cron.php`, e.g. in the `crontab` of the web server user:

```text
* * * * * /var/www/openmage/bin/openmage cron:run
```

It dispatches the `always` then the `default` events of the `crontab` area in its own process, as `cron.php` does when `shell_exec()` is disabled.
`always` runs the jobs scheduled as `always`; `default` runs the pending jobs that are due, then schedules the next ones and cleans the history.
`--mode=always` or `--mode=default` runs one of them only, e.g. in two `crontab` lines.
A mode still running in another process is skipped, as `cron.sh` does.
A failing job does not stop the other ones and does not change the exit code: `cron:history` lists the errors.

`cron:list` prints the code, the schedule and the model of each job; `--format` accepts `table` (default), `json` or `csv`.
The schedule is the configuration value at `<config_path>` when it is set, `<cron_expr>` otherwise.

`cron:history` prints the last rows of the `cron_schedule` table, the most recently scheduled first, with their dates in UTC.
`--job` and `--status` (`pending`, `running`, `success`, `missed` or `error`) filter them, `--limit` sets their number (50 by default).
The `json` and `csv` formats add the error messages.

```bash
bin/openmage cron:list
bin/openmage cron:history --status=error --format=json
bin/openmage cron:job:run core_email_queue_send_all
```

`cron:job:run` runs a job at once, whatever its schedule, and records the run in `cron_schedule`.
Without code, it lists the jobs and asks for a number or a code; with `--no-interaction` (`-n`), it fails.
It exits with an error when the job fails, and writes the error message.

`cron:run` and `cron:job:run` build the store URLs with `index.php`, as `cron.php` does, not with the name of `bin/openmage`.

### System information

`sys:info` prints the OpenMage and Magento versions, the edition, the paths, the cache backend and the code pools.
Once OpenMage is installed, it also prints the install date and the number of attributes, customers, categories and products.
The row names are in snake case, e.g. `magento_version` or `cache_backend`.

```bash
bin/openmage sys:info
bin/openmage sys:info --format=json
bin/openmage sys:info version
bin/openmage sys:info cache_backend
```

`--format` accepts `table` (default), `json` or `csv`.
With a key, `sys:info` prints the raw value of that row only and ignores `--format`; keys are case-insensitive.
The encryption key is never printed.

### Admin users

`admin:user:create` takes the user name, email, password, first name, last name and, optionally, the name of an existing role (`Administrators` by default).
It asks for the missing arguments; the password is asked with hidden input and confirmed:

```bash
bin/openmage admin:user:create
bin/openmage admin:user:create jdoe jdoe@example.com
```

The user is checked with the same rules as the admin user form, e.g. the minimum password length of the admin configuration.
The command prints each error and exits with an error when the user is invalid or the role does not exist.
The user and its role are saved in one transaction: either both are created, or none.

!!! warning
    A password given as argument stays in the shell history and is visible in the process list.
    Give it as argument only in scripts that read it from a protected source, e.g. an environment variable:
    `bin/openmage admin:user:create -n jdoe jdoe@example.com "$ADMIN_PASSWORD" John Doe`.

### Configuration

`config:get` lists the values of the `core_config_data` table, every scope included.
The default values of the `config.xml` files are not listed.
Without path, every value is listed.
The path may contain `*` wildcards, and a trailing `/` lists the children: `config:get web/` is the same as `config:get 'web/*'`.

```bash
bin/openmage config:get web/
bin/openmage config:get web/unsecure/base_url --format=json
bin/openmage config:get 'payment/*/active' --scope=websites --scope-id=base
```

```text
+-----------------------+---------+----------+---------------------------+
| path                  | scope   | scope_id | value                     |
+-----------------------+---------+----------+---------------------------+
| web/secure/base_url   | default | 0        | http://openmage-cli.test/ |
| web/seo/use_rewrites  | default | 0        | 1                         |
| web/unsecure/base_url | default | 0        | http://openmage-cli.test/ |
+-----------------------+---------+----------+---------------------------+
```

`--scope` (`default`, `websites` or `stores`) and `--scope-id` (an ID, or a website or store code together with `--scope`) filter the values.
`--format` accepts `table` (default), `json` or `csv`; the keys are `path`, `scope`, `scope_id` and `value`.
`--update-script` prints the values as `setConfigData()` calls for a setup script, `--magerun-script` as `config:set` command lines.

When no value matches, `config:get` still exits with the code 0 and its standard output is empty: `[]` in JSON, nothing in CSV and with the script options.
The table format writes a notice to the error output.
An invalid scope, an unknown website or store code and an unknown format are errors.

`--decrypt` decrypts the values that have the form of an encrypted value: base64 text of whole 8-byte cipher blocks, whose decryption with the key of `app/etc/local.xml` gives printable text.
The other values are printed as they are stored.
The check reads the value, not the field: a value encrypted with another key is printed encrypted, without notice.
With `--decrypt`, `--magerun-script` adds `--encrypt` to the lines of the decrypted values, so that replaying them encrypts the values again.

`config:set` writes the value in `core_config_data` for the `default` scope, or for the scope given by `--scope` and `--scope-id`.
It then rebuilds the configuration as the admin does after saving; `--no-reinit` skips it when several values are set in a row.
The value `NULL` stores a null value, unless `--no-null` is given.

```bash
bin/openmage config:set design/head/default_title "My shop" --scope=stores --scope-id=default
bin/openmage config:set web/unsecure/base_url https://shop.test/ --validate
bin/openmage config:set carriers/dhl/password "$DHL_PASSWORD" --encrypt
```

The path needs at least three non-empty segments, as in `section/group/field`; `--force` does not lift this check.
The website or store of `--scope-id` must exist, and the admin website and store of the `websites` and `stores` scopes (ID 0 or code `admin`) are refused.
`--force` allows the admin website and store, and a numeric ID of a website or store that does not exist.
The two-character sequences `\n` and `\r` of the value are converted to line breaks, and cannot be escaped.

With `--validate`, the backend model declared by the field in `system.xml` checks and transforms the value, as the admin configuration does: validation, encryption of protected fields, cron expressions.
The admin events `admin_system_config_section_save_after` and `admin_system_config_changed_section_<section>` are dispatched.
`--validate` fails, and saves nothing, when the path is not a field of `system.xml`, and for a field that `system.xml` saves under another path (`config_path`): the message gives that path, to set without `--validate`.
Fields uploading a file cannot be saved with `--validate`: their backend model only takes a value from an uploaded file.
A new custom admin path does not end the command: the redirection of the admin to the new URL is skipped.

The command prints the path and the saved value, or `(encrypted)` in place of a value encrypted by `--encrypt` or by the backend model.

!!! warning
    Values are stored as given: `config:set` without `--validate` does not encrypt a password field.
    Give `--encrypt` to encrypt it with the key of `app/etc/local.xml`, or `--validate` when the field's backend model encrypts it; the command refuses both together on such a field.
    A secret given as value stays in the shell history and is visible in the process list, as the password of `admin:user:create`: read it from a protected source.
    `config:get --decrypt` prints the secrets in plain text, and so do the scripts of `--decrypt --magerun-script` and `--decrypt --update-script`: do not keep them in a log or a repository.
    Without `--decrypt`, these scripts keep the encrypted values, which only an installation with the same key can read.

### Differences from n98-magerun

The commands keep the names and arguments of n98-magerun, with these differences:

- Errors are written to the error output; n98-magerun writes most of them to the standard output.
- `--format` accepts `table`, `json` and `csv`, not `xml`.
- The messages of `cache:clean`, `cache:flush` and `admin:user:create` are worded differently.
- `cache:clean` and `cache:flush` start the application with the existing configuration cache; n98-magerun starts it without the cache.
- `cache:flush` exits with an error when the cache storage cannot be flushed.
- `sys:info` names its rows in snake case, e.g. `cache_backend` for `Cache Backend`, and never prints the encryption key.
- `sys:info version` prints the OpenMage version only, e.g. `20.19.1`, and a `magento_version` row is added.
- `admin:user:create` checks the user with the rules of the admin user form, and saves the user and its role in one transaction.
- `admin:user:create` gives the `Administrators` role by default; it no longer creates a `Development` role.
- `config:get` names its keys `path`, `scope`, `scope_id` and `value`, for `Path`, `Scope`, `Scope-ID` and `Value`.
- `config:get` exits with the code 0 when no value matches; n98-magerun exits with an error.
- In `config:get`, `_` and `%` in the path are no longer SQL wildcards, and `--scope-id=0` filters the values of ID 0.
- `config:get --decrypt` only decrypts the values that have the form of an encrypted value, and adds `--encrypt` to their `--magerun-script` lines.
- `--magerun-script` of `config:get` adds `--force` to the commands for the ID 0 of the `websites` and `stores` scopes.
- `config:set` refuses a path of less than three segments, and checks that the website or store of a numeric `--scope-id` exists.
- `config:set` rebuilds the configuration after saving, and adds the `--validate` and `--no-reinit` options.
- `index:reindex` and `index:reindex:all` print the dependencies they reindex, and do not run an index whose dependency failed.
- `setup:config:generate` takes options, not the positional arguments of `local-config:generate`, and overwrites an existing `local.xml` with `--force`.

### Names in n98-magerun

| `bin/openmage`          | n98-magerun                                          |
|-------------------------|------------------------------------------------------|
| `cron:run`              | none, `cron.php` or `cron.sh`                        |
| `cron:list`             | `sys:cron:list`                                      |
| `cron:history`          | `sys:cron:history`                                   |
| `cron:job:run`          | `sys:cron:run`                                       |
| `log:clean`             | none, `shell/log.php clean`                          |
| `log:status`            | none, `shell/log.php status`                         |
| `maintenance:enable`    | `sys:maintenance --on`                               |
| `maintenance:disable`   | `sys:maintenance --off`                              |
| `maintenance:status`    | none                                                 |
| `media:cache:clean`     | `media:cache:image:clear`, `media:cache:jscss:clear` |
| `setup:config:generate` | `local-config:generate`                              |
| `setup:status`          | `sys:setup:compare-versions`                         |
| `setup:upgrade`         | `sys:setup:run`                                      |

The commands not listed here have the same name in both tools.

## Declare a command in a module

A module declares its commands in its `etc/config.xml`, one node per command under `global/console/commands`.
The node name is the key of the declaration, `name` is the command name and `class` the command class:

```xml
<config>
    <global>
        <console>
            <commands>
                <vendor_sample_hello>
                    <name>sample:hello</name>
                    <class>Vendor\Sample\Console\HelloCommand</class>
                </vendor_sample_hello>
            </commands>
        </console>
    </global>
</config>
```

The class must extend `Symfony\Component\Console\Command\Command`.
Namespaced classes are not loaded by the OpenMage autoloader: declare them in the `autoload` section of the module's `composer.json`.
Extend `OpenMage\Console\Command\AbstractCommand` when the command needs the application: it starts `Mage::app()` before `execute()` and adds the `--store` option.

```php
<?php

declare(strict_types=1);

namespace Vendor\Sample\Console;

use Mage;
use OpenMage\Console\Command\AbstractCommand;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'sample:hello', description: 'Print the default store name')]
final class HelloCommand extends AbstractCommand
{
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln(Mage::app()->getDefaultStoreView()->getName());

        return Command::SUCCESS;
    }
}
```

Commands are instantiated only when they run or are listed.
A declaration whose class cannot be found is reported on the error output, and the other commands stay available.
Two declarations with different keys and the same `name` are reported on the error output too: the last one wins.

### Replace or disable a command

Another module replaces a command by declaring its key again with another class, or disables it with `disabled`:

```xml
<console>
    <commands>
        <cache_clean>
            <class>Vendor\Sample\Console\CleanCommand</class>
        </cache_clean>
        <cache_flush>
            <disabled>1</disabled>
        </cache_flush>
    </commands>
</console>
```

The module must depend on the module that declares the command (here `Mage_Core`) in its `app/etc/modules` file, so that its configuration is merged afterwards.
