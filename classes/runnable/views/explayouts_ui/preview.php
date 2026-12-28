<?php
/**
 * The code of extension/explayouts_ui/modules/explayouts_ui/preview.php, moved into a class (#207 stage 1). The file extension/explayouts_ui/modules/explayouts_ui/preview.php is one call to it.
 * Guide: doc/bc/6.0/cli_cronjob_view_abstractions.md
 */

namespace
{
if ( !function_exists( 'expLayoutsPreviewNode' ) ) {
/**
 * Pick a node to preview the layout against.
 *
 * full_view and every content-driven block (the explayouts/tpl_block region
 * templates, and the content/parts/* fragments behind them) resolve their node
 * from $module_result.content_info.node_id and render nothing without it. The
 * layout's own mapping rule says which content it is for, so use that; a
 * catch-all rule such as path_info_prefix "/" resolves to the site index page.
 *
 * ?node_id=N overrides the choice for a one-off preview.
 */
function expLayoutsPreviewNode( $layoutId )
{
    $requested = isset( $_GET['node_id'] ) ? (int)$_GET['node_id'] : 0;
    if ( $requested > 0 )
    {
        $node = eZContentObjectTreeNode::fetch( $requested );
        if ( $node )
            return $node;
    }

    // Highest priority first, matching how the resolver picks a rule.
    $rules = eZPersistentObject::fetchObjectList(
        expLayoutsRule::definition(), null,
        array( 'layout_id' => (int)$layoutId ),
        array( 'priority' => 'desc', 'id' => 'asc' ), null, true
    );
    if ( is_array( $rules ) )
    {
        foreach ( $rules as $rule )
        {
            // A "class" condition says which content types the rule is for, so
            // a subtree target can pick a node the layout is actually meant to
            // render instead of whatever was published there most recently.
            $classFilter = array();
            foreach ( $rule->conditions() as $condition )
            {
                if ( (string)$condition->attribute( 'condition_type' ) !== 'class' )
                    continue;

                $decoded = json_decode( (string)$condition->attribute( 'condition_value' ), true );
                if ( is_array( $decoded ) )
                    $classFilter = array_merge( $classFilter, $decoded );
                elseif ( is_string( $decoded ) && $decoded !== '' )
                    $classFilter[] = $decoded;
            }

            foreach ( $rule->targets() as $target )
            {
                $type = (string)$target->attribute( 'target_type' );
                $value = (string)$target->attribute( 'target_value' );

                if ( $type === 'node' )
                {
                    $node = eZContentObjectTreeNode::fetch( (int)$value );
                    if ( $node )
                        return $node;
                }
                elseif ( $type === 'subtree' )
                {
                    // A subtree rule targets the descendants, so prefer a
                    // descendant of the right class over the container itself.
                    $params = array( 'Limit' => 1, 'SortBy' => array( array( 'published', false ) ) );
                    if ( !empty( $classFilter ) )
                        $params['ClassFilterType'] = 'include';
                    if ( !empty( $classFilter ) )
                        $params['ClassFilterArray'] = $classFilter;

                    $descendants = eZContentObjectTreeNode::subTreeByNodeID( $params, (int)$value );
                    if ( is_array( $descendants ) && !empty( $descendants ) )
                        return $descendants[0];

                    $node = eZContentObjectTreeNode::fetch( (int)$value );
                    if ( $node )
                        return $node;
                }
                elseif ( in_array( $type, array( 'path', 'path_prefix', 'path_info_prefix' ) ) )
                {
                    $node = expLayoutsResolver::nodeFromPath( $value );
                    if ( $node )
                        return $node;
                }
            }
        }
    }

    // No usable target: fall back to the site index page.
    return expLayoutsResolver::nodeFromPath( '' );
}
}
}

namespace Exponential\View\Extension\ExplayoutsUi\ExplayoutsUi
{

class Preview extends \Exponential\Runnable\ModuleView
{
    public function run( array $scope )
    {
        // the including function's variables ($Params, $Module, $cli, ...)
        foreach ( array_keys( $scope ) as $__name )
            if ( $__name !== 'this' && $__name !== 'scope' )
                ${$__name} = &$scope[$__name];
        unset( $__name );

        $module = $Params['Module'];

        if ( !\eZUser::currentUser()->hasAccessTo( 'explayouts', 'read' ) )
        {
            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel' ) );
        }

        $layoutId = isset( $Params['LayoutID'] ) ? (int)$Params['LayoutID'] : 0;
        $status = isset( $Params['Status'] ) ? (int)$Params['Status'] : 2;
        $layout = \expLayoutsLayout::fetch( $layoutId, $status );

        if ( !$layout )
            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_FOUND, 'kernel' ) );

