<?php
/**
 * The code of extension/explayouts_ui/modules/explayouts_ui/layout_list.php, moved into a class (#207 stage 1). The file extension/explayouts_ui/modules/explayouts_ui/layout_list.php is one call to it.
 * Guide: doc/bc/6.0/cli_cronjob_view_abstractions.md
 */

namespace
{
if ( !function_exists( 'expModuleViewExplayoutsUiLayoutListIconSvg' ) ) {
function expModuleViewExplayoutsUiLayoutListIconSvg( $zones )
{
    $header = array();
    $columns = array();
    $footer = array();
    foreach ( $zones as $zone )
    {
        $id = strtolower( (string)$zone );
        if ( strpos( $id, 'top' ) !== false || strpos( $id, 'header' ) !== false )
            $header[] = $zone;
        elseif ( strpos( $id, 'bottom' ) !== false || strpos( $id, 'footer' ) !== false )
            $footer[] = $zone;
        else
            $columns[] = $zone;
    }

    $headerCount = count( $header );
    $footerCount = count( $footer );
    $columnCount = count( $columns );

    if ( $columnCount === 0 )
    {
        $columns = $header;
        $header = array();
        $headerCount = 0;
    }
    if ( $columnCount === 0 )
    {
        $columns = $footer;
        $footer = array();
        $footerCount = 0;
    }
    if ( $columnCount === 0 )
    {
        $columns = array( 'main' );
        $columnCount = 1;
    }

    $width = 80;
    $height = 60;
    $pad = 2;
    $radius = 1;
    $headerHeight = $headerCount > 0 ? 10 : 0;
    $footerHeight = $footerCount > 0 ? 10 : 0;
    $middleHeight = $height - $pad * 2 - $headerCount * ( $headerHeight + $pad ) - $footerCount * ( $footerHeight + $pad );
    if ( $middleHeight < 10 )
        $middleHeight = 10;

    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="64" height="48" viewBox="0 0 ' . $width . ' ' . $height . '" style="display:block;width:64px;height:48px;background:#fff;border:1px solid #d3d3d3;">';

    $y = $pad;
    for ( $i = 0; $i < $headerCount; $i++ )
    {
        $svg .= '<rect x="' . $pad . '" y="' . $y . '" width="' . ( $width - $pad * 2 ) . '" height="' . $headerHeight . '" rx="' . $radius . '" fill="#e0e0e0" stroke="#b0b0b0" />';
        $y += $headerHeight + $pad;
    }

    $colWidth = ( $width - $pad * 2 - $pad * ( $columnCount - 1 ) ) / $columnCount;
    $x = $pad;
    for ( $i = 0; $i < $columnCount; $i++ )
    {
        $svg .= '<rect x="' . round( $x, 2 ) . '" y="' . $y . '" width="' . round( $colWidth, 2 ) . '" height="' . $middleHeight . '" rx="' . $radius . '" fill="#e9e9e9" stroke="#b0b0b0" />';
        $x += $colWidth + $pad;
    }

    $y += $middleHeight + $pad;
    for ( $i = 0; $i < $footerCount; $i++ )
    {
        $svg .= '<rect x="' . $pad . '" y="' . $y . '" width="' . ( $width - $pad * 2 ) . '" height="' . $footerHeight . '" rx="' . $radius . '" fill="#e0e0e0" stroke="#b0b0b0" />';
        $y += $footerHeight + $pad;
    }

    $svg .= '</svg>';
    return $svg;
}
}
}

