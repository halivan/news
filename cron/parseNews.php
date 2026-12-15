<?php
	$start = time();
	$mem_start = memory_get_usage();

	require_once dirname(__DIR__) . '/classes/db.class.php';
	require_once dirname(__DIR__) . '/classes/ParseNews.class.php';
	
	$model = new ParseNews();
	
	$result = $model->startParse();
	
	file_put_contents(__DIR__ . "/log-parseNews.log", date("d/m/Y H:i:s") . " / news = " . $result['newsCount']." / time = ".(time() - $start)." sec / memory = " . (memory_get_usage() - $mem_start) . "\n", FILE_APPEND);
	
	exit();
