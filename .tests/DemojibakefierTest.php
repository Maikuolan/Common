<?php
/**
 * Demojibakefier tests file.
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

/**
 * Korean placeholder text.
 * @link http://yoondongju.yonsei.ac.kr/poet/poem.asp?ID=1
 */
$TextKO = '죽는 날까지 하늘을 우러러 한점 부끄럼이 없기를, 잎새에 이는 바람에도 나는 괴로워했다. 별을 노래하는 마음으로 모든 죽어가는 것을 사랑해야지 그리고 나한테 주어진 길을 걸어가야겠다. 오늘밤에도 별이 바람에 스치운다.';

/**
 * Preamble of the United Nations Charter in Chinese.
 * @link https://www.un.org/zh/sections/un-charter/preamble/index.html
 */
$TextZH = '序言我联合国人民同兹决心欲免后世再遭今代人类两度身历惨不堪言之战祸，重申基本人权，人格尊严与价值，以及男女与大小各国平等权利之信念，创造适当环境，俾克维持正义，尊重由条约与国际法其他渊源而起之义务，久而弗懈，促成大自由中之社会进步及较善之民生，并为达此目的力行容恕，彼此以善邻之道，和睦相处，集中力量，以维持国际和平及安全，接受原则，确立方法，以保证非为公共利益，不得使用武力，运用国际机构，以促成全球人民经济及社会之进展，用是发愤立志，务当同心协力，以竟厥功爰由我各本国政府，经齐集金山市之代表各将所奉全权证书，互相校阅，均属妥善，议定本联合国宪章，并设立国际组织，定名联合国。';

$DataKO = iconv('UTF-8', 'UTF-16BE', $TextKO);
$DataZH = iconv('UTF-8', 'GB18030', $TextZH);

/** Firstly, confirm it's naturally reversible (without Demojibakefier's help). */
if (iconv('UTF-16BE', 'UTF-8', $DataKO) !== $TextKO) {
    echo 'Test failed: ' . $Case . ':L' . __LINE__ . '().' . PHP_EOL;
    exit($ExitCode);
}
$ExitCode++;
if (iconv('GB18030', 'UTF-8', $DataZH) !== $TextZH) {
    echo 'Test failed: ' . $Case . ':L' . __LINE__ . '().' . PHP_EOL;
    exit($ExitCode);
}

/** Now we'll build our compound "wrong" data. */
$Sample = $DataKO . "\n" . $DataZH;

/** Instantiate the object. */
$Demojibakefier = new \Maikuolan\Common\Demojibakefier();

$ExitCode++;
$Reversed = explode("\n", $Demojibakefier->guard($Sample), 2);

/** Now let's check whether Demojibakefier can reverse it itself. */
$ExitCode++;
if ($Reversed[0] !== $TextKO) {
    echo 'Test failed: ' . $Case . ':L' . __LINE__ . '().' . PHP_EOL;
    exit($ExitCode);
}
$ExitCode++;
if ($Reversed[1] !== $TextZH) {
    echo 'Test failed: ' . $Case . ':L' . __LINE__ . '().' . PHP_EOL;
    exit($ExitCode);
}

/**
 * Scoring mode (off by default). Firstly, confirm that it's off by default, and
 * that switching it on doesn't break the mixed-encoding case above.
 */
$ExitCode++;
if ($Demojibakefier->UseScoring !== false) {
    echo 'Test failed: ' . $Case . ':L' . __LINE__ . '().' . PHP_EOL;
    exit($ExitCode);
}
$Scoring = new \Maikuolan\Common\Demojibakefier();
$Scoring->UseScoring = true;
$ExitCode++;
$Reversed = explode("\n", $Scoring->guard($Sample), 2);
if ($Reversed[0] !== $TextKO || $Reversed[1] !== $TextZH) {
    echo 'Test failed: ' . $Case . ':L' . __LINE__ . '().' . PHP_EOL;
    exit($ExitCode);
}

/**
 * Samples of text in various languages, each converted to some other encoding
 * and then back again by Demojibakefier (without telling it which encoding).
 * Encodings that are mostly indistinguishable from each other for short
 * strings (ISO-8859-1 and CP1252, CP1250 and ISO-8859-2, etc) can't always
 * be told apart without more context, so those are only counted towards the
 * accuracy floor below, whereas the first group must always succeed.
 */
