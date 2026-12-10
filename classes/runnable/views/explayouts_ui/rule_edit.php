<?php
/**
 * The code of extension/explayouts_ui/modules/explayouts_ui/rule_edit.php, moved into a class (#207 stage 1). The file extension/explayouts_ui/modules/explayouts_ui/rule_edit.php is one call to it.
 * Guide: doc/bc/6.0/cli_cronjob_view_abstractions.md
 */

namespace Exponential\View\Extension\ExplayoutsUi\ExplayoutsUi
{

class RuleEdit extends \Exponential\Runnable\ModuleView
{
    public function run( array $scope )
    {
        // the including function's variables ($Params, $Module, $cli, ...)
        foreach ( array_keys( $scope ) as $__name )
            if ( $__name !== 'this' && $__name !== 'scope' )
                ${$__name} = &$scope[$__name];
        unset( $__name );

        require_once( 'extension/explayouts_core/classes/explayoutscoreruleservice.php' );
        \eZDebug::updateSettings( array( 'debug-enabled' => false ) );
        $http = \eZHTTPTool::instance();
        $module = $Params['Module'];

        // rules belong to no single layout language: an edit right limited by language does not reach this view
        if ( !\expLayoutsLanguageAccess::canEdit( 'explayouts_ui', null ) )
        {
            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel' ) );
        }

        require_once( 'extension/explayouts_ui/classes/explayoutsuiruleinput.php' );
        $ruleService = new \expLayoutsCoreRuleService();

        $ruleId = isset( $Params['RuleID'] ) ? (int)$Params['RuleID'] : 0;
        if ( $ruleId > 0 )
            $rule = $ruleService->load( $ruleId );
        else
            $rule = $ruleService->create( 0, 0, 0 );

        if ( !$rule )
            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_FOUND, 'kernel' ) );

        $message = '';
        $error = '';
        $prefillTargets = array();

        if ( $ruleId === 0 && isset( $_GET['TargetType'] ) && isset( $_GET['TargetValue'] ) )
        {
            $types = (array)$_GET['TargetType'];
            $values = (array)$_GET['TargetValue'];
            for ( $i = 0; $i < count( $types ); $i++ )
            {
                $type = trim( $types[$i] );
                $value = isset( $values[$i] ) ? trim( $values[$i] ) : '';
                if ( $type === '' ) continue;
                $prefillTargets[] = array( 'target_type' => $type, 'target_value' => $value );
            }
        }

        if ( $http->hasPostVariable( 'SaveRule' ) )
        {
            $layoutId = (int)$http->postVariable( 'LayoutID' );
            $priority = (int)$http->postVariable( 'Priority' );
            $enabled = $http->hasPostVariable( 'Enabled' ) ? 1 : 0;

            $rule = $ruleService->update( (int)$rule->attribute( 'id' ), array(
                'layout_id' => $layoutId,
                'priority' => $priority,
                'enabled' => $enabled,
            ) );

            // only the types the resolver knows are saved; the rest is reported
            $rejected = array();
            $targets = \expLayoutsUiRuleInput::targets( $http->hasPostVariable( 'TargetType' ) ? $http->postVariable( 'TargetType' ) : array(),
                                                         $http->hasPostVariable( 'TargetValue' ) ? $http->postVariable( 'TargetValue' ) : array(), $rejected );
            $ruleService->setTargets( (int)$rule->attribute( 'id' ), $targets );
            $conditions = \expLayoutsUiRuleInput::conditions( $http->hasPostVariable( 'ConditionType' ) ? $http->postVariable( 'ConditionType' ) : array(),
                                                               $http->hasPostVariable( 'ConditionValue' ) ? $http->postVariable( 'ConditionValue' ) : array(), $rejected );
            $ruleService->setConditions( (int)$rule->attribute( 'id' ), $conditions );
            $error = \expLayoutsUiRuleInput::rejectedMessage( $rejected );

            $message = \ezpI18n::tr( 'design/admin/explayouts_ui/rule_edit', 'Rule saved.' );
        }

        $layouts = \expLayoutsLayout::fetchList();
        $targets = ( $ruleId === 0 && !empty( $prefillTargets ) ) ? $prefillTargets : $rule->targets();
        $conditions = $rule->conditions();

        $tpl = \eZTemplate::factory();
        $tpl->setVariable( 'rule', $rule );
        $tpl->setVariable( 'layouts', $layouts );
        $tpl->setVariable( 'targets', $targets );
        $tpl->setVariable( 'conditions', $conditions );
        $tpl->setVariable( 'message', $message );
        $tpl->setVariable( 'error', $error );

        $Result = array();
        $Result['content'] = $tpl->fetch( 'design:explayouts_ui/rule_edit.tpl' );
        $Result['left_menu'] = 'design:parts/explayouts_ui/menu.tpl';
        $Result['path'] = array( array( 'url' => 'explayouts_ui/dashboard', 'text' => \ezpI18n::tr( 'explayouts_ui/layout', 'Layouts' ) ),
                                 array( 'url' => false,
                                        'text' => ( $ruleId > 0 ? \ezpI18n::tr( 'explayouts_ui/rule', 'Edit Rule' ) : \ezpI18n::tr( 'explayouts_ui/rule', 'New Rule' ) ) ) );
        return $this->viewResult( isset( $Result ) ? $Result : null,  $Result );

        return $this->viewResult( isset( $Result ) ? $Result : null, null );
    }
}

}
