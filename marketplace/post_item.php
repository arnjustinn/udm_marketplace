<?php
/*
 * This file is listed in the README, but it's more logical
 * to have the file in the /marketplace/ folder.
 *
 * This file will simply redirect to the correct page
 * to maintain the file structure from the README.
 */

include_once(__DIR__ . '/../config/constants.php');
include_once(__DIR__ . '/../config/functions.php');

redirect('marketplace/add_item.php');

?>