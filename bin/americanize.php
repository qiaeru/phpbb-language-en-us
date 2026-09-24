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
 * Upstream typos and grammar mistakes the pack corrects, as exact
 * wrong => right substrings applied in order after the spelling rules.
 */
function typo_fixes()
{
	return [
		// Common, small files
		'can not ' => 'cannot ',
		'In order to login you must' => 'In order to log in you must',
		'You need to login to perform' => 'You need to log in to perform',
		'appear in right bottom corner' => 'appear in the bottom right corner',
		'reCAPTCHA v3 requires to know which' => 'reCAPTCHA v3 needs to know which',
		'You need to login to view' => 'You need to log in to view',
		'please login to view it' => 'please log in to view it',
		'“search subforums“' => '“search subforums”',
		'of the authors name' => 'of the author’s name',
		// Acp/board, small acp
		'Choose if the last edited by information to be displayed' => 'Choose if the last edited by information is to be displayed',
		'the user need to enter' => 'the user needs to enter',
		'to your users browsers' => 'to your users’ browsers',
		'users staying logging in' => 'users staying logged in',
		'This can be anything what you want' => 'This can be anything you want',
		'These allow you determine' => 'These allow you to determine',
		'register and login using' => 'register and log in using',
		'You have to setup apache' => 'You have to set up apache',
		'specify an URL' => 'specify a URL',
		'remember it does include http://' => 'remember it does not include http://',
		'of the users IP' => 'of the user’s IP',
		'several domains and or external logins' => 'several domains and/or external logins',
		'Instead of showing the users email address users' => 'Instead of showing the users’ email addresses users',
		'width/height in pixel\'' => 'width/height in pixels\'',
		'IP’s/hostnames' => 'IPs/hostnames',
		'the bots browser agent' => 'the bot’s browser agent',
		'you can backup all' => 'you can back up all',
		'selected file to backup' => 'selected file to back up',
		'manage all kind of modules' => 'manage all kinds of modules',
		'whereby the others having a two-level' => 'whereby the others have a two-level',
		'Choose the modules mode being used' => 'Choose the module’s mode being used',
		// Acp/common, acp misc
		'delimited by comma only, it should not contain' => 'delimited by comma only; they should not contain',
		'moved posts </strong> to' => 'moved posts</strong> to',
		'<br />»User IP' => '<br />» User IP',
		'<br />»Referrer was' => '<br />» Referrer was',
		'<strong>Add new template set on filesystem' => '<strong>Added new template set on filesystem',
		'<strong>Add new theme on filesystem' => '<strong>Added new theme on filesystem',
		'User demoted as leaders from usergroup' => 'User demoted as leader from usergroup',
		'all of your extensions statuses' => 'all of your extensions’ statuses',
		'force the use of unstable version?' => 'force the use of an unstable version?',
		'until permissions had been set' => 'until permissions have been set',
		'will take the user, e.g.' => 'will take the user to, e.g.',
		'If enabled group leader no longer inherit' => 'If enabled group leaders no longer inherit',
		'Removing options from the end result in users' => 'Removing options from the end results in users',
		'field identification already exist.' => 'field identification already exists.',
		'the user gets an error if he choose the option' => 'the user gets an error if they choose the option',
		'in a variety of ways; by post count' => 'in a variety of ways: by post count',
		'selected critera' => 'selected criteria',
		'until the time interval passed.' => 'until the time interval has passed.',
		'in list below' => 'in the list below',
		'make sure style is already installed' => 'make sure the style is already installed',
		'activate style before making it default style' => 'activate the style before making it the default style',
		'this users founder status' => 'this user’s founder status',
		'changing the users email address' => 'changing the user’s email address',
		'change your users information' => 'change your users’ information',
		'updated user avatars details' => 'updated user’s avatar details',
		'moved users posts' => 'moved user’s posts',
		// Ucp, memberlist, posting
		'to the administrators email addresses' => 'to the administrators’ email addresses',
		'Please login in order to access' => 'Please log in to access',
		'attempted to login with' => 'attempted to log in with',
		'because of full folder' => 'because of a full folder',
		'cannot login without' => 'cannot log in without',
		'If you logout,' => 'If you log out,',
		'using to logout.' => 'using to log out.',
		'a message to be send.' => 'a message to be sent.',
		'need to login in order to' => 'need to log in to',
		// Install, mcp, permissions
		'Backup all board files' => 'Back up all board files',
		'All modified files has been diffed.' => 'All modified files have been diffed.',
		'will try to fallback to' => 'will try to fall back to',
		'“%1$s“' => '“%1$s”',
		'“%2$s“' => '“%2$s”',
		'we suggest to set this to No' => 'we suggest setting this to No',
		'You can now login and' => 'You can now log in and',
		'they were or become empty' => 'they were or became empty',
		'you must login.' => 'you must log in.',
		'this global announcement to be displayed.' => 'this global announcement to be displayed in.',
		'wish these to be displayed.' => 'wish these to be displayed in.',
		'will change its permissions too' => 'will change their permissions too',
		'or for what it is meant for' => 'or what it is meant for',
		'already exist for the specified' => 'already exists for the specified',
		'Can subscribe forum' => 'Can subscribe to forum',
		'seeing the users browser agent' => 'seeing the users’ browser agent',
		'Can use others permissions' => 'Can use others’ permissions',
		'Can backup/restore database' => 'Can back up/restore database',
		'A HTML color' => 'An HTML color',
		'this title already exist,' => 'this title already exists,',
		// Help, emails, viglink
		'at the bottom of page' => 'at the bottom of the page',
		'that the phpBB Limited has' => 'that phpBB Limited has',
		'contact the phpBB Limited' => 'contact phpBB Limited',
		'cease and desist, liable, defamatory' => 'cease and desist, libel, defamatory',
		'when you login,' => 'when you log in,',
		'cannot login any more' => 'cannot log in anymore',
		'Why can’t I login?' => 'Why can’t I log in?',
		'cannot provide legal advice and is not a point of contact' => 'cannot provide legal advice and are not a point of contact',
		'What does the “Delete cookies” do?' => 'What does “Delete cookies” do?',
		'However; registration' => 'However, registration',
		'before you can logon;' => 'before you can log on;',
		'a spam filer' => 'a spam filter',
		'cannot login!' => 'cannot log in!',
		'three reasons for this; you are' => 'three reasons for this: you are',
		'by replying to it, however, be sure' => 'by replying to it; however, be sure',
		'and the phpBB Limited has' => 'and phpBB Limited has',
		'“Advance Search”' => '“Advanced search”',
		'asks me to login?' => 'asks me to log in?',
		'Uniform Resource Indicators' => 'Uniform Resource Identifiers',
		'the users browser preferences' => 'the user’s browser preferences',
		'open and close order is following' => 'open and close order is followed',
		'the viewers browser' => 'the viewer’s browser',
		'(eg. red' => '(e.g. red',
		'someones attention' => 'someone’s attention',
		'you may login now' => 'you may log in now',
		'The "{FORUM_NAME}" received' => 'The forum "{FORUM_NAME}" received',
		'your groups information' => 'your group’s information',
		'we highly recommended keeping' => 'we highly recommend keeping',
		'the boards IM account' => 'the board’s IM account',
		'of your phpBB installation' . "\n" . '{U_BOARD}' => 'of your phpBB installation.' . "\n" . '{U_BOARD}',
		'Hello {USERNAME}' . "\n" => 'Hello {USERNAME},' . "\n",
		'discretely monetizes' => 'discreetly monetizes',
		// Corrections the pack already made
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
