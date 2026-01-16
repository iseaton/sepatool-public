<?php
$page = "Batch";
require_once('config.php');

#Get batch ID from URL
$batchid = $_GET['id'];

#Get data from SQL entry for specified batch
$stmt = $db -> prepare('SELECT code, creationdate, senddate, description FROM batches WHERE id=? AND senddate IS NOT NULL');
$stmt -> execute([$batchid]);
$batch = $stmt -> fetch();

#Redirect to index if batch does not exist or is not finalized
if (!$batch) {
    header('Location: index.php');
    exit;
}

#Get count and sum of charges for each authorization type from transactions in batch
$stmt = $db -> prepare('SELECT authtype, COUNT(*) AS count, SUM(charge) AS total FROM transactions WHERE batchid=? GROUP BY authtype');
$stmt -> execute([$batchid]);
$trxs = $stmt -> fetchAll(PDO::FETCH_UNIQUE);

#Get count and sum of all transactions in batch
$trxcount = 0 + $trxs[1]['count'] + $trxs[2]['count'] + $trxs[3]['count'] + $trxs[4]['count'];
$trxtotal = 0 + $trxs[1]['total'] + $trxs[2]['total'] + $trxs[3]['total'] + $trxs[4]['total'];

include('header.php');
include('navbar.php');
?>
<div id="content">
    <table class="batchinfo">
        <tr>
            <td>Batch Code</td>
            <td><?php echo $batch['code']; ?></td>
            <td>First Debits</td>
            <td><?php echo sprintf('€ %1.2f (transactions: %d)', $trxs[1]['total'], $trxs[1]['count']); ?></td>
        </tr>
        <tr>
            <td>XML Creation Date</td>
            <td><?php echo date('Y-m-d', strtotime($batch['creationdate'])); ?></td>
            <td>Recurring Debits</td>
            <td><?php echo sprintf('€ %1.2f (transactions: %d)', $trxs[2]['total'], $trxs[2]['count']); ?></td>
        </tr>
        <tr>
            <td>Ship Date</td>
            <td><?php echo $batch['senddate']; ?></td>
            <td>Final Debits</td>
            <td><?php echo sprintf('€ %1.2f (transactions: %d)', $trxs[3]['total'], $trxs[3]['count']); ?></td>
        </tr>
        <tr>
            <td>Number of Transactions</td>
            <td><?php echo $trxcount; ?></td>
            <td>One-off Debits</td>
            <td><?php echo sprintf('€ %1.2f (transactions: %d)', $trxs[4]['total'], $trxs[4]['count']); ?></td>
        </tr>
        <tr>
            <td>Est. Bank Fees</td>
            <td><?php echo sprintf('€ %1.2f', $trxcount * .1 + 2); ?></td>
            <td>Total Debit Amount</td>
            <td><?php echo sprintf('€ %1.2f', $trxtotal); ?></td>
        </tr>
    </table>
    <input type="button" value="Export to CSV" onclick="location.href='download_batch_csv.php?id=<?php echo $_GET['id']; ?>'">
    <input type="button" value="Delete batch" onclick="confirmNavigateWithMessage('delete_batch?id=<?php echo $_GET['id']; ?>','Are you sure you want to delete this batch?')">
    <input type="button" value="Download SEPA File" onclick="location.href='download_xml.php?id=<?php echo $_GET['id']; ?>'">
</div>
<?php
include('footer.php');
?>
