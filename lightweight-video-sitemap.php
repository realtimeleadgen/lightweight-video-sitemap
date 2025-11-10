<?php
/**
 * Plugin Name: Lightweight Video Sitemap for WordPress
 * Plugin URI:  https://github.com/realtimeleadgen/lightweight-video-sitemap
 * Description: Generates a clean, dynamic video sitemap at /video-sitemap.xml for posts and pages that contain embedded or self-hosted videos. Zero bloat, no UI required.
 * Version:     1.1.0
 * Author:      Justin Hess - Real Time Lead Gen
 * Author URI:  https://www.realtimeleadgen.com/
 * License:     GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: lightweight-video-sitemap
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Register rewrite rule for video sitemap.
 */
function lvs_add_video_sitemap_rewrite() {
    add_rewrite_rule(
        '^video-sitemap\.xml$',
        'index.php?lvs_video_sitemap=1',
        'top'
    );
}
add_action( 'init', 'lvs_add_video_sitemap_rewrite' );

/**
 * Add custom query var.
 */
function lvs_add_query_var( $vars ) {
    $vars[] = 'lvs_video_sitemap';
    return $vars;
}
add_filter( 'query_vars', 'lvs_add_query_var' );

/**
 * Flush rewrite rules on activation.
 */
function lvs_activate() {
    lvs_add_video_sitemap_rewrite();
    flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'lvs_activate' );

/**
 * Flush rewrite rules on deactivation.
 */
function lvs_deactivate() {
    flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'lvs_deactivate' );

/**
 * Intercept /video-sitemap.xml and render XML.
 */
function lvs_template_redirect() {
    if ( get_query_var( 'lvs_video_sitemap' ) ) {
        lvs_render_video_sitemap();
        exit;
    }
}
add_action( 'template_redirect', 'lvs_template_redirect' );

/**
 * Get all published posts/pages (filterable).
 */
function lvs_get_candidate_posts() {
    $post_types = apply_filters( 'lvs_post_types', array( 'post', 'page' ) );

    if ( empty( $post_types ) || ! is_array( $post_types ) ) {
        return array();
    }

    $args = array(
        'post_type'      => $post_types,
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'ID',
        'order'          => 'DESC',
        'fields'         => 'all',
    );

    $posts = get_posts( $args );
    return $posts ? $posts : array();
}

/**
 * Extract video entries from a post.
 *
 * Each item:
 * [
 *   'content_loc' => video URL,
 *   'player_loc'  => player/embed URL,
 *   'thumb'       => thumbnail URL,
 * ]
 */
