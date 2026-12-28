<?php
$Module = array( 'name' => 'explayouts_ui',
                 'variable_params' => true );

$ViewList = array();

$ViewList['layout_list'] = array(
    'script' => 'layout_list.php',
    'functions' => array( 'read' ),
    'default_navigation_part' => 'ezexplayoutsuinavigationpart',
    'params' => array()
);

$ViewList['layout_create'] = array(
    'script' => 'layout_create.php',
    'functions' => array( 'edit' ),
    'default_navigation_part' => 'ezexplayoutsuinavigationpart',
    'params' => array()
);

$ViewList['layout_edit'] = array(
    'script' => 'layout_edit.php',
    'functions' => array( 'edit' ),
    'default_navigation_part' => 'ezexplayoutsuinavigationpart',
    'params' => array( 'LayoutID' )
);

$ViewList['rule_list'] = array(
    'script' => 'rule_list.php',
    'functions' => array( 'read' ),
    'default_navigation_part' => 'ezexplayoutsuinavigationpart',
    'params' => array()
);

$ViewList['shared_layouts_list'] = array(
    'script' => 'shared_layouts_list.php',
    'functions' => array( 'read' ),
    'default_navigation_part' => 'ezexplayoutsuinavigationpart',
    'params' => array()
);

$ViewList['rule_edit'] = array(
    'script' => 'rule_edit.php',
    'functions' => array( 'edit' ),
    'default_navigation_part' => 'ezexplayoutsuinavigationpart',
    'params' => array( 'RuleID' )
);

$ViewList['block_edit'] = array(
    'script' => 'block_edit.php',
    'functions' => array( 'edit' ),
    'default_navigation_part' => 'ezexplayoutsuinavigationpart',
    'params' => array( 'BlockID' )
);

$ViewList['dashboard'] = array(
    'script' => 'dashboard.php',
    'functions' => array( 'read' ),
    'default_navigation_part' => 'ezexplayoutsuinavigationpart',
    'params' => array()
);

$ViewList['layout_preview'] = array(
    'script' => 'preview.php',
    'functions' => array( 'read' ),
    'default_navigation_part' => 'ezexplayoutsuinavigationpart',
    'params' => array( 'LayoutID', 'Status' ),
    'unordered_params' => array( 'version' => 'Version' )
);

$ViewList['setup'] = array(
    'script' => 'setup.php',
    'functions' => array( 'edit' ),
    'default_navigation_part' => 'ezexplayoutsuinavigationpart',
    'params' => array()
);

$ViewList['template_editor'] = array(
    'script' => 'template_editor.php',
    'functions' => array( 'read', 'edit' ),
    'default_navigation_part' => 'ezexplayoutsuinavigationpart',
    // the template's path as the trailing parts of the address (as visual/templateedit), then (siteaccess) and (design)
    'params' => array(),
    'unordered_params' => array( 'siteaccess' => 'SiteAccess', 'design' => 'Design' )
);

// The layouts transfer: export and import are separate policies, so a role can be
// allowed to take layouts out of an installation without being allowed to write them in.
$ViewList['transfer_export'] = array(
    'script' => 'transfer_export.php',
    'functions' => array( 'transfer_export' ),
    'default_navigation_part' => 'ezexplayoutsuinavigationpart',
    'params' => array()
);

$ViewList['transfer_import'] = array(
    'script' => 'transfer_import.php',
    'functions' => array( 'transfer_import' ),
    'default_navigation_part' => 'ezexplayoutsuinavigationpart',
    'params' => array()
);

$ViewList['components'] = array(
    'script' => 'components.php',
    'functions' => array( 'read' ),
    'default_navigation_part' => 'ezexplayoutsuinavigationpart',
    'params' => array()
);

$FunctionList = array();
$FunctionList['read'] = array();
// Optional: limits editing to the content languages named (see expLayoutsLanguageAccess in explayouts).
$FunctionList['edit'] = array( 'Language' => array(
    'name' => 'Language',
    'values' => array(),
    'class' => 'eZContentLanguage',
    'function' => 'fetchLimitationList',
    'parameter' => array( false )
) );
$FunctionList['transfer_export'] = array();
$FunctionList['transfer_import'] = array();
