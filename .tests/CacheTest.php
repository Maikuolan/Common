<?php
/**
 * Cache handler tests file.
 *
 * This file is a part of the "common classes package", utilised by a number of
 * packages and projects, including CIDRAM and phpMussel.
 * @link https://github.com/Maikuolan/Common
 *
 * The same behaviour tests are run against every caching mechanism available.
 * Mechanisms which need no external service (array, flatfile, PDO with SQLite,
 * and APCu when enabled) are used automatically. Mechanisms which need a
 * running service are only used when explicitly enabled, because the tests
 * clear the cache, which would destroy any real data held by that service:
 *
 * COMMON_CACHE_TESTS_REDIS=host:port[:database number]
 * COMMON_CACHE_TESTS_MEMCACHED=host:port
 *
 * Mechanisms which can't be used are skipped, unless they're listed (comma
 * separated) by the following, in which case they cause the tests to fail.
 * This is for CI, so that a broken setup can't pass silently:
 *
 * COMMON_CACHE_TESTS_REQUIRE=APCu,Memcached,PDO,Redis
 *
 * Set COMMON_CACHE_TESTS_VERBOSE=1 to print every check as it passes.
 */

/**
 * If this file remains intact after deploying the package to production,
 * preventing it from running outside of Composer may be useful as a means of
 * preventing potential attackers from hammering it and needlessly wasting
 * cycles at the server.
 */
if (!isset($_SERVER['COMPOSER_BINARY'])) {
    die;
}

require_once $ClassesDir . 'Context.php';
require $ClassesDir . $Case . '.php';

/** Where the flatfile and SQLite databases are put. */
$CacheTestDir = \sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'common-cache-test-' . \bin2hex(\random_bytes(4));
\mkdir($CacheTestDir);
\register_shutdown_function(function () use ($CacheTestDir) {
    foreach (\glob($CacheTestDir . DIRECTORY_SEPARATOR . '*') ?: [] as $CacheTestFile) {
        @\unlink($CacheTestFile);
    }
    @\rmdir($CacheTestDir);
});

/** Mechanisms which must be available (or else the tests fail). */
$CacheTestRequired = \array_filter(\array_map('trim', \explode(',', \strtolower((string)\getenv('COMMON_CACHE_TESTS_REQUIRE')))));

/** Set to print every passed check too (useful for locating a crash). */
$CacheTestVerbose = (bool)\getenv('COMMON_CACHE_TESTS_VERBOSE');

/** Reports a failed check, and stops. */
$CacheTestName = '';
$CacheTestCheck = function ($Condition, string $What) use (&$CacheTestName, &$ExitCode, $Case, $CacheTestVerbose) {
    $ExitCode++;
    if ($CacheTestVerbose) {
        echo '  ' . ($Condition ? 'ok' : 'FAIL') . ': ' . $What . PHP_EOL;
    }
    if (!$Condition) {
        echo 'Test failed: ' . $Case . ' [' . $CacheTestName . '] ' . $What . PHP_EOL;
        exit($ExitCode);
    }
};

/**
 * Mechanisms. "Persistent" means entries outlive the object. "Shared" means
 * several objects can safely write to the same store at the same time.
 * Returns a new connected object, or null when not available.
 */
