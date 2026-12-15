<?php
class ParseLikes {
	private $_time;

	public function __construct() {
		$this->_time = time();
	}
	
	private function getTextBySelector($htmlContent, $selector) {
		$dom = new DOMDocument();

		libxml_use_internal_errors(true);
		$dom->loadHTML('<?xml encoding="UTF-8">' . $htmlContent);
		libxml_clear_errors();

		$xpath = new DOMXPath($dom);

		// .class1.class2 tag
		if (preg_match('/^((?:\.[a-zA-Z0-9_-]+)+)\s+([a-zA-Z0-9_-]+)$/', $selector, $m)) {

			$classes = $m[1];
			$tag = $m[2];

			preg_match_all('/\.([a-zA-Z0-9_-]+)/', $classes, $classMatches);

			$conditions = array();

			foreach ($classMatches[1] as $class) {
				$conditions[] =
					"contains(concat(' ', normalize-space(@class), ' '), ' {$class} ')";
			}

			$query = "//{$tag}[" . implode(' and ', $conditions) . "]";

		// .class1.class2
		} elseif (preg_match('/^((?:\.[a-zA-Z0-9_-]+)+)$/', $selector, $m)) {

			preg_match_all('/\.([a-zA-Z0-9_-]+)/', $m[1], $classMatches);

			$conditions = array();

			foreach ($classMatches[1] as $class) {
				$conditions[] =
					"contains(concat(' ', normalize-space(@class), ' '), ' {$class} ')";
			}

			$query = "//*[" . implode(' and ', $conditions) . "]";

		// .class1 .class2
		} elseif (preg_match('/^\.([a-zA-Z0-9_-]+)\s+\.([a-zA-Z0-9_-]+)$/', $selector, $m)) {

			$parentClass = $m[1];
			$childClass = $m[2];

			$query =
				"//*[contains(concat(' ', normalize-space(@class), ' '), ' {$parentClass} ')]" .
				"//*[contains(concat(' ', normalize-space(@class), ' '), ' {$childClass} ')]";

		// .class
		} elseif (preg_match('/^\.([a-zA-Z0-9_-]+)$/', $selector, $m)) {

			$class = $m[1];

			$query =
				"//*[contains(concat(' ', normalize-space(@class), ' '), ' {$class} ')]";

		} else {
			return false;
		}

		$elements = $xpath->query($query);

		// Тільки перше співпадіння
		if ($elements->length > 0) {
			return trim($elements->item(0)->textContent);
		}

		return false;
	}
	
	private function getUnianViews($url) {
		if (!preg_match('/-(\d+)\.html(?:\?.*)?$/', $url, $matches)) {
			return false;
		}

		$newsId = $matches[1];

		$viewsUrl = 'https://www.unian.ua/ajax/views/' . $newsId;

		$ch = curl_init($viewsUrl);

		curl_setopt_array($ch, array(
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_TIMEOUT => 10,
			CURLOPT_CONNECTTIMEOUT => 5,
			CURLOPT_FOLLOWLOCATION => true,

			CURLOPT_HTTPHEADER => array(
				'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36',
				'Accept: application/json, text/plain, */*',
				'Accept-Language: uk-UA,uk;q=0.9,en-US;q=0.8,en;q=0.7',
				'Origin: https://www.unian.ua',
				'Connection: keep-alive'
			)
		));

		$response = curl_exec($ch);

		if ($response === false) {
			curl_close($ch);
			return false;
		}

		$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

		curl_close($ch);

		if ($httpCode !== 200) {
			// file_put_contents(__DIR__ . "/log/debug.txt", "ID: {$newsId} EMPTY\n", FILE_APPEND);
			return false;
		}

		$data = json_decode($response, true);

		if (!is_array($data) || !isset($data['views'])) {
			return false;
		}
		
		// file_put_contents(__DIR__ . "/log/debug.txt", "ID: unian-{$newsId} | Raw Text: '{$response}' | Parsed: {$data['views']}\n", FILE_APPEND);

		return (int)$data['views'];
	}
	
	private function parseLikesCount($text) {
		// Якщо лайки вказані як "1.2k", "2.5 тис." тощо
		$text = mb_strtolower($text);
		
		if (strpos($text, 'тис') !== false || strpos($text, 'тыс') !== false || strpos($text, 'т.') !== false || strpos($text, 'k') !== false) {
			preg_match('/[0-9]+([\.,][0-9]+)?/', $text, $m);
			if (!empty($m[0])) {
				$num = (float)str_replace(',', '.', $m[0]);
				return (int)($num * 1000);
			}
		}

		// Залишаємо лише цифри
		$cleaned = preg_replace('/[^\d]/', '', $text);
		return (int)$cleaned;
	}
	
	private function updateNewsLikes($newsId, $newsLikes) {
		db::sql("UPDATE `tbl_news` SET `newsLikes` = " . (int)$newsLikes . ", `parseLikesTime` = ".$this->_time.", `parseLikesTimeUpdate` = ".$this->_time." WHERE `newsId` = " . (int)$newsId);
		db::execute();
	}
	
	private function updateNewsParseTime($newsId) {
		db::sql("UPDATE `tbl_news` SET `parseLikesTime` = ".$this->_time.", `parseLikesTimeUpdate` = IF(`parseLikesTimeUpdate` = 0, ".$this->_time.", `parseLikesTimeUpdate`) WHERE `newsId` = " . (int)$newsId);
		db::execute();
	}

