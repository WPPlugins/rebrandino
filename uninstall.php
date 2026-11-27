<?php
/** Preserve settings when removing the plugin, to support reinstallation and rollback. */
if (!defined('WP_UNINSTALL_PLUGIN')) { exit; }
// Administrators may remove the rebrandino options manually if desired.
