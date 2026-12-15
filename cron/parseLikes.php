<?php
	ini_set('error_reporting', E_ALL);
	
	$start = time();
	$mem_start = memory_get_usage();

	require_once dirname(__DIR__) . '/classes/db.class.php';
	require_once dirname(__DIR__) . '/classes/ParseLikes.class.php';
	
	$model = new ParseLikes();
	
	$likes = $model->startParse(0);
	
	sleep(1);
	$likes += $model->startParse(1);
	
	sleep(1);
	$likes += $model->startParse(2);
	
	file_put_contents(__DIR__ . "/log-parseLikes.log", date("d/m/Y H:i:s") . " / likes = " . $likes . " / time = ".(time() - $start)." sec / memory = " . (memory_get_usage() - $mem_start) . "\n", FILE_APPEND);
	
	exit();