namespace Exponential\View\Extension\ExplayoutsUi\ExplayoutsUi
{

class LayoutList extends \Exponential\Runnable\ModuleView
{
    public function run( array $scope )
    {
        // the including function's variables ($Params, $Module, $cli, ...)
        foreach ( array_keys( $scope ) as $__name )
            if ( $__name !== 'this' && $__name !== 'scope' )
                ${$__name} = &$scope[$__name];
        unset( $__name );

        require_once( 'extension/explayouts_core/classes/explayoutscorelayoutservice.php' );
        require_once( 'extension/explayouts_core/classes/explayoutscoreruleservice.php' );
        \eZDebug::updateSettings( array( 'debug-enabled' => false ) );
        $module = $Params['Module'];

        if ( !\eZUser::currentUser()->hasAccessTo( 'explayouts', 'read' ) )
        {
            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel' ) );
        }

        $message = '';
        $error = '';

        $layoutService = new \expLayoutsCoreLayoutService();

        $http = \eZHTTPTool::instance();
        if ( $http->hasPostVariable( 'DeleteLayout' ) )
        {
            $deleteId = (int)$http->postVariable( 'DeleteLayoutID' );
            if ( !\expLayoutsLanguageAccess::canEditLayout( 'explayouts_ui', \expLayoutsLayout::fetch( $deleteId ) ) )
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel' ) );
            if ( $layoutService->delete( $deleteId ) )
                $message = \ezpI18n::tr( 'design/admin/explayouts_ui/layout_list', 'Layout deleted.' );
            else
                $error = \ezpI18n::tr( 'design/admin/explayouts_ui/layout_list', 'Layout not found.' );
        }

        $layouts = $layoutService->listAll( false );

        $ruleService = new \expLayoutsCoreRuleService();
        $rules = $ruleService->listAll( true );
        $mappingsCount = array();
        foreach ( $rules as $rule )
        {
            $lid = (int)$rule->attribute( 'layout_id' );
            if ( !isset( $mappingsCount[$lid] ) )
                $mappingsCount[$lid] = 0;
            $mappingsCount[$lid]++;
        }

        $tpl = \eZTemplate::factory();
        $layoutTypeIcons = array();
        foreach ( $layouts as $layout )
        {
            $type = (string)$layout->attribute( 'layout_type' );
            if ( !isset( $layoutTypeIcons[$type] ) )
            {
                $zones = \expLayoutsLayoutType::getZones( $type );
                $layoutTypeIcons[$type] = expModuleViewExplayoutsUiLayoutListIconSvg( $zones );
            }
        }


        // Paged. These lists have no ceiling: an installation with a layout per page,
        // or a rule per site per class, drew every one of them on one screen.
        // expAdminPagination is this fork's kernel helper; the guard keeps the
        // extension working on a kernel that has not got it.
        $pageLimit  = class_exists( 'expAdminPagination' )
                    ? \expAdminPagination::limit( 'explayouts_ui/layout_list' ) : 25;
        $pageOffset = class_exists( 'expAdminPagination' )
                    ? \expAdminPagination::offset( $Params ) : 0;
        $pageCount  = count( $layouts );
        $layouts = class_exists( 'expAdminPagination' )
                ? \expAdminPagination::page( $layouts, $pageOffset, $pageLimit )
                : $layouts;
        // the history view of explayouts 1.6
        $tpl->setVariable( 'has_history', class_exists( 'expLayoutsHistory' ) );
        $tpl->setVariable( 'layouts', $layouts );
        $tpl->setVariable( 'page_count', $pageCount );
        $tpl->setVariable( 'limit', $pageLimit );
        $tpl->setVariable( 'view_parameters', array( 'offset' => $pageOffset ) );
        $tpl->setVariable( 'mappings_count', $mappingsCount );
        $tpl->setVariable( 'message', $message );
        $tpl->setVariable( 'error', $error );
        $tpl->setVariable( 'layout_type_icons', $layoutTypeIcons );


        $Result = array();
        $Result['content'] = $tpl->fetch( 'design:explayouts_ui/layout_list.tpl' );
        $Result['left_menu'] = 'design:parts/explayouts_ui/menu.tpl';
        $Result['path'] = array( array( 'url' => false,
                                        'text' => \ezpI18n::tr( 'explayouts_ui/layout', 'Layouts' ) ) );
        return $this->viewResult( isset( $Result ) ? $Result : null,  $Result );

        return $this->viewResult( isset( $Result ) ? $Result : null, null );
    }
}

}
