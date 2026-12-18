# Test the WordPress consumer

Run the [T3 integration test](https://github.com/brightnucleus/duct-tape/issues/13)
from the Duct Tape root with Bash and Docker for Linux containers. The build
needs network access. The [PHP test jobs](testing.md) and package unit tests
remain independent of this environment.

## Run the released plugins

```sh
tests/wordpress/run.sh
```

This runs both pairs and both plugin load orders, four cases in all. Select
one pair with the flag in the table. No sibling checkouts are required.

| Flag | PHP | WordPress and test library | MySQL |
| --- | --- | --- | --- |
| `--minimum` | 8.1.34 | 6.0.19 | 8.0.46 |
| `--current` | 8.6.1 | 7.2.0 | 8.0.46 |

The lower pair uses the [shortcodes 6.0 target](https://github.com/brightnucleus/shortcodes/blob/b0452cd0b39c99aa0dafe0a1814cf29b1ca6cbe7/phpcs.xml.dist).
On PHP 8.0.30, `config` v0.5.1 fails to load because of an inherited
`ArrayObject::__serialize()` signature [conflict](https://github.com/brightnucleus/duct-tape/issues/16).
Both plugins lock Doctrine Collections to 2.6.0 while
[3.x blocks loading](https://github.com/brightnucleus/duct-tape/issues/17).
These fixture choices leave package minimums unchanged. The WordPress minimum
for `dependencies` [remains open](https://github.com/brightnucleus/duct-tape/issues/18).

## Compare a local view

Use trusted checkouts. Supply the same `--root DIR` to both commands if the
clones live elsewhere. Omit `collection` and `--collection` to test rendering
and registration alone.

```sh
bin/duct-tape sync view collection
tests/wordpress/run.sh --local view=0.5.2 --collection
```

The [W3 comparison](../README.md#compare-published-and-local-dependencies)
starts from the render plugin's lock and updates only `brightnucleus/view` in
a second install. Check the printed Git revision, simulated or verified
version, other dependency changes and loaded paths. The released view loads
from the render plugin's vendor directory and the checkout from
`/workspace/view`. The example simulates the [P3 patch](https://github.com/brightnucleus/duct-tape/issues/17).
Use `--local view` for a clean checkout matching the locked tag. Keep
simulations out of release evidence. A change that needs new downloads
will fail in the offline test container.

`--collection` loads the experimental, untagged checkout from
`/workspace/collection/src` in every case. It uses the plugins' locked
dependencies. This checks database behavior separately from the package's
own Composer install and test suite.

## Read the results

[Tests in Duct Tape](../tests/wordpress/ConsumerTest.php) use the
[testbed example](https://github.com/brightnucleus/testbed/blob/3b31215f1cf278ae6f014fe601fe01f7022f2680/src/Plugin.php)
for configuration, shortcode setup and deferred scripts. Testbed stays an
example because its installer constraints block a fresh install and its tests
call removed methods. Two small plugins have independent Composer installs.

- **F1** WordPress activates [render](../tests/wordpress/render/plugin.php)
  and [content](../tests/wordpress/content/plugin.php) in each order. The
  first plugin supplies the shared configuration classes. Each order gets a
  fresh PHP process and table prefix. Reflection checks the files PHP loaded.
- **F2** A shortcode forwards an attribute and escaped inner content to a
  filesystem view. A second render falls back to the default tone. The
  registered script starts off the queue and ends with one entry and one
  localization containing the first tone.
- **F3** The content plugin registers a book post type and links its topic
  taxonomy. With `--collection`, a real `WP_Query` over two inserted posts
  returns only the published ID through `PostCollection`. The first read
  hydrates the collection and a second read issues no query. The test reads
  cached post metadata and runs a separate metadata query to check that
  `contains` treats `_` and `%` as literals in a SQL `LIKE` pattern.

Each process must return success and report one passing
`testWordPressConsumer` with assertions in JUnit. The full comparison runs
eight cases with 26 assertions each when collection is enabled.

## Rehearse a failure

```sh
tests/wordpress/pilot.sh
```

The [pilot](../tests/wordpress/pilot.sh) also needs the [workspace
prerequisites](../README.md#set-up-a-workspace) and GitHub access. It checks
that `WP_TESTS_DIR=/missing` fails explicitly, breaks rendered output in a
temporary clone of `view` v0.5.1 and expects only the local cases to fail.
It restores the file, reruns both pairs with collection and deletes its own
clones. Leave `WP_TESTS_DIR` unset for normal runs. Overrides refer to paths
inside the container.

The [runner](../tests/wordpress/run.sh) pins PHP and MySQL images by digest.
The [image build](../tests/wordpress/Dockerfile) installs matching versions
of core and the WordPress test library with Composer scripts and plugins
disabled. Each pair gets a fresh database in memory. PHP shares only the
database container's loopback interface. No host ports are published and
source mounts are read-only. The runner removes its containers and database
on success or failure. Docker retains its build cache.
