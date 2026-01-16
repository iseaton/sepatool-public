<?php
#Turn on output buffering and start  session
ob_start();
session_start();

#Define databacse credentials
define('DBHOST', 'localhost');
define('DBUSER','root');
define('DBPASS', 'root');
define('DBNAME', 'twist');

#Connect to database
$db = new PDO("mysql:host=".DBHOST.";port=8889;dbname=".DBNAME, DBUSER, DBPASS);
$db -> setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db -> setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

#Set database charset to UTF-8
$db -> query("SET NAMES utf8");

#Set time zone to Amsterdame time
date_default_timezone_set("Europe/Amsterdam");

include('functions.php');
?>
