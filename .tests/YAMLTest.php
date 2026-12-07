<?php
/**
 * YAML handler tests file.
 *
 * This file is a part of the "common classes package", utilised by a number of
 * packages and projects, including CIDRAM and phpMussel.
 * @link https://github.com/Maikuolan/Common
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

require $ClassesDir . $Case . '.php';

$ExpectedForSyntax = [
    'Deep outermost' => [
        'Deep outer' => [
            'Deep inner' => [
                'Deep innermost' => 'Thus, from here, within this variable, a value is inserted'
            ]
        ]
    ],
    'String foo' => 'Bar',
    'Integer foo' => 1234,
    'Float foo' => 123.4,
    'Example implicit numeric array' => ['Bar0', 'Bar1', 'Bar2', 'Bar3'],
    'Example explicit numeric array' => ['Bar0', 'Bar1', 'Bar2', 'Bar3'],
    'Example associative array' => [
        'Foo1' => 'Bar1',
        'Foo2' => 'Bar2',
        'Foo3' => 'Bar3',
        'Foo4' => 'Bar4'
    ],
    'Example null set' => [
        'Bar0' => null,
        'Bar1' => null,
        'Bar2' => null,
        'Bar3' => null
    ],
    'Example mixed multi-dimensional array' => [
        0 => 'Bar0',
        1 => 'Bar1',
        2 => 'Bar2',
        3 => 'Bar3',
        'xFooX' => 'xBarX',
        'Some int' => 4567,
        'Sub array' => [
            'Hello' => 'World',
            'Sub-sub array' => [
                'Foobar' => 'Barfoo'
            ]
        ]
    ],
    'Multi-line example' => "h e l l o - w o r l d\nhello-world",
    'Folded multi-line example' => 'Hello world. This is an example.',
    'Example booleans and null' => [
        'This is true' => true,
        'This is also true' => true,
        'This is false' => false,
        'This is also false' => false,
        'This is null' => null,
        'This is also null' => null
    ],
    'Testing anchors' => [
        'Anchored text push' => 'Some placeholder text.',
        'Anchored text pull' => 'Some placeholder text.'
    ],
    'Escaping test' => [
        'They said, "Our number is #123-456-789".',
        'こんにちは世界。 こんにちは世界。 こんにちは世界。 こんにちは世界。',
        'مرحبا بالعالم. مرحبا بالعالم.',
        '你好世界。 你好世界。 你好世界。 你好世界。'
    ],
    'Inserts test' => 'Hello world; Thus, from here, within this variable, a value is inserted; It should work, hopefully.',
    'Inline array example' => ['this', 'is', 'a', 'test.', 'Foo', 'Bar', true, false, 123],
    'Hexadecimal number notation' => 65536,
    'Binary number notation' => 16,
    'Octal number notation' => 4096,
    'Example explicit tags (type coercion)' => [
        'Normal string' => '123 Hello',
        'Make the string a bool' => true,
        'Make the string a float' => 123.0,
        'Make the string a null set' => ['123 Hello' => null],
        'Make the string a null' => null,
        'Make the string a numeric array' => ['123 Hello'],
        'Make the string an integer' => 123,
        'Make the string an integer from an anchor' => 123,
        'Normal integer' => 12345,
        'Make the integer a bool' => true,
        'Make the integer a float' => 12345.0,
        'Make the integer a null set' => [12345 => null],
        'Make the integer a null' => null,
        'Make the integer a numeric array' => [12345],
        'Make the integer a string' => '12345',
        'Make the integer a string from an anchor' => '12345',
        'Normal float' => 123.456,
        'Make the float a bool' => true,
        'Make the float a null' => null,
        'Make the float a string' => '123.456',
        'Make the float an integer' => 123,
        'Make the float an integer from an anchor' => 123,
        'Normal array' => ['Foo', 'Bar', 1],
        'Make the array a bool' => true,
        'Make the array a float' => 3.0,
        'Make the array a null set' => ['Foo' => null, 'Bar' => null, 1 => null],
        'Make the array a null' => null,
        'Make the array a numeric array' => ['Foo', 'Bar', 1],
        'Make the array an integer' => 3,
        'Make the array an integer from an anchor' => 3,
        'To bool' => [false, true, true, false, false, true, true, false, true, false],
        'To int' => [0, 1, 0, 0, 0, 1],
        'To string' => ['null', 'true', 'false']
    ],
    'Binary single-line example' => 'Hello world! :-)',
    'Binary multi-line example' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.',
    'Make the array into a null set' => ['Bar' => null, 'Baz' => null, 'Boo' => null],
    'Make the array sequential (numeric)' => ['Bar', 'Baz', 'Boo'],
    'Example flow mapping' => [
        'Foo' => 'Bar',
        'Foz' => 'Baz',
        'Far' => 'Boo'
    ],
    'Test ability to merge' => [
        'Foo' => 'Bar1',
        'Foz' => 'Baz1',
        'Far' => 'Boo1',
        'Moz' => 'Baz2',
        'Mar' => 'Boo2',
        'Lorem' => 'Ipsum',
        'Woo' => 'Bar3',
        'Hi there' => 'How are you',
        'What are you doing' => 'Reading a YAML file'
    ],
    'Blocky foo' => 'Bar1',
    'Blocky foz' => 'Baz1',
    'Blocky far' => 'Boo1',
    'Blocky lorem' => 'Blocky ipsum',
    'Blocky hello' => 'How are you',
    'What is happening' => 'Reading a YAML file',
    'Mixed flow style test 1' => ['Foo', 'Bar', [
        'Hello World' => 'Hello to the world! :-)',
        'Goodbye world' => 'Goodbye cruel world. :-(',
        'Oh hi there' => 'Oh hi there! ;-)'
    ], 'What\'s up buddy'],
    'Mixed flow style test 2' => [
        'Foo and bar' => ['Foo', 'Bar'],
        'Hellos and goodbyes' => [
            'Hello World' => 'Hello to the world! :-)',
            'Goodbye world' => 'Goodbye cruel world. :-(',
            'Oh hi there' => 'Oh hi there! ;-)'
        ],
        'Deeper' => [
            'And deeper' => [
                'And deepest' => ['What\'s up buddy', 'How\'re you']
            ]
        ]
    ],
    'Flattened array test 1' => [
        0 => 'Foo',
        1 => 'Bar',
        'Hello World' => 'Hello to the world! :-)',
        'Goodbye world' => 'Goodbye cruel world. :-(',
        'Oh hi there' => 'Oh hi there! ;-)',
        2 => 'What\'s up buddy',
        3 => 'How\'re you'
    ],
    'Flattened array test 2' => [
        'Somewhere to start' => 'Somewhere to go',
        0 => 'Foo',
        1 => 'Bar',
        'Hello World' => 'Hello to the world! :-)',
        'Goodbye world' => 'Goodbye cruel world. :-(',
        'Oh hi there' => 'Oh hi there! ;-)',
        2 => 'What\'s up buddy',
        3 => 'How\'re you',
        'Lorem ipsum' => 'Dolor sit amet, consectetur adipiscing elit.',
        'Sed do eiusmod tempor' => 'Incididunt ut labore et dolore magna aliqua.'
    ],
    'Test support for PHP functions in YAML' => [
        'String functions' => [
            'Test addslashes' => '\\\'\\"<>&',
            'Test bin2hex' => '48656c6c6f20776f726c642e',
            'Test hex2bin' => 'Hello world.',
            'Test html_entity_decode' => '\'"<>&',
            'Test htmlentities' => '&#039;&quot;&lt;&gt;&amp;',
            'Test htmlspecialchars' => '&#039;&quot;&lt;&gt;&amp;',
            'Test htmlspecialchars_decode' => '\'"<>&',
            'Test lcfirst' => 'hELLO WORLD.',
            'Test nl2br' => "Hello<br />\nworld.",
            'Test ord' => 72,
            'Test quotemeta' => '\\.\\\\\\+\\*\\?\\[\\^\\]\\(\\$\\)',
            'Test str_rot13' => 'Uryyb jbeyq.',
            'Test strip_tags' => 'Hello world.',
            'Test stripslashes' => 'Hello world.',
            'Test stripcslashes' => 'Hello world.',
            'Test strlen' => 12,
            'Test strrev' => '.dlrow olleH',
            'Test strtolower' => 'hello world.',
            'Test strtoupper' => 'HELLO WORLD.',
            'Test ucfirst' => 'Hello world.',
            'Test ucwords' => 'Hello World.'
        ],
        'Numeric functions' => [
            'Default number' => 123456789.87654321,
            'Default number int' => 123456789,
            'Test abs' => 123456789.87654321,
            'Test acos' => NAN,
            'Test acosh' => 19.324548953827964,
            'Test asin' => NAN,
            'Test asinh' => 19.324548953827964,
            'Test atan' => 1.5707963186948966,
            'Test atanh' => NAN,
            'Test ceil' => 123456790.0,
            'Test chr' => '',
            'Test cos' => -0.6711948791807985,
            'Test cosh' => INF,
            'Test decbin' => '111010110111100110100010101',
            'Test dechex' => '75bcd15',
            'Test decoct' => '726746425',
            'Test deg2rad' => 2154727.467288483,
            'Test exp' => INF,
            'Test expm1' => INF,
            'Test floor' => 123456789.0,
            'Test log10' => 8.09151498025276,
            'Test log1p' => 18.63140178136802,
            'Test rad2deg' => 7073553012.159353,
            'Test round' => 123456790.0,
            'Test sin' => 0.7412809414530185,
            'Test sinh' => INF,
            'Test tan' => -1.1044198405651737,
            'Test tanh' => 1.0,
            'Test sqrt' => 11111.1111
        ],
        'Hashes' => [
            'Test MD2' => '9a23cfa6aae6635b88d8d2ee28b23bc8',
            'Test MD5' => '764569e58f53ea8b6404f6fa7fc0247f',
            'Test SHA1' => 'e44f3364019d18a151cab7072b5a40bb5b3e274f',
            'Test SHA256' => 'aa3ec16e6acc809d8b2818662276256abfd2f1b441cb51574933f3d4bd115d11',
            'Test SHA512' => '70f460361a639767d665c14727b2f18bed18c8c6be6a6ad3950e976167ba57a8db214ac3ded3d7777e5eb20ea61a2f8a24d026d285cab4ba4d38dc1c410136f7',
            'Test Whirlpool' => 'b8b3eabbf098df12bd3430d4bd214d0cffafb2111e70da8e0315be9e81ecdfb2f64c61b5348ad46522a1094093982491e2f384a03fd4f9c18a055ddbe929f345'
        ]
    ],
    'Specification examples' => [
        '2.1. Collections' => [
            '2.1 Sequence of Scalars' => ['Mark McGwire', 'Sammy Sosa', 'Ken Griffey'],
            '2.2 Mapping Scalars to Scalars' => [
                'hr' => 65,
                'avg' => 0.278,
                'rbi' => 147
            ],
            '2.3 Mapping Scalars to Sequences' => [
                'american' => ['Boston Red Sox', 'Detroit Tigers', 'New York Yankees'],
                'national' => ['New York Mets', 'Chicago Cubs', 'Atlanta Braves']
            ],
            '2.4 Sequence of Mappings' => [[
                'name' => 'Mark McGwire',
                'hr' => 65,
                'avg' => 0.278
            ], [
                'name' => 'Sammy Sosa',
                'hr' => 63,
                'avg' => 0.288
            ]],
            '2.5 Sequence of Sequences' => [
                ['name', 'hr', 'avg'],
                ['Mark McGwire', 65, 0.278],
                ['Sammy Sosa', 63, 0.288]
            ],
            '2.6 Mapping of Mappings' => [
                'Mark McGwire' => ['hr' => 65, 'avg' => 0.278],
                'Sammy Sosa' => ['hr' => 63, 'avg' => 0.288]
            ],
            '2.12 Compact Nested Mapping' => [
                ['item' => 'Super Hoop', 'quantity' => 1],
                ['item' => 'Basketball', 'quantity' => 4],
                ['item' => 'Big Shoes', 'quantity' => 1]
            ]
        ],
        '2.3. Scalars' => [
            '2.16 Indentation determines scope' => [
                'name' => 'Mark McGwire',
                'accomplishment' => 'Mark set a major league home run record in 1998.',
                'stats' => "65 Home Runs\n0.278 Batting Average"
            ]
        ]
    ],
    'List support' => [
        'aa' => 'All keys same value.',
        'ab' => 'All keys same value.',
        'ac' => 'All keys same value.',
        'ad' => 'All keys same value.',
        'ba' => 'ww',
        'bb' => 'xx',
        'bc' => 'yy',
        'bd' => 'zz',
        '[ca, cb, cc, cd]' => ['vv', 'ww', 'xx', 'yy', 'zz'],
    ],
    'Support for entities' => (object)[
        'Hello World' => 'Hello World',
        'I am a number' => 123,
        'Does it work' => 'It works',
        'Recursive entity' => (object)[
            'Can it recurse' => 'Yes it can!'
        ]
    ],
    'Support for inline entities' => (object)[
        'Hello World' => 'Hello World',
        'I am a number' => 123,
        'Does it work' => 'It works'
    ],
    'A signed number' => 61,
    'An exact float' => 1.0,
    'A signed, exact float' => 1.0,
    'Same-indent lists' => [
        'First list' => ['Foo', 'Bar'],
        'Second list' => [['Name' => 'Baz', 'Tags' => ['Boo']], ['Name' => 'Moz']],
        'After the lists' => 'Mar'
    ],
    'Block anchors' => [
        'Base' => ['Foo' => 'Bar', 'Nested' => ['Baz' => 'Boo']],
        'Alias' => ['Foo' => 'Bar', 'Nested' => ['Baz' => 'Boo']],
        'Merged' => ['Foo' => 'Overridden', 'Nested' => ['Baz' => 'Boo']],
        'List' => ['One', 'Two'],
        'List alias' => ['One', 'Two'],
        'Entries' => [
            ['Moz' => 'Mar'],
            ['Moz' => 'Mar'],
            ['Moz' => 'Mar', 'Lorem' => 'Ipsum'],
            ['Moz' => 'Mar']
        ],
        'Text' => 'true',
        'Text alias' => 'true',
        'Flow merge' => ['Lorem' => 'Ipsum', 'Moz' => 'Mar']
    ],
    'Compact mappings in sequences' => [
        ['Key' => ['Foo' => 'Bar'], 'Other' => 'Baz'],
        ['Flow' => ['Foo' => 'Bar']]
    ],
    'End of file' => ':-)'
];

$ExpectedForSyntaxSerialised = serialize($ExpectedForSyntax);
$RawYAML = file_get_contents($TestsDir . 'fixtures' . DIRECTORY_SEPARATOR . 'syntax.yaml');

$Object = new \Maikuolan\Common\YAML($RawYAML);
if ($ExpectedForSyntaxSerialised !== serialize($Object->Data)) {
    echo 'Test failed: ' . $Case . ':L' . __LINE__ . '().' . PHP_EOL . 'Expected: ';
    var_dump($ExpectedForSyntax);
    echo PHP_EOL . 'Actual: ';
    var_dump($Object->Data);
    echo PHP_EOL;
    exit($ExitCode);
}

$Object = new \Maikuolan\Common\YAML();
$Object->Refs = &$Object->Data;
$ProcessResult = $Object->process($RawYAML, $Object->Data);
$ExitCode++;
if ($ProcessResult !== true) {
    echo 'Test failed: ' . $Case . ':L' . __LINE__ . '().' . PHP_EOL;
    exit($ExitCode);
}

$ExitCode++;
if ($ExpectedForSyntaxSerialised !== serialize($Object->Data)) {
    echo 'Test failed: ' . $Case . ':L' . __LINE__ . '().' . PHP_EOL . 'Expected: ';
    var_dump($ExpectedForSyntax);
    echo PHP_EOL . 'Actual: ';
    var_dump($Object->Data);
    echo PHP_EOL;
    exit($ExitCode);
}

/** Tests will fail for PHP versions < 7.4, as they rely on magic methods introduced since PHP 7.4. */
if (\PHP_VERSION_ID >= 70400) {
    $ExpectedForReconstruction = [
        'String foo' => 'Bar',
        'Integer foo' => 1234,
        'Float foo' => 123.4,
        'Example implicit numeric array' => ['Bar0', 'Bar1', 'Bar2', 'Bar3'],
        'Example associative array' => [
            'Foo1' => 'Bar1',
            'Foo2' => 'Bar2',
            'Foo3' => 'Bar3',
            'Foo4' => 'Bar4'
        ],
        'Example lazy associative array' => new \Maikuolan\Common\LazyArray(function ($Data) {
            return $Data;
        }, [
            'Foo1' => 'Bar1',
            'Foo2' => 'Bar2',
            'Foo3' => 'Bar3',
            'Foo4' => 'Bar4'
        ]),
        'Example null set' => [
            'Bar0' => null,
            'Bar1' => null,
            'Bar2' => null,
            'Bar3' => null
        ],
        'Example mixed multi-dimensional array' => [
            0 => 'Bar0',
            1 => 'Bar1',
            'xFooX' => 'xBarX',
            'Some int' => 4567,
            'Sub array' => [
                'Hello' => 'World',
                'Sub-sub array' => [
                    'Foobar' => 'Barfoo'
                ]
            ]
        ],
        'Multi-line example' => "h e l l o - w o r l d\nhello-world",
        'Example booleans and null' => [
            'This is true' => true,
            'This is false' => false,
            'This is null' => null
        ],
        'Testing anchors' => [
            'Anchored text push' => 'Some placeholder text.',
            'Anchored text pull' => 'Some placeholder text.'
        ],
        'Escaping test' => 'Our number is #123-456-789.',
        'Other kinds of floats' => [
            'Infinity' => INF,
            'Negative infinity' => -INF,
            'Not a number' => NAN
        ],
        'Folded chomping keep test' => "This is a test.\n\nHello world.\n\n\n",
        'Folded chomping clip test' => "This is a test.\n\nHello world.",
        'A sequence with a folded scalar' => ['Mozilla/5.0 (Macintosh; Intel Mac OS X 10_11_1) AppleWebKit/601.2.4 (KHTML, like Gecko) Version/9.0.1 Safari/601.2.4 facebookexternalhit/1.1 Facebot Twitterbot/1.0'],
        'Support for entities' => (object)[
            'Hello World' => 'Hello World',
            'I am a number' => 123,
            'Does it work' => 'It works',
            'Recursive entity' => (object)[
                'Can it recurse' => 'Yes it can!'
            ]
        ],
        'Compact Nested Mapping' => [
            ['Hello' => 'World', 'Goodbye' => 'Planet Earth'],
            ['Compact nested mapping example 1' => 'Compact nested mapping example 1', 'Compact nested mapping example 2' => 'Compact nested mapping example 2']
        ],
        'End of file' => ':-)'
    ];

    $ExpectedForReconstructionSerialised = serialize($ExpectedForReconstruction);
    $RawYAML = file_get_contents($TestsDir . 'fixtures' . DIRECTORY_SEPARATOR . 'reconstruct.yaml');

    $Object = new \Maikuolan\Common\YAML($RawYAML);
    $ExitCode++;
    if ($ExpectedForReconstructionSerialised !== serialize($Object->Data)) {
        echo 'Test failed: ' . $Case . ':L' . __LINE__ . '().' . PHP_EOL . 'Expected: ';
        var_dump($ExpectedForReconstruction);
        echo PHP_EOL . 'Actual: ';
        var_dump($Object->Data);
        echo PHP_EOL;
        exit($ExitCode);
    }

    $Reconstructed = $Object->reconstruct($Object->Data, true, true);
    $ExitCode++;
    if ($RawYAML !== $Reconstructed) {
        echo 'Test failed: ' . $Case . ':L' . __LINE__ . '().' . PHP_EOL . 'Expected: ';
        var_dump($RawYAML);
        echo PHP_EOL . 'Actual: ';
        var_dump($Reconstructed);
        echo PHP_EOL;
        exit($ExitCode);
    }
}

