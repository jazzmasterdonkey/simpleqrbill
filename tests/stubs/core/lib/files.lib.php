<?php
/* Stub of core/lib/files.lib.php: only what simpleqrbill.class.php uses. */
function dol_is_file($f) { return is_file($f); }
function dol_filesize($f) { return filesize($f); }
function dol_move($src, $dest) { return rename($src, $dest); }
function dol_copy($src, $dest) { return copy($src, $dest) ? 1 : -1; }
function dol_delete_file($f) { return @unlink($f); }
