<?php
session_start();
session_unset();
session_destroy();
// Redirect top window
echo "<script>window.top.location.href='index.php';</script>";
exit;
?>
