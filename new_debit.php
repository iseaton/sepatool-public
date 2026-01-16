<?php
$page = "New Debit";
require_once('config.php');

#Check if form submitted
if (isset($_POST['submitbtn'])) {

    #Generate code, get current time, and get description from form
    $code = "DD-".date('Ymd-');
    for ($i=0; $i<8; $i++) {
        $code .= "ABCDEFGHIJKLMNOPQRSTUVWXYZ1234567890"[mt_rand(0, 35)];
    }
    $creationdate = date('Y-m-d H:i:s');
    $description = $_POST['description'];

    #Create new entry in SQL table for batches and get its ID
    $data = [$code, $creationdate, $description];
    $db -> prepare('INSERT INTO batches (code, creationdate, description) VALUES (?,?,?)') -> execute($data);
    $batchid = $db -> lastInsertId();

    #Check if creating batch based on group
    if ($_POST['creation_type'] == 1) {

        #Get form field values
        $groupid = $_POST['groupid'];
        $charge = $_POST['charge'];
        $usepresetdesc = $_POST['use_preset_description'] ? 1 : 0;
        $usepresetchg = $_POST['use_preset_charge'] ? 1 : 0;

        #Create new entry in SQL table for transactions based on member data
        $data = [$usepresetdesc, $description, $usepresetchg, $charge, $batchid, $groupid];
        $db -> prepare('INSERT INTO transactions (description, charge, batchid, memberid) SELECT CASE WHEN ?=1 THEN description ELSE ? END, CASE WHEN ?=1 THEN charge ELSE ? END, ?, id FROM members WHERE groupid=?') -> execute($data);
    }

    #Redirect to new batch page
    header('Location: view_draft_batch.php?id='.$batchid);
    exit;
}

include('header.php');
include('navbar.php');
?>
<div id="content">
    <form name="new_debit" method="post">
        <table class="formdata">
            <tr>
                <td>From:</td>
                <td>
                    <select name="creation_type" onchange="this.form.submit()">
                        <option value="0">- select -</option>
                        <option value="1" <?php if ($_POST['creation_type'] == 1) echo 'selected'; ?>>group</option>
                        <option value="2" <?php if ($_POST['creation_type'] == 2) echo 'selected'; ?>>loose input</option>
                    </select>
                </td>
            </tr>
            <?php

            #Show group selector if creating based on group
            if ($_POST['creation_type'] == 1) {
                echo '<tr>';
                echo '<td>Group</td>';
                echo '<td>';
                echo '<select name="groupid" onchange="this.form.submit()">';
                echo '<option value="0">- select -</option>';

                #Display option for each group, along with its member count
                $stmt = $db -> query('SELECT g.id, g.name, COUNT(m.groupid) AS count FROM groups g LEFT JOIN members m ON g.id=m.groupid WHERE archived IS NULL OR archived<>1 GROUP BY g.id');
                while($group = $stmt -> fetch()) {
                    echo '<option ';
                    echo $_POST['groupid'] == $group['id'] ? 'selected ' : '';
                    echo $group['count'] == 0 ? 'disabled ' : ' ';
                    echo 'value="'.$group['id'].'">';
                    echo $group['name'].' (members: '.$group['count'].')';
                    echo '</option>';
                }
                echo '</td>';
                echo '</tr>';

                #Show group data fields prefilled with default values
                if ($_POST['groupid']) {
                    $stmt = $db -> prepare('SELECT description, charge FROM groups WHERE id=?');
                    $stmt -> execute([$_POST['groupid']]);
                    $group = $stmt -> fetch();
                    echo '<tr>';
                    echo '<td>Fixed Description</td>';
                    echo '<td>';
                    echo '<input type="text" name="description" value="'.$group['description'].'">';
                    echo '<input type="checkbox" name="use_preset_description"';
                    echo $_POST['use_preset_description'] ? ' checked>' : '>';
                    echo 'Use Default';
                    echo '</td>';
                    echo '</tr>';
                    echo '<tr>';
                    echo '<td>Default Charge</td>';
                    echo '<td>';
                    echo '<input type="text" name="charge" value="'.$group['charge'].'">';
                    echo '<input type="checkbox" name="use_preset_charge"';
                    echo $_POST['use_preset_charge'] ? ' checked>' : '>';
                    echo 'Use Default';
                    echo '</td>';
                    echo '</tr>';
                }

            #Show description field if creating from loose input
            } elseif ($_POST['creation_type'] == 2) {
                echo '<tr>';
                echo '<td>Fixed Description</td>';
                echo '<td>';
                echo '<input type="text" name="description">';
                echo '</td>';
                echo '</tr>';
            }
            ?>
        </table>
        <?php
        if ($_POST['creation_type'] == 2 || $_POST['groupid'])
            echo '<input type="submit" name="submitbtn" value="Submit">';
        ?>
    </form>
</div>
<?php
include('footer.php');
?>
