# Migrating from Jasper Client

**20 December 2026** · [L5](https://github.com/brightnucleus/duct-tape/issues/28) · [E4](https://github.com/brightnucleus/duct-tape/issues/5)

**Jasper Client is frozen at [v0.1.3](https://github.com/brightnucleus/jasper-client/tree/d7abb92fdc8d67a35069aa4c80167fbe43260a2f).**
Under [D12](decisions.md#d12--freeze-jasper-client), no further maintenance
or releases are planned. Existing tags and the Packagist listing remain
available. [Migrate callers](#migrate-a-caller) to APIs approved by their operator.

## Which WSDL contains GetLineInformation?

**No binding was found in the ten HTTPS WSDLs configured by v0.1.3.**
The [shared schema](https://api.jasper.com/ws/schema/JasperAPI.xsd) defines
`GetLineInformationRequest` and `GetLineInformationResponse` with 1–50
`IMSI` and `IMSI_RES` entries respectively. All ten documents import this
schema. None of their 60 operations references those elements. The
[client builder](https://github.com/brightnucleus/jasper-client/blob/d7abb92fdc8d67a35069aa4c80167fbe43260a2f/src/AbstractClient.php#L180-L186)
adds the `Other` class map to each client. Even the generated request
leaves the IMSI unset and rejects `setIMSI()`.

Keep [upstream #1](https://github.com/brightnucleus/jasper-client/issues/1)
unverified. Ask the operator for the account's approved WSDL and imports.
Trace the input and output messages through the port type, binding, SOAP
action and service port. Confirm the account can use that operation in the
intended environment. Public documentation cannot establish that entitlement.

**F1 · Public contracts.** The [configured documents](https://github.com/brightnucleus/jasper-client/blob/d7abb92fdc8d67a35069aa4c80167fbe43260a2f/config/defaults.php)
matched 12 of 16 client methods by name on the selected service.

| HTTPS document | Bound operations | Matching v0.1.3 methods |
| --- | ---: | --- |
| [Echo](https://api.jasper.com/ws/schema/Echo.wsdl) | 1 | 1 of 1 |
| [Billing](https://api.jasper.com/ws/schema/Billing.wsdl) | 5 | 5 of 5 |
| [Terminal](https://api.jasper.com/ws/schema/Terminal.wsdl) | 25 | 6 of 10 |
| [NetworkAccess](https://api.jasper.com/ws/schema/NetworkAccess.wsdl) | 2 | No dedicated client |
| [Account](https://api.jasper.com/ws/schema/Account.wsdl), [Alert](https://api.jasper.com/ws/schema/Alert.wsdl), [Eventplan](https://api.jasper.com/ws/schema/Eventplan.wsdl), [GlobalSimTransfer](https://api.jasper.com/ws/schema/GlobalSimTransfer.wsdl), [Order](https://api.jasper.com/ws/schema/Order.wsdl), [Sms](https://api.jasper.com/ws/schema/Sms.wsdl) | 27 | No dedicated clients |

**F2 · Routing.** [TerminalClient](https://github.com/brightnucleus/jasper-client/blob/d7abb92fdc8d67a35069aa4c80167fbe43260a2f/src/TerminalClient.php)
sends `GetNetworkAccessConfig` and `EditNetworkAccessConfig` to Terminal.
Only NetworkAccess binds them. Neither `GetAllNetworkAccessConfigs` nor
`GetNetworkAccessConfigDetails` appeared in the ten documents. The extra
`add-routable-msisdn` entry in production points to the HTTP test host.
Its HTTPS hostname failed certificate verification. Leave that entry and
the HTTP sandbox outside the verified set.

**F3 · Generated types.** In the published class maps, 583 of 587 entries
loaded in isolation on Linux. Two refer to missing `Other` classes for
`AddRoutableMSISDN`. [AccountIds.php](https://github.com/brightnucleus/jasper-client/blob/d7abb92fdc8d67a35069aa4c80167fbe43260a2f/src/SoapTypes/Other/AccountIds.php)
declares two classes differing only in case. Loading the file is fatal.
Check the names used by older applications too. v0.1.1 changed the
`OtherClient` namespace to `Other`.

### Recheck the binding names offline

Run this in a directory containing approved local copies of the ten WSDLs.
It lists binding operations without resolving imports, running legacy
dependencies or sending requests. Review the full binding and its messages
if the list changes. The December snapshot had no WSDL imports.

```sh
php <<'PHP'
<?php
$services = ['Account', 'Alert', 'Billing', 'Echo', 'Eventplan',
    'GlobalSimTransfer', 'NetworkAccess', 'Order', 'Sms', 'Terminal'];
foreach ($services as $service) {
    $doc = new DOMDocument();
    if (!$doc->load($service . '.wsdl', LIBXML_NONET)) {
        throw new RuntimeException("Cannot load $service");
    }
    $xpath = new DOMXPath($doc);
    $xpath->registerNamespace('w', 'http://schemas.xmlsoap.org/wsdl/');
    $nodes = $xpath->query('/w:definitions/w:binding/w:operation/@name');
    if (!$nodes->length || $xpath->query('/w:definitions/w:import')->length) {
        throw new RuntimeException("Review $service and its imports");
    }
    foreach ($nodes as $node) {
        echo $service, ' ', $node->value, PHP_EOL;
    }
}
PHP
```

## Last combination reproduced offline

All four tags have the same [lock](https://github.com/brightnucleus/jasper-client/blob/d7abb92fdc8d67a35069aa4c80167fbe43260a2f/composer.lock).
On PHP 7.4.33 with SOAP and SimpleXML, Composer 2.11.4 installed the
v0.1.3 lock with and without development dependencies. It pins
`phpro/soap-client` 0.5.2, Guzzle 6.3.0, Config 0.4.10 and Exceptions
0.3.0. **This is historical evidence only.** The lock audit reported
32 runtime advisories and 38 including development packages. Fresh installs
failed even on PHP 7.4. PHP 8.0 and 8.6 also conflict with the SOAP client's
PHP 7 requirement. Keep Composer's platform and advisory checks enabled.

With networking disabled, a temporary harness used local service descriptions
and intercepted requests before transport. Synthetic replies verified Echo,
terminal details, modified terminals and billing usage. Checks covered the
selected address, SOAP action, serialized identifiers and dates, response
objects and translation of fault `100100`. All four network access calls
on Terminal failed before transport. The original PHPUnit 6.3
suite stopped during VCR setup. The only cassette in v0.1.3 is empty.
No live operation, production account or real device was tested. Keep
operator files, recordings and credentials out of Git and shared CI.

## Migrate a caller

**A1 · Check access.** Inventory the application's exact package lock,
custom types, operations, required fields and environments. Preserve a
working deployment and its approved configuration for rollback.
[Cisco's account comparison](https://developer.cisco.com/docs/control-center/)
lists REST for Essential and both REST and SOAP for Advantage. Obtain the
production base URL, permissions and limits from the operator's Knowledge
Base as described in [Getting Started](https://developer.cisco.com/docs/control-center/getting-started/).
Keep sandbox and production settings separate.

**A2 · Match behavior per operation.** Confirm which REST or SOAP operations
the operator supports for your account. Treat these documented REST calls as
candidates. Verify the input, result shape and errors before switching callers.

| Call | Candidate and compatibility check |
| --- | --- |
| M1 · `GetModifiedTerminals` | [Search Devices](https://developer.cisco.com/docs/control-center/search-devices/) requires `modifiedSince`. Preserve the time zone, status filter and account scope. Follow `lastPage` instead of expecting a page count. |
| M2 · `GetTerminalDetails` | [Get Device Details](https://developer.cisco.com/docs/control-center/get-device-details/) takes one ICCID per request. Preserve leading zeros, order and missing-device handling for batches. It cannot replace an IMSI-based line lookup. |
| M3 · `GetSessionInfo` | [Get Session Details](https://developer.cisco.com/docs/control-center/get-session-details/) can return the most recent session. Check both start and end times. Both are null for a device that has never connected. |
| M4 · `GetTerminalUsage` | [Get Device Usage](https://developer.cisco.com/docs/control-center/get-device-usage/) covers the current cycle to date. Confirm units, past cycles, invoices and itemized usage separately. |

**A3 · Verify before cutover.** Compare synthetic fixtures for one and many
results, empty pages, time boundaries, missing records and faults. For
operations without an approved equivalent, retain the existing integration
only while the operator supports it. Keep live checks separate and opt-in.
Avoid replaying edits. Remove the dependency after checking
`composer why brightnucleus/jasper-client` and testing both locked and
fresh installs. If results diverge, restore the previous application,
lock and configuration together and reconcile any writes.
