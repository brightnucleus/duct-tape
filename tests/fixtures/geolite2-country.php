<?php declare(strict_types=1);

// Run from the disposable Composer project in docs/geolite2-country.md.
use GeoIp2\Database\Reader;
use GeoIp2\Exception\AddressNotFoundException;
use MaxMind\Db\Reader\InvalidDatabaseException;

require getcwd() . '/vendor/autoload.php';

const DATABASE = 'GeoLite2-Country.mmdb';

function check(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

function fixture(string $name, string $hash): string
{
    $bytes = file_get_contents($name);
    check($bytes !== false && hash('sha256', $bytes) === $hash, "Expected the pinned test file $name.");
    return $bytes;
}

function verifyCountry(string $path): void
{
    $reader = new Reader($path);
    try {
        check($reader->metadata()->databaseType === 'GeoLite2-Country', 'Wrong edition.');
        check($reader->country('2.125.160.216')->country->isoCode === 'GB', 'IPv4 lookup failed.');
        check($reader->country('2001:218::')->country->isoCode === 'JP', 'IPv6 lookup failed.');
        try {
            $reader->country('192.0.2.1');
            throw new RuntimeException('Unexpected country for an absent address.');
        } catch (AddressNotFoundException $e) {
            // A lookup miss is distinct from an unusable database.
        }
    } finally {
        $reader->close();
    }
}

// The v8 client requests metadata first and only fetches a tarball for a new digest.
function respond($server, string $path, string $body, bool $interrupt = false): void
{
    $client = stream_socket_accept($server, 5);
    check($client !== false, "Missing request to $path.");
    try {
        stream_set_timeout($client, 5);
        $request = fgets($client);
        check($request !== false && str_starts_with($request, "GET $path HTTP/"), 'Unexpected request URL.');
        do {
            $line = fgets($client);
            check($line !== false, 'Incomplete request.');
        } while ($line !== "\r\n");
        $headers = "HTTP/1.1 200 OK\r\nConnection: close\r\nLast-Modified: Thu, 22 Oct 2026 18:52:57 GMT\r\n"
            . 'Content-Length: ' . strlen($body) . "\r\n\r\n";
        fwrite($client, $headers . ($interrupt ? substr($body, 0, intdiv(strlen($body), 2)) : $body));
    } finally {
        fclose($client);
    }
}

function runUpdater(string $binary, string $dir, string $case, string $after): array
{
    $server = stream_socket_server('tcp://127.0.0.1:0');
    check($server !== false, 'Cannot listen on loopback.');
    $host = 'http://' . stream_socket_get_name($server, false);
    $file = $case === 'no configuration' ? "$dir/absent" : "$dir/GeoIP.conf";
    // Replace the child environment so a real account, host or proxy cannot be inherited.
    $process = proc_open([$binary, '-v', '-f', $file, '-d', "$dir/stage"],
        [1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipes, $dir, ['GEOIPUPDATE_HOST' => $host]);
    check(is_resource($process), 'Cannot start geoipupdate.');
    try {
        $bytes = $case === 'unreadable database' ? 'not a database' : $after;
        if ($case !== 'no configuration') {
            $metadata = [
                'date' => '2026-10-22',
                'edition_id' => 'GeoLite2-Country',
                'md5' => md5($case === 'bad checksum' ? 'different bytes' : $bytes),
            ];
            respond($server, '/geoip/updates/metadata?edition_id=GeoLite2-Country',
                json_encode(['databases' => [$metadata]], JSON_THROW_ON_ERROR));
        }
        if ($case !== 'no configuration' && $case !== 'unchanged') {
            $tar = "$dir/$case.tar";
            $archive = new PharData($tar);
            $archive->addFromString('edition/' . ($case === 'missing database' ? 'README' : DATABASE), $bytes);
            unset($archive);
            respond($server, '/geoip/databases/GeoLite2-Country/download?date=20261022&suffix=tar.gz',
                gzencode(file_get_contents($tar)), $case === 'interrupted transfer');
        }
        // Reject unexpected downloads or retries instead of leaving them waiting for a response.
        fclose($server);
        $output = stream_get_contents($pipes[1]);
    } finally {
        if (is_resource($server)) {
            fclose($server);
            proc_terminate($process);
        }
        fclose($pipes[1]);
        $exit = proc_close($process);
    }
    return [$exit, $output];
}

$binary = isset($argv[1]) ? realpath($argv[1]) : false;
check($binary && is_file($binary) && is_executable($binary), 'Pass the path to geoipupdate v8.0.0.');
$before = fixture('before.mmdb', '6996ce679243c7f719b901ebe3b490048af2fb5965163f083857533841154fd8');
$after = fixture('after.mmdb', '187c0dc21096076823cef76eb135d85b53c1aa06cc32a83ca07864d7b9c98ead');
$dir = sys_get_temp_dir() . '/geolite-' . bin2hex(random_bytes(8));
umask(0077);
check(mkdir($dir), 'Cannot create private workspace.');
try {
    $live = "$dir/" . DATABASE;
    $staged = "$dir/stage/" . DATABASE;
    check(mkdir("$dir/stage"), 'Cannot create staging directory.');
    file_put_contents($live, $before);
    verifyCountry($live);
    $nonce = bin2hex(random_bytes(16));
    file_put_contents("$dir/GeoIP.conf", "AccountID 1\nLicenseKey $nonce\nEditionIDs GeoLite2-Country\nRetryFor 0s\n");

    foreach ([
        'no configuration' => 'Error loading configuration',
        'bad checksum' => 'does not match expected md5',
        'missing database' => 'does not contain an mmdb file',
        'interrupted transfer' => 'unexpected EOF',
        'unreadable database' => null,
        'update' => null,
        'unchanged' => null,
    ] as $case => $expectedError) {
        $original = file_get_contents($live);
        check(copy($live, $staged), 'Cannot seed staging.');
        [$exit, $output] = runUpdater($binary, $dir, $case, $after);
        check(!str_contains($output, $nonce) && !str_contains($output, base64_encode("1:$nonce")),
            'Unexpected account data in output.');
        check(file_get_contents($live) === $original, "$case changed the live database before validation.");
        if ($expectedError !== null) {
            check($exit !== 0 && str_contains($output, $expectedError), "Wrong failure for $case.");
            check(file_get_contents($staged) === $original, "$case changed the staged database.");
        } else {
            check($exit === 0, "Updater failed for $case.");
            try {
                verifyCountry($staged);
                check($case !== 'unreadable database', 'Invalid database passed validation.');
                if ($original !== file_get_contents($staged)) {
                    check(rename($staged, $live), 'Cannot promote the validated file.');
                }
            } catch (InvalidDatabaseException $e) {
                check($case === 'unreadable database', 'Unexpected invalid database.');
            }
        }
        $expected = in_array($case, ['update', 'unchanged'], true) ? $after : $before;
        check(file_get_contents($live) === $expected, "Wrong live bytes after $case.");
        verifyCountry($live);
        echo "ok $case\n";
    }
} finally {
    foreach (["$dir/stage", $dir] as $folder) {
        if (is_dir($folder)) {
            foreach (new FilesystemIterator($folder) as $file) {
                unlink($file->getPathname());
            }
            rmdir($folder);
        }
    }
}