function lvs_extract_videos_from_post( $post ) {

    $raw_content      = $post->post_content;
    $rendered_content = apply_filters( 'the_content', $raw_content );
    $content          = $raw_content . "\n" . $rendered_content;

    $videos = array();

    // YouTube watch URLs.
    if ( preg_match_all( '~https?://(?:www\.)?youtube\.com/watch\?[^"\s<>]*v=([A-Za-z0-9_-]{5,})~i', $content, $matches, PREG_SET_ORDER ) ) {
        foreach ( $matches as $m ) {
            $id = sanitize_text_field( $m[1] );
            if ( $id ) {
                $videos[] = array(
                    'content_loc' => 'https://www.youtube.com/watch?v=' . $id,
                    'player_loc'  => 'https://www.youtube.com/embed/' . $id,
                    'thumb'       => 'https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg',
                );
            }
        }
    }

    // YouTube short URLs.
    if ( preg_match_all( '~https?://(?:www\.)?youtu\.be/([A-Za-z0-9_-]{5,})~i', $content, $matches, PREG_SET_ORDER ) ) {
        foreach ( $matches as $m ) {
            $id = sanitize_text_field( $m[1] );
            if ( $id ) {
                $videos[] = array(
                    'content_loc' => 'https://www.youtube.com/watch?v=' . $id,
                    'player_loc'  => 'https://www.youtube.com/embed/' . $id,
                    'thumb'       => 'https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg',
                );
            }
        }
    }

    // Iframes.
    if ( preg_match_all( '~<iframe[^>]+src=["\']([^"\']+)["\'][^>]*>~i', $content, $matches, PREG_SET_ORDER ) ) {
        foreach ( $matches as $m ) {
            $src = esc_url_raw( $m[1] );
            if ( ! $src ) {
                continue;
            }

            // YouTube iframe.
            if ( strpos( $src, 'youtube.com' ) !== false || strpos( $src, 'youtu.be' ) !== false ) {
                $id = '';
                if ( preg_match( '~/(embed)/([A-Za-z0-9_-]{5,})~i', $src, $m2 ) ) {
                    $id = $m2[2];
                } elseif ( preg_match( '~[?&]v=([A-Za-z0-9_-]{5,})~i', $src, $m2 ) ) {
                    $id = $m2[1];
                }
                if ( $id ) {
                    $id = sanitize_text_field( $id );
                    $videos[] = array(
                        'content_loc' => 'https://www.youtube.com/watch?v=' . $id,
                        'player_loc'  => 'https://www.youtube.com/embed/' . $id,
                        'thumb'       => 'https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg',
                    );
                }
            }
            // Vimeo iframe.
            elseif ( strpos( $src, 'vimeo.com' ) !== false && preg_match( '~vimeo\.com/(?:video/)?(\d+)~', $src, $vm ) ) {
                $id = preg_replace( '/\D/', '', $vm[1] );
                if ( $id ) {
                    $videos[] = array(
                        'content_loc' => 'https://vimeo.com/' . $id,
                        'player_loc'  => 'https://player.vimeo.com/video/' . $id,
                        'thumb'       => '',
                    );
                }
            }
            // Direct video file iframes.
            elseif ( preg_match( '~\.(mp4|webm|ogg)(\?|$)~i', $src ) ) {
                $videos[] = array(
                    'content_loc' => $src,
                    'player_loc'  => '',
                    'thumb'       => '',
                );
            }
        }
    }

    // HTML5 <video src="...">.
    if ( preg_match_all( '~<video[^>]+src=["\']([^"\']+)["\'][^>]*>~i', $content, $matches, PREG_SET_ORDER ) ) {
        foreach ( $matches as $m ) {
            $url = esc_url_raw( $m[1] );
            if ( $url ) {
                $videos[] = array(
                    'content_loc' => $url,
                    'player_loc'  => '',
                    'thumb'       => '',
                );
            }
        }
    }

    // <source> inside video tags.
    if ( preg_match_all( '~<source[^>]+src=["\']([^"\']+)["\'][^>]*>~i', $content, $matches, PREG_SET_ORDER ) ) {
        foreach ( $matches as $m ) {
            $url = esc_url_raw( $m[1] );
            if ( $url && preg_match( '~\.(mp4|webm|ogg)(\?|$)~i', $url ) ) {
                $videos[] = array(
                    'content_loc' => $url,
                    'player_loc'  => '',
                    'thumb'       => '',
                );
            }
        }
    }

    // Raw direct video URLs.
    if ( preg_match_all( '~https?://[^\s"\']+\.(mp4|webm|ogg)(\?|$)~i', $content, $matches, PREG_SET_ORDER ) ) {
        foreach ( $matches as $m ) {
            $url = esc_url_raw( $m[0] );
            if ( $url ) {
                $videos[] = array(
                    'content_loc' => $url,
                    'player_loc'  => '',
                    'thumb'       => '',
                );
            }
        }
    }

    // Allow custom integrations (shortcodes, custom fields, etc).
    $videos = apply_filters( 'lvs_videos_from_post', $videos, $post );

    // De-duplicate.
    $unique = array();
    $final  = array();

    foreach ( $videos as $v ) {
        $c   = isset( $v['content_loc'] ) ? (string) $v['content_loc'] : '';
        $p   = isset( $v['player_loc'] ) ? (string) $v['player_loc'] : '';
        $key = $c . '|' . $p;

        if ( $key === '|' || isset( $unique[ $key ] ) ) {
            continue;
        }

        $unique[ $key ] = true;
        $final[]        = $v;
    }

    return $final;
}

