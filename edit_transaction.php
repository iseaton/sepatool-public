<?php
require_once ('config.php');

#Get transaction ID from URL
$trxid = $_GET['id'];

#Search for transaction entry in SQL table
$stmt = $db -> prepare('SELECT description, charge, batchid, memberid FROM transactions WHERE id=? AND senddate IS NULL');
$stmt -> execute([$trxid]);
$trx = $stmt -> fetch();

#Redirect to index if transaction does not exist or is finalized
if (!$trx) {
    header('Location: index.php');
    exit;
}

#Prefill form with current data
$description = $trx['description'];
$charge = $trx['charge'];
$batchid = $trx['batchid'];
$memberid = $trx['memberid'];

#Check if form submitted
if ($_POST['submit']) {

    #Get form field values
    $description = $_POST['description'];
    $charge = $_POST['charge'];
    $memberid =  $_POST['memberid'];

    #Update transaction entry in SQL table
    $data = [$description, $charge, $memberid, $trxid];
    $db -> prepare('UPDATE transactions SET description=?, charge=?, memberid=? WHERE id=?') -> execute($data);

    #Redirect to transaction list
    header('Location: view_draft_batch.php?id='.$batchid);
    exit;
}
include('header.php');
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
                        $data = [$trxid, $batchid];
                        $stmt = $db -> prepare('SELECT id, name, mandate FROM members WHERE id NOT IN (SELECT memberid FROM transactions WHERE id<>? AND batchid=?) AND archived<>1 ORDER BY name');
                        $stmt -> execute($data);
                        while($member = $stmt -> fetch()) {
                            echo '<option value="'.$member['id'].'"';
                            echo $member['id'] == $memberid ? ' selected>' : '>';
                            echo $member['name'].' '.$member['mandate'];
                            echo '</option>';
                        }
                        ?>
                    </select>
                </td>
            </tr>
            <tr>
                <td>Descriptiom</td>
                <td>
                    <input type="text" name="description" value="<?php echo $description; ?>">
                </td>
            </tr>
            <tr>
                <td>Charge</td>
                <td>
                    <input type="text" name="charge" value="<?php echo $charge; ?>">
                </td>
            </tr>
        </table>
        <input type="submit" name="submit" value="Submit">
        <input type="button" value="Delete" onclick="confirmNavigateWithMessage('delete_transaction.php?id=<?php echo $trxid; ?>','Are you sure you want to delete this transaction?')">
        <input type="button" value="Cancel" onclick="location.href='view_draft_batch.php?id=<?php echo $batchid; ?>'">
    </form>
</div>
<?php
include('footer.php');
?>
