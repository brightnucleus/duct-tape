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

## Compare a local package

Use trusted checkouts. Supply the same `--root DIR` to both commands if the
clones live elsewhere. Omit `collection` and `--collection` to test rendering
and registration alone.

```sh
bin/duct-tape sync config invoker view dependencies custom-content shortcodes collection
tests/wordpress/run.sh --local config=0.5.2
tests/wordpress/run.sh --local invoker=0.3.1
tests/wordpress/run.sh --local view=0.5.2 --collection
tests/wordpress/run.sh --local dependencies=0.4.0 --collection
tests/wordpress/run.sh --local custom-content=0.3.0 --collection
tests/wordpress/run.sh --local shortcodes=0.5.1 --collection
```

The [W3 comparison](../README.md#compare-published-and-local-dependencies)
updates only the selected package in a second install. Invoker, View, Dependencies
and Shortcodes use the render plugin's lock. Custom Content uses the content
plugin's lock.

The [Invoker comparison](invoker-release.md) disables PHP's `_()` alias for
both versions. Reflection confirms that WordPress supplies its own
alias from `wp-includes/compat.php`. Both versions must report a missing
script handle and preserve the exception chain for a missing shortcode
class. Run the standalone checks separately to test an absent translator.

The [View comparison](view-release.md) traces both `Locations` and its
Doctrine parent. Both fixture locks select Collections 2.6.0. The second
plugin prepends its autoloader before `init` and supplies `ArrayCollection`.
Check both orders even when each plugin works alone. A separate install
can still supply the incompatible 3.x class.

Both plugins require [Config](config-release.md). The runner updates each
lock independently and tries four combinations in both load orders on each
WordPress version. The 16 cases cover two released copies, a checkout in
render only, a checkout in content only and the checkout in both plugins.
In each mixed case, `ConfigFactory` and `Config` must come from the plugin
that loads first. Only the checkout should resolve to `/workspace/config`.

Check the printed Git revision, simulated or verified version, other dependency
changes and loaded paths. The released package loads from the plugin's vendor
directory and the checkout from `/workspace/PACKAGE`. The commands simulate
the [P1](https://github.com/brightnucleus/duct-tape/issues/15),
[P2](https://github.com/brightnucleus/duct-tape/issues/16),
[P3](https://github.com/brightnucleus/duct-tape/issues/17),
[P4](https://github.com/brightnucleus/duct-tape/issues/18) and
[P5](https://github.com/brightnucleus/duct-tape/issues/19) proposals.
The [Custom Content 0.3.0 candidate](custom-content-release.md) declares
PHP ≥8.0. A version override leaves the checkout's requirements unchanged.
Use `--local view` for a clean checkout matching the locked tag. Keep
simulations out of release evidence. A change that needs new downloads
will fail in the offline test container. The shortcode benchmark accepts
only View as a local comparison.

`--collection` loads the experimental, untagged checkout from
`/workspace/collection/src` in every case. It uses the plugins' locked
dependencies. This checks database behavior separately from the package's
own Composer install and test suite.

## Check the Settings example

Use the [P6](https://github.com/brightnucleus/duct-tape/issues/20) Settings
checkout containing `examples/settings.php`. The comparison simulates the
proposed 0.2.0 release for PHP 8.0+ and keeps v0.1.5 as the locked control.

```sh
tests/wordpress/run.sh --local settings=0.2.0
```

The [Settings test](../tests/wordpress/SettingsTest.php) runs the same example
with v0.1.5 and the checkout on both WordPress versions. Each install runs
first with Dependencies v0.3.5, then in a new process after Composer removes
the development packages. Neither of the other fixture plugins is active.
Omit `--collection` and `--benchmark` for this comparison.

The eight cases check both admin callbacks, the allowed option group, form
action and nonce, section, field and missing views. The test saves via
`update_option()` and checks the sanitized value, HTML escaping and a second
save of `"0"`. Only the main page with a manager should queue the preview
script and print it once in the footer. On PHP 8.6 the control must report
the four known deprecations. The checkout must produce no Settings diagnostics.
See the [Settings review](settings-release.md) for the pre-6.0 callback,
PHP 8.0 locks and standalone error checks.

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
  taxonomy. The test checks a locked block template, REST visibility, custom
  capabilities and a menu override alongside German defaults. The v0.2.0
  catalog renders “Taxonomy bearbeiten”. The rebuilt catalog must render
  “Taxonomie bearbeiten” and translate the lower-case singular too. The
  Custom Content comparison publishes a book and applies `post_updated_messages`
  in both installs. Check the German save and publish messages, permalink,
  preview URL and preservation of existing messages for other post types.
- **F4** Two scripts and a print stylesheet retain their metadata when
  enqueued manually and through `wp_enqueue_scripts`. Each localized object
  appears once, including a separate object added by WordPress on the same
  handle. On WordPress 6.3 and later, Dependencies v0.3.5 loses the footer
  flag when the parameter name changes. The candidate must preserve it on
  both core versions. The [Dependencies comparison](dependencies-release.md)
  also prints the head and footer scripts. It checks the explicit loading
  strategy, counts the inline snippet and passes an admin hook suffix to
  `enqueue_handle()`. The v0.3.5 control prints the snippet twice and
  rejects the suffix. The candidate prints it once and queues the editor script.
- **F5** With `--collection`, a real `WP_Query` over two inserted posts
  returns only the published ID through `PostCollection`. The first read
  hydrates the collection and a second read issues no query. The test reads
  cached post metadata and runs a separate metadata query to check that
  `contains` treats `_` and `%` as literals in a SQL `LIKE` pattern.
- **F6** A second shortcode uses the shared `Views` builder without an
  injected builder. The attribute parser factory takes `$config` on
  Shortcodes v0.5.0 and `$options` on the candidate. A separate
  `TemplatedShortcode` renders its bundled template, then a parent theme
  override, then a child theme override. All three receive the same label.
- **F7** The [Shortcodes comparison](shortcodes-release.md) uses a factory
  with reordered parameters and a named variadic argument for the asset
  manager. It returns a class name. With `label="0"`, v0.5.0 loses the
  label in both the template and script data. The candidate must retain
  `"0"`. A direct call with `7` and a third render with the default `3`
  must leave exactly one queued script with the first localization.

Each process must return success and report one passing
`testWordPressConsumer` with assertions in JUnit. Expect 55 assertions per
case, two more for View, six more for Custom Content, seven more for
Dependencies or Invoker, or nine more for Shortcodes.
Collection adds nine assertions. Config has 16 cases and the other two-plugin
comparisons have eight.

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