	public function startParse($step=0) {
		$k = 30;
		$m = (int)date("i") % 10;
		
		// Вибираємо selector з tbl_feed замість feedParseLike
		if(($m % 2) == 0) {
			db::sql("SELECT 
				t2.`feedNewsLikeSelector`, 
				t.`newsId`, 
				t.`newsUrl`, 
				t.`newsLikes` 
			FROM `tbl_news` AS t 
			LEFT JOIN `tbl_feed` AS t2 ON t2.`feedId` = t.`sourceId` 
			ORDER BY t.`newsId` DESC 
			LIMIT " . (($m / 2 * 3 * $k) + ($step * $k)) . ", " . $k);
		} else {
			db::sql("SELECT 
				t2.`feedNewsLikeSelector`, 
				t.`newsId`, 
				t.`newsUrl`, 
				t.`newsLikes` 
			FROM `tbl_news` AS t 
			LEFT JOIN `tbl_feed` AS t2 ON t2.`feedId` = t.`sourceId` 
			WHERE t.`parseLikesTime` != 0 AND (t.`parseLikesTime` - t.`parseLikesTimeUpdate`) < 86400 
			ORDER BY t.`parseLikesTime` ASC 
			LIMIT " . ($step * $k) . ", " . $k);
		}
		
		$news = db::query();

		if (!$news) {
			return 0;
		}

		$curl_options = array(
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_MAXREDIRS      => 5,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_CONNECTTIMEOUT => 5,
			CURLOPT_TIMEOUT        => 10,
			CURLOPT_SSL_VERIFYPEER => false, // Пропускає перевірку SSL (якщо у сайту проблеми з сертифікатом)
			CURLOPT_SSL_VERIFYHOST => false,
			
			// Автоматично обробляє gzip/deflate/br стиснення, як це робить браузер
			CURLOPT_ENCODING       => '', 
			
			// Вмикає обробку куків у пам'яті
			CURLOPT_COOKIEFILE => '', 

			// Повний масив заголовків Chrome (Windows)
			CURLOPT_HTTPHEADER     => array(
				'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.7',
				'Accept-Language: uk-UA,uk;q=0.9,en-US;q=0.8,en;q=0.7',
				'Cache-Control: max-age=0',
				'Connection: keep-alive',
				'Sec-Ch-Ua: "Not/A)Brand";v="8", "Chromium";v="126", "Google Chrome";v="126"',
				'Sec-Ch-Ua-Mobile: ?0',
				'Sec-Ch-Ua-Platform: "Windows"',
				'Sec-Fetch-Dest: document',
				'Sec-Fetch-Mode: navigate',
				'Sec-Fetch-Site: none',
				'Sec-Fetch-User: ?1',
				'Upgrade-Insecure-Requests: 1',
				'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36'
			),
		);

		// 1. Паралельно завантажуємо самі сторінки новин (через cURL Multi)
		$mh = curl_multi_init();
		$chs = array();

		foreach ($news as $i => $newsItem) {
			// Якщо немає селектора або URL — пропускаємо
			if (empty($newsItem['feedNewsLikeSelector']) || empty($newsItem['newsUrl'])) {
				continue;
			}

			// UNIAN обробляємо окремо через AJAX
			if (strpos($newsItem['newsUrl'], 'https://www.unian.ua') === 0) {
				$parsedLikes = $this->getUnianViews($newsItem['newsUrl']);

				// Тут одразу можемо зберегти результат
				if ($parsedLikes > $newsItem['newsLikes']) {
					$this->updateNewsLikes($newsItem['newsId'], $parsedLikes);
				} else {
					$this->updateNewsParseTime($newsItem['newsId']);
				}

				continue;
			}
			
			$ch = curl_init();
			curl_setopt($ch, CURLOPT_URL, $newsItem['newsUrl']);
			curl_setopt_array($ch, $curl_options);
			curl_multi_add_handle($mh, $ch);

			$chs[$i] = array(
				'handle'   => $ch,
				'newsId'   => $newsItem['newsId'],
				'oldLikes' => $newsItem['newsLikes'],
				'selector' => $newsItem['feedNewsLikeSelector']
			);
		}

		// Виконуємо асинхронні запити
		do {
			curl_multi_exec($mh, $running);
			if ($running) {
				curl_multi_select($mh);
			}
		} while ($running > 0);

		$allNewsLikes = 0;

		// 2. Обробляємо отримані HTML-сторінки через simple_html_dom
		foreach ($chs as $item) {
			$ch       = $item['handle'];
			$newsId   = $item['newsId'];
			$oldLikes = $item['oldLikes'];
			$selector = $item['selector'];

			$parsedLikes = 0;

			if (curl_errno($ch) === 0) {
				$htmlContent = curl_multi_getcontent($ch);

				if (!empty($htmlContent)) {
					$htmlContent = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $htmlContent);
					
					// file_put_contents(__DIR__ . "/log/news/{$newsId}.html", $htmlContent);
					
					$rawText = $this->getTextBySelector($htmlContent, $selector);
					if ($rawText !== false) {
						$parsedLikes = $this->parseLikesCount($rawText);
						// file_put_contents(__DIR__ . "/log/debug.txt", "ID: {$newsId} | Selector: '{$selector}' | Raw Text: '{$rawText}' | Parsed: {$parsedLikes}\n", FILE_APPEND);
					} else {
						// file_put_contents(__DIR__ . "/log/debug.txt", "ID: {$newsId} | Selector: '{$selector}' EMPTY\n", FILE_APPEND);
					}
				}
			}

			curl_multi_remove_handle($mh, $ch);
			curl_close($ch);

			// 3. Оновлюємо БД
			$allNewsLikes += $parsedLikes;

			if ($parsedLikes > $oldLikes) {
				$this->updateNewsLikes($newsId, $parsedLikes);
			} else {
				$this->updateNewsParseTime($newsId);
			}
		}

		curl_multi_close($mh);

		return $allNewsLikes;
	}
}