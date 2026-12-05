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
 * Upstream typos, grammar mistakes, and awkward or inconsistent wording the
 * pack corrects, as exact wrong => right substrings applied in order after
 * the spelling rules.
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
		// Grammar, wording, and consistency
		'By choosing to enable VigLink and donating proceeds' => 'By choosing to enable VigLink and donate proceeds',
		'VigLink convert account link' => 'VigLink Convert account link',
		'Special categories differ between the way presented within posts' => 'Special categories differ in the way they are presented within posts',
		'We strongly recommend not to allow scripting' => 'We strongly recommend not allowing scripting',
		'You do not have the permission to upload files to forum' => 'You do not have permission to upload files to the forum',
		'requires a valid post ID, you have to determine this ID by yourself' => 'requires a valid post ID; you have to determine this ID yourself',
		'can be tricked to assume an incorrect' => 'can be tricked into assuming an incorrect',
		'ensures that such files likely to cause' => 'ensures that files likely to cause',
		'If set to No image attachments' => 'If set to No, image attachments',
		'inline text link if image is larger' => 'inline text link if the image is larger',
		'Specify value between 50%' => 'Specify a value between 50%',
		'Setting only applies if maximum image' => 'The setting only applies if the maximum image',
		'Change the default behavior when secure downloads are enabled of the Allow/Deny list' => 'Change the default behavior of the Allow/Deny list when secure downloads are enabled',
		'Maximum file size messaging' => 'Maximum file size in private messages',
		'Secure Downloads are not enabled' => 'Secure downloads are not enabled',
		'has to be formatted <kbd>' => 'has to be formatted as <kbd>',
		'prevent a user reaching' => 'prevent a user from reaching',
		'after a set time period select' => 'after a set time period, select',
		'To specify more than one email address enter' => 'To specify more than one email address, enter',
		'Find a member</span> facility' => 'Find a member</span> link',
		'We recommend to either select a different activation method or reenable emails' => 'We recommend either selecting a different activation method or re-enabling emails',
		'in which user doesn’t have read access' => 'in which the user doesn’t have read access',
		'Restrict type of characters that may be used in usernames, spacers are' => 'Restrict the type of characters that may be used in usernames. Spacers are',
		'To enable users to ignore this alter their' => 'To enable users to ignore this, alter their',
		'and age being displayed in profiles' => 'and age to be displayed in profiles',
		'User is able to store personal bookmarks' => 'Users can store personal bookmarks',
		'on uploaded avatars, they do not apply' => 'on uploaded avatars; they do not apply',
		'to disable news feed.' => 'to disable the news feed.',
		'If this is disabled the COPPA specific groups' => 'If this is disabled, the COPPA-specific groups',
		'results in empty email address' => 'results in an empty email address',
		'Also note, that user can still register' => 'Also note that users can still register',
		'as it would look like using' => 'as it would look using',
		'Please note that board-wide emails option' => 'Please note that the board-wide emails option',
		'users are given "Remember Me" option' => 'users are given the "Remember Me" option',
		'Display online information for user in profiles' => 'Display online information for users in profiles',
		'Indicates whether user has posted' => 'Indicates whether the user has posted',
		'If you do need to change any do so with care, incorrect settings can prevent users logging in' => 'If you do need to change any, do so with care: incorrect settings can prevent users from logging in',
		'in user profiles and user control panel' => 'in user profiles and the user control panel',
		'The higher this value the greater is the processing required' => 'The higher this value, the more processing is required',
		'to be added as trusted user' => 'to be added as a trusted user',
		'check your emails configuration' => 'check your email configuration',
		'you specify is valid, any bounced' => 'you specify is valid; any bounced',
		'when set or altered, subsequent options' => 'when set or altered; subsequent options',
		'the number of maximum emails sent' => 'the maximum number of emails sent',
		'If enabled a secure connection is tried to be established' => 'If enabled, a secure connection will be attempted',
		'Else, specify a valid JID' => 'Otherwise, specify a valid JID',
		'too many false positives reported it is recommended' => 'too many false positives are reported, it is recommended',
		'If set to 0 the message is sent immediately' => 'If set to 0, the message is sent immediately',
		'browser agent, partial matches are allowed' => 'browser agent. Partial matches are allowed',
		'Partial matches are allowed, separate addresses' => 'Partial matches are allowed. Separate addresses',
		'is unable to be determined' => 'cannot be determined',
		'in comma-separated setting' => 'in the comma-separated setting',
		'Scheme should start with a latin character' => 'The scheme should start with a Latin character',
		'Purge all cache related items, this includes' => 'Purge all cache related items; this includes',
		'contains invalid URL.' => 'contains an invalid URL.',
		'left hand side' => 'left-hand side',
		'Re-Check version' => 'Recheck version',
		'logged out from Administration Control Panel' => 'logged out from the Administration Control Panel',
		'syndication feeds settings' => 'syndication feed settings',
		'following the link below from where you can' => 'following the link below, where you can',
		'User account de-activated' => 'User account deactivated',
		'Moved all posts to forum</strong>»' => 'Moved all posts to forum</strong> »',
		'Updated Database from version' => 'Updated database from version',
		'take a long time to process please do not move from this page till it is complete' => 'take a long time to process; please do not move from this page until it is complete',
		'the built in system' => 'the built-in system',
		'all your phpBB related data' => 'all your phpBB-related data',
		'in such an email, for more recipients more emails' => 'in such an email; for more recipients, more emails',
		'to take a long time, you will be notified' => 'to take a long time. You will be notified',
		'not available for this board, please verify your phpBB and PHP versions are allowed' => 'not available for this board. Please verify that your phpBB and PHP versions are supported',
		'in your phpBB Board which' => 'in your phpBB board which',
		'plug-in' => 'plugin',
		'Re-synchronized forum' => 'Resynchronized forum',
		'Re-Check all versions' => 'Recheck all versions',
		'Defines a password for this forum, use the permission system in preference.' => 'Defines a password for this forum. Using the permission system is preferred.',
		'They will be used in preference to the criteria above' => 'They will be used instead of the criteria above',
		'To ease up the permission setup' => 'To simplify the permission setup',
		'are displayed at any page' => 'are displayed on any page',
		'Number of days since last post after which topic is removed' => 'Number of days since the last post after which the topic is removed',
		'Number of days since topic was viewed after which topic is removed' => 'Number of days since the topic was viewed after which it is removed',
		'after which shadow topic is removed' => 'after which a shadow topic is removed',
		'already in use, please select an alternative' => 'already in use. Please select an alternative',
		'Pre-defined groups are special groups, they cannot be deleted or directly modified. However you can' => 'Pre-defined groups are special groups. They cannot be deleted or directly modified. However, you can',
		'If enabled group leaders' => 'If enabled, group leaders',
		'group wide' => 'group-wide',
		'Group wide' => 'Group-wide',
		'Users having group permissions' => 'Users with group permissions',
		'may lock out yourself' => 'may lock yourself out',
		'module specific settings' => 'module-specific settings',
		'Use language constant if name is served from language file' => 'Use a language constant if the name is served from a language file',
		'Unable to remove module, it has assigned children' => 'Unable to remove module; it has assigned children',
		'Moderators, who have the approve posts permission, can restore' => 'Moderators who have the approve posts permission can restore',
		'the user/group is having' => 'the user/group has',
		'approving posts, manage topics, manage bans, et cetera and lastly administrator permissions such as altering permissions, define custom BBCodes, manage forums' => 'approving posts, managing topics, managing bans, et cetera and lastly administrator permissions such as altering permissions, defining custom BBCodes, managing forums',
		'changed in rare occasions, the preferred method' => 'changed on rare occasions; the preferred method',
		'Roles are effective permissions, if you change a role the items' => 'Roles are effective permissions. If you change a role, the items',
		'include all subforums into the selection' => 'include all subforums in the selection',
		'Cannot send warnings or use moderation queue' => 'Cannot send warnings or use the moderation queue',
		'for the different permission types later being able to be assigned on a role-based basis' => 'for the different permission types, which can later be assigned on a role-based basis',
		'are in a wrong format, phpBB is not able' => 'are in the wrong format, so phpBB is not able',
		'only tokens listed below are able to be used within' => 'only tokens listed below can be used within',
		'results in users having assigned this item now reverting back to the default one' => 'results in users who had this item assigned reverting to the default one',
		'will be used, you are able to fill out the remaining language items later too' => 'will be used. You can fill out the remaining language items later',
		'then default language setting' => 'then the default language setting',
		'if you want to show it empty at the first place' => 'if you want it to be empty at first',
		'No Field type specified' => 'No field type specified',
		'If display at registration screen option is disabled' => 'If the display at registration screen option is disabled',
		'No field id specified' => 'No field ID specified',
		'able to set remaining options' => 'able to set the remaining options',
		'you now can change' => 'you can now change',
		'remove options in-between' => 'remove options in between',
		'The date entered is wrong, it is expected' => 'The date entered is wrong; it is expected',
		'made by deleted users, has no effect' => 'made by deleted users; it has no effect',
		'who never logged in, <em>Before</em>' => 'who never logged in; <em>Before</em>',
		'With the selected criteria for pruning users the following' => 'With the selected criteria for pruning users, the following',
		'to disable search cache' => 'to disable the search cache',
		'UNIX based' => 'UNIX-based',
		'user facing search' => 'user-facing search',
		'uninstall selected styles?' => 'uninstall the selected styles?',
		'before you promote them to founders, only activated users are able to be promoted' => 'before you promote them to founders; only activated users can be promoted',
		'deleting a user is final, they cannot be recovered' => 'deleting a user is final; they cannot be recovered',
		'groups user is a member of' => 'groups the user is a member of',
		'The ban had been previously entered successfully' => 'The ban has already been entered successfully',
		'Please, use reCAPTCHA' => 'Please use reCAPTCHA',
		'\'reCaptcha v' => '\'reCAPTCHA v',
		'In addition to your username and password the invisible' => 'In addition to your username and password, the invisible',
		'Run check command with cache' => 'Run the check command with cache',
		'Run command choosing to check only' => 'Run the command to check only',
		'only if the old matches the current value' => 'only if the old value matches the current one',
		'Reparsing ended with success' => 'Reparsing completed successfully',
		'returned a wrong value therefore your request' => 'returned an incorrect value, so your request',
		'To prevent brute forcing accounts the board requires you to enter a confirmation code after a maximum amount of failed logins' => 'To prevent brute forcing of accounts, the board requires you to enter a confirmation code after a maximum number of failed logins',
		'sub-forums' => 'subforums',
		'board wide' => 'board-wide',
		'user defined' => 'user-defined',
		'User defined' => 'User-defined',
		'used by sphinx search daemon' => 'used by the sphinx search daemon',
		'to generate sphinx config file' => 'to generate the sphinx config file',
		'sphinx search' => 'Sphinx search',
		'sphinx config' => 'Sphinx config',
		'sphinx data' => 'Sphinx data',
		'Not installed Extensions' => 'Not Installed Extensions',
		'insecure url.' => 'insecure URL.',
		'decode json file' => 'decode JSON file',
		'This topic is locked, you cannot edit' => 'This topic is locked. You cannot edit',
		'The value of <strong>Maximum number' => 'The value of the <strong>Maximum number',
		'does not contain correct class' => 'does not contain the correct class',
		'Could not connect to smtp host' => 'Could not connect to SMTP host',
		'The confirm code you entered' => 'The confirmation code you entered',
		'has been deactivated or newly created, you should check' => 'has been deactivated or newly created. You should check',
		'activated by an administrator, you may log in now' => 'activated by an administrator. You may log in now',
		'you find offensive please contact' => 'you find offensive, please contact',
		'If you want to view the newest post click' => 'If you want to view the newest post, click',
		'watch this forum click' => 'watch this forum, click',
		'watch this topic click' => 'watch this topic, click',
		'request for group membership please visit' => 'request for group membership, please visit',
		'having received this email please contact' => 'having received this email, please contact',
		'If you did not authorize the request you can ignore' => 'If you did not authorize the request, you can ignore',
		'If you have further questions contact' => 'If you have further questions, contact',
		'MAY REQUEST FOR THIS INFORMATION TO BE REMOVED' => 'MAY REQUEST THAT THIS INFORMATION BE REMOVED',
		'Message sent to you follows' => 'The message sent to you follows',
		'Permission to participate at' => 'Permission to participate in',
		'or the site administrator, contact them' => 'or the site administrator. Contact them',
		'The forum "{FORUM_NAME}" received a new' => 'The forum "{FORUM_NAME}" has received a new',
		'has been tended to by a moderator' => 'has been handled by a moderator',
		'be notified on this event, remember that' => 'be notified of this event. Remember that',
		'A Private Message titled' => 'A private message titled',
		'Private Message report' => 'Private message report',
		'for registering at "{SITENAME}", we look forward' => 'for registering at "{SITENAME}". We look forward',
		'You already requested joining the selected group' => 'You have already requested to join the selected group',
		'want to request joining the selected group' => 'want to request to join the selected group',
		'want to demote as group leader from the selected group' => 'want to step down as leader of the selected group',
		'operation cannot be taken because' => 'operation cannot be performed because',
		'Successfully joined selected group' => 'Successfully joined the selected group',
		'Go to the shops' => 'Go to the store',
		'Swear at computer' => 'Swear at the computer',
		'<i>Magic Links</i>, this will turn' => '<i>Magic Links</i>, which will turn',
		'automatically converted when you view.' => 'automatically converted when you view it.',
		'(respectively a button)' => '(or a button)',
		'When you utilize the Quote function' => 'When you use the Quote function',
		'To utilize this enclose' => 'To use this, enclose',
		'Creating an Ordered list' => 'Creating an ordered list',
		'Creating an Unordered list' => 'Creating an unordered list',
		'User Preferences and settings' => 'User Preferences and Settings',
		'are author chosen images' => 'are author-chosen images',
		'nor images stored behind' => 'or images stored behind',
		'The user group leader' => 'The usergroup leader',
		'You may not have to, it is up to' => 'You may not have to. It is up to',
		'held liable over how' => 'held liable for how',
		'except as outlined in question' => 'except as outlined in the question',
		'members assigned with the highest' => 'members assigned the highest',
		'Smilies, or Emoticons,' => 'Smilies, or emoticons,',
		'is produced, released and is copyright <a href="https://www.phpbb.com/">phpBB Limited</a>.' => 'is produced and released by <a href="https://www.phpbb.com/">phpBB Limited</a>, which holds its copyright.',
		'mid-way' => 'midway',
		'prevent a signature being added to individual posts by un-checking' => 'prevent a signature from being added to individual posts by unchecking',
		'prevent my username appearing' => 'prevent my username from appearing',
		'than the allowed amount' => 'than the allowed number',
		'has the only purpose to advertise for a website' => 'has the sole purpose of advertising a website',
		'has detected a timeout, you may try' => 'has detected a timeout. You may try',
		'before you continue your update process, it may contain' => 'before you continue your update process; it may contain',
		'already exist, please choose' => 'already exist. Please choose',
		'is too old, it must be upgraded' => 'is too old; it must be upgraded',
		'any other category, please use the further information field' => 'any other category. Please use the further information field',
		'download the changed files and uploading them' => 'download the changed files and upload them',
		'non web-accessible' => 'non-web-accessible',
		'modifications you may have done' => 'modifications you may have made',
		'create conflicts if they are tried to be merged' => 'create conflicts if you try to merge them',
		'to their respective locations then.' => 'to their respective locations.',
		'No valid update directory was found, please make sure' => 'No valid update directory was found. Please make sure',
		'should not be seeing this error, please report' => 'should not be seeing this error. Please report',
		'If you want to make an integrity check on your files make sure' => 'If you want to check the integrity of your files, make sure',
		'for expert users in case core phpBB files' => 'for expert users if core phpBB files',
		'make sure files got copied correctly' => 'make sure the files were copied correctly',
		'a new up to date board' => 'a new up-to-date board',
		'one or several topics' => 'one or more topics',
		'Users with most warnings' => 'Users with the most warnings',
		'which require approving before' => 'which require approval before',
		'destination topic id' => 'destination topic ID',
		'Please select a forum for destination' => 'Please select a destination forum',
		'made by you: %s .' => 'made by you: %s.',
		'This is an automated message please do not reply' => 'This is an automated message. Please do not reply',
		'sent as plain text, do not include' => 'sent as plain text; do not include',
		'Sorry but all email related functions' => 'Sorry, but all email-related functions',
		'Your current post will be canceled, all current post contents will be deleted' => 'Your current post will be canceled and all of its contents deleted',
		'File could not be uploaded, please try uploading the file manually' => 'The file could not be uploaded. Please try uploading it manually',
		'file size is too large, the maximum upload size' => 'file size is too large. The maximum upload size',
		'Draft loaded into posting area, you may want' => 'Draft loaded into the posting area. You may want',
		'only include the subject and the message, any other element' => 'only include the subject and the message. Any other element',
		'is too large, consider removing' => 'is too large. Consider removing',
		'Enter your message here, it may contain' => 'Enter your message here. It may contain',
		'If you wish to attach one or more files enter' => 'If you wish to attach one or more files, enter',
		'You are not able to do posting operations on this forum due to the forum type not supporting it' => 'You cannot post in this forum because its type does not support posting',
		'never ending poll' => 'never-ending poll',
		'separated by <strong>|</strong> into brackets' => 'separated by <strong>|</strong> in parentheses',
		'because they are too common words' => 'because they are too common',
		'The server has high load' => 'The server is under high load',
		'Foes are users which will' => 'Foes are users who will',
		'Thank you for registering, your account has been created' => 'Thank you for registering. Your account has been created',
		'has to be approved, please check your email' => 'has to be approved. Please check your email',
		'messages within removed folder' => 'messages within the removed folder',
		'has an invalid url.' => 'has an invalid URL.',
		'Friends enable you quick access' => 'Friends give you quick access',
		'If the template has relevant support any posts' => 'If the template has relevant support, any posts',
		'several usernames each on a different line' => 'several usernames, each on a different line',
		'To prevent automated registrations the board' => 'To prevent automated registrations, the board',
		'read this code please contact' => 'read this code, please contact',
		'won’t become effective until' => 'won’t take effect until',
		'You did not enter a confirm password.' => 'You did not confirm your password.',
		'the remember me login key is deleted' => 'the "Remember Me" login key is deleted',
		'you can see remember login keys' => 'you can see the "Remember Me" login keys',
		'Email you specified is used by multiple users. You must specify username as well.' => 'The email address you specified is used by multiple users. You must specify a username as well.',
		'could either not be found or are not activated users' => 'could not be found or are not activated',
		'\'Private message cannot be edited' => '\'The private message cannot be edited',
		'\'Private message could not be found' => '\'The private message could not be found',
		'of the avatar, leave blank to attempt' => 'of the avatar, or leave blank to attempt',
		'in a specific group, this is your default group' => 'in a specific group; this is your default group',
		'To unsubscribe mark the forum' => 'To unsubscribe, mark the forum',
		'To remove usernames select them' => 'To remove usernames, select them',
		'notified about this forum, please log in' => 'notified about this forum. Please log in',
		'notified about this topic, please log in' => 'notified about this topic. Please log in',
		'does not exist anymore' => 'no longer exists',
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
