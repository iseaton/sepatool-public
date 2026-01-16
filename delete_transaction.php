<?php
require_once('config.php');

#Get transaction ID from URL
$trxid = $_GET['id'];

#Get batch ID for transaction if not finalized
$stmt = $db -> prepare('SELECT batchid FROM transactions WHERE id=? AND senddate IS NULL');
$stmt -> execute([$trxid]);
$batchid = $stmt -> fetchColumn();

#Delete the transaction if not finalized
$db -> prepare('DELETE FROM transactions WHERE id=? AND senddate IS NULL') -> execute([$trxid]);

#Redirect to transaction list (or index if transaction was invalid)
if ($batchid) {
    header('Location: view_draft_batch.php?id='.$batchid);
} else {
    header('Location: index.php');
}
exit;
?>
