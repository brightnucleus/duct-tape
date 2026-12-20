# Admin Page, Form and Chainmail

**20 December 2026** · [L6](https://github.com/brightnucleus/duct-tape/issues/29) · [E4](https://github.com/brightnucleus/duct-tape/issues/5) · [Support catalog](../catalog/support.json)

**All three packages remain experimental under [D13](decisions.md#d13--keep-admin-page-form-and-chainmail-experimental).**
No active caller was confirmed. The catalog has no runtime, development
or transitive consumers. Packagist lists zero dependents for each.
Public searches for Composer requirements and PHP namespaces found no
external caller. Private installations may exist.

| Package and tested revision | Maintainer decision | Observed behavior |
| --- | --- | --- |
| M1 · [Admin Page v0.1.6](https://github.com/brightnucleus/admin-page/tree/d044cba20a0e246fdd9301edf095df9c6e0cba88) | Wait for a confirmed caller before deciding on repairs. | The menu appears without its page callback. |
| M2 · [Form 001957f](https://github.com/brightnucleus/form/tree/001957f31cccdba1f4c50552fa92a5b6223fe314) | Plan a repair for a confirmed caller. | Standalone installs lack Invoker. Both form implementations register a protected method. |
| M3 · [Chainmail 8bed858](https://github.com/brightnucleus/chainmail/tree/8bed8586643fd8ec080ca2e4eca6e0d750f3a5bf) | Plan a render-only repair for a confirmed caller. | Current View returns blank messages. The delivery method only echoes a string. |

## When a caller is confirmed

Identify the deployed revision, lock, runtime and behavior the caller
relies on. Reproduce that behavior with synthetic data. Keep application
details and production data out of public issues and fixtures. Compare the
locked and fresh installs and check the loaded classes in both plugin
orders where relevant. These plans do not schedule a release.

**M1 · Admin Page.** First establish which menu, view and submission paths
the application uses. Compare them with the [WordPress checks](#wordpress-checks)
before deciding on a repair. Keep the existing tag available.

**M2 · Form.** Reproduce the caller's form in isolation so that Admin Page
cannot supply a missing dependency. Declare Invoker and Config directly.
Test the caller's lock against the [C2 and C4 combinations](#what-installed-together)
before changing the four dependency ranges. Preserve working versions where
possible and follow [D7](decisions.md#d7--coordinate-upgrades-for-native-keys-serialization)
for any Keys upgrade.

Exercise the actual WordPress hook through a callable that preserves the
protected submission method for subclasses. Check the caller's permissions
and nonce before saving. Require invalid input to populate the error
collection without partial writes. Verify a valid submission redirects
once and that a fresh read after cache and identity map resets restores
the email and integer without changing the stored strings.

**M3 · Chainmail.** Start with the caller's local templates and
[offline check](#recheck-the-section-override-without-sending). Test the
explicit `php` extension and case-correct exception filename from F6.
Compare nonempty HTML and plain text, section order, configuration
overrides and error handling on a case-sensitive filesystem. Check the
caller's output alongside the eight existing rendering cases. Keep
networking and mail disabled. Exclude transport and delivery changes.

## Optional migration paths

Callers that need an alternative while the packages are experimental
can use the following paths.

Save the deployed code, lock, templates and option data together. Check
`composer why brightnucleus/<package>` and the application's direct uses.
For an untagged project preserve the exact commit. Rebuilding from a moving
branch can change both the package and its dependencies.

**M1 · Admin Page.** Keep the menu slug, capability, hook-specific assets
and option names. Register a callable with [add_menu_page](https://developer.wordpress.org/reference/functions/add_menu_page/)
on `admin_menu`. Check the capability in the callback. Use
[register_setting](https://developer.wordpress.org/reference/functions/register_setting/)
on `admin_init` and [settings_fields](https://developer.wordpress.org/reference/functions/settings_fields/)
with the same group in a form posting to `options.php`. Escape values for
their output context. Compare the rendered page as an administrator and
as a user without the capability.

**M2 · Form.** Admin Page bundles its own form classes. Installing or
removing the separate Form package cannot change those callbacks. For
settings use M1. For a custom action use the authenticated
[admin_post hook](https://developer.wordpress.org/reference/hooks/admin_post_action/).
Check capability and nonce before processing. Validate all fields before
writing. Keep the prior value and surface a field error on invalid input.
Preserve option prefixes, defaults and stored strings. After a successful
save, clear caches and reread the options in a new request.

**M3 · Chainmail.** Keep the configured order of header, hero, body,
sidebar and footer where used. Compare HTML and plain text separately.
Escape dynamic HTML in the replacement template. The original sanitizers
pass content through. Reject blank output and test with synthetic data
and delivery disabled. Check which component actually delivers messages
before connecting a replacement. Do not replay queued mail during cutover.

Remove each old dependency only after comparing the locked and fresh
installs in isolation and with other plugins active. To roll back, restore
the previous deployment and lock together and reconcile any writes. Follow
[D7](decisions.md#d7--coordinate-upgrades-for-native-keys-serialization)
before changing native Keys records. Keep Keys on `^0.1` until every reader
can upgrade, including any older workers.

## What installed together

Composer 2.11.4 used separate consumer roots with plugins and scripts
disabled and normal platform and advisory checks. The standalone solves
used Composer platform overrides for PHP 8.0.30, 8.1.34 and 8.6.1.
The combined solves targeted 8.6.1.
Each row used Doctrine Collections 1.8.0. The last row used local copies
of the [pinned proposals](../catalog/releases.json) and a disposable Form
manifest. None of those proposed versions was published for this test.

| Consumer | Selected Bright Nucleus versions | Runtime result |
| --- | --- | --- |
| C1 · Admin Page or Chainmail, separately or together | Config and View 0.5.1, Exceptions 0.4.0. Admin Page adds Dependencies 0.3.5, Invoker 0.3.0 and Options Store 0.1.12. | Config fails to load on PHP 8.0. Proposed Config 0.5.2 restores loading. The callback and template problems remain. |
| C2 · Form alone | Config 0.4.12, Exceptions 0.3.0, Options Store 0.1.12, Values 0.2.0 and Validation 0.1.0 | [PR #1](https://github.com/brightnucleus/form/pull/1) added Options Store. ControlFactory still needs Invoker. Adding 0.2.0 in the consumer allowed the controls to load. |
| C3 · All three unchanged | C2 plus View 0.4.9, Dependencies 0.3.5 and Invoker 0.2.0 | Admin Page supplies the missing Invoker. During mail construction ConfigFactory passes an object to `is_readable()`, which fails on PHP 8. |
| C4 · All three with proposals and adapted Form | Config and View 0.5.2, Dependencies 0.4.0, Invoker 0.3.1, Exceptions 0.4.0, Keys, Options Store and Validation 0.2.0, Values 0.3.0 | The integer round trip works. The hooks still fail, invalid input throws and both mail formats render blank. |

Form's four caret constraints exclude the Exceptions, Options Store,
Values and Validation versions in C4. The experiment updated those four
ranges and declared Config and Invoker. Even the unchanged C2 can select
Keys 0.2.0 through Options Store 0.1.12 when offered both versions.
At the lowest dependencies the current persistence probe needs APIs
missing in Options Store 0.1.6 (Admin Page) and 0.1.0 (Form).

## WordPress checks

Temporary plugins ran on WordPress 6.0.19 with PHP 8.1.34 and WordPress
7.2 with PHP 8.6.1, each with disposable MySQL 8.0.46. These combinations
do not establish a WordPress minimum. Admin Page and Form have no suites.

**F1 · Menu and assets.** With an administrator, a view name and an
[explicit ViewBuilder and FilesystemLocation](https://github.com/brightnucleus/admin-page/issues/1),
the menu hook produced no output. [Registration](https://github.com/brightnucleus/admin-page/blob/d044cba20a0e246fdd9301edf095df9c6e0cba88/src/AdminPage.php#L151-L165)
supplies `function` where WordPress expects `callback`. Invoking the callback
directly rendered the escaped field and enqueued the script once with
both Dependencies 0.3.5 and the 0.4.0 proposal.

**F2 · Submission and storage.** WordPress could not call the protected
`process_submission` on either [Admin Page](https://github.com/brightnucleus/admin-page/blob/d044cba20a0e246fdd9301edf095df9c6e0cba88/src/Form/BaseForm.php#L262-L297)
or [Form](https://github.com/brightnucleus/form/blob/001957f31cccdba1f4c50552fa92a5b6223fe314/src/Form/BaseForm.php#L262-L297).
Direct invocation with redirect interception saved a valid email.
Invalid input threw `FailedToValidate` and left the saved email intact
without filling the error collection. After cache and identity map resets,
Options Store 0.1.12 rejected its stored `"42"`. The [P9](https://github.com/brightnucleus/duct-tape/issues/23)
proposal read integer 42 and preserved the database string. With separate
Admin Page and Form plugins the result depended on which copy loaded.
Either plugin could pick up the other's Options Store. Admin Page also
masked Form's missing Invoker in both orders.

**F3 · Plugin order.** Both orders were exercised with independent Composer
autoloaders. Reflection confirmed the loaded classes. Doctrine 2.6.0
allowed direct rendering checks. On PHP 8.6, when Doctrine 3.1.1 supplied
`ArrayCollection`, View's `Locations::add()` failed at declaration in both
Admin Page and Chainmail, including with the [P3](https://github.com/brightnucleus/duct-tape/issues/17)
proposal. Chainmail's `Recipients::add()` failed independently. Loading
1.8.0 avoided those conflicts. Form's direct checks with Invoker also
ran under 3.1.1. In these tests the second plugin prepended its autoloader
before the first use of the class. An already loaded class stays loaded.

**F4 · Migration check.** A standalone WordPress Settings API control
passed 12 assertions on each pair. The real menu hook rendered escaped
fields and a nonce for the administrator and no output for a subscriber.
A registered sanitizer accepted a valid email, reported an invalid one
and retained the saved value after a cache flush. The test used
`update_option()` directly. It did not submit a browser form.

## Offline Chainmail checks

**F5 · Historical lock.** On PHP 7.4.33, the tracked Config 0.4.7 and
View 0.2.0 produced HTML and plain text in both default and overridden
order, with warnings. The original PHPUnit 5.6.1 run stopped at a fatal
comparator signature mismatch. The development lock rejects PHP 8 and
advisory blocking prevents a fresh PHPUnit 5 solve. The runtime lock
fails on PHP 8 at `is_readable()`.

**F6 · Current View.** On PHP 8.1 and 8.6, the four configured test files
ran under a separate PHPUnit 9.6.39 with only the test base class and
regex assertion updated. With both View 0.5.1 and the 0.5.2 proposal,
eight renders returned empty strings and two exception tests errored.
The template name ends in `.html` or `.text`, while the local file adds
`.php`. In temporary copies, passing `['php']` to
[FilesystemLocation](https://github.com/brightnucleus/chainmail/blob/8bed8586643fd8ec080ca2e4eca6e0d750f3a5bf/src/Mail/AbstractMail.php#L103-L107)
restored all eight renders. Matching the filename `ChainmailException.php`
to `ChainMailException.php` then passed **29 tests and 74 assertions**
in each combination. The checked-in package still has both defects.
Networking and PHP mail were disabled. No transport was exercised.

**F7 · Backlog.** [The Config change](https://github.com/brightnucleus/chainmail/commit/7e519a863e738455e9fe26fd8ed82f34b79bf716)
preserves defaults and accepts a nested override. Reversing the three
BasicTemplate sections reversed the rendered sequence in both formats
where lookup worked. Propose closing [#10](https://github.com/brightnucleus/chainmail/issues/10)
as implemented. Defer [#9](https://github.com/brightnucleus/chainmail/issues/9).
The lookup fix required no shared base class. Both reports remain open.

### Recheck the section override without sending

In an empty directory on PHP 8.6 with mbstring, install the tested revisions.
Run the PHP step offline. It checks the override before rendering and never
calls `sendTo()`. Both lines showed `""` on the original code and
`"FOOTERBODYHEADER"` with the explicit extension in F6.

```sh
composer --no-plugins --no-scripts --no-interaction require \
  'brightnucleus/chainmail:dev-master#8bed8586643fd8ec080ca2e4eca6e0d750f3a5bf' \
  'brightnucleus/config:0.5.1' 'brightnucleus/view:0.5.1' 'doctrine/collections:1.8.0'
php -d disable_functions=mail <<'PHP'
<?php
use BrightNucleus\ChainMail\ChainMail;
use BrightNucleus\Config\ConfigFactory;

require 'vendor/autoload.php';
$order = ['FooterSection', 'BodySection', 'HeaderSection'];
$config = ConfigFactory::create(['templates' => ['BasicTemplate' => ['sections' => $order]]]);
foreach (['html', 'text'] as $format) {
    $mail = (new ChainMail($config))->createMail($format);
    if ($mail->getTemplate()->getUsedSections() !== $order) {
        throw new RuntimeException('Section override failed');
    }
    foreach (['Header', 'Body', 'Footer'] as $name) {
        $mail->addSection($name . 'Section', strtoupper($name));
    }
    $output = $mail->render([]);
    $text = preg_replace('/\s+/', '', strip_tags($output));
    echo $format, ' ', json_encode($text), PHP_EOL;
}
PHP
```

## PHP compatibility

**F8 · PHP diagnostics.** PHP 8.6 lint found nine implicit nullable
parameters in Admin Page, two in Form and one in Chainmail. Chainmail
also uses deprecated `${recipient}` interpolation and passes an object
to `array_walk()` at runtime. No package declares a PHP minimum. If
maintenance resumes, bound the dependencies against tested versions and
resolve the diagnostics before release. Apply [D2](decisions.md#d2--separate-current-php-support-from-the-next-release)
to a future Admin Page release and review each untagged project separately.
