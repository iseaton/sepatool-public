<?
require_once('config.php');

#Get member ID list from URL
$memberids = explode(',', $_GET['ids']);

#If so, delete SQL entry for members not involved in any transactions
$qmarks = str_repeat('?,', count($memberids)-1).'?';
$db -> prepare('DELETE from members WHERE id IN ('.$qmarks.') AND id NOT IN (SELECT memberid FROM transactions)') -> execute($memberids);

#Redirect to member list
header('Location: members.php');
exit;
?>
