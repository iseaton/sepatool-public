<?php
require_once('config.php');

#Get batch ID from URL
$batchid = $_GET['id'];

#Get creation and send dates from batch
$stmt = $db -> prepare('SELECT creationdate, senddate FROM batches WHERE id=?');
$stmt -> execute([$batchid]);
$dates = $stmt -> fetch();

#Delete all transactions in batch
$db -> prepare('DELETE FROM transactions WHERE batchid=?') -> execute([$batchid]);

#Delete SQL entry for batch
$db -> prepare('DELETE FROM batches WHERE id=?') -> execute([$batchid]);

#Redirect to proper batch list (or index if batch ID invalid)
if ($dates['senddate']) {
    header('Location: prepared_batches.php');
} elseif ($dates['creationdate']) {
    header('Location: draft_batches.php');
} else {
    header('Location: index.php');
}
exit;
?>
