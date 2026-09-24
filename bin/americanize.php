<?php
/**
 * Rebuild the American English pack from phpBB's British English `en` pack.
 *
 * Usage: php bin/americanize.php <phpbb-checkout> <viglink-checkout>
 *
 * <phpbb-checkout> is a clone of https://github.com/phpbb/phpbb at the target
 * release tag (e.g. release-3.3.19), <viglink-checkout> a clone of
 * https://github.com/phpbb-extensions/viglink at the commit that release
 * bundles. Every upstream file is copied with LF line endings and without
 * trailing whitespace; .php and .txt files also get the pack header and
 * copyright, the key overrides, and the spelling rules below. Files the pack owns (LICENSE,
 * iso.txt) are left alone, and files upstream no longer ships are deleted.
 */

if ($argc !== 3)
{
	fwrite(STDERR, "Usage: php bin/americanize.php <phpbb-checkout> <viglink-checkout>\n");
	exit(2);
}

$pack = dirname(__DIR__);
$map = [
	$argv[1] . '/phpBB/language/en'				=> $pack . '/language/en_us',
	$argv[1] . '/phpBB/styles/prosilver/theme/en'	=> $pack . '/styles/prosilver/theme/en_us',
	$argv[2] . '/language/en'						=> $pack . '/ext/phpbb/viglink/language/en_us',
];

$pack_owned = ['LICENSE', 'iso.txt'];

// Whole-line overrides, keyed by the path relative to language/en_us.
$overrides = [
	'common.php' => [
		'TRANSLATION_INFO'	=> "\t'TRANSLATION_INFO'\t=> '<a href=\"https://www.phpbb.com/customise/db/translation/american_english/\">American English</a> &copy; <a href=\"https://qiaeru.com\">Qiaeru</a>',",
		'DATE_FORMAT'		=> "\t'DATE_FORMAT'\t\t=> '|F jS, Y|',\t// January 1st, 2007 (with Relative days enabled)",
		'DATETIME_FORMAT'	=> "\t'DATETIME_FORMAT'\t=> '|F jS, Y, g:i a|',\t// January 1st, 2007, 1:37 pm (with Relative days enabled)",
		'USER_LANG'			=> "\t'USER_LANG'\t\t\t=> 'en-us',",
	],
	'captcha_recaptcha.php' => [
		'RECAPTCHA_LANG'	=> "\t'RECAPTCHA_LANG'\t\t\t\t=> 'en',",
	],
];

/**
 * Regex => replacement pairs, applied in order. Each pattern covers the
 * lowercase and the capitalized form of a word.
 */
function americanize_rules()
{
	return [
		// -ise, -ised, -ising, -isation => -ize, -ized, -izing, -ization
		'/\b((?:[Rr]e-?)?[Ss]ynchroni|[Aa]uthori|[Cc]ustomi|[Ee]mphasi|[Ii]talici|[Ll]ocali|[Mm]oneti|[Oo]rgani|[Rr]ecogni|[Uu]tili)s(e|es|ed|ing|ation|ations)\b/' => '$1z$2',
		// -our => -or
		'/\b([Bb]ehavio|[Cc]olo|[Ff]avo|[Hh]ono|[Ll]abo|[Nn]eighbo)ur(s|ed|ing|ite|ites|ation|able)?\b/' => '$1r$2',
		'/\b([Ll])icence(s?)\b/' => '$1icense$2',
		// Doubled l before a suffix => single l
		'/\b([Cc]ance|[Ll]abe|[Ll]eve|[Ll]ibe|[Mm]ode|[Ss]igna|[Tt]ota|[Tt]rave)ll(ed|ing|ous)\b/' => '$1l$2',
		'/\bgrey\b/' => 'gray',
		'/\bGrey\b/' => 'Gray',
		'/\b([Aa]fter|[Bb]ack|[Dd]own|[Oo]n|[Tt]o|[Uu]p)wards\b/' => '$1ward',
		'/\b(ha(?:s|ve)) got out of\b/' => '$1 gotten out of',
		'/\b([Ee])-mail/' => '$1mail',
		'/\bE-Mail/' => 'Email',
	];
}

