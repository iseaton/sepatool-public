<?php
require_once('config.php');

#Get group ID from URL
$groupid = $_GET['id'];

#Search for group entry in SQL table
$stmt = $db -> prepare('SELECT name, description, charge FROM groups WHERE id=?');
$stmt -> execute([$groupid]);
$group = $stmt -> fetch();

#Redirect to index if group does not exist
if (!$group) {
    header('Location: index.php');
    exit;
}

#Prefill form with current data
$name = $group['name'];
$description = $group['description'];
$charge = $group['charge'];

#Check if form submitted
if (isset($_POST['submit'])) {

    #Get form field values
    $name = $_POST['name'];
    $description = $_POST['description'];
    $charge = $_POST['charge'];

    #Update group entry in SQL table
    $data = [$name, $description, $charge, $groupid];
    $db -> prepare('UPDATE groups SET name=?, description=?, charge=? WHERE id=?') -> execute($data);

    #Redirect to groups list
    header('Location: groups.php');
    exit;
}

include('header.php');
?>
<div id="content">
    <form name="addgroup" method="post">
        <table class="formdata">
            <tr>
                <td>Group Name</td>
                <td>
                    <input type="text" name="name" value="<?php echo $name; ?>">
                </td>
            </tr>
            <tr>
                <td>Fixed Description</td>
                <td>
                    <input type="text" name="description" value="<?php echo $description; ?>">
                </td>
            </tr>
            <tr>
                <td>Standard Charge</td>
                <td>
                    <input type="text" name="charge" value="<?php echo $charge; ?>">
                </td>
            </tr>
        </table>
        <input name="submit" type="submit" value="Submit">
        <?php
        #Display delete button if group has no members
        $stmt = $db -> prepare('SELECT COUNT(*) FROM members WHERE groupid=?');
        $stmt -> execute([$groupid]);
        if(!$stmt -> fetchColumn()) {
            $msg = "'Are you sure you want to delete this group?'";
            $link = "'delete_group.php?id=".$groupid."'";
            echo '<input type="button" value="Delete" onclick="confirmNavigateWithMessage('.$link.','.$msg.')">';
        }
        ?>
        <input type="button" value="Cancel" onclick="location.href='groups.php'">
    </form>
</div>
<?php
include('footer.php');
?>