$RawYAML = 'Depth 1:
 Depth 2:
  Depth 3:
   Depth 4:
    Depth 5:
     Hello: "World"
     Lorem: "Ipsum"
     Depth 6:
      Test for depth-based flow controls: "Does it work?"
';

$FlowedYAML = 'Depth 1:
 Depth 2:
  Depth 3:{Depth 4:{Depth 5:{Hello:"World",Lorem:"Ipsum",Depth 6:{Test for depth-based flow controls:"Does it work?"}}}}
';

$ExpectedForDepth = ['Depth 1' => ['Depth 2' => ['Depth 3' => ['Depth 4' => ['Depth 5' => [
    'Hello' => 'World',
    'Lorem' => 'Ipsum',
    'Depth 6' => [
        'Test for depth-based flow controls' => 'Does it work?'
    ]
]]]]]];

$ExpectedForDepthSerialised = serialize($ExpectedForDepth);

$Object = new \Maikuolan\Common\YAML($RawYAML);
$ExitCode++;
if ($ExpectedForDepthSerialised !== serialize($Object->Data)) {
    echo 'Test failed: ' . $Case . ':L' . __LINE__ . '().' . PHP_EOL . 'Expected: ';
    var_dump($ExpectedForDepth);
    echo PHP_EOL . 'Actual: ';
    var_dump($Object->Data);
    echo PHP_EOL;
    exit($ExitCode);
}

