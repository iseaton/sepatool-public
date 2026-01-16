<?php
require_once('config.php');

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

    #Insert values into SQL table for members
    $data = [$name, $bic, $iban, $mandate, $authdate, $place, $description, $charge, $authtype, $groupid];
    $db -> prepare('INSERT INTO members (name, bic, iban, mandate, authdate, place, description, charge, authtype, groupid) VALUES (?,?,?,?,?,?,?,?,?,?)') -> execute($data);

    #Redirect to main list of members
    header('Location: members.php');
    exit;
}

include('header.php');
?>
<div id="content">
    <form name="addmember" method="post">
        <table class="formdata">
            <tr>
                <td>Name</td>
                <td>
                    <input type="text" name="name">
                </td>
            </tr>
            <tr>
                <td>Place</td>
                <td>
                    <input type="text" name="place">
                </td>
            </tr>
            <tr>
                <td>IBAN</td>
                <td>
                    <input type="text" name="iban">
                </td>
            </tr>
            <tr>
                <td>BIC</td>
                <td>
                    <input type="text" name="bic">
                </td>
            </tr>
            <tr>
                <td>Status</td>
                <td>
                    <select name="authtype">
                        <option value="1">first debit</option>
                        <option value="2">subsequent debit</option>
                        <option value="3">final debit</option>
                        <option value="4">one-off debit</option>
                    </select>
                </td>
            </tr>
            <tr>
                <td>Mandate</td>
                <td>
                    <input type="text" name="mandate">
                </td>
            </tr>
            <tr>
                <td>Authorization Date</td>
                <td>
                    <input type="date" name="authdate">
                </td>
            </tr>
            <tr>
                <td>End Date</td>
                <td>
                    <input type="date" name="enddate">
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
                            echo 'value="'.$group['id'].'">';
                            echo $group['name'];
                            echo '</option>';
                        }
                        ?>
                    </select>
                </td>
            </tr>
        </table>
        <input name="submit" type="submit" value="Submit">
        <input type="button" value="Cancel" onclick="location.href='members.php'">
    </form>
</div>
<?php
include('footer.php');
?>
