<?php

/* * *************************************************************
 *  Copyright notice
 *
 *  (c) 2008 iljitsch@mail.com cookiepattern.blogspot.com
 *  All rights reserved
 *
 *  This script is free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 2 of the License, or
 *  (at your option) any later version.
 *
 *  The GNU General Public License can be found at
 *  http://www.gnu.org/copyleft/gpl.html.
 *  A copy is found in the textfile GPL.txt and important notices to the license
 *  from the author is found in LICENSE.txt distributed with these scripts.
 *
 *
 *  This script is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *  GNU General Public License for more details.
 *
 *  This copyright notice MUST APPEAR in all copies of the script!
 * ************************************************************* */

/*
 * 	Adapted for netPhotoGraphics by Stephen Billard
 * 	Copyright (c) 2026 by Stephen L Billard for use in {@link https://https://github.com/netPhotoGraphics/netPhotoGraphics netPhotoGraphics}
 * 	This copyright notice MUST APPEAR in all copies of the script!
 */

define('TEST_SOURCE', '/test_sites/dev/'); //	location of development code
define('MASTER_SOURCE', '/github/netPhotoGraphics/'); //	location of the release repository
define('DEVELOPMENT_SOURCE', '/github/netPhotoGraphics-DEV/'); //	locataion of the development repository

@ini_set('memory_limit', '-1');
define('TARGET', 'package/');
if (isset($_GET['source']) && $_GET['source']) {
	define('VARIENT', ucfirst($_GET['source']));
} else {
	define('VARIENT', 'Master');
}

echo '<h1>Creating ' . VARIENT . ' extract zip file</h1>';
$me = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
if (!isset($_GET['process'])) {
	echo '<meta http-equiv="refresh" content="3; url=' . $me . '?process&source=' . VARIENT . '" />';
	exit();
}

try {
	switch (VARIENT) {
		case 'Test':
			$sourcefolder = TEST_SOURCE;
			break;
		case 'Master':
			$sourcefolder = MASTER_SOURCE;
			break;
		case 'Dev':
			$sourcefolder = DEVELOPMENT_SOURCE;
			break;
	}

	require_once($sourcefolder . 'npgCore/version.php');
	$version = NETPHOTOGRAPHICS_VERSION;

	$version = explode('-', $version);
	define('VERSION', $version[0]);
	$setup_index = file_get_contents($sourcefolder . 'npgCore/global-definitions.php');
	preg_match('~define\([\"\']PHP_MIN_VERSION[\"\']\,\s*[\"\'](.*)[\"\']\);~i', $setup_index, $matches);
	$php_min_version = $matches[0];

	$targetname = TARGET . 'extract.php.bin';
	if (file_exists($targetname)) {
		unlink($targetname);
	}
	$zipfilename = md5(time()) . 'extract.zip'; // replace with tempname()
	if (file_exists(TARGET . 'setup-' . VARIENT . '-' . VERSION . '.zip')) {
		unlink(TARGET . 'setup-' . VARIENT . '-' . VERSION . '.zip');
	}
	define('ARCHIVE_TIME', time()); //	consistent mtime for files
	// create a archive from the submitted folder
	$zipfile = new ZipArchive();
	$zipfile->open($zipfilename, ZipArchive::CREATE);

	addFiles2Zip($zipfile, $sourcefolder . 'npgCore/', $sourcefolder);
	addFiles2Zip($zipfile, $sourcefolder . 'themes/', $sourcefolder);
	addFiles2Zip($zipfile, $sourcefolder . 'plugins/', $sourcefolder);

	touch($sourcefolder . 'docs/release notes.htm', ARCHIVE_TIME);
	$zipfile->addFile($sourcefolder . 'docs/release notes.htm', 'docs/release notes.htm');

	touch($sourcefolder . 'docs/filterDoc.htm', ARCHIVE_TIME);
	$zipfile->addFile($sourcefolder . 'docs/filterDoc.htm', 'docs/filterDoc.htm');

	touch($sourcefolder . 'docs/user guide.pdf', ARCHIVE_TIME);
	$zipfile->addFile($sourcefolder . 'docs/user guide.pdf', 'docs/user guide.pdf');

	touch($sourcefolder . 'LICENSE', ARCHIVE_TIME);
	$zipfile->addFile($sourcefolder . 'LICENSE', '/LICENSE');

	if (file_exists($sourcefolder . 'notification.txt')) {
		touch($sourcefolder . 'notification.txt', ARCHIVE_TIME);
		$zipfile->addFile($sourcefolder . 'notification.txt', '/notification.txt');
	}

	$zipfile->addEmptyDir('albums');
	$zipfile->addEmptyDir('uploaded');

	$zipfile->close();

	// compile the selfextracting php-archive
	$fp_dest = fopen($targetname, 'w');
	$fp_cur = fopen(dirname(__FILE__) . '/extractor.php', 'r');

	$i = 0;
	while ($buffer = fgets($fp_cur)) {
		$buffer = str_replace("define('PHP_MIN_VERSION', 'd.d');", $php_min_version, $buffer);
		$buffer = str_replace('_VERSION_', VERSION, $buffer);
		fwrite($fp_dest, $buffer);
	}
	fclose($fp_cur);

	$fp_zip = fopen($zipfilename, 'r');
	while ($buffer = fread($fp_zip, 16384)) {
		fwrite($fp_dest, $buffer);
	}
	fclose($fp_zip);
	fclose($fp_dest);
	unlink($zipfilename);

	$zipfile = new ZipArchive();
	$zipfile->open(TARGET . 'setup-' . VARIENT . '-' . VERSION . '.zip', ZipArchive::CREATE);
	$zipfile->addFile('readme.txt', 'readme.txt');
	$zipfile->addFile($sourcefolder . 'docs/release notes.htm', 'release notes.htm');
	$zipfile->addFile($targetname, 'extract.php.bin');
	$zipfile->close();

	echo 'setup-' . VARIENT . '-' . VERSION . '.zip created';
	if (VARIENT == 'master') {
		unlink($source . '.zip');
		rrmdir($sourcefolder);
	}
} catch (Exception $e) {
	printf("Error:<br/>%s<br>%s>", $e->getMessage(), $e->getTraceAsString());
}

function rrmdir($src) {
	$dir = opendir($src);
	while (false !== ( $file = readdir($dir))) {
		if (( $file != '.' ) && ( $file != '..' )) {
			$full = $src . $file;
			chmod($full, 0777);
			if (is_dir($full)) {
				rrmdir($full . '/');
			} else {
				unlink($full);
			}
		}
	}
	closedir($dir);
	chmod($src, 0777);
	rmdir($src);
}

function getSuffix($filename) {
	return strtolower(substr(strrchr($filename, "."), 1));
}

function addFiles2Zip(ZipArchive $zip, $path, $removeFolder = false) {
	$d = opendir($path);
	while ($file = readdir($d)) {
		set_time_limit(360);
		if ($file == "." || $file == ".." || $file == 'Thumbs.db' || getSuffix($file) == 'bat') {
			continue;
		}
		$curfile = ($removeFolder) ? preg_replace('~^' . $removeFolder . '~', '', $path . $file) : $path . $file;
		if (is_dir($path . $file)) {
			$zip->addEmptyDir($curfile);
			touch($path . $file . '/', ARCHIVE_TIME);
			addFiles2Zip($zip, $path . $file . '/', $removeFolder);
		} else {
			touch($path . $file, ARCHIVE_TIME);
			$zip->addFile($path . $file, $curfile);
		}
	}
	closedir($d);
}
