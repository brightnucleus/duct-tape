# Move GeoLite2 Country updates out of Composer

**19 December 2026** · [L2](https://github.com/brightnucleus/duct-tape/issues/25) · [E4](https://github.com/brightnucleus/duct-tape/issues/5)

**[D9 · Maintainer recommendation](decisions.md#d9--separate-geolite-updates-from-composer).**
Retire the Composer updater and migrate callers to an external MMDB path.
Use MaxMind’s [GeoIP Update](https://dev.maxmind.com/geoip/updating-databases/)
on a schedule and give the application a read-only path to the MMDB file.
Keep existing tags available. No package release, archival or Packagist
change is proposed as part of this assessment.

## Why migrate

| Option | Assessment |
| --- | --- |
| O1 · Official updater and a configured path | Selected. The deployment controls credentials, file permissions, update frequency and retention. PHP can keep using the [GeoIP2 reader](https://github.com/maxmind/GeoIP2-php). Composer needs no account or database. |
| O2 · Keep a path helper | A separate library could preserve the two return shapes. It still needs an external updater and a migration from the fixed vendor path. Revisit if an identified consumer needs the class. Removing installation hooks and raising PHP would require a breaking minor under [D3](decisions.md#d3--preserve-compatibility-and-release-deliberately). |
| O3 · Maintain a Composer updater | Requires the full Composer 2 plugin lifecycle, consent, authenticated downloads, redirects, validation and recovery. Install events cannot keep a deployed database current. An independent schedule would still be needed. |

The default branch matches [GeoLite2 Country v0.2.3](https://github.com/brightnucleus/geolite2-country/tree/b1a0283f724de01fcf9a68a358a1be59ba03c9b8),
the latest tag. The PHP constraint is
`>=5.4`, but `composer-plugin-api:^1` blocks Composer 2.11.4 before
activation. There is no package test suite. Neither the [catalog](../catalog/repositories.json)
nor [Packagist](https://packagist.org/packages/brightnucleus/geolite2-country/dependents)
listed a dependent. Private consumers can still exist.

[PR #5](https://github.com/brightnucleus/geolite2-country/pull/5) by kozie
addresses archive handling and SHA-256. It still requires API 1, reads a key
from the root manifest and can print it in the download URL. Both versions
remove the live file before renaming its replacement. A matching archive
digest alone can also yield a success message in the patch when extraction
finds no database. Keep those failure cases in review. See the [triage
record](../catalog/triage.json) for the three proposed upstream dispositions.

The [DB1 LITE suggestion](https://github.com/brightnucleus/duct-tape/issues/25#issuecomment-7859107297)
is a separate provider migration. [IP2Location](https://lite.ip2location.com/database/db1-ip-country)
offers BIN and MMDB. Its [terms](https://lite.ip2location.com/terms-of-use)
expressly exclude DB1 in all formats from the general LITE agreement and
specify [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/).
Review attribution and share-alike duties. BIN changes the reader and result
shape. Verify MMDB type, fields, coverage and missing-address behavior before
assuming compatibility. Neither product was downloaded.

## Operational requirements

Review the [GeoLite EULA](https://www.maxmind.com/en/geolite/eula) dated
12 February 2026 and the operator’s actual agreement before deployment.

- **R1 · Rights.** Sections 1 and 3 incorporate CC BY-SA 4.0 and other terms.
  The EULA controls conflicts subject to section 7. Preserve notices and
  attribute MaxMind. Its example reads “This product includes GeoLite Data
  created by MaxMind, available from https://www.maxmind.com.”
  Review section 6 before any disclosure, including consent where required,
  downstream obligations and [commercial licensing](https://www.maxmind.com/en/commercial-geolite-license).
  Keep production data out of Git, Composer archives and CI artifacts.
- **R2 · Use.** Protect the data and follow the incident and personal data
  provisions. Sections 4–5 prohibit FCRA uses and locating specific
  households, people or street addresses.
- **R3 · Retention.** Adopt updates promptly. Under section 6, stop using
  and destroy old versions within **30 days of the replacement’s release**.
  Include staging, rollback copies, caches and backups. On termination
  stop using and destroy all covered data immediately. Disable lookups if
  the remaining copy may no longer be used.

## Migrate a caller

**A1 · Provision the database first.** Use the [operator’s MaxMind account](https://dev.maxmind.com/geoip/geolite2-free-geolocation-data/)
and a protected, updater-only `GeoIP.conf` outside the checkout. Set
`AccountID`, `LicenseKey` and `EditionIDs GeoLite2-Country`. Keep credentials
and signed URLs out of commands, manifests, test inputs and logs. Allow
HTTPS to MaxMind and its documented R2 redirect host. Schedule a daily
check independent of deployment. [GeoLite Country normally updates on
Tuesdays and Fridays](https://support.maxmind.com/knowledge-base/articles/download-and-update-maxmind-databases).
Checks do not count against the 30 direct downloads per 24 hours for a
GeoLite account.

**A2 · Validate before switching.** Serialize the entire job. Use a private
staging directory on the live file system. Seed it with a copy of the
current permitted MMDB if available so unchanged checks skip the download.
Run `geoipupdate -f /etc/GeoIP.conf -d /var/lib/GeoIP/stage` with that
directory already present. The [v8 writer](https://github.com/maxmind/geoipupdate/blob/07618e0e7cacbe7aaebbc26cafb54c2a9f2f3bc3/internal/geoipupdate/database/local_file_writer.go)
compares the extracted file with the service’s MD5 value before renaming.
It does not check the edition or whether the application can read it.

Require a successful exit, a readable `GeoLite2-Country.mmdb`, the expected
`databaseType`, a current `buildEpoch` and successful application lookups.
Use deployment-specific checks, since test addresses below are meaningful
only in the fixtures. Set ownership and read permissions, then atomically
rename the validated file over the live path on the same filesystem.
Reopen long-lived readers. Alert on failures or stale data and discard
failed staging copies. Keep the existing file only within R3.

**A3 · Replace the path dependency.** Set an application-owned variable such
as `GEOLITE2_COUNTRY_PATH=/var/lib/GeoIP/GeoLite2-Country.mmdb`. Replace
[Database::getLocation()](https://github.com/brightnucleus/geolite2-country/blob/b1a0283f724de01fcf9a68a358a1be59ba03c9b8/src/Database.php)
with the absolute path. Callers of `getLocation(true)` used the keys
`folder` and `file`, despite the old docblock saying `filename`.

```php
$path = getenv('GEOLITE2_COUNTRY_PATH');
if (!$path || !str_starts_with($path, '/') || !is_file($path) || !is_readable($path)) {
    throw new RuntimeException('GeoLite2 Country is unavailable.');
}
$parts = ['folder' => dirname($path), 'file' => basename($path)];
$reader = new GeoIp2\Database\Reader($path);
try {
    $record = $reader->country($ip);
} finally {
    $reader->close();
}
```

This example assumes a Unix host, the Composer autoloader and an input
`$ip`. Keep returning the country model where callers expect it. Handle
`AddressNotFoundException` separately from invalid input, unreadable files
and corrupt data. Existing reader users should keep a compatible major
and check their model usage before changing it.

**A4 · Remove the plugin in a test deployment.** For a direct dependency,
run the following from the application. On PHP 8.0 use `^2.13`. On PHP
8.1+ the example uses `^3.5`. Omit the require step if the project already
declares a compatible reader. Check transitive users with
`composer why brightnucleus/geolite2-country` first.

```sh
composer remove brightnucleus/geolite2-country --no-update
composer require 'geoip2/geoip2:^3.5' --no-update
composer update brightnucleus/geolite2-country geoip2/geoip2 --with-dependencies
composer check-platform-reqs
```

Remove obsolete hook and plugin permissions. Review the lock diff and
test a clean install without updater configuration. Check all readers
before cutting over. To roll back, restore the previous application and
lock with a currently permitted database at its expected path. Preserve
a tested deployment for this purpose. A fresh Composer 2 install cannot
rebuild v0.2.3. Never restore an expired database.

## Rehearse the migration

Run from Duct Tape on Linux x86-64 with Composer 2 and PHP 8.0+ CLI
including Phar and zlib. Setup downloads the official [v8.0.0 executable](https://github.com/maxmind/geoipupdate/releases/tag/v8.0.0)
and two revisions of the [generated test database](https://github.com/maxmind/MaxMind-DB/tree/a8e055abd49b91043f32f2494c39ebfbf0b54d08/test-data).
The [fixture](../tests/fixtures/geolite2-country.php) checks their hashes,
builds synthetic archives and serves the updater on loopback. It replaces
the child environment and generates a temporary dummy configuration.
No MaxMind account or production data is needed.

```sh
(
    set -eu
    testfile="$PWD/tests/fixtures/geolite2-country.php"
    work=$(mktemp -d)
    trap 'rm -rf "$work"' EXIT
    cd "$work"
    curl -fsSL https://github.com/maxmind/geoipupdate/releases/download/v8.0.0/geoipupdate_8.0.0_linux_amd64.tar.gz -o updater.tar.gz
    echo '941eb4dd8c1eafb6ee1d56ccd5f4c62ffbdaca5f65a9f9cadc4008c8d805f2a2  updater.tar.gz' | sha256sum -c -
    tar -xzf updater.tar.gz
    base=https://raw.githubusercontent.com/maxmind/MaxMind-DB
    curl -fsSL "$base/000a8df991543651637fd9c16b7a7f8480370514/test-data/GeoLite2-Country-Test.mmdb" -o before.mmdb
    curl -fsSL "$base/a8e055abd49b91043f32f2494c39ebfbf0b54d08/test-data/GeoLite2-Country-Test.mmdb" -o after.mmdb
    reader=$(php -r 'echo PHP_VERSION_ID < 80100 ? "^2.13" : "^3.5";')
    composer require --no-interaction "geoip2/geoip2:$reader"
    composer check-platform-reqs
    php -d error_reporting=-1 "$testfile" "$work/geoipupdate_8.0.0_linux_amd64/geoipupdate"
)
```

Expect seven `ok` lines. Each case checks the live bytes, IPv4, IPv6 and
an absent address. Missing configuration, a bad checksum, an archive
without an MMDB and an interrupted transfer must fail in the updater.
An unreadable MMDB with a matching checksum passes the updater and must
fail in the reader. A valid update switches files. An unchanged database
requires only a metadata check.

| Verification on 19 December 2026 | Result |
| --- | --- |
| F1 · Fresh Composer 2.11.4 consumers | Install, update, platform checks, audit and offline reinstall from cache passed on PHP 8.0–8.6. PHP 8.0 selected `geoip2/geoip2` v2.13.0. PHP 8.1–8.6 selected v3.5.0. All selected `maxmind-db/reader` v1.15.0. |
| F2 · Isolated updater | All seven cases passed on each PHP version with external networking disabled. Both lowest-dependency runs passed too, with reader v1.8.0 on PHP 8.0 and v1.15.0 on 8.1. No test credential appeared in verbose output. |
| F3 · Existing locks | On PHP 8.0 and 8.6 we seeded v0.2.3 in disposable projects with plugins and scripts off and the plugin API check bypassed only for setup. Both legacy path shapes matched. Ordinary Composer 2 then skipped the incompatible plugin and removed it offline without overrides. The external test database remained readable. |

These runs exercise the updater protocol and PHP consumer. They do not
establish real account access, redirects, production data quality or a
specific operator’s license rights.
