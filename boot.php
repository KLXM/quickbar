<?php

/**
 * Quickbar – command palette for the REDAXO 5 backend (⌘K / Ctrl+K).
 *
 * @var rex_addon $this
 */

rex_perm::register('quickbar[]');

Klxm\Quickbar\QuickbarAddon::boot();
