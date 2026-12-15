<?php
class ParseNews {
	private $table = '`tbl_feed`';
	private $table_news = '`tbl_news`';
	private $table_category = '`tbl_category`';

	
	// Получить один источник по id
	public function getFeedsById($id) {
		db::sql("SELECT * FROM " . $this->table . " WHERE `feedId` = " . $id);
		$result = db::query();

		foreach ($result as $key => $feed) {
			$result[$key]['feedNewsFields'] = unserialize($feed['feedNewsFields']);
			$result[$key]['feedNewsSelectors'] = unserialize($feed['feedNewsSelectors']);
		}
		
		return $result;
	}
	
	// Получаем все источники
	public function getFeedsList() {
		$m = (int)date("i");
		if($m == 0) {
			db::sql("UPDATE " . $this->table . " SET `feedParseNewsCountHour` = 0");
			db::execute();
		}
			
		db::sql("SELECT * FROM " . $this->table . " WHERE `feedParse` = 0 AND `feedParseNews` = 1 ORDER BY `feedId` ASC LIMIT 0, 5");
		$result = db::query();

		if (!$result) {
			db::sql("UPDATE " . $this->table . " SET `feedParse` = 0");
			db::execute();
			db::sql("SELECT * FROM " . $this->table . " WHERE `feedParse` = 0 AND `feedParseNews` = 1 ORDER BY `feedId` ASC LIMIT 0, 5");
			$result = db::query();
		}

		$feedIds = array();
		foreach ($result as $key => $feed) {
			$result[$key]['feedNewsFields'] = unserialize($feed['feedNewsFields']);
			$result[$key]['feedNewsSelectors'] = unserialize($feed['feedNewsSelectors']);
			$feedIds[] = $feed['feedId'];
		}

		db::sql("UPDATE " . $this->table . " SET `feedParse` = 1 WHERE `feedId` IN (".implode(",", $feedIds).")");
		db::execute();
		
		return $result;
	}

	private function xml_str($str) {
		$result = trim(strip_tags((string) $str));

		return $result;
	}

	// Проверяем элемент источника на нужные для парсинга пространства имен и их атрибуты
	private function checkNameSpaces($feedItem, $feedField, $feedFieldAttr) {
		$namespaces = $feedItem->getNameSpaces(true);
		foreach ($namespaces as $namespace_name => $val) {
			$namespace_obj = $feedItem->children($namespaces[$namespace_name]);
			foreach ($namespace_obj as $namespace_field => $val) {
				if ($namespace_name . ':' . $namespace_field == $feedField) {
					if (!empty($feedFieldAttr)) {
						return $this->xml_str($val->attributes()->$feedFieldAttr);
					}
					return $this->xml_str($namespace_obj->{$namespace_field});
				}
			}
		}
		return FALSE;
	}

	// Парсим элементы источника по ссылке
	protected function parseFeed($xml_string, $parsingFields) {
		$xml = @simplexml_load_string($xml_string);
		if ($xml === false) {
			return array();
			// $stringToLog = " ||| " . date('H:i:s Y-m-d') . " {$link}: Неудачно! simplexml_load_string == false ";
		}

		if (isset($xml->item))
			$feedItems = $xml;
		if (isset($xml->channel->item))
			$feedItems = $xml->channel;

		$k = 0;
		$resultItems = array();
		foreach ($feedItems->item as $feedItem) {
			 // Перебираем поля спарсенного источника
			foreach ($feedItem as $tag => $val) {
				 // Перебираем поля для парсинга и ищем совпадение с нужными нам полями источника
				foreach ($parsingFields as $newsField => $feedFieldArr) {
					$feedField = key($feedFieldArr);			// тег для париснга
					$feedFieldAttr = $feedFieldArr[$feedField];	// атрибут для парсинга, может = ''

					if ($feedField == $tag) {
						if (!empty($feedFieldAttr)) {
							$resultItems[$k][$newsField] = $this->xml_str($val->attributes()->$feedFieldAttr);
						} else
							$resultItems[$k][$newsField] = $this->xml_str($val);
					}
					elseif($a = $this->checkNameSpaces($feedItem, $feedField, $feedFieldAttr)) {
						$resultItems[$k][$newsField] = $a;
					}
				}
			}
			$k += 1;
		}

		return $resultItems;
	}

