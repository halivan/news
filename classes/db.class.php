<?php
	class db
	{
		private static $_instance = NULL;	// База данных
		private static $params;				// Массив параметров
		private static $sql;				// Текст запроса

		private function __construct()
		{
		}

		private static function getInstance()
		{
			if (self::$_instance === null) {
				$config = require __DIR__ . '/../config.php';
				$dsn = "mysql:host={$config['host']};dbname={$config['database']};charset={$config['charset']}";
				self::$_instance = new PDO($dsn, $config['username'], $config['password'], [
					PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
					PDO::ATTR_EMULATE_PREPARES => false,
				]);
			}
			return self::$_instance;
		}

		public static function select($sql, array $params = [])
		{
			$statement = self::getInstance()->prepare($sql);
			$statement->execute($params);
			return $statement;
		}

		private function __clone()
		{
		}

		// Подготовка нового запроса к выполнению
		public static function sql($sql)
		{
			self::$sql = $sql;
			self::$params = array();
		}

		// Добавление параметра в запрос
		public static function addParameter($parameter)
		{
			self::$params[] = self::getInstance()->quote($parameter);
		}

		public static function addLimit($start, $limit)
		{
			if ($start != '' and $limit != '') {
				self::$sql = self::$sql . " LIMIT :from, :count";

				$sth->bindValue(":from", $start, PDO::PARAM_INT);
				$sth->bindValue(":count", $limit, PDO::PARAM_INT);
				$sth->execute();
			}
		}

		public static function addParameters($arrayOrVar)
		{
			if (is_array($arrayOrVar)) {
				foreach ($arrayOrVar as $parameter) {
					if (!is_int($parameter)) {
						$parameter = self::getInstance()->quote($parameter);
					}
					self::$params[] = $parameter;
				}
			} else {
				if (!is_int($arrayOrVar)) {
					self::addParameter($arrayOrVar);
				}
				self::$params[] = $arrayOrVar;
			}
		}

		// Выполняет запрос
		public static function execute()
		{
			try {
				self::getInstance()->beginTransaction();
				for ($i = 0; $i < count(self::$params); $i++) {
					$patten = '_' . ($i + 1);
					self::$sql = preg_replace('/\b' . $patten . '\b/', self::$params[$i], self::$sql);
				}
				if(!self::$sql)
					return 0;
				$result = self::getInstance()->exec(self::$sql);
				$id = self::getInstance()->lastInsertId();
				self::$sql = '';
				self::getInstance()->commit();
				return $id;
			} catch (PDOException $e) {
				self::getInstance()->rollBack();
				return $e->getMessage();
			}
		}

		public static function query($start = '', $limit = '')
		{
			try {
				self::getInstance()->beginTransaction();
				for ($i = 0; $i < count(self::$params); $i++) {
					$patten = '_' . ($i + 1);
					self::$sql = preg_replace('/\b' . $patten . '\b/', self::$params[$i], self::$sql);
				}

				if ($start >= 0 and $limit > 0) {
					self::$sql = self::$sql . " LIMIT :from, :count";
					$result = self::getInstance()->prepare(self::$sql);
					$result->bindValue(":from", $start, PDO::PARAM_INT);
					$result->bindValue(":count", $limit, PDO::PARAM_INT);
					$result->execute();
				} else
					$result = self::getInstance()->query(self::$sql);

				$myRows = array();
				$i = 0;
				while ($myrow = $result->fetch(PDO::FETCH_ASSOC)) {
					$myRows[] = $myrow;
					$i++;
				}
				$result->closeCursor();
				self::$sql = '';
				self::getInstance()->commit();
				self::$_instance = NULL;
				switch ($i) {
					case 0:
						return false;
					default:
						return $myRows;
				}
			} catch (PDOException $e) {
				self::getInstance()->rollBack();
				return $e->getMessage();
			}
		}

		private static function addtolog($str, $name = 'debug.log')
		{
			if (file_exists($name)) {
				if (filesize($name) > (10 * 1024 * 1024)) {
					unlink($name);
					$file = fopen($name, "w+");
				} else
					$file = fopen($name, "a+");
			} else {
				$file = fopen($name, "w+");
			};
			@fputs($file, date("d.m.Y h:i:s", time()) . ' ' . $str);
			fputs($file, "\r");
			fclose($file);
		}
	}