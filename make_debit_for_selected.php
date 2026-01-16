<?php
require_once('config.php');

#Get member ID list from URL
$memberids = explode(',', $_GET['ids']);

#Check if form submitted
if (isset($_POST['submit'])) {

    #Get form field values
    $description = $_POST['description'];
    $charge = $_POST['charge'];
    $usepresetdesc = $_POST['use_preset_description'] ? 1 : 0;
    $usepresetchg = $_POST['use_preset_charge'] ? 1 : 0;

    #Generate code and get current time
    $code = "DD-".date('Ymd-');
    for ($i=0; $i<8; $i++) {
        $code .= "ABCDEFGHIJKLMNOPQRSTUVWXYZ1234567890"[mt_rand(0, 35)];
    }
    $creationdate = date('Y-m-d H:i:s');

    #Create new entry in SQL table for batches and get its ID
    $data = [$code, $creationdate, $description];
    $db -> prepare('INSERT INTO batches (code, creationdate, description) VALUES (?,?,?)') -> execute($data);
    $batchid = $db -> lastInsertId();

    #Create new entry in SQL table for transactions based on member data
    $data = array_merge([$usepresetdesc, $description, $usepresetchg, $charge, $batchid], $memberids);
    $qmarks = str_repeat('?,', count($memberids)-1).'?';
    $db -> prepare('INSERT INTO transactions (description, charge, batchid, memberid) SELECT CASE WHEN ?=1 THEN description ELSE ? END, CASE WHEN ?=1 THEN charge ELSE ? END, ?, id FROM members WHERE id IN ('.$qmarks.')') -> execute($data);

    #Redirect to new batch page
    header('Location: view_draft_batch.php?id='.$batchid);
    exit;
}

include('header.php');
?>
<div id="content">
    <form name="new_debit" method="post">
        <table class="form_data">
            <tr>
                <td>Fixed Description</td>
                <td>
                    <input type="text" name="description">
                    <input type="checkbox" name="use_preset_description">
                    Use default
                </td>
            </tr>
            <tr>
                <td>Default Charge</td>
                <td>
                    <input type="text" name="charge">
                    <input type="checkbox" name="use_preset_charge">
                    Use default
                </td>
            </tr>
        </table>
        <input type="submit" name="submit" value="Submit">
        <input type="button" value="Cancel" onclick="location.href='members.php'">
    </form>
</div>
<?php
include('footer.php');
?>
