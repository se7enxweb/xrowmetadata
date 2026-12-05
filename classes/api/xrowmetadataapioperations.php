<?php
/**
 * The feature set meta (doc/meta-api.md) of the Exponential API contract: the meta data of a page, as the site's head
 * shows it, for headless front ends.
 *
 *   GET /api/content/v1/meta/pages/{nodeId}   metaPage   title, description, keywords, canonical address, the Open
 *                                                        Graph / Twitter card values (xrowMetadataShare), the license
 *
 * The values come from the code the templates use: the xrowmetadata field of the object (or the class default), and
 * xrowMetadataShare::forNode() with the [ShareSettings] of xrowmetadata.ini for the share card. A node the requester may
 * not read answers 404 like an unknown one. Public: what the page shows anybody who may read it.
 *
 * Only on an Exponential kernel with the operation catalogue (the interface expApiOperationProvider, 6.0.15 and
 * later); elsewhere this file defines nothing. Registered by settings/rest.ini.append.php, off until a siteaccess
 * switches the set on (rest.ini [ApiOperationSettings] EnabledSetList[]=meta).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package xrowmetadata
 */

if ( interface_exists( 'expApiOperationProvider' ) )
{

class xrowMetaDataApiOperations implements expApiOperationProvider
{
    public function set()
    {
        return 'meta';
    }

    public function description()
    {
        return 'The meta data of a page: title, description, keywords, canonical address, share card, license.';
    }

    public function version()
    {
        return '1';
    }

    public function isAvailable()
    {
        return class_exists( 'xrowMetaDataFunctions' ) && class_exists( 'xrowMetadataShare' );
    }

    public function schemas()
    {
        $string = array( 'type' => 'string' );
        $nullable = array( 'type' => array( 'string', 'null' ) );
        return array(
            'MetaImage' => array( 'type' => 'object', 'required' => array( 'url', 'width', 'height', 'type', 'alt' ),
                                  'properties' => array( 'url' => $string, 'width' => array( 'type' => 'integer' ), 'height' => array( 'type' => 'integer' ),
                                                         'type' => $string, 'alt' => $string ) ),
            'MetaShare' => array( 'type' => 'object', 'required' => array( 'title', 'description', 'image', 'type', 'url', 'siteName', 'locale', 'card' ),
                                  'description' => 'The Open Graph and Twitter card values.',
                                  'properties' => array( 'title' => $string, 'description' => $string,
                                                         'image' => array( 'oneOf' => array( array( '$ref' => '#/components/schemas/MetaImage' ), array( 'type' => 'null' ) ) ),
                                                         'type' => array( 'type' => 'string', 'description' => 'og:type: article or website.' ),
                                                         'url' => $string, 'siteName' => $string, 'locale' => $string,
                                                         'card' => array( 'type' => 'string', 'description' => 'twitter:card.' ) ) ),
            'MetaLicense' => array( 'type' => 'object', 'required' => array( 'id', 'name', 'url', 'source' ),
                                    'properties' => array( 'id' => $string, 'name' => $string, 'url' => $nullable,
                                                           'source' => array( 'type' => 'string', 'description' => 'object, class or installation.' ) ) ),
            'MetaPage' => array( 'type' => 'object', 'required' => array( 'nodeId', 'title', 'description', 'keywords', 'canonicalUrl', 'share', 'license' ),
                                 'properties' => array( 'nodeId' => array( 'type' => 'integer' ),
                                                        'title' => array( 'type' => 'string', 'description' => 'The meta title (the node name when the field has none).' ),
                                                        'description' => $string,
                                                        'keywords' => array( 'type' => 'array', 'items' => $string ),
                                                        'canonicalUrl' => array( 'type' => 'string', 'description' => 'The canonical address (the field\'s, else the node\'s).' ),
                                                        'share' => array( '$ref' => '#/components/schemas/MetaShare' ),
                                                        'license' => array( 'oneOf' => array( array( '$ref' => '#/components/schemas/MetaLicense' ), array( 'type' => 'null' ) ) ) ) ),
        );
    }

    public function operations()
    {
        return array(
            array( 'id' => 'meta.page', 'http' => array( 'GET', '/pages/{nodeId}' ), 'summary' => 'The meta data of a page, as its head shows it.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'nodeId' ),
                                     'properties' => array( 'nodeId' => array( 'type' => 'integer', 'minimum' => 1 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/MetaPage' ), 'policy' => 'public', 'handler' => array( __CLASS__, 'page' ) ),
        );
    }

    // ------------------------------------------------------------------ pure

    /**
     * The answer from the field's values and the share card (pure).
     *
     * @param int $nodeId
     * @param string $name the node's name
     * @param array $meta title, description, keywords, canonical_url (of the field; empty when none)
     * @param array $share of xrowMetadataShareResolver::resolve()
     * @param array|false $license of the field's license_effective
     * @return array
     */
    public static function shape( $nodeId, $name, array $meta, array $share, $license )
    {
        $text = function ( $v ) { return trim( html_entity_decode( strip_tags( (string)$v ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ); };
        $keywords = array();
        foreach ( (array)( $meta['keywords'] ?? array() ) as $keyword )
            if ( trim( (string)$keyword ) !== '' )
                $keywords[] = trim( (string)$keyword );
        $image = isset( $share['image'] ) && is_array( $share['image'] ) && !empty( $share['image']['url'] )
               ? array( 'url' => (string)$share['image']['url'], 'width' => (int)( $share['image']['width'] ?? 0 ), 'height' => (int)( $share['image']['height'] ?? 0 ),
                        'type' => (string)( $share['image']['type'] ?? '' ), 'alt' => (string)( $share['image']['alt'] ?? '' ) ) : null;
        $title = $text( $meta['title'] ?? '' );
        return array(
            'nodeId' => (int)$nodeId,
            'title' => $title !== '' ? $title : $text( $name ),
            'description' => $text( $meta['description'] ?? '' ),
            'keywords' => $keywords,
            'canonicalUrl' => (string)( $share['url'] ?? '' ),
            'share' => array( 'title' => (string)( $share['title'] ?? '' ), 'description' => (string)( $share['description'] ?? '' ), 'image' => $image,
                              'type' => (string)( $share['type'] ?? 'website' ), 'url' => (string)( $share['url'] ?? '' ), 'siteName' => (string)( $share['site_name'] ?? '' ),
                              'locale' => (string)( $share['locale'] ?? '' ), 'card' => (string)( $share['card'] ?? '' ) ),
            'license' => is_array( $license ) && isset( $license['id'] )
                       ? array( 'id' => (string)$license['id'], 'name' => (string)( $license['name'] ?? $license['id'] ),
                                'url' => isset( $license['url'] ) && $license['url'] !== '' ? (string)$license['url'] : null,
                                'source' => (string)( $license['source'] ?? 'object' ) ) : null,
        );
    }

    // ------------------------------------------------------------------ handler

    public static function page( array $input, expApiOperationCall $call )
    {
        $node = eZContentObjectTreeNode::fetch( (int)$input['nodeId'] );
        if ( !$node instanceof eZContentObjectTreeNode || !$node->canRead() )
            throw new expApiProblem( 404, 'There is no page ' . (int)$input['nodeId'] . ' you may read.' );
        $object = $node->attribute( 'object' );
        $meta = $object instanceof eZContentObject ? xrowMetaDataFunctions::fetchByObject( $object ) : false;
        $values = array( 'title' => '', 'description' => '', 'keywords' => array(), 'canonical_url' => '' );
        $license = false;
        if ( $meta instanceof xrowMetaData )
        {
            $values = array( 'title' => (string)$meta->title, 'description' => (string)$meta->description, 'keywords' => (array)$meta->keywords,
                             'canonical_url' => (string)$meta->canonical_url );
            $license = $meta->attribute( 'license_effective' );
        }
        $call->addTags( array( 'n' . (int)$node->attribute( 'node_id' ), 'o' . (int)$node->attribute( 'contentobject_id' ) ) );
        return self::shape( $node->attribute( 'node_id' ), $node->attribute( 'name' ), $values, xrowMetadataShare::forNode( $node ), $license );
    }
}

}

?>
