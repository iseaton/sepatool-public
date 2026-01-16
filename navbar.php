<div id="navbar">
    <ul>
        <li><a <?php if ($page == "New Debit") echo 'class="active"'; ?> href="new_debit.php">New Debit</a></li>
        <li class="dropdown">
            <a <?php if (in_array($page, ["Groups","Members","Import from CSV"])) echo 'class="active"'; ?> href="javascript:void(0)">Groups and Members</a>
            <div>
                <a href="groups.php">Groups</a>
                <a href="members.php">Members</a>
                <a href="upload_csv.php">Import from CSV</a>
            </div>
        </li>
        <li class="dropdown">
            <a <?php if (in_array($page, ["Draft Batches","Prepared Batches","Batch"])) echo 'class="active"'; ?> href="javascript:void(0)">Batch Summaries</a>
            <div>
                <a href="draft_batches.php">Draft Batches</a>
                <a href="prepared_batches.php">Prepared Batches</a>
            </div>
        </li>
        <li style="float:right">
            <a <?php if ($page == "Settings") echo 'class="active"'; ?> href="settings.php">Settings</a>
        </li>
    </ul>
</div>
