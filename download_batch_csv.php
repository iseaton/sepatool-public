<?php
require_once('config.php');

#Get batch ID from URL
$batchid = $_GET['id'];

#Get code corresponding to finalized batch
$stmt = $db -> prepare('SELECT code FROM batches WHERE senddate IS NOT NULL AND id=?');
$stmt -> execute([$batchid]);
$code = $stmt -> fetchColumn();

#If code not retrieved (and batch invalid), redirect to index
if (!$code) {
    header('Location: index.php');
    exit;
}

#Get data for transactions in batch, including group name
$stmt = $db -> prepare('SELECT t.description, t.charge, t.name, t.bic, t.iban, t.mandate, t.authdate, t.authtype, g.name AS groupname FROM transactions t JOIN members m ON t.memberid = m.id LEFT JOIN groups g ON m.groupid = g.id WHERE t.senddate IS NOT NULL AND t.batchid=?');
$stmt-> execute([$batchid]);

#Add header columns to file content
$content = '"name";';
$content .= '"BIC";';
$content .= '"IBAN";';
$content .= '"mandate";';
$content .= '"authorization date";';
$content .= '"status";';
$content .= '"description";';
$content .= '"charge";';
$content .= '"group"'."\r\n";

#Copy data for each transaction to file content
while ($txn = $stmt -> fetch()) {
    $content .= '"'.$txn['name'].'";';
    $content .= '"'.$txn['bic'].'";';
    $content .= '"'.$txn['iban'].'";';
    $content .= '"'.$txn['mandate'].'";';
    $content .= '"'.$txn['authdate'].'";';
    $content .= '"'.authtype_to_string($txn['authtype']).'";';
    $content .= '"'.$txn['description'].'";';
    $content .= '"'.$txn['charge'].'";';
    $content .= '"'.$txn['groupname'].'"';
    $content .= "\r\n";
}

#Write to file for download and exit
header("Pragma: public");
header("Expires: 0");
header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
header("Content-Type: application/force-download");
header("Content-Type: application/octet-stream");
header("Content-Type: application/download");
header("Content-Disposition: attachment; filename=".$code.".csv;");
header("Content-Transfer-Encoding: binary");
header("Content-Length: ".strlen($content));
echo $content;
exit;
?>