$Reconstructed = $Object->reconstruct($Object->Data, true, true);
$ExitCode++;
if ($RawYAML !== $Reconstructed) {
    echo 'Test failed: ' . $Case . ':L' . __LINE__ . '().' . PHP_EOL . 'Expected: ';
    var_dump($RawYAML);
    echo PHP_EOL . 'Actual: ';
    var_dump($Reconstructed);
    echo PHP_EOL;
    exit($ExitCode);
}

$Object->FlowRebuildDepth = 3;
$Reconstructed = $Object->reconstruct($Object->Data, true, true);
$ExitCode++;
if ($FlowedYAML !== $Reconstructed) {
    echo 'Test failed: ' . $Case . ':L' . __LINE__ . '().' . PHP_EOL . 'Expected: ';
    var_dump($FlowedYAML);
    echo PHP_EOL . 'Actual: ';
    var_dump($Reconstructed);
    echo PHP_EOL;
    exit($ExitCode);
}

$ExpectedForUTF16 = [
    'String foo' => 'Bar',
    'Integer foo' => 1234,
    'Float foo' => 123.4,
    'Hexadecimal number notation' => 65536,
    'Binary number notation' => 16,
    'Octal number notation' => 4096,
    'Example implicit numeric array' => ['Bar0', 'Bar1', 'Bar2', 'Bar3'],
    'Example associative array' => [
        'Foo1' => 'Bar1',
        'Foo2' => 'Bar2',
        'Foo3' => 'Bar3',
        'Foo4' => 'Bar4'
    ],
    'Example null set' => [
        'Bar0' => null,
        'Bar1' => null,
        'Bar2' => null,
        'Bar3' => null
    ]
];

