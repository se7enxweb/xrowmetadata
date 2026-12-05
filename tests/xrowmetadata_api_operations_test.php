<?php
/**
 * The feature set meta (classes/api/xrowmetadataapioperations.php): one public operation meta.page, its schemas all
 * Meta*, and the answer made from the field's values and the share card: tags taken out of title and description, the
 * node name when the field has no title, empty keywords dropped, a share image only with an address, the license with
 * its source. Runs without the kernel: the interface is stood in for when it is missing.
 *
 *   php extension/xrowmetadata/tests/xrowmetadata_api_operations_test.php
 *
 * Prints PASS/FAIL per check; the exit code is 1 on a failure.
 *
 * @license GNU General Public License v2.0 (or any later version)
 */

if ( !interface_exists( 'expApiOperationProvider' ) )
{
    interface expApiOperationProvider
    {
    }
}
require_once dirname( __DIR__ ) . '/classes/api/xrowmetadataapioperations.php';

$failures = 0;
function metaCheck( $ok, $message )
{
    global $failures;
    echo ( $ok ? 'PASS' : 'FAIL' ), ": $message\n";
    if ( !$ok )
        $failures++;
}

$provider = new xrowMetaDataApiOperations();
$operations = $provider->operations();
metaCheck( $provider->set() === 'meta', 'the set is meta' );
metaCheck( array_column( $operations, 'id' ) === array( 'meta.page' ) && $operations[0]['policy'] === 'public' && $operations[0]['http'] === array( 'GET', '/pages/{nodeId}' ),
           'one public operation meta.page on GET /pages/{nodeId}' );
$schemas = $provider->schemas();
$prefixed = true;
foreach ( array_keys( $schemas ) as $name )
    $prefixed = $prefixed && strpos( $name, 'Meta' ) === 0;
metaCheck( $prefixed, 'every schema is named Meta*' );
preg_match_all( '~#/components/schemas/([A-Za-z]+)~', json_encode( array( $schemas, $operations ) ), $refs );
metaCheck( !array_diff( array_unique( $refs[1] ), array_keys( $schemas ) ), 'every $ref names a schema of the set' );

$share = array( 'title' => 'Share title', 'description' => 'Share text', 'image' => array( 'url' => 'https://www.example.com/og.jpg', 'width' => 1200, 'height' => 630, 'type' => 'image/jpeg', 'alt' => 'A lamp' ),
                'type' => 'article', 'url' => 'https://www.example.com/lamp', 'site_name' => 'Example', 'locale' => 'en_US', 'card' => 'summary_large_image' );
$page = xrowMetaDataApiOperations::shape( 57, 'Lamp', array( 'title' => '<b>Lamp</b> &amp; light', 'description' => ' Warm <i>light</i> ', 'keywords' => array( 'lamp', ' ', 'light' ) ),
                                          $share, array( 'id' => 'cc-by-4.0', 'name' => 'CC BY 4.0', 'url' => 'https://creativecommons.org/licenses/by/4.0/', 'source' => 'class' ) );
metaCheck( $page['title'] === 'Lamp & light' && $page['description'] === 'Warm light', 'tags and entities out of title and description' );
metaCheck( $page['keywords'] === array( 'lamp', 'light' ), 'empty keywords dropped' );
metaCheck( $page['canonicalUrl'] === 'https://www.example.com/lamp' && $page['share']['siteName'] === 'Example' && $page['share']['image']['width'] === 1200, 'the share card' );
metaCheck( $page['license'] === array( 'id' => 'cc-by-4.0', 'name' => 'CC BY 4.0', 'url' => 'https://creativecommons.org/licenses/by/4.0/', 'source' => 'class' ), 'the license with its source' );
$bare = xrowMetaDataApiOperations::shape( 2, 'Home', array(), array( 'image' => array( 'url' => '' ) ), false );
metaCheck( $bare['title'] === 'Home' && $bare['share']['image'] === null && $bare['license'] === null && $bare['keywords'] === array(), 'without a field: the node name, no image, no license' );

echo $failures ? "FAILED: $failures\n" : "ALL PASSED\n";
exit( $failures ? 1 : 0 );
