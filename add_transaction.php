<?php
require_once ('config.php');

#Get batch ID from URL
$batchid = $_GET['id'];

#Check if batch exists and is unsubmitted
$stmt = $db -> prepare('SELECT COUNT(*) FROM batches WHERE id = ? AND senddate IS NULL');
$stmt -> execute([$batchid]);

#Redirect to index if batch ID is invalid
if (!$stmt -> fetchColumn()) {
    header('Location: index.php');
    exit;
}

#Check if form submitted
if (isset($_POST['submit'])) {

    #Get form field values
    $description = $_POST['description'];
    $charge = $_POST['charge'];
    $memberid =  $_POST['memberid'];

    #Insert values into SQL table for transactions
    $data = [$description, $charge, $batchid, $memberid];
    $db -> prepare('INSERT INTO transactions (description, charge, batchid, memberid) VALUES (?,?,?,?)') -> execute($data);

    #Redirect to transaction list
    header('Location: view_draft_batch.php?id='.$batchid);
    exit;
}

include('header.php')
?>
<div id="content">
    <form name="addtransaction" method="post">
        <table>
            <tr>
                <td>Member</td>
                <td>
                    <select name="memberid">
                        <?php
                        #Add option for each member that isn't already in this batch or archived
                        $stmt = $db -> prepare('SELECT id, name, mandate FROM members WHERE id NOT IN (SELECT memberid FROM transactions WHERE batchid=?) AND archived<>1 ORDER BY name');
                        $stmt -> execute([$batchid]);
                        while($member = $stmt -> fetch()) {
                            echo '<option value="'.$member['id'].'">';
                            echo $member['name'].' '.$member['mandate'];
                            echo '</option>';
                        }
                        ?>
                    </select>
                </td>
            </tr>
            <tr>
                <td>Description</td>
                <td>
                    <input type="text" name="description">
                </td>
            </tr>
            <tr>
                <td>Charge</td>
                <td>
                    <input type="text" name="charge">
                </td>
            </tr>
        </table>
        <input type="submit" name="submit" value="Submit">
        <input type="button" value="Cancel" onclick="location.href='view_draft_batch.php?id=<?php echo $batchid; ?>'">
    </form>
</div>
<?php
include('footer.php');
?>