$ExpectedForUTF16Serialised = serialize($ExpectedForUTF16);

$RawYAML = file_get_contents($TestsDir . 'fixtures' . DIRECTORY_SEPARATOR . 'utf16be.yaml');
$Object = new \Maikuolan\Common\YAML($RawYAML);
$ExitCode++;
if ($ExpectedForUTF16Serialised !== serialize($Object->Data)) {
    echo 'Test failed: ' . $Case . ':L' . __LINE__ . '().' . PHP_EOL . 'Expected: ';
    var_dump($ExpectedForUTF16);
    echo PHP_EOL . 'Actual: ';
    var_dump($Object->Data);
    echo PHP_EOL;
    exit($ExitCode);
}

$RawYAML = file_get_contents($TestsDir . 'fixtures' . DIRECTORY_SEPARATOR . 'utf16le.yaml');
$Object = new \Maikuolan\Common\YAML($RawYAML);
$ExitCode++;
if ($ExpectedForUTF16Serialised !== serialize($Object->Data)) {
    echo 'Test failed: ' . $Case . ':L' . __LINE__ . '().' . PHP_EOL . 'Expected: ';
    var_dump($ExpectedForUTF16);
    echo PHP_EOL . 'Actual: ';
    var_dump($Object->Data);
    echo PHP_EOL;
    exit($ExitCode);
}

