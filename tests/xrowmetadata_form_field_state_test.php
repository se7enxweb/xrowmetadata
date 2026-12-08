<?php
/**
 * The edit form's state of the metadata field (classes/xrowmetadataformfieldstate.php), as the kernel's API operation
 * editorial.drafts.form answers it for clients that draw the form themselves (expApiFormFieldState). Nothing is
 * written: the field values are xrowMetaData structs made in memory.
 *
 *   php bin/php/ezexec.php extension/xrowmetadata/tests/xrowmetadata_form_field_state_test.php -s admin
 *
 *  XS-01 - a new field: empty texts, in the sitemap, changed daily, priority automatic
 *  XS-02 - stored values come through as the template shows them (keywords as a list, priority as text)
 *  XS-03 - the editor settings of xrowmetadata.ini (title and description lengths, keywords placement)
 *  XS-04 - the Open Graph image: allowed, the stored own id, no picture without an image
 *  XS-05 - the license: null when licenses are off; else the stored values, the inherited and shown entry, and the
 *          picker's option groups with the option keys the picker prints only
 *  XS-06 - the datatype answers the state, and implements expApiFormFieldState exactly when the kernel has it
 *  XS-08 - the scripts: the packed addresses ezscript() writes for xrowmetadata_edit.js (and the license picker)
 *  XS-07 - the state is JSON: it encodes without loss and holds no object
 *
 * Prints PASS/FAIL per check and a summary; the exit code is 1 on a failure.
 *
 * @license GNU General Public License v2.0 (or any later version)
 */

$failures = 0;
function xsCheck( $ok, $message )
{
    global $failures;
    echo ( $ok ? 'PASS' : 'FAIL' ), ": $message\n";
    if ( !$ok )
        $failures++;
}

$root = dirname( __DIR__ );
if ( !class_exists( 'xrowMetaDataFormFieldState', false ) )
{
    // From the clone (or before the autoload array is regenerated)
    require_once $root . '/classes/xrowmetadataformfieldstate.php';
}

// XS-01
$state = xrowMetaDataFormFieldState::fromMetaData( new xrowMetaData() );
xsCheck( $state['title'] === '' && $state['description'] === '' && $state['keywords'] === array() && $state['canonicalUrl'] === '',
         'XS-01 a new field has empty texts and no keywords' );
xsCheck( $state['sitemapUse'] === '1' && $state['change'] === 'daily' && $state['priority'] === '',
         'XS-01 a new field is in the sitemap, changed daily, priority automatic' );

// XS-02
$meta = new xrowMetaData( 'A <title>', array( 'one', 'two words' ), 'The description', '0.7', 'weekly', '0', 'https://example.com/page',
                          false, false, false, 'Alt text', 'image/png' );
$state = xrowMetaDataFormFieldState::fromMetaData( $meta );
xsCheck( $state['title'] === 'A <title>' && $state['description'] === 'The description', 'XS-02 title and description as stored (not escaped: the client escapes)' );
xsCheck( $state['keywords'] === array( 'one', 'two words' ), 'XS-02 keywords as a list' );
xsCheck( $state['sitemapUse'] === '0' && $state['change'] === 'weekly' && $state['priority'] === '0.7', 'XS-02 sitemap options as the selects compare them' );
xsCheck( $state['canonicalUrl'] === 'https://example.com/page' && $state['ogImageAlt'] === 'Alt text' && $state['ogImageType'] === 'image/png',
         'XS-02 canonical address and Open Graph alt and type' );

// XS-03
$ini = eZINI::instance( 'xrowmetadata.ini' );
xsCheck( $state['settings']['maxTitle'] === (string) $ini->variable( 'EditorInputSettings', 'MaxTitle' )
         && $state['settings']['maxDescription'] === (string) $ini->variable( 'EditorInputSettings', 'MaxDescription' ),
         'XS-03 title and description lengths from [EditorInputSettings]' );
xsCheck( $state['settings']['hideKeywords'] === ( $ini->variable( 'EditorInputSettings', 'HideKeywords' ) === 'enabled' ), 'XS-03 HideKeywords as a boolean' );

// XS-04
$og = $state['ogImage'];
xsCheck( $og['allowed'] === true && $og['ownId'] === 0 && $og['source'] === '' && $og['shown'] === null,
         'XS-04 no image: allowed, no own id, no source, no picture' );