/**
 * Americanize a piece of text, leaving URLs untouched.
 */
function americanize($text)
{
	$parts = preg_split('#(https?://[^\s"\'<>]+)#', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
	$rules = americanize_rules();

	foreach ($parts as $i => $part)
	{
		// Odd indexes hold the captured URLs.
		if ($i % 2 === 0)
		{
			$parts[$i] = preg_replace(array_keys($rules), array_values($rules), $part);
		}
	}

	return implode('', $parts);
}

/**
 * Upstream typos the pack corrects, as exact wrong => right substrings
 * applied in order after the spelling rules.
 */
function typo_fixes()
{
	return [
		'publically' => 'publicly',
		'Role id:' => 'Role ID:',
		'is third-party service' => 'is a third-party service',
	];
}

function list_files($dir)
{
	$files = [];
	$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
	foreach ($it as $f)
	{
		$files[] = str_replace('\\', '/', substr($f->getPathname(), strlen($dir) + 1));
	}
	sort($files);
	return $files;
}

function convert($text, $rel, $overrides)
{
	$text = preg_replace(
		'/^(\s*\*\s)This file is part of the phpBB Forum Software package\.$/m',
		"\$1This file is part of the American English Language Pack\n\$1for the phpBB Forum Software.",
		$text
	);
	$text = preg_replace(
		'/^(\s*\*\s)(@copyright \(c\) (?:\d{4} )?phpBB Limited .*)$/m',
		"\$1\$2\n\$1@copyright (c) Qiaeru <https://qiaeru.com>",
		$text
	);
	$text = americanize($text);
	foreach (typo_fixes() as $wrong => $right)
	{
		$text = str_replace($wrong, $right, $text, $count);
		$GLOBALS['typo_hits'][$wrong] = ($GLOBALS['typo_hits'][$wrong] ?? 0) + $count;
	}

	foreach ($overrides[$rel] ?? [] as $key => $line)
	{
		$count = 0;
		$text = preg_replace('/^\t\'' . $key . '\'\s*=>.*$/m', addcslashes($line, '\\$'), $text, 1, $count);
		if ($count !== 1)
		{
			fwrite(STDERR, "Override not applied: $rel $key\n");
			exit(1);
		}
	}

	return $text;
}

foreach ($map as $src => $dst)
{
	if (!is_dir($src))
	{
		fwrite(STDERR, "Missing upstream directory: $src\n");
		exit(1);
	}

	$upstream = list_files($src);

	foreach ($upstream as $rel)
	{
		if (in_array(basename($rel), $pack_owned, true))
		{
			continue;
		}

		$content = file_get_contents("$src/$rel");
		$ext = pathinfo($rel, PATHINFO_EXTENSION);

		if ($ext !== 'gif')
		{
			// LF endings and no trailing whitespace, as .editorconfig requires
			$content = preg_replace('/[ \t]+$/m', '', str_replace("\r\n", "\n", $content));
		}
		if ($ext === 'php' || $ext === 'txt')
		{
			$content = convert($content, $rel, $dst === $pack . '/language/en_us' ? $overrides : []);
		}

		@mkdir(dirname("$dst/$rel"), 0777, true);
		file_put_contents("$dst/$rel", $content);
	}

	foreach (is_dir($dst) ? list_files($dst) : [] as $rel)
	{
		if (!in_array($rel, $upstream, true) && !in_array(basename($rel), $pack_owned, true))
		{
			unlink("$dst/$rel");
			echo "Deleted $dst/$rel (no longer upstream)\n";
		}
	}

	echo 'Built ' . count($upstream) . " files into $dst\n";
}

// A fix that matched nothing means upstream changed that text: review it.
foreach (typo_fixes() as $wrong => $right)
{
	if (empty($typo_hits[$wrong]))
	{
		fwrite(STDERR, "Typo fix no longer matches: $wrong\n");
	}
}