$CacheTestMechanisms = [
    'Array' => ['Persistent' => false, 'Shared' => false, 'Using' => '', 'Make' => function (string $Prefix) {
        $Cache = new \Maikuolan\Common\Cache([]);
        $Cache->Prefix = $Prefix;
        return $Cache->connect() ? $Cache : null;
    }],
    'Flatfile' => ['Persistent' => true, 'Shared' => false, 'Using' => 'FF', 'Make' => function (string $Prefix) use ($CacheTestDir) {
        $Cache = new \Maikuolan\Common\Cache();
        $Cache->FFDefault = $CacheTestDir . DIRECTORY_SEPARATOR . 'cache.dat';
        $Cache->Prefix = $Prefix;
        return $Cache->connect() ? $Cache : null;
    }],
    'PDO' => ['Persistent' => true, 'Shared' => true, 'Using' => 'PDO', 'Make' => function (string $Prefix) use ($CacheTestDir) {
        if (!\extension_loaded('pdo_sqlite')) {
            return null;
        }
        $Cache = new \Maikuolan\Common\Cache();
        $Cache->EnablePDO = true;
        $Cache->PDOdsn = 'sqlite:' . $CacheTestDir . DIRECTORY_SEPARATOR . 'cache.db';
        $Cache->Prefix = $Prefix;
        return $Cache->connect() ? $Cache : null;
    }],
    'APCu' => ['Persistent' => true, 'Shared' => true, 'Using' => 'APCu', 'Make' => function (string $Prefix) {
        if (!\extension_loaded('apcu') || !\ini_get('apc.enabled') || (PHP_SAPI === 'cli' && !\ini_get('apc.enable_cli'))) {
            return null;
        }
        $Cache = new \Maikuolan\Common\Cache();
        $Cache->EnableAPCu = true;
        $Cache->Prefix = $Prefix;
        return $Cache->connect() ? $Cache : null;
    }],
    'Redis' => ['Persistent' => true, 'Shared' => true, 'Using' => 'Redis', 'Make' => function (string $Prefix) {
        $Where = \explode(':', (string)\getenv('COMMON_CACHE_TESTS_REDIS'));
        if (!\extension_loaded('redis') || \count($Where) < 2) {
            return null;
        }
        $Cache = new \Maikuolan\Common\Cache();
        $Cache->EnableRedis = true;
        $Cache->RedisHost = $Where[0];
        $Cache->RedisPort = (int)$Where[1];
        $Cache->RedisDatabaseNumber = (int)($Where[2] ?? 0);
        $Cache->Prefix = $Prefix;
        return $Cache->connect() ? $Cache : null;
    }],
    'Memcached' => ['Persistent' => true, 'Shared' => true, 'Using' => 'Memcached', 'Make' => function (string $Prefix) {
        $Where = \explode(':', (string)\getenv('COMMON_CACHE_TESTS_MEMCACHED'));
        if (!\extension_loaded('memcached') || \count($Where) < 2) {
            return null;
        }
        $Cache = new \Maikuolan\Common\Cache();
        $Cache->EnableMemcached = true;
        $Cache->MemcachedHost = $Where[0];
        $Cache->MemcachedPort = (int)$Where[1];
        $Cache->Prefix = $Prefix;
        return $Cache->connect() ? $Cache : null;
    }]
];

/** The sorted names of everything in a cache. */
$CacheTestKeys = function ($Cache) {
    $Keys = \array_map('strval', \array_keys($Cache->getAllEntries()));
    \sort($Keys);
    return $Keys;
};

