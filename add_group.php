<?php
require_once('config.php');

#Check if form submitted
if (isset($_POST['submit'])) {

    #Get form field values
    $name = $_POST['name'];
    $description = $_POST['description'];
    $charge = $_POST['charge'];

    #Insert values into SQL table for groups
    $data = [$name, $description, $charge];
    $db -> prepare('INSERT INTO groups (name, description, charge) VALUES (?,?,?)') -> execute($data);

    #Redirect to main list of groups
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
                    <input type="text" name="name">
                </td>
            </tr>
            <tr>
                <td>Fixed Description</td>
                <td>
                    <input type="text" name="description">
                </td>
            </tr>
            <tr>
                <td>Standard Charge</td>
                <td>
                    <input type="text" name="charge">
                </td>
            </tr>
        </table>
        <input name="submit" type="submit" value="Submit">
        <input type="button" value="Cancel" onclick="location.href='groups.php'">
    </form>
</div>
<?php
include('footer.php');
?>
