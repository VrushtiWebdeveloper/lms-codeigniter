<?php
/*
|---------------------------------------------------------------
| .ENV LOADER
|---------------------------------------------------------------
| Reads key=value pairs from the .env file in the project root
| and registers them as real environment variables via putenv()
| so getenv() works everywhere (config.php, Base_api.php, etc.)
|
| This MUST run before ENVIRONMENT is defined and before CI boots.
*/
$_env_file = __DIR__ . '/.env';
if (file_exists($_env_file)) {
    $lines = file($_env_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $_line) {
        $_line = trim($_line);
        // Skip comments and blank lines
        if ($_line === '' || $_line[0] === '#') continue;
        // Only process lines that contain '='
        if (strpos($_line, '=') === FALSE) continue;
        list($_key, $_val) = explode('=', $_line, 2);
        $_key = trim($_key);
        $_val = trim($_val);
        // Strip surrounding quotes if present (both single and double)
        if (strlen($_val) >= 2) {
            $first = $_val[0];
            $last  = $_val[strlen($_val) - 1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $_val = substr($_val, 1, -1);
            }
        }
        // Set in environment and $_ENV superglobal
        if (!array_key_exists($_key, $_SERVER) && !array_key_exists($_key, $_ENV)) {
            putenv("$_key=$_val");
            $_ENV[$_key]    = $_val;
            $_SERVER[$_key] = $_val;
        }
    }
    unset($lines, $_line, $_key, $_val, $_env_file, $first, $last);
}

/*
|---------------------------------------------------------------
| ENVIRONMENT
|---------------------------------------------------------------
| Read from .env CI_ENV variable; fall back to 'production' so
| a missing .env never accidentally exposes debug output.
*/
define('ENVIRONMENT', getenv('CI_ENV') ?: 'production');

switch (ENVIRONMENT)
{
	case 'development':
		error_reporting(-1);
		ini_set('display_errors', 1);
	break;

	case 'testing':
	case 'production':
		ini_set('display_errors', 0);
		if (version_compare(PHP_VERSION, '5.3', '>='))
		{
			error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_STRICT & ~E_USER_NOTICE & ~E_USER_DEPRECATED);
		}
		else
		{
			error_reporting(E_ALL & ~E_NOTICE & ~E_STRICT & ~E_USER_NOTICE);
		}
	break;

	default:
		header('HTTP/1.1 503 Service Unavailable.', TRUE, 503);
		echo 'The application environment is not set correctly.';
		exit(1);
}

	$system_path = 'system';
	$application_folder = 'application';
	$view_folder = '';

	if (defined('STDIN'))
	{
		chdir(dirname(__FILE__));
	}

	if (($_temp = realpath($system_path)) !== FALSE)
	{
		$system_path = $_temp.DIRECTORY_SEPARATOR;
	}
	else
	{
		$system_path = strtr(
			rtrim($system_path, '/\\'),
			'/\\',
			DIRECTORY_SEPARATOR.DIRECTORY_SEPARATOR
		).DIRECTORY_SEPARATOR;
	}

	if ( ! is_dir($system_path))
	{
		header('HTTP/1.1 503 Service Unavailable.', TRUE, 503);
		echo 'Your system folder path does not appear to be set correctly. Please open the following file and correct this: '.pathinfo(__FILE__, PATHINFO_BASENAME);
		exit(3);
	}

	define('SELF', pathinfo(__FILE__, PATHINFO_BASENAME));
	define('BASEPATH', $system_path);
	define('FCPATH', __DIR__.DIRECTORY_SEPARATOR);
	define('SYSDIR', basename(BASEPATH));

	if (is_dir($application_folder))
	{
		define('APPPATH', $application_folder.DIRECTORY_SEPARATOR);
	}
	else
	{
		if ( ! is_dir(BASEPATH.$application_folder.DIRECTORY_SEPARATOR))
		{
			header('HTTP/1.1 503 Service Unavailable.', TRUE, 503);
			echo 'Your application folder path does not appear to be set correctly. Please open the following file and correct this: '.SELF;
			exit(3);
		}
		define('APPPATH', BASEPATH.$application_folder.DIRECTORY_SEPARATOR);
	}

	if ($view_folder === '')
	{
		define('VIEWPATH', APPPATH.'views'.DIRECTORY_SEPARATOR);
	}
	else
	{
		if (strpos($view_folder, '/') === FALSE && strpos($view_folder, '\\') === FALSE)
		{
			$_temp = realpath(APPPATH.$view_folder);
		}
		else
		{
			$_temp = realpath($view_folder);
		}

		if ( ! is_dir($_temp))
		{
			header('HTTP/1.1 503 Service Unavailable.', TRUE, 503);
			echo 'Your view folder path does not appear to be set correctly. Please open the following file and correct this: '.SELF;
			exit(3);
		}
		else
		{
			$view_folder = $_temp;
		}

		define('VIEWPATH', $view_folder.DIRECTORY_SEPARATOR);
	}

require_once BASEPATH.'core/CodeIgniter.php';