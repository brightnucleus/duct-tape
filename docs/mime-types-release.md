# E4 · MIME Types 0.3.0 review

**21 December 2026 · Support under review.** The offline library passes
the installation and data checks. Publication stays blocked pending the
[D10](decisions.md#d10--bundle-a-versioned-apache-mime-map) decision on
reviewing stable Apache releases before each package release and when
a mapping change is reported. No tag or release was created.

| Published base | Proposed commit on `master` | Changes |
| --- | --- | --- |
| [v0.2.0 · 2c34540](https://github.com/brightnucleus/mime-types/tree/2c345401ef3697af19adfcab7c0ac168ce911866) | [0.3.0 · f4ff94c](https://github.com/brightnucleus/mime-types/tree/f4ff94cdf025125271688b58fb65971e964cbaab) | [One direct commit](https://github.com/brightnucleus/mime-types/compare/2c345401ef3697af19adfcab7c0ac168ce911866...f4ff94cdf025125271688b58fb65971e964cbaab) replaces the download plugin with a PHP 8.0+ library and a bundled map. |

Use a [breaking minor](decisions.md#d3--preserve-compatibility-and-release-deliberately)
for the PHP floor and removal of `MimeTypesPlugin`. The published tag
and Packagist agree. Both locked and fresh Composer 2.11.4 solves of
v0.2.0 failed on plugin API `^1.1`. No upstream issues or PRs were open.
Neither the catalog nor [Packagist](https://packagist.org/packages/brightnucleus/mime-types/dependents)
listed a dependent. Private callers may exist.

## Compatibility

- **F1 · Source.** [Apache HTTP Server 2.4.72](https://httpd.apache.org/download.cgi)
  remained the latest stable release. Its [pinned input](https://github.com/apache/httpd/blob/bb4b9b7cce0e544989b97bb497025cfeecedd2a2/docs/conf/mime.types#L1-L9),
  the 2.4.72 tag and the old plugin's source over HTTPS matched byte
  for byte. The header places this file in the public domain for
  unlimited redistribution. Keep the attribution and the MIT license
  for the PHP code. Every PHP minor from 8.0 to 8.6 rebuilt the same
  [bundled file](https://github.com/brightnucleus/mime-types/blob/f4ff94cdf025125271688b58fb65971e964cbaab/data/mime-types.php).
  The GitHub ZIP preserved the map, README attribution and MIT license.
- **F2 · API.** All five constants and five public methods across
  `MimeTypes` and `ConfigGenerator` matched v0.2.0, including parameter
  names and defaults. Keys remain exact and case-sensitive. Keep
  caller fallbacks and the suffix-free base path. A broken installation
  can raise `RuntimeException`. The parser rejects malformed input.
- **F3 · Ordering.** On each input both generators returned the same
  lists in the same order. Replaying v0.2.0 on PHP 7.4 and 8.0–8.6
  confirmed every public lookup. Only the position of the numeric key `123`
  in the raw extension index differed. The old generator put it last
  on PHP 7.4, 8.0 and 8.1 and first on 8.2–8.6. The bundled map always
  puts it first. This matters when comparing whole arrays or iterating
  the index. The public lookup returns `application/vnd.lotus-1-2-3`
  throughout.

| Apache input | Types | Extensions | Pairs |
| --- | ---: | ---: | ---: |
| [2 October 2017](https://github.com/apache/httpd/blob/6950b4ada7a8d2438582f536d8b83adf290b8b62/docs/conf/mime.types) | 767 | 983 | 985 |
| [2.4.72](https://github.com/apache/httpd/blob/bb4b9b7cce0e544989b97bb497025cfeecedd2a2/docs/conf/mime.types) | 776 | 998 | 1,000 |

The previous plugin downloaded a moving source. Compare the **installed**
map before updating. Since the 2017 snapshot, 15 extensions were added
and none disappeared. `js` moved from `application/javascript` to
`text/javascript` and `mts` from `model/vnd.mts` to `video/mp2t`.
Both former type keys return the fallback. `audio/ogg` gained `opus`
after `oga`, `ogg` and `spx`. Check readers of stored values in both
directions before writing new ones.

## Consumer upgrades

With networking disabled, Composer 2.11.4 installed the GitHub ZIP of
the proposed commit as simulated 0.3.0 on PHP 8.0 and 8.6. Four upgrades
from v0.2.0 also passed. Two used locks created on 7.4 and upgraded on
8.0 and 8.6. Two kept the same PHP version throughout, one on 8.0 and
one on 8.6. Only the initial v0.2.0 setup simulated plugin API 1.1 and
disabled plugins and scripts. Its own generator built the 2017 map.

The actual updates ran with plugins enabled and no platform overrides.
Composer skipped the incompatible old plugin and replaced it with a
library. Each install and upgrade verified the loaded path, reference,
both indexes, all lookups, locked reinstall and clean removal. PHP 7.4.33
rejected the update and retained the working lock, package and map.
Preserve all three together for rollback. See the [upgrade guide](https://github.com/brightnucleus/mime-types/blob/f4ff94cdf025125271688b58fb65971e964cbaab/README.md#upgrading-from-02x).

## Verification

All **22 local jobs** passed with 15 tests, 3,803 assertions and zero
skips each. The tracked lock, fresh and lowest dependencies ran on each
minor from PHP 8.0 to 8.6. The shared runner used PHPUnit 9.6.39 for
locked and current jobs and 9.6.33 for lowest. PHP 8.3 coverage reached
63 of 66 statements. Strict manifest validation, optimized PSR-4 autoloading,
platform checks, lint and lock audits passed.

- **F4 · Data controls.** The [independent comparison](../tests/fixtures/mime-lookup.php)
  rejected swapped inputs, a reordered `sub` list and a reader returning
  the list in reverse. Each minor passed the offline consumer, read-only
  lookup and missing or broken map checks. Empty, HTML, valid but
  unreviewed and historical inputs failed safely. A forced staged digest
  mismatch and an unwritable destination also preserved the previous map.
- **F5 · Shared checks.** No hosted workflows are active. A disposable
  standalone profile found eight PHPCS style findings, no PHPCompatibility
  findings and one PHPStan warning about an undefined `$argv` in the
  builder. A guard restored the usage message when arguments are absent.
  The trial baseline retained just the eight existing style findings.
  Both new and stale finding controls failed as expected. The trial
  used PHPUnit `^9.6.33` without changing any locked version.

## Recheck

Run `bin/duct-tape release-plan mime-types` and
`bin/duct-tape triage --refresh mime-types` from Duct Tape. Repeat
the [offline rehearsal](../README.md#rehearse-mime-types). Review
the latest stable Apache source and its file header, then [rebuild](https://github.com/brightnucleus/mime-types/blob/f4ff94cdf025125271688b58fb65971e964cbaab/README.md#rebuilding-the-map)
in a disposable copy. Keep the 2017 input fixed. For any new snapshot,
review both indexes, new and removed keys and the order of every result
before updating the digests. Verify the archive contains the reviewed
map, attribution and license. Publication requires separate approval.
