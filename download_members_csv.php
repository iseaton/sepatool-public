<?php
require_once('config.php');

#Get member data for export
$stmt = $db -> query('SELECT m.id, m.name, m.bic, m.iban, m.mandate, m.authdate, m.place, m.description, m.charge, m.authtype, m.archived, g.name AS groupname, COUNT(t.id) AS count FROM members m LEFT JOIN groups g ON m.groupid=g.id LEFT JOIN transactions t ON m.id=t.memberid AND t.senddate IS NOT NULL GROUP BY m.id ORDER BY name');

#Add header columns to file content
$content = '"name";';
$content .= '"place";';
$content .= '"BIC";';
$content .= '"IBAN";';
$content .= '"charge";';
$content .= '"mandate";';
$content .= '"authorization date";';
$content .= '"group";';
$content .= '"debits issued";';
$content .= '"status";';
$content .= '"archived"'."\r\n";

#Copy data for each member to file content
while ($member = $stmt -> fetch()) {
    $content .= '"'.$member['name'].'";';
    $content .= '"'.$member['place'].'";';
    $content .= '"'.$member['bic'].'";';
    $content .= '"'.$member['iban'].'";';
    $content .= '"'.$member['charge'].'";';
    $content .= '"'.$member['mandate'].'";';
    $content .= '"'.$member['authdate'].'";';
    $content .= '"'.$member['groupname'].'";';
    $content .= '"'.$member['count'].'";';
    $content .= '"'.authtype_to_string($member['authtype']).'";';
    $content .= $member['archived'] ? '"yes"' : '"no"';
    $content .= "\r\n";
}

#Write to file for download and exit
header("Pragma: public");
header("Expires: 0");
header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
header("Content-Type: application/force-download");
header("Content-Type: application/octet-stream");
header("Content-Type: application/download");
header("Content-Disposition: attachment; filename=members.csv;");
header("Content-Transfer-Encoding: binary");
header("Content-Length: ".strlen($content));
echo $content;
exit;
?>