/**
 * Fallback thumbnail using featured image.
 */
function lvs_get_fallback_thumb( $post_id ) {
    $thumb = get_the_post_thumbnail_url( $post_id, 'full' );
    return $thumb ? $thumb : '';
}

/**
 * Normalize text for XML.
 */
function lvs_sanitize_text_for_xml( $text, $max_len = 0 ) {
    if ( function_exists( 'html_entity_decode' ) ) {
        $flags = ENT_QUOTES;
        if ( defined( 'ENT_HTML5' ) ) {
            $flags |= ENT_HTML5;
        }
        $text = html_entity_decode( $text, $flags, 'UTF-8' );
    }

    if ( function_exists( 'wp_strip_all_tags' ) ) {
        $text = wp_strip_all_tags( $text, true );
    } else {
        $text = strip_tags( $text );
    }

    $text = preg_replace( '/\s+/u', ' ', $text );
    $text = trim( $text );

    if ( $max_len > 0 ) {
        if ( function_exists( 'mb_strlen' ) && function_exists( 'mb_substr' ) ) {
            if ( mb_strlen( $text, 'UTF-8' ) > $max_len ) {
                $text = mb_substr( $text, 0, $max_len, 'UTF-8' );
            }
        } else {
            if ( strlen( $text ) > $max_len ) {
                $text = substr( $text, 0, $max_len );
            }
        }
    }

    return $text;
}

/**
 * Render Video Sitemap XML.
 */
function lvs_render_video_sitemap() {
    $posts = lvs_get_candidate_posts();

    header( 'Content-Type: application/xml; charset=UTF-8' );

    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:video="http://www.google.com/schemas/sitemap-video/1.1">
<?php
    if ( $posts ) :
        global $post;

        foreach ( $posts as $post ) :
            setup_postdata( $post );

            $videos = lvs_extract_videos_from_post( $post );
            if ( empty( $videos ) ) {
                continue;
            }

            $loc = get_permalink( $post );
            if ( ! $loc ) {
                continue;
            }

            $lastmod_gmt    = get_post_modified_time( 'c', true, $post );
            $fallback_thumb = lvs_get_fallback_thumb( $post->ID );

            $raw_title = get_the_title( $post );
            $raw_desc  = has_excerpt( $post )
                ? $post->post_excerpt
                : wp_trim_words( $post->post_content, 40, '…' );

            $title_base       = lvs_sanitize_text_for_xml( $raw_title, 255 );
            $description_base = lvs_sanitize_text_for_xml( $raw_desc, 2048 );

            foreach ( $videos as $video ) :
                $thumb = ! empty( $video['thumb'] ) ? $video['thumb'] : $fallback_thumb;
                if ( ! $thumb ) {
                    continue;
                }
                ?>
    <url>
        <loc><?php echo esc_url( $loc ); ?></loc>
        <?php if ( $lastmod_gmt ) : ?>
        <lastmod><?php echo esc_html( $lastmod_gmt ); ?></lastmod>
        <?php endif; ?>
        <video:video>
            <video:thumbnail_loc><?php echo esc_url( $thumb ); ?></video:thumbnail_loc>
            <video:title><?php echo esc_html( $title_base ); ?></video:title>
            <video:description><?php echo esc_html( $description_base ); ?></video:description>
            <?php if ( ! empty( $video['content_loc'] ) ) : ?>
            <video:content_loc><?php echo esc_url( $video['content_loc'] ); ?></video:content_loc>
            <?php endif; ?>
            <?php if ( ! empty( $video['player_loc'] ) ) : ?>
            <video:player_loc allow_embed="yes"><?php echo esc_url( $video['player_loc'] ); ?></video:player_loc>
            <?php endif; ?>
        </video:video>
    </url>
                <?php
            endforeach;
        endforeach;

        wp_reset_postdata();
    endif;
?>
</urlset>
<?php
}