$meta->og_image_own = '999999999';
$og = xrowMetaDataFormFieldState::ogImage( $meta );
xsCheck( $og['ownId'] === 999999999, 'XS-04 the stored own id is answered even when the object is gone (the template says so)' );

// XS-05
$license = $state['license'];
if ( !xrowMetaDataLicensePicker::enabled() )
{
    xsCheck( $license === null, 'XS-05 licenses off: no license state' );
}
else
{
    $meta = new xrowMetaData();
    $meta->setLicense( array( 'license' => 'CC-BY-4.0', 'license_holder' => 'Holder', 'license_year' => '2026' ) );
    $license = xrowMetaDataFormFieldState::license( $meta );
    xsCheck( $license['enabled'] === true && $license['allowed'] === true && $license['selected'] === 'CC-BY-4.0'
             && $license['holder'] === 'Holder' && $license['year'] === '2026', 'XS-05 the stored license values' );
    xsCheck( is_array( $license['info'] ) && $license['info']['id'] === 'CC-BY-4.0' && $license['shown'] === $license['info']
             && count( $license['info']['termsList'] ) === 4 && strlen( $license['info']['termsCode'] ) === 4,
             'XS-05 the chosen entry is shown, with its four terms' );
    xsCheck( $license['currentYear'] === date( 'Y' ), 'XS-05 the year placeholder' );
    $keys = array( 'id', 'label', 'groupCodes', 'termsCode', 'urlShort', 'retired', 'custom' );
    $count = 0;
    $shapeOk = count( $license['choices'] ) > 0;
    foreach ( $license['choices'] as $group )
    {
        $shapeOk = $shapeOk && array_keys( $group ) === array( 'key', 'label', 'options' );
        foreach ( $group['options'] as $option )
        {
            $shapeOk = $shapeOk && array_keys( $option ) === $keys;
            $count++;
        }
    }
    xsCheck( $shapeOk && $count > 0, "XS-05 the picker's option groups ($count options) carry the printed keys only" );
    $none = xrowMetaDataFormFieldState::license( new xrowMetaData() );
    xsCheck( $none['selected'] === '' && $none['info'] === null && $none['shown'] === $none['inherited'], 'XS-05 no choice: the inherited entry is shown' );
}
xsCheck( xrowMetaDataFormFieldState::entry( false ) === null && xrowMetaDataFormFieldState::entry( array( 'name' => 'x' ) ) === null,
         'XS-05 no entry: null' );

// XS-06
if ( !class_exists( 'xrowMetaDataType', false ) )
{
    require_once $root . '/datatypes/xrowmetadata/xrowmetadatatype.php';
}
$type = new xrowMetaDataType();
xsCheck( method_exists( $type, 'apiFormFieldState' ), 'XS-06 the datatype has apiFormFieldState()' );
xsCheck( interface_exists( 'expApiFormFieldState' ) ? $type instanceof expApiFormFieldState : get_parent_class( $type ) === 'eZDataType',
         'XS-06 it implements expApiFormFieldState on a kernel with it, and extends eZDataType directly without it' );

// XS-08
$scripts = $state['scripts'];
$expected = class_exists( 'ezjscPacker' ) ? array_values( (array) ezjscPacker::buildJavascriptFiles( array( 'xrowmetadata_edit.js' ), 2 ) ) : array();
xsCheck( $scripts['edit'] === $expected && ( !class_exists( 'ezjscPacker' ) || count( $scripts['edit'] ) === 1 ),
         'XS-08 the edit script as ezscript() writes it: ' . implode( ' ', $scripts['edit'] ) );
$tag = class_exists( 'ezjscPacker' ) ? (string) ezjscPacker::buildJavascriptTag( array( 'xrowmetadata_edit.js' ) ) : '';
xsCheck( $tag === '' || strpos( $tag, (string) reset( $scripts['edit'] ) ) !== false, 'XS-08 the same address as the script tag of the template' );
xsCheck( xrowMetaDataLicensePicker::enabled() ? count( $scripts['licensePicker'] ) === 1 : $scripts['licensePicker'] === array(), 'XS-08 the license picker script with licenses on only' );

// XS-07
$json = json_encode( $state );
xsCheck( $json !== false && json_decode( $json, true ) === $state, 'XS-07 the state encodes to JSON and back unchanged' );

echo $failures ? "FAIL: $failures check(s) failed\n" : "PASS: all checks passed\n";
exit( $failures ? 1 : 0 );