	// Добавляем новость в БД
	private function insertNews($newsArr, $feedId) {
		$val = strtotime($newsArr['newsTimePublic']);
		$time = time();
		//если время новости больше за текущое, то отнимаем 10 минут от текущего
		if ($val > $time)
			$newsArr['newsTimePublic'] = date('Y-m-d H:i:s', ($time - (10 * 60)));
		else
			$newsArr['newsTimePublic'] = date('Y-m-d H:i:s', $val);
		
		$categoryId = 0;
		
		$newsHeader = trim(mb_strtolower($newsArr['newsHeader'], "UTF-8"));
		if(strpos($newsHeader, "київ") !== FALSE || strpos($newsHeader, "києв") !== FALSE || strpos($newsHeader, "киев") !== FALSE)
			$categoryId = 7;
		elseif($newsArr['categoryId'] != "") {
			$newsArr['categoryId'] = trim(mb_strtolower($newsArr['categoryId'], "UTF-8"));
			
			if(!isset($this->category)) {
				db::sql("SELECT * FROM " . $this->table_category);
				$rows = db::query();
				
				for($i=0;$i<count($rows);$i++)
					$rows[$i]['categorySearch'] = explode(";", mb_strtolower($rows[$i]['categorySearch'], "UTF-8"));
				
				$this->category = $rows;
			}
			
			for($i=0;$i<count($this->category);$i++) {
				if(in_array($newsArr['categoryId'], $this->category[$i]['categorySearch'])) {
					$categoryId = $this->category[$i]['categoryId'];
					break;
				}
			}
			
			if ($categoryId == 0) {
				$file = dirname(__DIR__) . "/cron/unmapped-category-tags.txt";
				$categoryIdValue = $newsArr['categoryId'];

				$existing = file_exists($file)
					? file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES)
					: array();

				if (!in_array($categoryIdValue, $existing)) {
					file_put_contents($file, $categoryIdValue . "\n", FILE_APPEND);
				}
			}
		}
		
		$newsArr['categoryId'] = $categoryId;
		
		unset($newsArr['newsSubheader'], $newsArr['newsText'], $newsArr['newsImg']);
		
		$data = array();
		foreach ($newsArr as $field => $val) {
			$val = addslashes($val);

			$data[] = "`".$field."` = '".$val."'";
		}

		db::sql("INSERT INTO " . $this->table_news . " SET " . implode(", ", $data) . ", `sourceId` = " . $feedId);
		$newsId = db::execute();