foreach ($CacheTestMechanisms as $CacheTestName => $CacheTestMechanism) {
    $Make = $CacheTestMechanism['Make'];
    $Check = $CacheTestCheck;
    $Persistent = $CacheTestMechanism['Persistent'];
    $Keys = $CacheTestKeys;

    /** Skip (or fail, when required) any mechanism which isn't available. */
    $Cache = $Make('');
    if ($Cache === null || $Cache->Using !== $CacheTestMechanism['Using']) {
        if (\in_array(\strtolower($CacheTestName), $CacheTestRequired, true)) {
            $ExitCode++;
            echo 'Test failed: ' . $Case . ' [' . $CacheTestName . '] is required, but isn\'t available.' . PHP_EOL;
            exit($ExitCode);
        }
        echo 'Skipped: ' . $Case . ' [' . $CacheTestName . '] isn\'t available.' . PHP_EOL;
        continue;
    }
    echo 'Running: ' . $Case . ' [' . $CacheTestName . ']' . PHP_EOL;
    $Cache->clearCache();
    $Check(\count($Cache) === 0, 'A cleared cache should be empty.');

    /** Missing entries. */
    $Check($Cache->getEntry('missing') === false, 'Missing entries should be false.');
    $Check(!isset($Cache['missing']), 'Missing entries shouldn\'t be set.');
    $Check($Cache->deleteEntry('missing') === false, 'Deleting a missing entry should fail.');

    /** Scalars, arrays, and awkward values. */
    $Check($Cache->setEntry('str', 'Hello', 0) === true, 'Setting a string should succeed.');
    $Check($Cache->getEntry('str') === 'Hello', 'String round trip.');
    $Check(isset($Cache['str']), 'Existing entries should be set.');
    $Cache->setEntry('int', 123, 0);
    $Check((string)$Cache->getEntry('int') === '123', 'Integer round trip.');
    $Arr = ['a' => 1, 'b' => ['c' => 'd', 'e' => [true, null, 1.5]]];
    $Cache->setEntry('arr', $Arr, 0);
    $Check($Cache->getEntry('arr') === $Arr, 'Array round trip.');
    $Cache->setEntry('empty', '', 0);
    $Check($Cache->getEntry('empty') === '', 'Empty string round trip.');
    $Check(isset($Cache['empty']), 'Empty strings should count as existing.');
    $Awkward = "Line 1\nLine 2\t\"quoted\" 'single' \\ é 日本語";
    $Cache->setEntry('awkward', $Awkward, 0);
    $Check($Cache->getEntry('awkward') === $Awkward, 'Awkward string round trip.');
    $Cache->setEntry('str', 'Overwritten', 0);
    $Check($Cache->getEntry('str') === 'Overwritten', 'Overwriting an entry.');
    $Check($Keys($Cache) === ['arr', 'awkward', 'empty', 'int', 'str'], 'Names of all entries.');
    $Check(\count($Cache) === 5, 'Count of all entries.');

    /** Array access. */
    $Cache['offset'] = 'value';
    $Check($Cache['offset'] === 'value' && isset($Cache['offset']), 'Array access set and get.');
    unset($Cache['offset']);
    $Check(!isset($Cache['offset']) && $Cache['offset'] === false, 'Array access unset.');

    /** Deleting. */
    $Check($Cache->deleteEntry('str') === true, 'Deleting an existing entry should succeed.');
    $Check($Cache->getEntry('str') === false && !isset($Cache['str']), 'Deleted entries should be gone.');
    $Check(\count($Cache) === 4, 'Count after deleting.');

    /** Long names (which are hashed to fit key size limits). */
    foreach ([\Maikuolan\Common\Cache::KEY_SIZE_LIMIT, \Maikuolan\Common\Cache::KEY_SIZE_LIMIT + 1, 300] as $Length) {
        $Long = \str_repeat('k', $Length);
        $Check($Cache->setEntry($Long, 'long', 0) === true, 'Setting a ' . $Length . ' byte name.');
        $Check($Cache->getEntry($Long) === 'long' && isset($Cache[$Long]), 'Getting a ' . $Length . ' byte name.');
        $Check(\count($Cache) === 5, 'Counting a ' . $Length . ' byte name.');
        $Check($Cache->deleteEntry($Long) === true && $Cache->getEntry($Long) === false, 'Deleting a ' . $Length . ' byte name.');
    }
    $Check(\count($Cache) === 4, 'Count after long names.');

    /** Counters. */
    $Check($Cache->incEntry('counter', 5) === true, 'Incrementing a missing counter should succeed.');
    $Check((string)$Cache->getEntry('counter') === '5', 'Incrementing a missing counter sets it.');
    $Cache->incEntry('counter', 2);
    $Cache->decEntry('counter', 3);
    $Check((string)$Cache->getEntry('counter') === '4', 'Incrementing then decrementing.');
    $Check($Cache->incEntry('timed', 1, 100) === true && (string)$Cache->getEntry('timed') === '1', 'Incrementing with a TTL.');
    $Check($Cache->decEntry('down', 1) === true && isset($Cache['down']), 'Decrementing a missing counter should succeed.');
    /** Memcached counters can't be negative (see the documentation for decEntry). */
    $Negative = $CacheTestName === 'Memcached' ? '0' : '-1';
    $Check((string)$Cache->getEntry('down') === $Negative, 'Decrementing a missing counter.');
    $Cache->incEntry('floor', 2);
    $Cache->decEntry('floor', 5);
    $Check((string)$Cache->getEntry('floor') === ($CacheTestName === 'Memcached' ? '0' : '-3'), 'Decrementing below zero.');
    $Cache->deleteEntry('floor');
    $Check(\in_array('counter', $Keys($Cache), true), 'Counters should be listed.');
    $Check(\count($Cache) === 7, 'Counters should be counted.');

    /** Setting many. */
    $Check($Cache->setEntries([
        'many1' => 'one',
        'many2' => ['Data' => 'two', 'Time' => 3600],
        'many3' => ['Data' => 'three', 'Time' => 0],
        'many4' => ['Data' => 'four', 'Time' => 60]
    ]) === true, 'Setting many entries should succeed.');
    $Check($Cache->getEntry('many1') === 'one' && $Cache->getEntry('many2') === 'two' && $Cache->getEntry('many3') === 'three' && $Cache->getEntry('many4') === 'four', 'Getting many entries.');
    $Check(\count($Cache) === 11, 'Count after setting many.');

    /** Patterns. */
    $Found = \array_map('strval', \array_keys($Cache->getAllEntriesWhere('~^many[13]$~')));
    \sort($Found);
    $Check($Found === ['many1', 'many3'], 'Getting entries by pattern.');
    $Check($Cache->deleteAllEntriesWhere('~^many~') === true, 'Deleting by pattern should succeed.');
    $Check(!isset($Cache['many1']) && !isset($Cache['many4']) && isset($Cache['arr']), 'Deleting by pattern removes only matches.');
    $Check($Keys($Cache) === ['arr', 'awkward', 'counter', 'down', 'empty', 'int', 'timed'], 'Names after deleting by pattern.');
    $Check($Cache->deleteAllEntriesWhere('~^nothing~') === false, 'Deleting by a pattern with no matches should fail.');

    /** Clearing. */
    $Check($Cache->clearCache() === true, 'Clearing should succeed.');
    $Check(\count($Cache) === 0 && $Keys($Cache) === [] && $Cache->getEntry('arr') === false, 'Everything gone after clearing.');

    /** Time to live. */
    $Cache->setEntry('expires', 'soon', 1);
    $Cache->setEntry('lasts', 'long', 3600);
    $Cache->setEntry('forever', 'always', 0);
    $Check($Cache->getEntry('expires') === 'soon' && isset($Cache['expires']), 'Entries should exist before expiring.');
    if ($Persistent) {
        $Cache = null;
    }
    \sleep(2);
    if ($Persistent) {
        $Cache = $Make('');
    }
    $Check($Cache->getEntry('expires') === false && !isset($Cache['expires']), 'Entries should expire.');
    $Check($Cache->getEntry('lasts') === 'long' && $Cache->getEntry('forever') === 'always', 'Other entries shouldn\'t expire.');
    $Check($Keys($Cache) === ['forever', 'lasts'], 'Expired entries shouldn\'t be listed.');
    if ($Persistent) {
        $Cache = null;
        $Cache = $Make('');
        $Check(\count($Cache) === 2, 'Expired entries shouldn\'t be counted.');
    }
    $Cache->clearCache();

    /** Expiry noticed by an object which is already in use (not just by a new one). */
    $Cache->setEntry('stays', 'x', 0);
    $Cache->setEntry('briefly', 'y', 1);
    $Check(\count($Cache) === 2 && $Keys($Cache) === ['briefly', 'stays'], 'Entries before expiring.');
    \sleep(2);
    $Check(\count($Cache) === 1 && $Keys($Cache) === ['stays'] && $Cache->getEntry('briefly') === false, 'An object in use should notice expiry.');
    $Cache->clearCache();

    /** Persistence (entries outlive the object). */
    if ($Persistent) {
        $Cache->setEntry('one', '1', 0);
        $Cache->setEntry('two', ['2' => 'two'], 3600);
        $Cache->setEntries(['three' => '3']);
        $Cache->incEntry('four', 4);
        $Cache = null;
        $Cache = $Make('');
        $Check(\count($Cache) === 4 && $Keys($Cache) === ['four', 'one', 'three', 'two'], 'A new object should see existing entries.');
        $Check($Cache->getEntry('one') === '1' && $Cache->getEntry('three') === '3', 'A new object should get existing entries.');
        $Check($Cache->deleteEntry('one') === true && $Cache->deleteAllEntriesWhere('~^t~') === true, 'Deleting from a new object.');
        $Cache = null;
        $Cache = $Make('');
        $Check($Keys($Cache) === ['four'], 'Deletions should persist.');
        $Check($Cache->deleteEntry('four') === true, 'Deleting the last entry.');
        $Cache = null;
        $Cache = $Make('');
        $Check(\count($Cache) === 0 && $Keys($Cache) === [], 'A cache emptied by deleting should be empty for a new object.');
        $Cache->setEntry('again', 'x', 0);
        $Cache = null;
        $Cache = $Make('');
        $Check(\count($Cache) === 1, 'Entries can be added after being emptied.');
        $Cache->clearCache();
        $Cache = null;
    }

    /** Several objects sharing one store at the same time (nobody's entries should be lost). */
    if ($CacheTestMechanism['Shared']) {
        $First = $Make('');
        $Second = $Make('');
        $First->clearCache();
        $First->setEntry('fromFirst', '1', 0);
        $Second->setEntry('fromSecond', '2', 0);
        $First->setEntry('both', '1', 0);
        $Second->setEntry('both', '2', 0);
        $Second->setEntry('doomed', '2', 0);
        $First = null;
        $Second = null;
        $Third = $Make('');
        $Check($Keys($Third) === ['both', 'doomed', 'fromFirst', 'fromSecond'] && \count($Third) === 4, 'Concurrent objects shouldn\'t lose each other\'s entries.');
        $Fourth = $Make('');
        $Third->deleteEntry('doomed');
        $Fourth->setEntry('added', '4', 0);
        $Third = null;
        $Fourth = null;
        $Fifth = $Make('');
        $Check($Keys($Fifth) === ['added', 'both', 'fromFirst', 'fromSecond'], 'Concurrent additions and deletions.');
        $Fifth->clearCache();
        $Fifth = null;
    }

    /** Prefixes (one object at a time, because not every mechanism supports sharing). */
    if ($Persistent) {
        $Cache = null;
        $With = function (string $Prefix, callable $Do) use ($Make) {
            $Object = $Make($Prefix);
            $Do($Object);
        };
        $With('', function ($Object) {
            $Object->clearCache();
        });
        $With('pfxa_', function ($Object) {
            $Object->setEntry('shared', 'fromA', 0);
            $Object->setEntry('onlyA', 'A', 0);
            $Object->setEntries(['manyA' => 'A']);
        });
        $With('pfxb_', function ($Object) {
            $Object->setEntry('shared', 'fromB', 0);
        });
        /** A prefix which would match the first, if the underscore were treated as a wildcard. */
        $With('pfxaX', function ($Object) {
            $Object->setEntry('shared', 'fromTrap', 0);
            $Object->setEntry('onlyTrap', 'T', 0);
        });
        $With('pfxa_', function ($Object) use ($Check, $Keys) {
            $Check($Object->getEntry('shared') === 'fromA', 'Prefixes should separate entries with the same name.');
            $Check($Keys($Object) === ['manyA', 'onlyA', 'shared'] && \count($Object) === 3, 'Listing and counting should only include the object\'s prefix.');
        });
        $With('pfxb_', function ($Object) use ($Check, $Keys) {
            $Check($Object->getEntry('shared') === 'fromB' && $Keys($Object) === ['shared'] && \count($Object) === 1, 'Listing and counting another prefix.');
        });
        $With('pfxa_', function ($Object) use ($Check) {
            $Check($Object->deleteAllEntriesWhere('~^.~') === true && \count($Object) === 0, 'Deleting by pattern with a prefix.');
        });
        $With('pfxb_', function ($Object) use ($Check) {
            $Check($Object->getEntry('shared') === 'fromB', 'Deleting by pattern should only affect the object\'s prefix.');
        });
        $With('pfxaX', function ($Object) use ($Check) {
            $Check($Object->getEntry('shared') === 'fromTrap' && \count($Object) === 2, 'Prefixes with characters special to the store shouldn\'t match others.');
        });
        $With('', function ($Object) {
            $Object->clearCache();
        });
    } else {
        $Cache = $Make('pfx_');
        $Cache->setEntry('k', 'v', 0);
        $Check(\array_keys($Cache->exposeWorkingDataArray()) === ['pfx_k'] && $Cache->getEntry('k') === 'v', 'Prefixing an array.');
    }
    $Cache = null;

    /** Memcached keeps its own index of names (it can't list keys), which is split into parts and shared. */
    if ($CacheTestName === 'Memcached') {
        $Where = \explode(':', (string)\getenv('COMMON_CACHE_TESTS_MEMCACHED'));
        $Raw = new \Memcached();
        $Raw->addServer($Where[0], (int)$Where[1]);

        /** An index written by an earlier version (a single item) should still be understood, then migrated. */
        $Make('')->clearCache();
        $Raw->set('old_pfx_' . 'a', 'A', 0);
        $Raw->set('old_pfx_' . 'b', 'B', 0);
        $Raw->set('old_pfx___Indexes', "a\nb", 0);
        $Old = $Make('old_pfx_');
        $Check(\count($Old) === 2 && $Keys($Old) === ['a', 'b'], 'An index from an earlier version should be read.');
        $Old->setEntry('c', 'C', 0);
        $Old = null;
        $Old = $Make('old_pfx_');
        $Check($Keys($Old) === ['a', 'b', 'c'], 'An index from an earlier version should be kept after being migrated.');
        $Check($Raw->get('old_pfx___Indexes') === false, 'The earlier version\'s index item should be removed once migrated.');
        $Old->clearCache();
        $Old = null;

        /** Far more names than fit in one item (the default limit is 1MB). */
        $Many = [];
        for ($Number = 0; $Number < 30000; $Number++) {
            $Many['a-fairly-long-cache-entry-name-number-' . $Number] = (string)$Number;
        }
        $Big = $Make('big_');
        $Check($Big->setEntries($Many) === true, 'Setting a very large number of entries.');
        $Big = null;
        $Big = $Make('big_');
        $Check(\count($Big) === 30000, 'The index should track a very large number of entries.');
        $Check($Big->getEntry('a-fairly-long-cache-entry-name-number-29999') === '29999', 'Getting from a very large cache.');
        $Check($Big->deleteAllEntriesWhere('~number-1\d{4}$~') === true && \count($Big) === 20000, 'Deleting by pattern from a very large cache.');
        $Big->clearCache();
        $Big = null;
    }
    echo 'Passed: ' . $Case . ' [' . $CacheTestName . ']' . PHP_EOL;
}