$RawJSON = file_get_contents($BaseDir . 'composer.json');
$PHPDecoded = json_decode($RawJSON, true);
$PHPDecodedSerialised = serialize($PHPDecoded);
$Object = new \Maikuolan\Common\YAML($RawJSON);
$ExitCode++;
if ($PHPDecodedSerialised !== serialize($Object->Data)) {
    echo 'Test failed: ' . $Case . ':L' . __LINE__ . '().' . PHP_EOL . 'Expected: ';
    var_dump($PHPDecoded);
    echo PHP_EOL . 'Actual: ';
    var_dump($Object->Data);
    echo PHP_EOL;
    exit($ExitCode);
}

$Object->FlowRebuildDepth = 0;
$Object->QuoteKeys = true;
$Object->EscapeBySpec = true;
$Reconstructed = trim($Object->reconstruct($Object->Data));
$Object = new \Maikuolan\Common\YAML($Reconstructed);
$ExitCode++;
if ($PHPDecodedSerialised !== serialize($Object->Data)) {
    echo 'Test failed: ' . $Case . ':L' . __LINE__ . '().' . PHP_EOL . 'Expected: ';
    var_dump($PHPDecoded);
    echo PHP_EOL . 'Actual: ';
    var_dump($Object->Data);
    echo PHP_EOL;
    exit($ExitCode);
}

