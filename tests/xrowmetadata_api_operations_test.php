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

// The stand-in is made with eval: declared in this file, the kernel's autoload generator would map the interface to
// this script, and a kernel without the operation catalogue would run it (and end the process) the first time code
// asks for the interface, PHPUnit runs of other extensions included.
if ( !interface_exists( 'expApiOperationProvider' ) )
    eval( 'interface expApiOperationProvider {}' );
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
$withCanonical = xrowMetaDataApiOperations::shape( 57, 'Lamp', array(), $share, false, 'https://www.example.com/products/lamp' );
metaCheck( $withCanonical['canonicalUrl'] === 'https://www.example.com/products/lamp' && $withCanonical['share']['url'] === 'https://www.example.com/lamp',
           'canonicalUrl and share.url (og:url) are separate values' );

// The canonical address comes from SiteURL like the head's <link rel="canonical">, never from the request host.
$_SERVER['HTTP_HOST'] = 'evil.example.net';
$_SERVER['SERVER_NAME'] = 'evil.example.net';
$_SERVER['HTTP_X_FORWARDED_HOST'] = 'evil.example.net';
metaCheck( xrowMetaDataApiOperations::canonicalUrl( '', 'products/lamp', 'www.example.com' ) === 'https://www.example.com/products/lamp',
           'a spoofed Host header does not change canonicalUrl' );
metaCheck( xrowMetaDataApiOperations::canonicalUrl( '', '', 'www.example.com' ) === 'https://www.example.com/', 'the front page: https://<SiteURL>/' );
metaCheck( xrowMetaDataApiOperations::canonicalUrl( '', '/products/lamp', 'https://www.example.com/' ) === 'https://www.example.com/products/lamp',
           'a scheme or a trailing slash in SiteURL is not doubled' );
metaCheck( xrowMetaDataApiOperations::canonicalUrl( 'https://brand.example.org/lamp', 'products/lamp', 'www.example.com' ) === 'https://brand.example.org/lamp',
           'the field\'s absolute canonical address wins, as in the head' );
metaCheck( xrowMetaDataApiOperations::canonicalUrl( 'javascript:alert(1)', 'products/lamp', 'www.example.com' ) === 'https://www.example.com/products/lamp',
           'a field value that is no http(s) address falls back to SiteURL' );
metaCheck( $bare['title'] === 'Home' && $bare['share']['image'] === null && $bare['license'] === null && $bare['keywords'] === array(), 'without a field: the node name, no image, no license' );

echo $failures ? "FAILED: $failures\n" : "ALL PASSED\n";
// The exit code only when this file is the script run, never when another script included it
if ( isset( $_SERVER['SCRIPT_FILENAME'] ) && realpath( $_SERVER['SCRIPT_FILENAME'] ) === __FILE__ )
    exit( $failures ? 1 : 0 );