        $versionNumber = isset( $Params['Version'] ) ? (int)$Params['Version'] : 0;
        if ( $versionNumber > 0 )
        {
            // a replaced version of the layout, kept by explayouts 1.6 (expLayoutsHistory)
            $version = class_exists( 'expLayoutsHistory' ) ? \expLayoutsHistory::version( $layout, $versionNumber ) : null;
            if ( !$version )
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_FOUND, 'kernel' ) );
            $prepared = \expLayoutsHistory::prepare( $version );
        }
        else
        {
            $prepared = \expLayoutsRenderer::prepareLayout( $layout, $status );
        }


        // Resolved after the siteaccess switch below, so the IndexPage fallback reads
        // the public site.ini rather than the admin one.
        $previewNode = false;

        // Render the preview in the public siteaccess of this administration, so it uses the real site styles,
        // scripts and pagelayout. Not DefaultAccess: that is the default of the whole installation, in a tree that
        // serves several sites another site's, whose settings and design then ran on this site's database.
        // expLayoutsPreviewSiteAccess finds none with this database: say so instead of mixing two installations.
        // expLayoutsPreviewSiteAccess comes with a newer explayouts: an older one keeps the preview it had, in
        // DefaultAccess, so updating explayouts_ui alone takes nothing away.
        // The site of this layout where explayouts tells it from the layout's rules (resolveForLayout(): an
        // administration may serve several sites, se7enxweb/exponential#364), else the administration's.
        if ( class_exists( 'expLayoutsPreviewSiteAccess' ) )
        {
            $siteAccess = method_exists( 'expLayoutsPreviewSiteAccess', 'resolveForLayout' )
                ? \expLayoutsPreviewSiteAccess::resolveForLayout( $layoutId )
                : \expLayoutsPreviewSiteAccess::resolve();
            $reason = \expLayoutsPreviewSiteAccess::$lastError;
        }
        else
        {
            $siteAccess = \eZINI::instance( 'site.ini' )->variable( 'SiteSettings', 'DefaultAccess' );
            $reason = 'The installed explayouts has no expLayoutsPreviewSiteAccess; previewing in DefaultAccess. Update explayouts to preview in the public siteaccess of this administration.';
            \eZDebug::writeNotice( $reason, 'explayouts_ui/layout_preview' );
        }
        if ( $siteAccess === false || $siteAccess === '' || $siteAccess === null )
        {
            \eZDebug::writeWarning( $reason, 'explayouts_ui/layout_preview' );
            $Result = array();
            $Result['content'] = '<p class="message-error">' . htmlspecialchars( \ezpI18n::tr( 'explayouts_ui/preview',
                'No public siteaccess to preview this layout in. Set explayouts.ini [PreviewSettings] SiteAccess for this administration.' ), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401 )
                . '</p><p>' . htmlspecialchars( $reason, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401 ) . '</p>';
            $Result['path'] = array( array( 'url' => false, 'text' => \ezpI18n::tr( 'explayouts_ui/preview', 'Preview layout' ) ) );
            return $this->viewResult( isset( $Result ) ? $Result : null, $Result );
        }

        $access = $GLOBALS['eZCurrentAccess'];
        $access['name'] = $siteAccess;
        if ( $access['type'] === \eZSiteAccess::TYPE_URI )
        {
            $access['uri_part'] = array( $siteAccess );
        }

        \eZSiteAccess::load( $access );
        \eZDebug::checkDebugByUser();

        $previewNode = expLayoutsPreviewNode( $layoutId );

        $ini = \eZINI::instance();
        $res = \eZTemplateDesignResource::instance();
        $res->setDesignSetting( $ini->variable( 'DesignSettings', 'SiteDesign' ), 'site' );
        $res->setOverrideAccess( $siteAccess );

        // eZINI design.ini may keep admin values after the siteaccess switch; inject the
        // public siteaccess extension stylesheet/javascript lists so template operators
        // like ezcss_load and ezscript_load output the correct <link>/<script> includes.
        $designIni = \eZINI::instance( 'design.ini' );
        $designExtensions = $designIni->hasVariable( 'ExtensionSettings', 'DesignExtensions' )
            ? $designIni->variable( 'ExtensionSettings', 'DesignExtensions' )
            : array();
        $cssFileList = $designIni->hasVariable( 'StylesheetSettings', 'CSSFileList' )
            ? $designIni->variable( 'StylesheetSettings', 'CSSFileList' )
            : array();
        $frontendCssFileList = $designIni->hasVariable( 'StylesheetSettings', 'FrontendCSSFileList' )
            ? $designIni->variable( 'StylesheetSettings', 'FrontendCSSFileList' )
            : array();
        $jsFileList = $designIni->hasVariable( 'JavaScriptSettings', 'JavaScriptList' )
            ? $designIni->variable( 'JavaScriptSettings', 'JavaScriptList' )
            : array();
        $frontendJsFileList = $designIni->hasVariable( 'JavaScriptSettings', 'FrontendJavaScriptList' )
            ? $designIni->variable( 'JavaScriptSettings', 'FrontendJavaScriptList' )
            : array();

        \eZINI::injectSettings( array(
            'design.ini' => array(
                'ExtensionSettings' => array( 'DesignExtensions' => is_array( $designExtensions ) ? $designExtensions : array() ),
                'StylesheetSettings' => array(
                    'CSSFileList' => is_array( $cssFileList ) ? $cssFileList : array(),
                    'FrontendCSSFileList' => is_array( $frontendCssFileList ) ? $frontendCssFileList : array(),
                ),
                'JavaScriptSettings' => array(
                    'JavaScriptList' => is_array( $jsFileList ) ? $jsFileList : array(),
                    'FrontendJavaScriptList' => is_array( $frontendJsFileList ) ? $frontendJsFileList : array(),
                ),
            )
        ) );

        $tpl = \eZTemplate::factory();
        $tpl->setVariable( 'layout', $prepared );

        $contentInfo = array( 'viewmode' => 'layout_preview' );
        if ( $previewNode )
        {
            $contentInfo['node_id'] = (int)$previewNode->attribute( 'node_id' );
            $contentInfo['object_id'] = (int)$previewNode->attribute( 'contentobject_id' );
            $contentInfo['class_identifier'] = (string)$previewNode->attribute( 'class_identifier' );
        }

        // The full_view block renders {$module_result.content} — the output of the
        // request being previewed, which does not exist here. Render the preview
        // node's full view into it so the block is not an empty shell.
        $previewContent = '';
        if ( $previewNode )
        {
            $viewTpl = \eZTemplate::factory();
            $viewTpl->setVariable( 'preview_node', $previewNode );
            $previewContent = $viewTpl->fetch( 'design:explayouts_ui/preview_full_view.tpl' );
        }

        // layout.tpl passes module_result down to every zone and block, so the
        // content-driven blocks need it available during this fetch, not only in the
        // pagelayout afterwards.
        $Result = array();
        $Result['content_info'] = $contentInfo;
        $Result['content'] = $previewContent;
        // As a content view has it: blocks read $module_result.node_id
        // (the list blocks' Load more sends it): set after the render, it came too
        // late and Load more did nothing.
        if ( $previewNode )
            $Result['node_id'] = (int)$previewNode->attribute( 'node_id' );
        $tpl->setVariable( 'module_result', $Result );

        $Result['pagelayout'] = true;
        $Result['content'] = $tpl->fetch( 'design:explayouts/layout.tpl' );
        if ( $previewNode )
            $Result['node_id'] = (int)$previewNode->attribute( 'node_id' );
        $Result['path'] = array( array( 'url' => 'explayouts_ui/dashboard', 'text' => \ezpI18n::tr( 'explayouts_ui/layout', 'Layouts' ) ),
                                 array( 'url' => false,
                                        'text' => \ezpI18n::tr( 'explayouts_ui/preview', 'Preview layout' ) ) );
        return $this->viewResult( isset( $Result ) ? $Result : null,  $Result );

        return $this->viewResult( isset( $Result ) ? $Result : null, null );
    }
}

}
