<?php
require_once '../config.php';requireLogin('admin','bibliothecaire','superadmin');
updateRetards(getUnivId());$page='retours';
header('Location: emprunts.php?fs=actif');exit;
