<?php
require_once('config.php');

#Get member ID from URL
$memberid = $_GET['id'];

#Check if member not involved in any transactions
$stmt = $db -> prepare('SELECT COUNT(*) FROM transactions WHERE memberid=?');
$stmt -> execute([$memberid]);
if (!$stmt -> fetchColumn()){

    #If so, delete SQL entry for member
    $db -> prepare('DELETE from members WHERE id=?') -> execute([$memberid]);

    #Redirect to member list
    header('Location: members.php');
    exit;
}

#Otherwise redirect to index
header('Location: index.php');
exit;
?>