/** Things which don't depend on the mechanism. */
$CacheTestName = 'General';
$Check = $CacheTestCheck;
$Cache = new \Maikuolan\Common\Cache(['preset' => 'value']);
$Cache->connect();
$Check($Cache->getEntry('preset') === 'value', 'Constructing with existing data.');

$Check($Cache->stripObjects(['a' => new \stdClass(), 'b' => 1, 'c' => ['d' => new \stdClass(), 'e' => 2]]) === ['b' => 1, 'c' => ['e' => 2]], 'Stripping objects.');
$Check($Cache->stripObjects(new \stdClass()) === false && $Cache->stripObjects('x') === 'x', 'Stripping objects from non-arrays.');

$Arr = ['a' => 1, 'b' => ['c' => 'd']];
$Check($Cache->unserializeEntry($Cache->serializeEntry($Arr)) === $Arr && $Cache->serializeEntry('plain') === 'plain' && $Cache->unserializeEntry('plain') === 'plain', 'Serializing entries.');

$Expired = ['old' => ['Data' => 1, 'Time' => 1], 'new' => ['Data' => 2, 'Time' => \time() + 100], 'plain' => 3];
$Check($Cache->clearExpired($Expired) === true && \array_keys($Expired) === ['new', 'plain'] && $Cache->clearExpired($Expired) === false, 'Clearing expired entries.');

/** Sensitive values shouldn't be exposed by dumps (relies on attributes, so PHP >= 8). */
if (PHP_VERSION_ID >= 80000) {
    $Cache->PDOpassword = 'hunter2-should-not-appear';
    \ob_start();
    \var_dump($Cache);
    \print_r($Cache);
    $Dump = \ob_get_clean();
    $Check(\strpos($Dump, 'hunter2-should-not-appear') === false && \strpos($Dump, 'preset') !== false, 'Sensitive properties shouldn\'t be dumped.');
}
$Cache = null;