$JSONEncoded = json_encode($PHPDecoded);
$ExitCode++;
if ($JSONEncoded !== $Reconstructed) {
    echo 'Test failed: ' . $Case . ':L' . __LINE__ . '().' . PHP_EOL . 'Expected: ';
    var_dump($JSONEncoded);
    echo PHP_EOL . 'Actual: ';
    var_dump($Reconstructed);
    echo PHP_EOL;
    exit($ExitCode);
}

$Object = new \Maikuolan\Common\YAML();

$TestArr = ['foo' => 'bar', 'baz' => hex2bin('0123456789abcdef00cafebabedeadbeef00fedcba9876543210')];
$Expected = 'foo: "bar"
baz: !!binary "ASNFZ4mrze8Ayv66vt6tvu8A/ty6mHZUMhA="
';

$Reconstructed = $Object->reconstruct($TestArr);
$ExitCode++;
if ($Expected !== $Reconstructed) {
    echo 'Test failed: ' . $Case . ':L' . __LINE__ . '().' . PHP_EOL . 'Expected: ';
    var_dump($Expected);
    echo PHP_EOL . 'Actual: ';
    var_dump($Reconstructed);
    echo PHP_EOL;
    exit($ExitCode);
}

$Object->AllowObjectSerialize = true;
require_once $ClassesDir . 'Context.php';
$Actual = new \Maikuolan\Common\Context();
$Actual->TestData = 'Foobar';
$Expected = 'Serialisation test: !php/object "O:24:"Maikuolan\\\\Common\\\\Context":1:{s:8:"TestData";s:6:"Foobar";}"
';