		return $newsId;
	}

	// Запустить парсер
	public function startParse() {
		$log = "";
		$newsCount = 0;
		$firstNewId = $lastNewId = FALSE;
		$feedNewsCount = array();

		$feeds = $this->getFeedsList();
		if (empty($feeds))
			return false;

		// curl multi from rss feeds
		$mh = curl_multi_init();
		$chs = array();
		$urlArr = array();
		$feedsArr = array();

		$ext_headers = array(
			'Accept: text/html,application/xhtml+xml,application/xml;q=0.9',
			'Accept-Language: ru,en-us;q=0.7,en;q=0.7',
			'Accept-Charset: utf-8,windows-1251;q=0.7,*;q=0.5'
		);
		/* $curl_options = array(
			// CURLOPT_PORT				      => 80,
			CURLOPT_RETURNTRANSFER		=> 1,				// возвращать значение как результат функции, а не выводить в stdout
			CURLOPT_CONNECTTIMEOUT		=> 2,				// таймаут соединения(lookup + connect)
			CURLOPT_TIMEOUT				=> 2,				// таймаут на получение данных
			CURLOPT_USERAGENT			=> 'Mozilla/5.0(X11; U; Linux x86_64; en-US; rv:1.9.1.1) Gecko/20090716 Ubuntu/9.04(jaunty) Shiretoko/3.5.1',
			CURLOPT_HEADER				=> 0,				// заголовок не получается
			// CURLOPT_FOLLOWLOCATION		=> 1,				// следовать редиректам
			CURLOPT_MAXREDIRS			=> 3,				// максимальное число редиректов
			CURLOPT_FRESH_CONNECT		=> 0, 				// каждый раз использовать новое соединение
			// CURLOPT_HTTPHEADER			=> $ext_headers, 
			CURLOPT_MAXCONNECTS			=> 1, 
			CURLOPT_SSL_VERIFYHOST		=> false,
			CURLOPT_SSL_VERIFYPEER		=> false
		); */
		$curl_options = array(
			CURLOPT_FOLLOWLOCATION	=> true, // следовать редиректам
			CURLOPT_MAXREDIRS		=> 3, // максимальное количество редиректов
			CURLOPT_HEADER			=> false, // заголовок не получается
			CURLOPT_RETURNTRANSFER	=> true, // возвращать значение как результат функции, а не выводить в stdout
			CURLOPT_CONNECTTIMEOUT	=> 2, // таймаут соединения ( lookup + connect )
			CURLOPT_TIMEOUT			=> 2, // таймаут на получение данных
			CURLOPT_USERAGENT		=> "Mozilla/5.0 (Windows NT 6.1; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/74.0.3729.169 Safari/537.36"
		);

		if (!empty($feeds)) {
			foreach ($feeds as $feed) {
				if (empty($feed['feedNewsFields']) || $feed['feedLink'] == '')
					continue;

				$urlArr[$feed['feedId']] = $feed['feedLink'];
				$feedsArr[$feed['feedId']] = $feed;
				$chs[] = ($ch = curl_init());

				curl_setopt($ch, CURLOPT_URL, $feed['feedLink']);
				curl_setopt_array($ch, $curl_options);

				curl_multi_add_handle($mh, $ch);
			}
		}

		do {
			curl_multi_exec($mh, $running);
			if ($running)
				curl_multi_select($mh);
		} while ($running > 0);

		$htmlParsingNews = array();
		$htmlParsingNewsFeed = array();

		db::sql("SELECT `newsUrl` FROM " . $this->table_news . " WHERE `newsTimePublic` BETWEEN(NOW() - INTERVAL 1 DAY) AND NOW()");
		$lastUrls = db::query();
		$lastUrlsArr = array();
		if (!empty($lastUrls)) {
			foreach ($lastUrls as $tmpItem) {
				$lastUrlsArr[] = trim($tmpItem['newsUrl']);
			}
		}

		foreach ($chs as $ch) {
			if (curl_errno($ch) === 0) {
				// получаю содержимое загруженной страницы
				$data = trim(curl_multi_getcontent($ch));

				if ($data !== false) {
					// скаченная ссылка
					$url = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
					$feedId = array_search($url, $urlArr);
					$feed =& $feedsArr[$feedId];

					// меняем кодировку если не UTF-8
					if ($feed['feedCharset'] != '')
						$data = mb_convert_encoding($data, 'UTF-8', $feed['feedCharset']);

					// парсим ленту новостей
					$feedItems = $this->parseFeed($data, $feed['feedNewsFields']);

					if (!empty($feedItems)) {
						foreach ($feedItems as $feedItem) {
							$feedItem['newsUrl'] = trim($feedItem['newsUrl']);
							// если такой новости нет в наше БД
							if ($feedItem['newsUrl'] && !in_array($feedItem['newsUrl'], $lastUrlsArr)) {
								if (isset($feedItem['newsTimePublic']) && strtotime($feedItem['newsTimePublic']) > (time() - 24 * 60 * 60)) {
									$newsId = $this->insertNews($feedItem, $feedId);
									if($newsId) {
										if(!isset($feedNewsCount[$feedId]))
											$feedNewsCount[$feedId] = 1;
										else
											$feedNewsCount[$feedId] += 1;
										
										$feed['feedParseNewsCountHour'] += 1;

										if(!$firstNewId)
											$firstNewId = $newsId;

										$lastNewId = $newsId;

										$newsCount += 1;

										// собираем данные для парсинга текста новости по селектору html
										/* if (!empty($feedsArr[$feedId]['feedNewsSelectors']) && $newsId != NULL) {
											$htmlParsingNews[$newsId] = $feedItem['newsUrl'];
											$htmlParsingNewsFeed[$newsId] = $feedsArr[$feedId];
										} */
									}
									else
										$log .= "INSERT NEWS ERROR\n";
								}
							}
						}
					}
				}
				else
					$log .= curl_getinfo($ch, CURLINFO_EFFECTIVE_URL) . " : CURL_MULTI_GETCONTENT == FALSE\n";
			}
			else
				$log .= curl_getinfo($ch, CURLINFO_EFFECTIVE_URL) . " : ОШИБКА CURL\n";

			curl_multi_remove_handle($mh, $ch);
			curl_close($ch);
		}

		$h = (int)date("H");
		$m = (int)date("i");
		$sql = "";
		foreach($feedNewsCount as $feedId=>$count) {
			if($h == 0 && $m == 0)
				$sql .= "UPDATE " . $this->table . " SET `feedParseNewsCount` = '".$count."', `feedParseNewsCountHour` = '".$feedsArr[$feedId]['feedParseNewsCountHour']."' WHERE `feedId` = ".$feedId.";\n";
			else
				$sql .= "UPDATE " . $this->table . " SET `feedParseNewsCount` = (`feedParseNewsCount` + '".$count."'), `feedParseNewsCountHour` = '".$feedsArr[$feedId]['feedParseNewsCountHour']."' WHERE `feedId` = ".$feedId.";\n";
		}
		db::sql($sql);
		db::execute();

		// получаем текст новости по селектору
		// if (!empty($htmlParsingNews)) {
		if (false) {
			$chs = array();

			foreach ($htmlParsingNews as $newsId => $newsUrl) {
				if ($newsUrl != '') {
					$chs[] =($ch = curl_init());

					curl_setopt($ch, CURLOPT_URL, $newsUrl);
					curl_setopt_array($ch, $curl_options); // задаю заголовки скопом

					curl_multi_add_handle($mh, $ch);
				}
			}

			$running = null;
			do {
				curl_multi_exec($mh, $running);
				usleep(10000);
			} while($running > 0);

			foreach ($chs as $ch) {
				if (curl_errno($ch) === 0) {
					// получаю содержимое загруженной страницы
					$data = curl_multi_getcontent($ch);

					if ($data !== false) {
						// скаченная ссылка
						$url = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
						$newsId = array_search($url, $htmlParsingNews);
						$feed = $htmlParsingNewsFeed[$newsId];

						// меняем кодировку если не UTF-8
						if ($feed['feedCharset'] != '')
							$data = mb_convert_encoding($data, 'utf-8', $feed['feedCharset']);

						$html = str_get_html($data);
						if($html) {
							foreach ($feed['feedNewsSelectors'] as $tag => $selector) {
								$res = $html->find($selector);

								$tag_p = (preg_match("/\s+p\s*$/", trim($selector))) ? TRUE : FALSE;

								$tmp_res = '';
								foreach ($res as $item)
									$tmp_res .= ($tag_p) ? $item->outertext : $item->innertext;

								$tmp_res = preg_replace('|<script.*/script>|iUms', '', $tmp_res);
								$result = addslashes(strip_tags(trim($tmp_res), "<p><b><br><em><i><ul><ul><li><small><strike><strong><sub><sup><table><thead><tbody><tr><th><td><tfoot><u>"));

								if ($result != null) {
									db::sql("UPDATE " . $this->table_news . " SET `" . $tag . "` = '" . $result . "' WHERE `newsId` = " . $newsId);
									db::execute();
								}
							}
						}
					}
				}
				else
					$log .= curl_getinfo($ch, CURLINFO_EFFECTIVE_URL) . " : НЕУДАЧНО\n";

				curl_multi_remove_handle($mh, $ch);
				curl_close($ch);
			}
		}

		curl_multi_close($mh);

		return array(
			'log'=>$log,
			'newsCount'=>$newsCount,
			'firstNewId'=>$firstNewId,
			'lastNewId'=>$lastNewId
		);
	}
}
