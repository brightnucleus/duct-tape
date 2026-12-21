# Bright Nucleus development decisions

[Current work](../STATUS.md) · [Roadmap](https://github.com/brightnucleus/duct-tape/issues/1) · [Support catalog](../catalog/support.json) · [Release proposals](../catalog/releases.json)

When a decision changes, date the change, explain why and identify the
earlier guidance it replaces. Keep candidate versions and test results
with the relevant work item.

## D1 · Keep package development independent

**18 December 2026** · [Workspace epic](https://github.com/brightnucleus/duct-tape/issues/2)

Use Duct Tape for the workspace CLI, skills, shared rules, cross-package
fixtures and benchmarks. Use [brightnucleus/.github](https://github.com/brightnucleus/.github)
for reusable Actions and community defaults. Each package owns its API,
regression tests, workflow callers, Git history and releases.

We borrowed selective clones and local Composer paths from
[wp-cli-dev](https://github.com/wp-cli/wp-cli-dev/tree/284cddc676e69ae0a1ada54bf3b9000c66409843).
Bright Nucleus packages install independently. A shared vendor directory
could hide missing requirements and incompatible versions. Compare isolated
installs and verify the loaded class paths.

## D2 · Separate current PHP support from the next release

**19 December 2026** · [W1 policy](https://github.com/brightnucleus/duct-tape/issues/6) · [Release planning](https://github.com/brightnucleus/duct-tape/issues/9)

The original plan kept every declared minimum and reviewed missing ones
individually. That still describes how we assess existing versions. For
the **next release** of a package with a previous stable tag, require
**PHP 8.0 or higher** and retain any stricter minimum. Review first releases individually.
This gives maintained packages a common test baseline without rewriting
what existing consumers can install.

Test maintained packages from their minimum through PHP 8.6, including
lowest dependencies at the minimum. Recheck the [PHP support calendar](https://www.php.net/supported-versions.php)
on refresh. A missing manifest requirement remains unknown. Compare
`source.require.php` with `policy.nextReleasePhp` in `bin/duct-tape inventory <name>`.

## D3 · Preserve compatibility and release deliberately

**18–19 December 2026** · [Roadmap](https://github.com/brightnucleus/duct-tape/issues/1) · [Release procedure](../README.md#plan-independent-releases)

Compare the last tag's public and protected APIs, accepted inputs, effective
requirements and consumer behavior. Group changes into semantically versioned
releases. Dropping PHP support is breaking. Use a new minor before 1.0 or a
major from 1.0 onward. Keep older releases available and test the migration
path. D2 replaced the earlier patch proposals for Custom Content and Injector
with new minor versions.

Work may land on `main` or `master`. A push, a closed issue or a successful
`--local` simulation does not authorize publication. **Create no tags or
releases without explicit approval.** Verify the exact commit, tag and
Packagist reference before relying on a published dependency.

## D4 · Default new libraries to PHP 8.3

**18 December 2026** · [W5 generator](https://github.com/brightnucleus/duct-tape/issues/10)

Suggest PHP 8.3 and let authors override it. The generator itself requires
PHP 8.1. The generated library's runtime constraint determines its test
tools. Run the shared quality tools separately so their PHP requirements
do not raise the library's minimum.

**21 December 2026 · W5.** Creation runs lint and PHPUnit on the selected
CLI. Generated libraries run the full profile separately on PHP 8.6 so
Composer can install even the highest supported minimum. Keep both
dependency jobs for an 8.6 minimum. Omit only the optional coverage job
there until stable Xdebug supports that PHP version.

The maintainer approved a public [Example Library](https://github.com/brightnucleus/example-library)
to exercise the generated workflows and live inventory discovery. Classify
it as an experimental test consumer so it can also verify changes to
Config without making a support commitment. No release is planned.
Publication remains separate under [D3](#d3--preserve-compatibility-and-release-deliberately).

Refresh the example [on each push to Boilerplate](../README.md#refresh-example-library).
Keep the original creation date and year so only changes to the generated
files create commits. GitHub's built-in token is scoped to the calling
repository. Give the update job a deploy key for the example alone and
run all Composer scripts in a separate read-only job. Preserve the example's
history and stop for review if someone edits it independently.

## D5 · Review maintenance status before scheduling releases

**18 December 2026** · [Support categories](../README.md#support-policy) · [E4](https://github.com/brightnucleus/duct-tape/issues/5)

Treat Config-52, PHP Releases and PHPFeature as one legacy family. Keep
unfinished packages experimental until a real consumer establishes the
need. Review external data sources, licensing and service contracts before
committing to support. The PHP floor alone neither schedules a release
nor retires a package.

## D6 · Keep WordPress support independent of PHP

**18 December 2026** · [Quality pilot](https://github.com/brightnucleus/duct-tape/issues/12) · [P4](https://github.com/brightnucleus/duct-tape/issues/18)

The Dependencies setting of 8.0 came from a PHP update and used a retired
WPCS key. Its WordPress minimum remains **unconfirmed** pending package
review. Shortcodes' 6.0 target belongs to that package. The WordPress
6.0.19 and 7.2 test runs establish evidence for those combinations only.

## D7 · Coordinate upgrades for native Keys serialization

**19 December 2026** · [P9](https://github.com/brightnucleus/duct-tape/issues/23) · [Compatibility policy](#d3--preserve-compatibility-and-release-deliberately)

For the proposed Keys 0.2.0, read legacy PHP `C:` records and write the
modern `O:` format. Keep `Serializable` for old records and delegate to
custom payload hooks. Preserve JSON, string casts,
direct payloads and subclass overrides. PHP 8.1 deprecated relying on
`Serializable` alone. Keys v0.1.2 cannot read the new native records,
including keys nested in other serialized data.

Keep `^0.1` until every reader can upgrade. Review transitive updates
through Options Store. Back up persistent data, pause writes, drain old
workers and deploy compatible readers everywhere before resuming writes.
Old records can be read in place. To roll back after new writes, keep a
compatible reader or restore compatible data and reconcile later writes.
Rebuild disposable caches. Reverting code alone is unsafe.

**21 December 2026** · The [Keys review](keys-release.md#native-records)
found that separately serializing an object or array lost references
shared with the enclosing record. When both payload hooks are inherited
from `Key`, keep that data in the native graph. Preserve the format of
overridden hooks. Check custom string payloads for shared objects before
rollout and use paired magic methods where identity must be preserved.

## D8 · Use CLDR names and keep legacy Country Codes inputs

**19 December 2026** · [L1](https://github.com/brightnucleus/duct-tape/issues/24) · [Rehearsal](../README.md#rehearse-country-codes)

For the proposed 0.4.0, use [Unicode CLDR 49](https://github.com/unicode-org/cldr-json/tree/a4b67247b446fd51b475991017a2481911210c60)
for all 249 ISO outputs. The maintainer chose this policy after comparing
every row of the [CSV at the v0.3.2 release date](https://github.com/maxmind/dev-site/blob/5dcc831d9c104701c58a33efd6c2d4661ba43bd8/static/csv-files/codes/iso3166.csv).
Of those 249 labels, 200 match. Keep the 49 other spellings as exact
input aliases. Preserve the five MaxMind-specific codes `A1`, `A2`, `AP`,
`EU` and `O1` in both directions. That gives 254 codes and 303 names.
Use literal keys because Config splits periods and slashes. Consumers
that store names should check all readers before writing new labels.

Use a bundled map and a maintainer-only offline build. Both public
download URLs failed, and the published plugin requires Composer 1.
The new PHP minimum, removal of `CountryPlugin` and changed outputs
require a breaking minor. Keep earlier working installations and maps
available for rollback.

**Distribution decision · 19 December 2026.** The maintainer chose to
use the [MIT declaration in MaxMind’s repository](https://github.com/maxmind/dev-site/blob/5dcc831d9c104701c58a33efd6c2d4661ba43bd8/package.json#L171)
for the pinned CSV. This supersedes the [first L1 build](https://github.com/brightnucleus/country-codes/commit/563acaa02ac1ac253b166f24f2fda2fa20de79c6)
that reconstructed the labels from i18n-iso-countries and spelling edits.
The [new builder](https://github.com/brightnucleus/country-codes/blob/462fd690715284709dfb6f0cef6888a05181babb/tools/build.php)
takes all 54 compatibility labels directly from the release-day snapshot.
Both lookup tables stayed identical. Keep the CSV outside the package.

Include the [Unicode notice](https://github.com/brightnucleus/country-codes/blob/462fd690715284709dfb6f0cef6888a05181babb/data/LICENSE)
and [MaxMind copyright and MIT notice](https://github.com/brightnucleus/country-codes/blob/462fd690715284709dfb6f0cef6888a05181babb/data/LICENSE.MaxMind).
The [project footer](https://github.com/maxmind/dev-site/blob/5dcc831d9c104701c58a33efd6c2d4661ba43bd8/src/components/Layout/Footer.tsx#L249-L264)
supplies the 2012–2021 copyright wording and links to [website terms](https://www.maxmind.com/en/terms-of-use)
that restrict reuse. No CSV-specific notice was found. Relying on the
repository declaration is the maintainer’s interpretation for this file.
GeoLite database licensing remains separate under [L2](https://github.com/brightnucleus/duct-tape/issues/25).

**Maintenance decision · 21 December 2026.** Maintain the offline
library. The [E4 review](country-codes-release.md) reproduced the
bundled map, verified all 254 historical names and confirmed that both
old download URLs remain unavailable. Review stable CLDR releases twice
a year and before every package release. Record the comparison even
when the map stays unchanged. Use shared Testing and Code quality for
the library and keep the published Composer 1 plugin separate. This
decision leaves 0.4.0 blocked on the [release checks](country-codes-release.md#recheck).

## D9 · Separate GeoLite updates from Composer

**19 December 2026** · [L2](https://github.com/brightnucleus/duct-tape/issues/25) · [Migration and tests](geolite2-country.md)

The maintainer chose O1. Recommend retiring the Composer plugin and
migrating callers to MaxMind’s `geoipupdate` with an external MMDB path
outside `vendor`. Composer installs cannot guarantee timely updates and
deletion of old copies. The published plugin requires API 1.
The open patch leaves that constraint and risks exposing the license key.
Neither the catalog nor Packagist identified a consumer needing a path
helper. Keep credentials and licensed data out of builds and fixtures.

Validate a staged database with the application reader before replacing
the live file. The updater accepted a checksum-matching unreadable file
in the offline test. Preserve the previous file only while its use remains
permitted. Keep the existing tags available. This decision records the
migration recommendation only. Publication, archival, Packagist changes
and upstream issue or PR actions require separate authorization.

## D10 · Bundle a versioned Apache MIME map

**20 December 2026** · [L3](https://github.com/brightnucleus/duct-tape/issues/26) · [Rehearsal](../README.md#rehearse-mime-types)

For the proposed MIME Types 0.3.0, generate both indexes from the
[Apache HTTP Server 2.4.72 mime.types](https://github.com/apache/httpd/blob/bb4b9b7cce0e544989b97bb497025cfeecedd2a2/docs/conf/mime.types#L1-L9).
The file header explicitly places it in the public domain for unlimited
redistribution. Retain the attribution and the MIT license for the PHP code.
The [v0.2.0 plugin](https://github.com/brightnucleus/mime-types/blob/2c345401ef3697af19adfcab7c0ac168ce911866/src/MimeTypesPlugin.php)
requires Composer 1 and fetches mutable data over HTTP. Even reinstalling
the same lock could change the answers. Use an offline library and a
maintainer build that verifies the source and staged map before replacement.
Removing the plugin and requiring PHP 8.0+ warrant a breaking minor.

Preserve the exact keys and order of each lookup result produced by the
old generator on the current source. It matches the stable snapshot.
Compare older installations separately. Since the [v0.2.0 release date](https://github.com/apache/httpd/blob/6950b4ada7a8d2438582f536d8b83adf290b8b62/docs/conf/mime.types),
`js` moved from `application/javascript` to `text/javascript` and `mts`
from `model/vnd.mts` to `video/mp2t`. Both former type keys now return the
fallback. `audio/ogg` gained `opus`. Keep the old installed package, lock
and known-good map together for older PHP and rollback.

**21 December 2026 · E4 confirmed.** Maintain the offline library and
adopt shared Testing and Code quality. The [comparison](mime-types-release.md#compatibility)
confirmed all 1,000 current pairs and the order of every result. The old
generator placed the numeric key `123` last on PHP 7.4, 8.0 and 8.1 and
first on 8.2–8.6. Sort index keys as strings for reproducible builds and
keep each result list in source order.

Review [stable Apache releases](https://httpd.apache.org/download.cgi)
before each package release and when a mapping change is reported.
Recheck the file terms, compare both indexes including list order and
document changes to existing answers. Follow the [release checks](mime-types-release.md#recheck)
and keep publication separate under [D3](#d3--preserve-compatibility-and-release-deliberately).

## D11 · PHP 5.2 family

**20 December 2026 · Confirmed by the maintainer** · [L4](https://github.com/brightnucleus/duct-tape/issues/27) · [Migration and checks](php-52.md)

Freeze all three packages at their last published tags and keep the
[D5](#d5--review-maintenance-status-before-scheduling-releases) legacy
classification. No further maintenance or releases are planned.
PHP 5.2.17 rejected runtime files in all 11 tags. The catalog, Packagist
dependents and public code search identified no consumer outside this
family that needs the old runtime. Private installations may exist.

- **M1 · Config-52 v0.1.0.** Plain arrays preserve literal keys. The
  namespaced Config library can handle nested settings after a caller
  migration. The old autoloader cannot make the source parse on PHP 5.2.
- **M2 · PHP Releases v0.1.0.** Use a reviewed PHP.net snapshot when
  historical data is needed. The Composer 1 plugin reads HTTP redirects
  as empty changelogs and has no PHP 8 source.
- **M3 · PHPFeature v0.2.7.** Replace feature names with Composer platform
  requirements and runtime checks. The list ends at PHP 7.3. Composer 2
  can resolve `^0.2` to v0.2.4, which predates the strict-boundary fix.

Keep existing tags, branches and Packagist listings unchanged. Preserve
working deployments and their generated data. The PHP floor in
[D2](#d2--separate-current-php-support-from-the-next-release) applies only
if maintenance resumes under a new decision. Archival, Packagist changes
and upstream issue actions remain separate.

## D12 · Freeze Jasper Client

**20 December 2026 · Confirmed by the maintainer** · [L5](https://github.com/brightnucleus/duct-tape/issues/28) · [Contract review and migration guide](jasper-client.md)

Freeze [Jasper Client v0.1.3](https://github.com/brightnucleus/jasper-client/tree/d7abb92fdc8d67a35069aa4c80167fbe43260a2f)
and move the package from review to legacy. No further maintenance or
releases are planned. The SOAP dependency requires PHP 7. Composer blocked
fresh installs on PHP 7.4.33 because of dependency advisories.
Four client methods lack bindings on the selected service.
None of the ten configured HTTPS WSDLs binds `GetLineInformation`.

Migrate callers to APIs approved by their operator. Verify access, inputs,
results and error handling for each operation before switching. Preserve
the working deployment and lock for rollback. Keep the service out of
shared tests. Existing tags and Packagist listings remain unchanged.

## D13 · Keep Admin Page, Form and Chainmail experimental

**20 December 2026 · Confirmed by the maintainer** · [L6](https://github.com/brightnucleus/duct-tape/issues/29) · [Repair plans and evidence](unfinished-packages.md)

Keep all three packages experimental under
[D5](#d5--review-maintenance-status-before-scheduling-releases). No
active caller was confirmed. A caller's actual dependency versions and
expected behavior will determine the scope of any repair. This replaces
the initial L6 recommendation to freeze Admin Page and migrate callers.

- **M1 · Admin Page.** Leave v0.1.6 available. Wait for a confirmed caller
  before deciding what to repair. Both the menu and submission hooks fail.
- **M2 · Form.** Plan a repair for a confirmed caller. Address the missing
  Invoker dependency, incompatible constraints and WordPress submission,
  validation and persistence failures. Admin Page has its own form classes.
- **M3 · Chainmail.** Plan a render-only repair for a confirmed caller.
  The offline tests isolated view lookup and exception autoloading defects.
  Delivery remains out of scope.

No package moves to maintained or legacy status. No release is scheduled.
Preserve working installations and their locks. The versioning rules in
[D2](#d2--separate-current-php-support-from-the-next-release) and
[D3](#d3--preserve-compatibility-and-release-deliberately) still apply.

## D14 · Block new quality findings per package

**20 December 2026 · Confirmed by the maintainer** · [A3](https://github.com/brightnucleus/duct-tape/issues/30) · [Review procedure](quality.md#review-existing-findings)

The first [rollout](ci-rollout.md) found 1,983 diagnostics in 13 libraries
and 62 in the generator. Require a reviewed baseline in each affected
package. Keep the generator’s baseline beside its Duct Tape fixture so
it cannot appear in generated libraries. Clean packages need no baseline.

Compare the proposed entries with the same profile on the preceding
revision. Print every finding. Fail on new findings and remove resolved
entries in the change that fixes them. Missing tools, lint failures and
incomplete scans always block the check. Never regenerate allowances in
CI. Review any change to the files, rules or tool versions being checked.

This lets CI catch regressions while maintainers assess old findings in
context. A match does not establish that the code is correct or authorize
runtime changes. Keep compatibility checks and release decisions under
[D3](#d3--preserve-compatibility-and-release-deliberately).

## D15 · Keep A2 replies in Duct Tape

**21 December 2026 · Confirmed by the maintainer** · [A2](https://github.com/brightnucleus/duct-tape/issues/31) · [Triage catalog](../catalog/triage.json)

Keep the twelve unsent replies in `proposedReply` alongside the evidence
and proposed outcome for each package issue or PR. This preserves the
review for later use while leaving the original discussions and states
intact. A2 ends with the Duct Tape record. Posting, closing, consolidating
or merging upstream items would require a separate instruction.

Keep Settings PR 6, Shortcodes PR 29 and Shortcodes issue 28 open for
checks against published versions under [E3](https://github.com/brightnucleus/duct-tape/issues/4).
Both contributors are credited on the development branches. The releases
remain proposals under [D3](#d3--preserve-compatibility-and-release-deliberately).
