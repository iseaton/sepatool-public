<?php
require_once('config.php');

#Get group ID from URL
$groupid = $_GET['id'];

#Check if group exists and has no members
$stmt = $db -> prepare('SELECT COUNT(*) FROM groups WHERE id=? UNION ALL SELECT COUNT(*) FROM members WHERE groupid=? ');
$stmt -> execute([$groupid, $groupid]);
if ($stmt -> fetchColumn() && !$stmt -> fetchColumn()) {

    #If so, delete SQL entry for group
    $db -> prepare('DELETE FROM groups WHERE id=?') -> execute([$groupid]);

    #Redirect to group list
    header('Location: groups.php');
    exit;
}

#Otherwise redirect to index
header('Location: index.php');
exit;
?>
