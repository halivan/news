<?php
	require_once __DIR__ . '/classes/db.class.php';
	
	if($_GET['type'] == "getNews") {
		$filter = $_POST['filter'] ?? [];
		$category = filter_var($filter['category'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
		if ($category === false) {
			http_response_code(400);
			echo json_encode(['error' => 'Invalid category']);
			return;
		}

		$periods = [
			'hour' => 'tn.`newsTimePublic` > NOW() - INTERVAL 1 HOUR',
			'today' => 'CAST(tn.`newsTimePublic` AS DATE) = CURDATE()',
			'yesterday' => 'CAST(tn.`newsTimePublic` AS DATE) = CURDATE() - INTERVAL 1 DAY',
			'week' => 'tn.`newsTimePublic` > NOW() - INTERVAL 1 WEEK',
		];
		$period = $filter['period'] ?? 'hour';
		$where = is_string($period) ? ($periods[$period] ?? $periods['hour']) : $periods['hour'];

		$params = [];
		if ($category > 0) {
			$where .= ' AND tn.`categoryId` = ?';
			$params[] = $category;
		}

		$sortColumn = 'tn.`newsTimePublic`';
		if (($filter['sort'] ?? 'likes') !== 'time') {
			$where .= ' AND tn.`newsLikes` > 0';
			$sortColumn = 'tn.`newsLikes`';
		}

		$rows = db::select('SELECT
			tn.`newsHeader`,
			tn.`newsUrl`,
			tn.`newsLikes`,
			tn.`newsTimePublic`,
			tf.`feedImage`,
			tf.`feedTitle`
		FROM `tbl_news` AS tn
		LEFT JOIN `tbl_feed` AS tf ON tf.`feedId` = tn.`sourceId`
		WHERE ' . $where . '
		ORDER BY ' . $sortColumn . ' DESC
		LIMIT 100', $params)->fetchAll(PDO::FETCH_OBJ);

		echo json_encode($rows);
	}
	else if($_GET['type'] == "getRadio") {
		$rows = db::select('SELECT `radioId`, `radioUrl`, `radioLogo`, `radioTitle` FROM `tbl_radio` ORDER BY `radioRating` DESC')->fetchAll(PDO::FETCH_OBJ);
		echo json_encode($rows);
	}
	else if($_GET['type'] == "getAudioName") {
		$url = trim($_POST['url']);
	
		$result = array('full'=>"", 'artist'=>"", 'track'=>"");
		
		$opts = array('http' =>
			array(
				'method'  => 'GET',
				'header'  => 'Icy-MetaData:1'
			)
		);

		$context = stream_context_create($opts);
		
		$stream = file_get_contents($url, false, $context, 0, 20000);
		if(preg_match("/StreamTitle='(.*)';/iUm", $stream, $matches)) {
			$track = trim($matches[1]);
			
			$arr = explode(" - ", $track);
			if(isset($arr[1]))
				$result = array('full'=>$track, 'artist'=>$arr[0], 'track'=>$arr[1]);
			else
				$result = array('full'=>$track, 'artist'=>$arr[0], 'track'=>"");
		}
		
		header('Content-Type: application/json; charset=UTF-8');
		
		echo json_encode($result);
	}