$Required = [
    'CP1251' => ['Вчера мы ходили в кино, а потом долго гуляли по набережной.', 'Курс доллара сегодня вырос.'],
    'KOI8-R' => ['Вчера мы ходили в кино, а потом долго гуляли по набережной.'],
    'CP866' => ['Вчера мы ходили в кино, а потом долго гуляли по набережной.'],
    'ISO-8859-7' => ['Σήμερα ο καιρός είναι πολύ ωραίος για βόλτα.'],
    'CP1255' => ['אני אוהב לקרוא ספרים בערב אחרי העבודה.'],
    'CP1256' => ['أحب قراءة الكتب في المساء بعد العمل.'],
    'SHIFT-JIS' => ['昨日は友達と一緒に映画を見に行きました。', 'パスワードを入力してください。'],
    'BIG5' => ['昨天我和朋友一起去看了一場電影。'],
    'EUC-KR' => ['어제는 친구와 함께 영화를 보러 갔습니다.', $TextKO],
    'EUC-JP' => ['昨日は友達と一緒に映画を見に行きました。'],
    'ISO-2022-JP' => ['昨日は友達と一緒に映画を見に行きました。', 'パスワードを入力してください。'],
    'GB18030' => [$TextZH],
    'UTF-16BE' => [$TextKO, 'The quick brown fox jumps over the lazy dog.'],
    'UTF-16LE' => [$TextKO, 'The quick brown fox jumps over the lazy dog.'],
];
$Broad = [
    'ISO-8859-1' => ['Je voudrais réserver une chambre pour deux personnes, s\'il vous plaît.', 'Das Mädchen aß einen Apfel über der Brücke.', 'Mañana vamos a la playa con los niños.'],
    'CP1252' => ['Je voudrais réserver une chambre pour deux personnes, s\'il vous plaît.', 'Il prezzo è di 15€ circa.'],
    'ISO-8859-2' => ['Příliš dlouhý text není vždy snadné přečíst.', 'Szeretem a magyar ételeket és a jó bort.'],
    'CP1250' => ['Nie mogę znaleźć klucza do mieszkania.', 'Nechci čekat, pojďme už domů.'],
    'ISO-8859-9' => ['Bugün hava çok güzel, parka gidelim mi?'],
    'CP874' => ['ผมชอบอ่านหนังสือตอนเย็นหลังเลิกงาน'],
    'EUC-KR' => ['비밀번호를 입력해 주세요.', '감사합니다'],
    'CP949' => ['어제는 친구와 함께 영화를 보러 갔습니다.', '서울은 대한민국의 수도입니다.'],
    'EUC-JP' => ['パスワードを入力してください。'],
    'GB2312' => ['昨天我和朋友一起去看了一场电影。', '请输入您的密码。'],
];
$Passed = $Total = 0;
foreach (['Required' => $Required, 'Broad' => $Broad] as $Group => $Samples) {
    foreach ($Samples as $Encoding => $Texts) {
        foreach ($Texts as $Text) {
            $Data = iconv('UTF-8', $Encoding, $Text);
            if ($Data === false) {
                continue;
            }
            $Result = $Scoring->normalise($Data) === $Text;
            if ($Group === 'Required') {
                $ExitCode++;
                if (!$Result) {
                    echo 'Test failed: ' . $Case . ':L' . __LINE__ . '() (' . $Encoding . ': ' . $Text . ').' . PHP_EOL;
                    exit($ExitCode);
                }
                continue;
            }
            $Total++;
            $Passed += $Result ? 1 : 0;
        }
    }
}
$ExitCode++;
if ($Total < 1 || $Passed / $Total < 0.5) {
    echo 'Test failed: ' . $Case . ':L' . __LINE__ . '() (' . $Passed . '/' . $Total . ').' . PHP_EOL;
    exit($ExitCode);
}

/** Conformity checks for the multibyte encodings that don't need a conversion to check. */
$Conformity = [
    ['EUC-KR', "\xB0\xA1", true], ['EUC-KR', "a\xB0\xA1b", true], ['EUC-KR', "\xB0", false],
    ['EUC-KR', "\xB0\xA1\xB0", false], ['EUC-KR', "\x80", false],
    ['CP949', "\x81\x41", true], ['CP949', "a\xB0\xA1b", true], ['CP949', "\x81", false], ['CP949', "\xFF", false],
    ['EUC-JP', "\x8E\xB1", true], ['EUC-JP', "\x8F\xB0\xA1", true], ['EUC-JP', "\x8E", false],
    ['EUC-JP', "\xA4", false],
    ['ISO-2022-JP', "\x1B\$B\$\"\x1B(B", true], ['ISO-2022-JP', "\x1B[", false], ['ISO-2022-JP', "\xA4\xA2", false],
];
foreach ($Conformity as $Check) {
    $ExitCode++;
    if ($Scoring->checkConformity($Check[1], $Check[0]) !== $Check[2]) {
        echo 'Test failed: ' . $Case . ':L' . __LINE__ . '() (' . $Check[0] . ' ' . bin2hex($Check[1]) . ').' . PHP_EOL;
        exit($ExitCode);
    }
}

/** Large input shouldn't confuse it (the part considered for scoring is limited). */
$ExitCode++;
$Large = str_repeat('Вчера мы ходили в кино, а потом долго гуляли по набережной. ', 90);
if ($Scoring->normalise(iconv('UTF-8', 'CP1251', $Large)) !== $Large) {
    echo 'Test failed: ' . $Case . ':L' . __LINE__ . '().' . PHP_EOL;
    exit($ExitCode);
}

/** Already-conformant strings, and empty strings, should be left alone. */
$ExitCode++;
if ($Scoring->normalise('') !== '' || $Scoring->normalise('Plain ASCII.') !== 'Plain ASCII.' || $Scoring->normalise($TextKO) !== $TextKO) {
    echo 'Test failed: ' . $Case . ':L' . __LINE__ . '().' . PHP_EOL;
    exit($ExitCode);
}
