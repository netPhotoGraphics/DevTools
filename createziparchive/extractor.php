<?php
/*
 * 	This script is a derivative of work produced by createziparchive (c) 2008 iljitsch@mail.com cookiepattern.blogspot.com
 *
 * 	The derivative work is copyright (c) 2026 by Stephen Billard, all rights reserved
 * 	This copyright notice must be included in all copies of this script.
 */


define('PHP_MIN_VERSION', 'd.d');
if (version_compare(PHP_VERSION, PHP_MIN_VERSION, '<')) {
	die(sprintf(gettext('netPhotoGraphics requires PHP version %s or greater'), PHP_MIN_VERSION));
}
if (!class_exists('ZipArchive')) {
	die('The extraction process requires the PHP ZipArchive class.');
}

header('Clear-Site-Data: "cache"'); //	invalidate any cached pages since this is a new install

@ini_set('memory_limit', -1);
set_time_limit(300);
ob_implicit_flush(true);
opcache_reset();

$me = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
if (!(!isset($_SERVER['HTTPS']) || $_SERVER['HTTPS'] != "on")) {
	$protocol = "https";
} else if (isset($_SERVER['REQUEST_SCHEME']) && $_SERVER['REQUEST_SCHEME'] == "https") {
	$protocol = "https";
} else if (isset($_SERVER['SERVER_PORT']) && ( '443' == $_SERVER['SERVER_PORT'] )) {
	$protocol = "https";
} else {
	$protocol = "http";
}
$const_webpath = $protocol . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($me), '/');
$me = basename($me);

$zipfilename = 'netPhotoGraphics _VERSION_.zip'; //remove with tempname()

if (file_exists('notification.txt')) {
	unlink('notification.txt');
}
$step = isset($_GET['process']) ? $_GET['process'] : 0;
?>
<!DOCTYPE html>
<head>
	<!-- Attempt to prevent local browser caching -->
	<meta http-equiv="Cache-Control" content="no-cache, must-revalidate" />
	<meta http-equiv="Pragma" content="no-cache" />
	<meta http-equiv="Expires" content="0" />
	<title>netPhotoGraphics _VERSION_ installer</title>
	<style>
		h1 {
			color: #000;
			font-size: 136%;
			font-weight: bold;
			margin: 0px 0px 20px 0px;
		}

		h2 {
			font-size: 100%;
			font-weight: bold;
			margin: 1em 0px 5px 0px;
			line-height: 2em;
		}
		#content {
			margin-left: 2em;
			margin-right: 2em;
			margin-top: 2em;
			max-width: 800;
		}
		.button {
			background-color: green;
			border: none;
			color: white;
			padding: 15px 32px;
			text-align: center;
			text-decoration: none;
			display: inline-block;
			font-size: 16px;
			cursor: pointer;
			visibility: hidden;
		}

	</style>
</head>
<body>
	<div id="content">
		<h1>Installing netPhotoGraphics _VERSION_ </h1>
		<?php
		if ($step < 2) {
			?>
			<h2>Creating netPhotoGraphics _VERSION_ ZIP file</h2>
			<?php
			if ($step == 0) {
				echo '<meta http-equiv="refresh" content="0; url=' . $const_webpath . '/' . $me . '?process=1&npgUpdate=' . $_SERVER['HTTP_HOST'] . '&to=_VERSION_&tag=' . hrtime(true) . '" />';
				exit();
			}
			if (!$fp_tmp = fopen($zipfilename, 'w')) {
				die('Unable to open ' . $zipfilename . ' for writing. Check your file permissions.');
			}
			if (!$fp_cur = fopen(__FILE__, 'rb')) {
				die('Unable to open ' . __FILE__ . '. Check your file permissions.');
			}
			if (fseek($fp_cur, __COMPILER_HALT_OFFSET__) < 0) {
				die('Something went wrong, could not seek to "__HALT_COMPILER()" statement.');
			}
			while ($buffer = fread($fp_cur, 16384)) {
				fwrite($fp_tmp, $buffer);
				// keep connection alive
				echo ' ';
				ob_flush();
				flush();
			}
			fclose($fp_cur);
			fclose($fp_tmp);
			?>
		</div>
	</body>
	<?php
	echo '<meta http-equiv="refresh" content="0; url=' . $const_webpath . '/' . $me . '?process=2&npgUpdate=' . $_SERVER['HTTP_HOST'] . '&to=_VERSION_&tag=' . hrtime(true) . '" />';
	exit();
}
?>
<h2>Extracting netPhotoGraphics _VERSION_ files</h2>
<?php
if ($step == 2) {
	echo '<meta http-equiv="refresh" content="0; url=' . $const_webpath . '/' . $me . '?process=3&npgUpdate=' . $_SERVER['HTTP_HOST'] . '&to=_VERSION_&tag=' . hrtime(true) . '" />';
	exit();
}

try {
	$zipfile = new ZipArchive();
	if (($result = $zipfile->open($zipfilename)) === true) {
		if (!$zipfile->extractTo('.')) {
			$error = error_get_last();
			throw new Exception($error['message'], 0);
		}
	} else {
		switch ($result) {
			case ZipArchive::ER_INCONS:
				$msg = 'Inconsistent archive';
				break;
			case ZipArchive::ER_MEMORY:
				$msg = 'Insufficient memory';
				break;
			case ZipArchive::ER_NOENT:
				$msg = 'File not found';
				break;
			case ZipArchive::ER_NOZIP:
				$msg = 'Not a zip archive';
				break;
			case ZipArchive::ER_OPEN:
				$msg = "Can't open file";
				break;
			case ZipArchive::ER_READ:
				$msg = 'Read error';
				break;
			case ZipArchive::ER_SEEK:
				$msg = 'Seek error';
				break;
			default:
				$msg = 'Error ' . $result;
				break;
		}
		throw new Exception('reading archive failed: ' . $msg, 1);
	}
	$zipfile->close();
	unlink($zipfilename);
	unlink(__FILE__);
	opcache_reset();
	?>
	<p>done...</p>
	<script>
		window.onload = function () {
			setTimeout(function () {
				document.getElementById('button').style.visibility = 'visible';
			}, 30000);
			window.location = '<?php echo $const_webpath; ?>/npgCore/setup/index.php?autorun=admin';
		}
	</script>
	<a id="button" class="button" href="<?php echo $const_webpath . '/npgCore/setup/index.php?autorun=admin'; ?>">run setup</a>
	</div>
	</body>

	<?php
} catch (Exception $e) {
	$zipfile->close();
	@unlink($zipfilename);
	echo "Error:<br />";
	echo $e->getMessage() . "<br />";
	if ($e->getCode()) {
		echo $e->getTraceAsString();
	} else {
		echo "Try removing the old installation files.";
	}
}
__HALT_COMPILER();