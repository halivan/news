<?php
	require_once dirname(__DIR__) . '/classes/db.class.php';
	
	db::sql("DELETE FROM `tbl_news` WHERE `newsTimePublic` < DATE_SUB(NOW(), INTERVAL 1 WEEK)");
	db::execute();
	
	file_put_contents(__DIR__ . "/log-removeOld.log", "[" . date("Y-m-d H:i:s") . "]\n", FILE_APPEND);
	
	exit();
