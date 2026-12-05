<?php
include ("../controller/header.php");

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {
	$username = $_POST['username'] ?? '';
	$password = $_POST['password'] ?? '';

	if (!is_string($username) || !is_string($password) || trim($username) === '' || $password === '') {
		$ErrorMsg = 'Invalid Login Details!';
	} else {
		$username = trim($username);
		$accounts = array(
			array('table' => 'tblstudents', 'username' => 'RollId', 'password' => 'password', 'id' => 'StudentId', 'session' => 'slogin', 'home' => 'student', 'change_column' => 'must_change_password'),
			array('table' => 'tblteacher', 'username' => 'username', 'password' => 'password', 'id' => 'id', 'session' => 'tlogin', 'home' => 'staff', 'change_column' => 'must_change_password'),
			array('table' => 'tblparent', 'username' => 'username', 'password' => 'password', 'id' => 'id', 'session' => 'plogin', 'home' => 'parent', 'change_column' => 'must_change_password'),
			array('table' => 'admin', 'username' => 'UserName', 'password' => 'Password', 'id' => 'id', 'session' => 'alogin', 'home' => 'admin', 'change_column' => '0')
		);
		$matches = array();
		$queryFailed = false;

		foreach ($accounts as $account) {
			$changeColumn = $account['change_column'] === '0' ? '0' : '`' . $account['change_column'] . '`';
			$sql = 'SELECT `' . $account['id'] . '`, `' . $account['password'] . '`, ' . $changeColumn
				. ' FROM `' . $account['table'] . '` WHERE `' . $account['username'] . '` = ? LIMIT 2';
			$statement = $db->prepare($sql);
			if (!$statement || !$statement->bind_param('s', $username) || !$statement->execute() || !$statement->store_result()) {
				error_log('Unable to verify login credentials: ' . $db->error);
				if ($statement) {
					$statement->close();
				}
				$queryFailed = true;
				break;
			}

			$statement->bind_result($accountId, $storedHash, $mustChangePassword);
			while ($statement->fetch()) {
				if (!ismart_verify_password($password, $storedHash)) {
					continue;
				}

				if (ismart_is_legacy_password_hash($storedHash) || password_needs_rehash($storedHash, PASSWORD_DEFAULT)) {
					$upgradedHash = ismart_hash_password($password);
					$update = $db->prepare('UPDATE `' . $account['table'] . '` SET `' . $account['password'] . '` = ? WHERE `' . $account['id'] . '` = ?');
					if (!$upgradedHash || !$update || !$update->bind_param('si', $upgradedHash, $accountId) || !$update->execute()) {
						error_log('Unable to upgrade stored password hash: ' . $db->error);
						if ($update) {
							$update->close();
						}
						$queryFailed = true;
						break;
					}
					$update->close();
				}

				$account['account_id'] = $accountId;
				$account['must_change_password'] = (int) $mustChangePassword === 1;
				$matches[] = $account;
			}
			$statement->close();

			if ($queryFailed) {
				break;
			}
		}

		if ($queryFailed) {
			$ErrorMsg = 'Unable to process your login right now. Please try again later.';
		} elseif (count($matches) === 1) {
			session_regenerate_id(true);
			unset($_SESSION['slogin'], $_SESSION['tlogin'], $_SESSION['plogin'], $_SESSION['alogin']);
			$_SESSION[$matches[0]['session']] = $matches[0]['account_id'];
			if ($matches[0]['must_change_password']) {
				header('Location: ' . SITE_URL . $matches[0]['home'] . '/change-password.php');
			} else {
				header('Location: ' . SITE_URL . $matches[0]['home'] . '/');
			}
			exit();
		} elseif (count($matches) > 1) {
			$ErrorMsg = 'These login details match more than one account. Please contact the school administrator.';
		} else {
			$ErrorMsg = 'Invalid Login Details!';
		}
	}
}

include ("../pages/signin.html");

?>
