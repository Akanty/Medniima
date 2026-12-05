<?php

function ismart_hash_password($password)
{
    return password_hash($password, PASSWORD_DEFAULT);
}

function ismart_is_legacy_password_hash($hash)
{
    return preg_match('/^[a-f0-9]{32}$/i', $hash) === 1;
}

function ismart_verify_password($password, $hash)
{
    if (password_verify($password, $hash)) {
        return true;
    }

    return ismart_is_legacy_password_hash($hash)
        && hash_equals(strtolower($hash), md5($password));
}

function ismart_password_is_valid($password)
{
    return strlen($password) >= 8 && strlen($password) <= 72;
}

function ismart_enforce_first_login_password_change($mustChange, $portal)
{
    if ((int) $mustChange === 1 && basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'change-password.php') {
        header('Location: ' . SITE_URL . $portal . '/change-password.php');
        exit();
    }
}

function ismart_change_user_password($db, $table, $idColumn, $accountId, $storedHash, $currentPassword, $newPassword, $confirmPassword)
{
    $accountColumns = array(
        'tblparent' => 'id',
        'tblteacher' => 'id',
        'tblstudents' => 'StudentId'
    );

    if (!isset($accountColumns[$table]) || $accountColumns[$table] !== $idColumn) {
        return array('success' => false, 'message' => 'Unable to process your password change. Please try again.');
    }

    if (!is_string($currentPassword) || !is_string($newPassword) || !is_string($confirmPassword)) {
        return array('success' => false, 'message' => 'Unable to process your password change. Please try again.');
    }

    if (!ismart_password_is_valid($newPassword)) {
        return array('success' => false, 'message' => 'New password must be between 8 and 72 characters.');
    }

    if ($newPassword !== $confirmPassword) {
        return array('success' => false, 'message' => 'New password and confirmation do not match.');
    }

    if (!ismart_verify_password($currentPassword, $storedHash)) {
        return array('success' => false, 'message' => 'Your current password is incorrect.');
    }

    if ($newPassword === $currentPassword) {
        return array('success' => false, 'message' => 'Choose a new password different from your current password.');
    }

    $newHash = ismart_hash_password($newPassword);
    $statement = $db->prepare('UPDATE `' . $table . '` SET `password` = ?, `must_change_password` = 0 WHERE `' . $idColumn . '` = ? AND `password` = ?');
    if (!$newHash || !$statement || !$statement->bind_param('sis', $newHash, $accountId, $storedHash) || !$statement->execute()) {
        error_log('Unable to update account password: ' . $db->error);
        if ($statement) {
            $statement->close();
        }
        return array('success' => false, 'message' => 'Unable to update your password. Please try again.');
    }

    $updated = $statement->affected_rows === 1;
    $statement->close();
    if (!$updated) {
        return array('success' => false, 'message' => 'Unable to update your password. Please try again.');
    }

    return array('success' => true, 'message' => 'Your password has been changed successfully.');
}