$Reconstructed = $Object->reconstruct(['Serialisation test' => $Actual]);
$ExitCode++;
if ($Expected !== $Reconstructed) {
    echo 'Test failed: ' . $Case . ':L' . __LINE__ . '().' . PHP_EOL . 'Expected: ';
    var_dump($Expected);
    echo PHP_EOL . 'Actual: ';
    var_dump($Reconstructed);
    echo PHP_EOL;
    exit($ExitCode);
}

$Object->AllowObjectUnserialize = true;
$ProcessResult = $Object->process($Reconstructed, $Object->Data);
$ExitCode++;
if ($ProcessResult !== true || !isset($Object->Data['Serialisation test']) || !($Object->Data['Serialisation test'] instanceof \Maikuolan\Common\Context)) {
    echo 'Test failed: ' . $Case . ':L' . __LINE__ . '().' . PHP_EOL;
    exit($ExitCode);
}

$RawYAML = 'Foo: "bar"
Baz: !php/const PHP_INT_MAX
';
$Object = new \Maikuolan\Common\YAML($RawYAML);
$ExitCode++;
if (!isset($Object->Data['Baz']) || $Object->Data['Baz'] !== PHP_INT_MAX) {
    echo 'Test failed: ' . $Case . ':L' . __LINE__ . '().' . PHP_EOL;
    exit($ExitCode);
}

