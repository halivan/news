<?php
	require_once dirname(__DIR__) . '/classes/db.class.php';
	
	db::sql("SELECT `newsUrl`, COUNT(`newsUrl`) FROM `tbl_news` GROUP BY `newsUrl` HAVING COUNT(`newsUrl`) > 1");
	$result = db::query();
	
	if($result) {
		foreach ($result as $i=>$row) {
			db::sql("SELECT `newsId` FROM `tbl_news` WHERE `newsUrl` = '" . addslashes($row['newsUrl']) . "' ORDER BY `newsTimePublic` DESC");
			$result2 = db::query();
			
			$sql = "";
			foreach ($result2 as $j=>$row2)
				if($j > 0)
					$sql .= "DELETE FROM `tbl_news` WHERE `newsId` = " . $row2['newsId'] . ";\n";
			
			db::sql($sql);
			db::execute();
		}
	}
	
	file_put_contents(__DIR__ . "/log-removeCopy.log", "[" . date("Y-m-d H:i:s") . "] : " . (($result) ? count($result) : 0) ."\n", FILE_APPEND);
	
	exit();
