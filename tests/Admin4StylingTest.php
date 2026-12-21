<?php
/**
 * The admin4 templates and stylesheets of explayouts_ui follow the administration's styling rules
 * (doc/bc/6.0/admin4-styling.md in Exponential): no inline CSS in a template, no version query on an asset link,
 * and stylesheets that take their colours from admin4's --a4-* tokens, without local aliases or hard-coded colours.
 *
 * @license GPL-2.0-or-later
 */
use PHPUnit\Framework\TestCase;

class Admin4StylingTest extends TestCase
{
    protected static function files( $dir, $suffix )
    {
        $files = array();
        $it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( dirname( __DIR__ ) . '/design/admin4/' . $dir, FilesystemIterator::SKIP_DOTS ) );
        foreach ( $it as $file )
            if ( substr( $file->getFilename(), -strlen( $suffix ) ) === $suffix )
                $files[] = $file->getPathname();
        sort( $files );
        return $files;
    }

    public function testTemplatesCarryNoInlineCss()
    {
        $templates = self::files( 'templates', '.tpl' );
        $this->assertNotEmpty( $templates );
        foreach ( $templates as $file )
        {
            $tpl = file_get_contents( $file );
            $this->assertDoesNotMatchRegularExpression( '/<style[\s>]/i', $tpl, basename( $file ) . ' has a <style> block' );
            $this->assertDoesNotMatchRegularExpression( '/\sstyle\s*=\s*["\'{]/i', $tpl, basename( $file ) . ' has a style attribute' );
            $this->assertDoesNotMatchRegularExpression( '/\.(css|js)\?v=/i', $tpl, basename( $file ) . ' adds a version query to an asset' );
        }
    }

    public function testStylesheetsUseTheTokensOnly()
    {
        $sheets = self::files( 'stylesheets', '.css' );
        $this->assertNotEmpty( $sheets );
        foreach ( $sheets as $file )
        {
            $css = preg_replace( '#/\*.*?\*/#s', '', file_get_contents( $file ) );
            $this->assertDoesNotMatchRegularExpression( '/^\s*--(?!a4-)[\w-]+\s*:/m', $css, basename( $file ) . ' defines a local custom property' );
            // colours only through var(): what is left once every var(...) is removed must hold none
            $bare = preg_replace( '/var\([^()]*(\([^()]*\))?[^()]*\)/', '', $css );
            $this->assertDoesNotMatchRegularExpression( '/#[0-9a-f]{3,8}\b|rgba?\(/i', $bare, basename( $file ) . ' hard-codes a colour' );
        }
    }

    const CLASSIC_SHEET = 'design/admin/stylesheets/explayouts_ui_admin.css';

    // a hex colour, not an id selector such as #add-new-button
    const COLOUR = '/#[0-9a-f]{3,8}\b(?!-)|\b(?:rgba?|hsla?)\([^)]*\)|(?<![-\w])(?:white|black)(?![-\w])/i';

    private static function palette()
    {
        $data = json_decode( file_get_contents( __DIR__ . '/fixtures/tailwind-palette.json' ), true );
        $palette = array( '#ffffff', '#000000', '#f15a28' );
        foreach ( $data['colors'] as $steps )
            foreach ( $steps as $hex )
                $palette[] = strtolower( $hex );
        return $palette;
    }

    private static function normal( $hex )
    {
        $hex = strtolower( $hex );
        return strlen( $hex ) === 4 ? '#' . $hex[1] . $hex[1] . $hex[2] . $hex[2] . $hex[3] . $hex[3] : $hex;
    }

    private static function classicCss()
    {
        $file = dirname( __DIR__ ) . '/' . self::CLASSIC_SHEET;
        self::assertFileExists( $file );
        return preg_replace( '#/\*.*?\*/#s', '', file_get_contents( $file ) );
    }

    public function testPaletteCopyIsComplete()
    {
        $this->assertCount( 3 + 242, self::palette() );
    }

    /**
     * The stylesheet admin4 loads from design/admin: no bare colour, every var() fallback a palette colour (the light
     * value of its token), every own custom property a palette colour with a dark value.
     */
    public function testClassicStylesheetTakesPaletteColoursOnly()
    {
        $palette = self::palette();
        $css = self::classicCss();
        $this->assertNotSame( '', trim( $css ) );

        $own = preg_replace( '/--(?!a4-)[\w-]+\s*:[^;}]*[;}]?/', '', $css );
        $bare = preg_replace( '/var\((?:[^()]|\((?:[^()]|\([^()]*\))*\))*\)/', '', $own );
        $this->assertDoesNotMatchRegularExpression( self::COLOUR, $bare, self::CLASSIC_SHEET . ' has a bare colour' );

        preg_match_all( '/var\(\s*--[\w-]+\s*,((?:[^()]|\((?:[^()]|\([^()]*\))*\))*)\)/', $css, $m );
        foreach ( $m[1] as $fallback )
        {
            $this->assertDoesNotMatchRegularExpression( '/\b(?:rgba?|hsla?)\(/i', $fallback, "fallback $fallback" );
            preg_match_all( self::COLOUR, $fallback, $colours );
            foreach ( $colours[0] as $colour )
                $this->assertContains( self::normal( $colour ), $palette, "fallback $colour is not a palette colour" );
        }

        preg_match_all( '/(--(?!a4-)[\w-]+)\s*:([^;}]*)/', $css, $defs, PREG_SET_ORDER );
        $dark = '';
        if ( preg_match_all( '/html\[data-a4-theme="dark"\][^{]*\{([^}]*)\}/', $css, $blocks ) )
            $dark = implode( "\n", $blocks[1] );
        foreach ( $defs as $def )
        {
            preg_match_all( self::COLOUR, $def[2], $colours );
            foreach ( $colours[0] as $colour )
                $this->assertContains( self::normal( $colour ), $palette, "{$def[1]} is not a palette colour" );
            $this->assertMatchesRegularExpression( '/' . preg_quote( $def[1], '/' ) . '\s*:/', $dark, "{$def[1]} has no dark value" );
        }
    }

    /**
     * adminui's style.css (exp_adminui) hides #rules until the layouts UI script shows it; the admin4 mapping list, which
     * adminui uses, has no such script, so its stylesheet must show it again (pull request #20), as design/admin's does.
     */
    public function testTheMappingListIsShownWhereAdminUiHidesIt()
    {
        $css = preg_replace( '#/\*.*?\*/#s', '', file_get_contents( dirname( __DIR__ ) . '/design/admin4/stylesheets/explayouts_ui_admin4.css' ) );
        $this->assertMatchesRegularExpression( '/\.explayouts-a4\s+#rules\s*\{[^}]*visibility\s*:\s*visible/', $css );
        $tpl = file_get_contents( dirname( __DIR__ ) . '/design/admin4/templates/explayouts_ui/rule_list.tpl' );
        $this->assertStringContainsString( 'explayouts-a4', $tpl );
        $this->assertStringContainsString( 'id="rules"', $tpl );
        $this->assertStringContainsString( "ezcss_require( 'explayouts_ui_admin4.css' )", $tpl );
    }
}