/** Comments, quoted keys, sets, and block scalar indentation indicators. */
$Cases = [
    'Comment after a quoted value' => ["A: \"foo\" # comment\nB: 'bar' # comment\n", ['A' => 'foo', 'B' => 'bar']],
    'Hash within double quotes' => ["A: \"foo # bar\"\n", ['A' => 'foo # bar']],
    'Hash within single quotes' => ["A: 'it''s #1' # comment\n", ['A' => "it's #1"]],
    'Hash within quotes after a tag' => ["A: !!str \"foo # bar\" # comment\n", ['A' => 'foo # bar']],
    'Hash within a flow sequence' => ["A: [x, \"y # z\"] # comment\n", ['A' => ['x', 'y # z']]],
    'Hash without preceding whitespace' => ["A: foo#bar # comment\n", ['A' => 'foo#bar']],
    'Apostrophe within a plain scalar' => ["A: it's # comment\n", ['A' => "it's"]],
    'Hash within a quoted key' => ["\"a#b\": c\n", ['a#b' => 'c']],
    'Quoted key containing a colon and space' => ["\"a: b\": c\n'd: e': f\n", ['a: b' => 'c', 'd: e' => 'f']],
    'Quoted key containing a colon and space with a nested mapping' => ["\"a: b\":\n  c: d\n", ['a: b' => ['c' => 'd']]],
    'Quoted key and quoted value, each containing a colon and space' => ["\"a: b\": \"c: d\" # comment\n", ['a: b' => 'c: d']],
    'Quoted key with whitespace before the colon' => ["\"k\" : v\n", ['k' => 'v']],
    'Set from a block mapping' => ["A: !!set\n  a:\n  b:\n", ['A' => ['a' => null, 'b' => null]]],
    'Set from explicit keys' => ["A: !!set\n  ? a\n  ? \"b c\"\n", ['A' => ['a' => null, 'b c' => null]]],
    'Set from a flow mapping' => ["A: !!set {a, b}\n", ['A' => ['a' => null, 'b' => null]]],
    'Set from a flow sequence' => ["A: !!set [a, b]\n", ['A' => ['a' => null, 'b' => null]]],
    'Flow mapping with entries lacking values' => ["{a, b: c}\n", ['a' => null, 'b' => 'c']],
    'Empty set' => ["A: !!set {}\n", ['A' => []]],
    'Literal block with an indentation indicator' => ["A: |2\n    x\n  y\nB: z\n", ['A' => "  x\ny", 'B' => 'z']],
    'Folded block with an indentation indicator' => ["A: >2\n    x\n  y\n", ['A' => '  x y']],
    'Nested literal block with an indentation indicator' => ["A:\n  B: |2\n      deep\n    base\n  C: d\n", ['A' => ['B' => "  deep\nbase", 'C' => 'd']]],
    'Literal block with chomping and an indentation indicator' => ["A: |-2\n    x\n  y\nB: |+2\n  z\n\nC: w\n", ['A' => "  x\ny", 'B' => "z\n", 'C' => 'w']],
    'Literal block content is not a comment' => ["A: |\n  x # y\n  # z\nB: w\n", ['A' => "x # y\n# z", 'B' => 'w']],
    'Folded block content is not a comment' => ["A: >\n  x # y\n  z\nB: w\n", ['A' => 'x # y z', 'B' => 'w']]
];
foreach ($Cases as $Name => $Try) {
    $Object = new \Maikuolan\Common\YAML();
    $Actual = [];
    $ProcessResult = $Object->process($Try[0], $Actual);
    $ExitCode++;
    if ($ProcessResult !== true || $Actual !== $Try[1]) {
        echo 'Test failed: ' . $Case . ':L' . __LINE__ . '() (' . $Name . ').' . PHP_EOL . 'Expected: ';
        var_dump($Try[1]);
        echo PHP_EOL . 'Actual: ';
        var_dump($Actual);
        echo PHP_EOL;
        exit($ExitCode);
    }
}
