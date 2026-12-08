<?php
/**
 * The state of the metadata field's edit form (content/datatype/edit/xrowmetadata.tpl and xrowmetadata/license_edit.tpl,
 * with xrowmetadata/license_picker.tpl), for clients that draw the edit form themselves: the kernel's API operation
 * editorial.drafts.form answers it as the field's "state" (the interface expApiFormFieldState, Exponential 6.0.15 and
 * later; xrowMetaDataType implements it there).
 *
 * Everything the templates read, under the names a JSON client expects:
 *   title, description, keywords, sitemapUse, change, priority, canonicalUrl, ogImageAlt, ogImageType  the stored values
 *   settings      xrowmetadata.ini [EditorInputSettings]: maxTitle, maxDescription, hideKeywords
 *   ogImage       allowed (the object may choose its own), ownId, source (object|class|''), shown (the picture shown) or null
 *   license       null when licenses are off; else enabled, allowed, selected, holder, year, customUrl, customTerms,
 *                 inherited, effective, info (catalogue entries or null), shown (the one the terms summary shows),
 *                 hasRetired, currentYear and choices (the picker's option groups)
 *
 * No secret: the field holds page meta data only.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package xrowmetadata
 */

class xrowMetaDataFormFieldState
{
    /**
     * @return array
     */
    static function state( eZContentObjectAttribute $attribute )
    {
        $meta = $attribute->content();
        if ( !$meta instanceof xrowMetaData )
        {
            $meta = new xrowMetaData();
        }
        return self::fromMetaData( $meta );
    }

    /**
     * The state of $meta (the field's content, resolved against its class by xrowMetaDataType::fetchMetaData()).
     *
     * @return array
     */
    static function fromMetaData( xrowMetaData $meta )
    {
        $ini = eZINI::instance( 'xrowmetadata.ini' );
        $setting = function ( $name, $default ) use ( $ini )
        {
            return $ini->hasVariable( 'EditorInputSettings', $name ) ? (string) $ini->variable( 'EditorInputSettings', $name ) : $default;
        };
        $keywords = array_values( array_map( 'strval', is_array( $meta->keywords ) ? $meta->keywords : array() ) );
        $priority = $meta->attribute( 'priority' );
        return array(
            'title' => (string) $meta->title,
            'description' => (string) $meta->description,
            'keywords' => $keywords,
            'sitemapUse' => (string) $meta->sitemap_use,
            'change' => (string) $meta->attribute( 'change' ),
            'priority' => $priority === null ? '' : (string) $priority,
            'canonicalUrl' => (string) $meta->canonical_url,
            'ogImageAlt' => (string) $meta->og_image_alt,
            'ogImageType' => (string) $meta->og_image_type,
            'settings' => array( 'maxTitle' => $setting( 'MaxTitle', '' ),
                                 'maxDescription' => $setting( 'MaxDescription', '' ),
                                 'hideKeywords' => $setting( 'HideKeywords', 'disabled' ) === 'enabled' ),
            'ogImage' => self::ogImage( $meta ),
            'license' => self::license( $meta ),
        );
    }

    /**
     * @return array
     */
    static function ogImage( xrowMetaData $meta )
    {
        $info = $meta->attribute( 'og_image_info' );
        $shown = null;
        if ( is_array( $info ) )
        {
            $shown = array();
            foreach ( array( 'objectId' => 'object_id', 'name' => 'name', 'alt' => 'alt', 'width' => 'width', 'height' => 'height',
                             'thumbnailUrl' => 'thumbnail_url', 'thumbnailWidth' => 'thumbnail_width', 'thumbnailHeight' => 'thumbnail_height' ) as $key => $name )
            {
                $shown[$key] = isset( $info[$name] ) ? ( $key === 'objectId' ? (int) $info[$name] : (string) $info[$name] ) : '';
            }
        }
        return array( 'allowed' => (bool) $meta->attribute( 'og_image_allowed' ),
                      'ownId' => (int) $meta->storedOgImage(),
                      'source' => (string) $meta->attribute( 'og_image_source' ),
                      'shown' => $shown );
    }

    /**
     * @return array|null
     */
    static function license( xrowMetaData $meta )
    {
        if ( !class_exists( 'xrowMetaDataLicensePicker' ) || !xrowMetaDataLicensePicker::enabled() )
        {
            return null;
        }
        $selected = (string) $meta->license;
        $info = self::entry( $meta->attribute( 'license_info' ) );
        $inherited = self::entry( $meta->attribute( 'license_inherited' ) );
        $choices = array();
        $hasRetired = false;
        foreach ( (array) $meta->attribute( 'license_choices' ) as $group )
        {
            $options = array();
            foreach ( isset( $group['options'] ) ? (array) $group['options'] : array() as $option )
            {
                $options[] = array( 'id' => (string) $option['id'],
                                    'label' => (string) $option['label'],
                                    'groupCodes' => isset( $option['group_codes'] ) ? (string) $option['group_codes'] : '',
                                    'termsCode' => isset( $option['terms_code'] ) ? (string) $option['terms_code'] : '',
                                    'urlShort' => isset( $option['url_short'] ) ? (string) $option['url_short'] : '',
                                    'retired' => !empty( $option['retired'] ),
                                    'custom' => !empty( $option['custom'] ) );
                $hasRetired = $hasRetired || !empty( $option['retired'] );
            }
            $choices[] = array( 'key' => (string) $group['key'], 'label' => (string) $group['label'], 'options' => $options );
        }
        return array( 'enabled' => true,
                      'allowed' => (bool) $meta->license_allowed,
                      'selected' => $selected,
                      'holder' => (string) $meta->license_holder,
                      'year' => (string) $meta->license_year,
                      'customUrl' => (string) $meta->license_custom_url,
                      'customTerms' => (string) $meta->license_custom_terms,
                      'info' => $info,
                      'inherited' => $inherited,
                      'effective' => self::entry( $meta->attribute( 'license_effective' ) ),
                      'shown' => $info ? $info : $inherited,
                      'hasRetired' => $hasRetired,
                      'currentYear' => date( 'Y' ),
                      'choices' => $choices );
    }

    /**
     * A catalogue entry (xrowMetaDataLicensePicker::decorate(), with 'source' where the license comes from), or null.
     *
     * @return array|null
     */
    static function entry( $entry )
    {
        if ( !is_array( $entry ) || !isset( $entry['id'] ) )
        {
            return null;
        }
        $terms = array();
        foreach ( isset( $entry['terms_list'] ) ? (array) $entry['terms_list'] : array() as $term )
        {
            $terms[] = array( 'key' => (string) $term['key'], 'label' => (string) $term['label'], 'value' => (string) $term['value'] );
        }
        return array( 'id' => (string) $entry['id'],
                      'name' => isset( $entry['name'] ) ? (string) $entry['name'] : (string) $entry['id'],
                      'url' => isset( $entry['url'] ) ? (string) $entry['url'] : '',
                      'termsCode' => isset( $entry['terms_code'] ) ? (string) $entry['terms_code'] : '',
                      'source' => isset( $entry['source'] ) ? (string) $entry['source'] : '',
                      'termsList' => $terms );
    }
}
