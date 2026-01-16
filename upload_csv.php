<?php
$page = "Import from CSV";
require_once('config.php');

if (isset($_POST['submit'])) {

    @unlink($_SESSION['csv_path']);

    do {
        $target = 'temp/'.mt_rand().'.tmp';
    } while (file_exists($target));

    if (move_uploaded_file($_FILES['csv_data']['tmp_name'], $target)) {
        $_SESSION['csv_path'] = $target;
        header('Location: process_csv.php');
        exit;
    }

}

include('header.php');
include('navbar.php');
?>
<div id="content">
    <form name="upload_csv" method="post" enctype="multipart/form-data">
        <input type="file" name="csv_data">
        <br>
        <input type="submit" name="submit" value="Upload">
    </form>
</div>
<?php
include('footer.php');
?>
