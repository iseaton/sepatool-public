<?php
$page = "Batch";
require_once('config.php');

#Get batch ID from URL
$batchid = $_GET['id'];

#Redirect to index if batch does not exist or is finalized
$stmt = $db -> prepare('SELECT COUNT(*) FROM batches WHERE id=? AND senddate IS NULL');
$stmt -> execute([$batchid]);
if (!$stmt -> fetchColumn()) {
    header('Location: index.php');
    exit;
}

#Check if finalize button pressed
if (isset($_POST['finalize'])) {

    #Format creation and send times
    $creationdate = date('Y-m-d H:i:s');
    $senddate = date('Y-m-d', strtotime($_POST['senddate']));

    #If simplified batch then issue FRST transactions as RCUR
    $simplify = $_POST['simplify'] ? 1 : 0;

    #Copy member data into transaction table and iterate members on FRST to RCUR
    $data = [$senddate, $simplify, $batchid];
    $db -> prepare('UPDATE transactions t JOIN members m ON t.memberid=m.id SET t.senddate=?, t.name=m.name, t.bic=m.bic, t.iban=m.iban, t.mandate=m.mandate, t.authdate=m.authdate, t.authtype=CASE WHEN m.authtype=? THEN 2 ELSE m.authtype END, m.authtype=CASE WHEN m.authtype=1 THEN 2 ELSE m.authtype END WHERE t.batchid=?') -> execute($data);

    #Update creation date for batch and add send date
    $data = [$creationdate, $senddate, $batchid];
    $db -> prepare('UPDATE batches SET creationdate=?, senddate=? WHERE id=?') -> execute($data);

    #Redirect to new finalized batch page
    header('Location: view_prepared_batch.php?id='.$batchid);
    exit;
}

include('header.php');
include('navbar.php');
?>
<div id="content">
    <table class="groupdata">
        <tr>
            <td width="2%">#</td>
            <td width="25%">Name</td>
            <td width="28%">Description</td>
            <td width="15%">Charge</td>
            <td width="15%">Status</td>
            <td width="7%"></td>
            <td width="8%"></td>
        </tr>
        <?php

        #Get all transactions in the batch
        $stmt = $db -> prepare('SELECT t.id, t.description, t.charge, m.name AS membername, m.authtype FROM transactions t JOIN members m ON t.memberid=m.id WHERE batchid=?');
        $stmt -> execute([$batchid]);
        while($trx = $stmt -> fetch()) {

            #Load values from SQL entry for transaction
            $id = $trx['id'];
            $description = $trx['description'];
            $charge = $trx['charge'];
            $type = $trx['authtype'];
            $membername = $trx['membername'];

            #Display entry as row in table
            echo '<tr>';
            echo '<td>1</td>';
            echo '<td>'.$membername.'</td>';
            echo '<td>'.$description.'</td>';
            echo '<td>'.$charge.'</td>';
            echo '<td>'.$type.'</td>';
            echo '<td onclick="location.href=\'edit_transaction.php?id='.$id;
            echo '\'" style="cursor:pointer">edit</td>';
            echo '<td onclick="confirmNavigateWithMessage(\'delete_transaction.php?id='.$id.'\',';
            echo '\'Are you sure you want to delete this transaction?\')" style="cursor:pointer">delete</td>';
            echo '</tr>';
        }
        ?>
    </table>
    <input type="button" value="Delete batch" onclick="confirmNavigateWithMessage('delete_batch?id=<?php echo $_GET['id']; ?>','Are you sure you want to delete this batch?')">
    <input type="button" value="Add Transaction" onclick="location.href='add_transaction.php?id=<?php echo $_GET['id']; ?>'">
    <form name="finalizebatch" method="post">
        <table>
            <tr>
                <td>Desired Send Date</td>
                <td>
                    <input name="senddate" type="date" min="<?php echo date('Y-m-d'); ?>" value="<?php echo (new DateTime('+5 days')) -> format('Y-m-d'); ?>">
                </td>
            </tr>
            <tr>
                <td>Simplified Batch</td>
                <td>
                    <input name="simplify" type="checkbox">
                </td>
            </tr>
        </table>
        <input type="submit" name="finalize" value="Finalize Batch">
    </form>
</div>
<?php
include('footer.php');
?>
