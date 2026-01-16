<?php
require_once('config.php');

#Get member ID from URL
$memberid = $_GET['id'];

#Search for member entry in SQL table
$stmt = $db -> prepare('SELECT * FROM members WHERE id=?');
$stmt -> execute([$memberid]);
$member = $stmt -> fetch();

#Redirect to index if member does not exist or is finalized
if (!$member) {
    header('Location: index.php');
    exit;
}

#Prefill form with current data
$name = $member['name'];
$bic = $member['bic'];
$iban = $member['iban'];
$mandate = $member['mandate'];
$authdate = $member['authdate'];
$place = $member['place'];
$description = $member['description'];
$charge = $member['charge'];
$authtype = $member['authtype'];
$groupid = $member['groupid'];
$archived = $member['archived'];

#Check if form submitted
if (isset($_POST['submit'])) {

    #Get form field values
    $name = $_POST['name'];
    $bic = $_POST['bic'];
    $iban = $_POST['iban'];
    $mandate = $_POST['mandate'];
    $authdate = date('Y-m-d', strtotime($_POST['authdate']));
    $place = $_POST['place'];
    $description = $_POST['description'];
    $charge = $_POST['charge'];
    $authtype = $_POST['authtype'];
    $groupid = $_POST['groupid'];
    $archived = $_POST['archived'] ? 1 : 0;

    #Update member entry in SQL table
    $data = [$name, $bic, $iban, $mandate, $authdate, $place, $description, $charge, $authtype, $groupid, $archived, $memberid];
    $db -> prepare('UPDATE members SET name=?, bic=?, iban=?, mandate=?, authdate=?, place=?, description=?, charge=?, authtype=?, groupid=?, archived=? WHERE id=?') -> execute($data);

    #Redirect to member list
    header('Location: members.php');
    exit;
}

include('header.php');
?>
<div id="content">
    <?php if ($warning) echo '<p>'.$warning.'</p>'; ?>
    <form name="addmember" method="post">
        <table class="formdata">
            <tr>
                <td>Name</td>
                <td>
                    <input type="text" name="name" value="<?php echo $name; ?>">
                    <input type="checkbox" name="archived"<?php echo $archived ? ' checked' : '';?>>
                    archive
                </td>
            </tr>
            <tr>
                <td>Place</td>
                <td>
                    <input type="text" name="place" value="<?php echo $place; ?>">
                </td>
            </tr>
            <tr>
                <td>IBAN</td>
                <td>
                    <input type="text" name="iban" value="<?php echo $iban; ?>">
                </td>
            </tr>
            <tr>
                <td>BIC</td>
                <td>
                    <input type="text" name="bic" value="<?php echo $bic; ?>">
                </td>
            </tr>
            <tr>
                <td>Status</td>
                <td>
                    <select name="authtype">
                        <option value="1"<?php if ($authtype == 1) echo " selected"; ?>>first debit</option>
                        <option value="2"<?php if ($authtype == 2) echo " selected"; ?>>subsequent debit</option>
                        <option value="3"<?php if ($authtype == 3) echo " selected"; ?>>final debit</option>
                        <option value="4"<?php if ($authtype == 4) echo " selected"; ?>>one-off debit</option>
                    </select>
                </td>
            </tr>
            <tr>
                <td>Mandate</td>
                <td>
                    <input type="text" name="mandate" value="<?php echo $mandate; ?>">
                </td>
            </tr>
            <tr>
                <td>Authorization Date</td>
                <td>
                    <input type="date" name="authdate" value="<?php echo $authdate; ?>">
                </td>
            </tr>
            <tr>
                <td>End Date</td>
                <td>
                    <input type="date" name="enddate" value="<?php echo $enddate; ?>">
                </td>
            </tr>
            <tr>
                <td>Description</td>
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
            <tr>
                <td>Group</td>
                <td>
                    <select name="groupid">
                        <option value="0">no group</option>
                        <?php
                        #Add option for each group
                        $stmt = $db -> query('SELECT id, name FROM groups');
                        while ($group = $stmt -> fetch()) {
                            echo '<option ';
                            echo 'value="'.$group['id'].'"';
                            echo $group['id'] == $groupid ? ' selected>' : '>';
                            echo $group['name'];
                            echo '</option>';
                        }
                        ?>
                    </select>
                </td>
            </tr>
        </table>
        <input name="submit" type="submit" value="Submit">
        <?php
        #Display delete button if member is not part of any transactions
        $stmt = $db -> prepare('SELECT COUNT(*) FROM transactions WHERE memberid=?');
        $stmt -> execute([$memberid]);
        if(!$stmt -> fetchColumn()) {
            $msg = "'Are you sure you want to delete this member?'";
            $link = "'delete_member.php?id=".$memberid."'";
            echo '<input type="button" value="Delete" onclick="confirmNavigateWithMessage('.$link.','.$msg.')">';
        }
        ?>
        <input type="button" value="Cancel" onclick="location.href='members.php'">
    </form>
</div>
<?php
include('footer.php');
?>
