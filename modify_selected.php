<?php
require_once('config.php');

#Get new values and member ID list from URL
$authtype = $_GET['new_status'];
$groupid = $_GET['new_group'];
$charge = $_GET['new_charge'] === '' ? 'empty' : $_GET['new_charge'];
$memberids = explode(',', $_GET['ids']);

#Create new entry in SQL table for transactions based on member data
$data = array_merge([$charge, $charge, $authtype, $authtype, $groupid, $groupid], $memberids);
$qmarks = str_repeat('?,', count($memberids)-1).'?';
$db -> prepare('UPDATE members SET charge=CASE WHEN ?=\'empty\' THEN charge ELSE ? END, authtype=CASE WHEN ?=0 THEN authtype ELSE ? END, groupid=CASE WHEN ?=0 THEN groupid ELSE ? END WHERE id IN ('.$qmarks.')') -> execute($data);

#Redirect to member list
header('Location: members.php');
exit;
?>
