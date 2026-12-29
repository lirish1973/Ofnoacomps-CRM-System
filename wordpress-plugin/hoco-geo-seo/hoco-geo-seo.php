<?php
/**
 * Plugin Name:       HOCO Israel — GEO-SEO Optimizer
 * Plugin URI:        https://github.com/lirish1973/Ofnoacomps-CRM-System
 * Description:       מוסיף Organization Schema, Product Schema, תיקון Canonical, Security Headers ו-llms.txt לשיפור נראות ב-AI Search (ChatGPT, Perplexity, Google AIO).
 * Version:     1.0.7
 * Author:            Ofnoacomps
 * Author URI:        https://github.com/lirish1973
 * License:           MIT
 * Text Domain:       hoco-geo-seo
 * Requires at least: 5.8
 * Requires PHP:      7.4
 */

defined( 'ABSPATH' ) || exit;

define( 'HOCO_GEO_SEO_VERSION',     '1.0.7' );
define( 'HOCO_GEO_SEO_PLUGIN_DIR',  plugin_dir_path( __FILE__ ) );
define( 'HOCO_GEO_SEO_PLUGIN_URL',  plugin_dir_url( __FILE__ ) );
define( 'HOCO_GEO_SEO_PLUGIN_FILE', __FILE__ );

/* ────────────────────────────────────────────────────────────
 * Auto-Updater — same GitHub manifest as ofnoacomps-crm
 * ──────────────────────────────────────────────────────────── */
require_once HOCO_GEO_SEO_PLUGIN_DIR . 'includes/class-github-updater.php';

add_action( 'init', function () {
    new Hoco_GEO_GitHub_Updater(
        HOCO_GEO_SEO_PLUGIN_FILE,
        'hoco-geo-seo',
        HOCO_GEO_SEO_VERSION
    );
} );

/* ════════════════════════════════════════════════════════════
 * 1. ORGANIZATION SCHEMA — כל עמוד
 * ══════════════════════════════════════════════════════════ */
/**
 * האם SEO Content Agent כבר מדפיס את Organization ו-WebSite באתר.
 */
function hoco_geo_sca_schema_active() {
    return class_exists( 'SCA_Schema' ) && class_exists( 'SCA_Settings' ) && SCA_Settings::get( 'include_schema' );
}

add_action( 'wp_head', 'hoco_geo_organization_schema', 1 );
function hoco_geo_organization_schema() {
    $schema = [
        '@context'      => 'https://schema.org',
        '@type'         => 'Organization',
        '@id'           => home_url( '/#organization' ),
        'name'          => 'HOCO Israel',
        'alternateName' => 'הוקו ישראל',
        'description'   => 'HOCO Israel הינה היבואן הרשמי של מוצרי HOCO בישראל. אנו מספקים פתרונות איכותיים ללקוחות עסקיים ופרטיים: מטענים, רמקולים, טאבלטים, שעוני ילדים ואביזרי סלולר מובילים.',
        'url'           => home_url( '/' ),
        'logo'          => [
            '@type' => 'ImageObject',
            'url'   => home_url( '/wp-content/uploads/hoco-logo.png' ),
        ],
        'image'         => home_url( '/wp-content/uploads/hoco-logo.png' ),
        'email'         => 'info@hoco-israel.co.il',
        'address'       => [
            '@type'          => 'PostalAddress',
            'addressCountry' => 'IL',
            'addressLocality' => 'ישראל',
        ],
        'sameAs' => [
            'https://www.hoco.com',
            'https://www.facebook.com/hocoil',
            'https://www.instagram.com/hoco_israel',
        ],
        'foundingDate' => '2015',
        'knowsAbout'   => [
            'מטענים לסלולר',
            'רמקולים אלחוטיים',
            'אביזרי סמארטפון',
            'שעוני ילדים חכמים',
            'טאבלטים',
        ],
    ];

    // SEO Content Agent מדפיס ישות עם אותו @id. משלימים רק שדות שאין בה, בלי שם ותיאור מתחרים.
    if ( hoco_geo_sca_schema_active() ) {
        $schema = array_intersect_key( $schema, array_flip( [ '@context', '@type', '@id', 'alternateName', 'email', 'address', 'sameAs', 'foundingDate' ] ) );
    }

    echo "\n<!-- GEO-SEO v" . HOCO_GEO_SEO_VERSION . ": Organization Schema -->\n";
    echo '<script type="application/ld+json">' . "\n";
    echo wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT );
    echo "\n</script>\n";
}

/* ════════════════════════════════════════════════════════════
 * 2. WEBSITE SCHEMA + SearchAction
 * ══════════════════════════════════════════════════════════ */
add_action( 'wp_head', 'hoco_geo_website_schema', 2 );
function hoco_geo_website_schema() {
    if ( hoco_geo_sca_schema_active() ) {
        return;
    }
    $schema = [
        '@context'        => 'https://schema.org',
        '@type'           => 'WebSite',
        '@id'             => home_url( '/#website' ),
        'url'             => home_url( '/' ),
        'name'            => 'HOCO Israel',
        'description'     => 'יבואן רשמי מוצרי HOCO בישראל',
        'inLanguage'      => 'he-IL',
        'publisher'       => [ '@id' => home_url( '/#organization' ) ],
        'potentialAction' => [
            '@type'       => 'SearchAction',
            'target'      => [
                '@type'       => 'EntryPoint',
                'urlTemplate' => home_url( '/?s={search_term_string}' ),
            ],
            'query-input' => 'required name=search_term_string',
        ],
    ];
    echo "\n<!-- GEO-SEO: WebSite Schema -->\n";
    echo '<script type="application/ld+json">' . "\n";
    echo wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT );
    echo "\n</script>\n";
}

/* ════════════════════════════════════════════════════════════
 * 3. PRODUCT SCHEMA — עמוד מוצר בודד (WooCommerce)
 * ══════════════════════════════════════════════════════════ */
add_action( 'wp_head', 'hoco_geo_product_schema', 3 );
function hoco_geo_product_schema() {
    if ( ! is_product() || ! function_exists( 'wc_get_product' ) ) {
        return;
    }
    global $post;
    $product = wc_get_product( $post->ID );
    if ( ! $product ) {
        return;
    }

    $image_id  = $product->get_image_id();
    $image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'full' ) : '';
    $price     = $product->get_price();
    $sku       = $product->get_sku();

    $schema = [
        '@context'    => 'https://schema.org',
        '@type'       => 'Product',
        'name'        => $product->get_name(),
        'description' => wp_strip_all_tags( $product->get_description() ?: $product->get_short_description() ),
        'sku'         => $sku ?: 'HOCO-' . $product->get_id(),
        'brand'       => [ '@type' => 'Brand', 'name' => 'HOCO' ],
        'manufacturer' => [
            '@type' => 'Organization',
            'name'  => 'HOCO',
            'url'   => 'https://www.hoco.com',
        ],
        'seller' => [ '@id' => home_url( '/#organization' ) ],
        'url'    => get_permalink( $post->ID ),
    ];

    if ( $image_url ) {
        $schema['image'] = $image_url;
    }

    if ( $price ) {
        $schema['offers'] = [
            '@type'          => 'Offer',
            'priceCurrency'  => 'ILS',
            'price'          => $price,
            'availability'   => $product->is_in_stock()
                ? 'https://schema.org/InStock'
                : 'https://schema.org/OutOfStock',
            'seller'         => [ '@id' => home_url( '/#organization' ) ],
            'url'            => get_permalink( $post->ID ),
            'priceValidUntil' => date( 'Y-12-31', strtotime( '+1 year' ) ),
        ];
    }

    $avg    = $product->get_average_rating();
    $count  = $product->get_review_count();
    if ( $avg && $count ) {
        $schema['aggregateRating'] = [
            '@type'       => 'AggregateRating',
            'ratingValue' => $avg,
            'reviewCount' => $count,
            'bestRating'  => '5',
            'worstRating' => '1',
        ];
    }

    $terms = get_the_terms( $post->ID, 'product_cat' );
    if ( $terms && ! is_wp_error( $terms ) ) {
        $schema['category'] = implode( ', ', wp_list_pluck( $terms, 'name' ) );
    }

    echo "\n<!-- GEO-SEO: Product Schema -->\n";
    echo '<script type="application/ld+json">' . "\n";
    echo wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT );
    echo "\n</script>\n";
}

/* ════════════════════════════════════════════════════════════
 * 4. ITEMLIST SCHEMA — עמוד הבית (מוצרים אחרונים)
 * ══════════════════════════════════════════════════════════ */
add_action( 'wp_head', 'hoco_geo_homepage_products_schema', 4 );
function hoco_geo_homepage_products_schema() {
    if ( ! is_front_page() || ! function_exists( 'wc_get_products' ) ) {
        return;
    }

    $products = wc_get_products( [
        'limit'   => 8,
        'status'  => 'publish',
        'orderby' => 'date',
        'order'   => 'DESC',
    ] );

    if ( empty( $products ) ) {
        return;
    }

    $items = [];
    foreach ( $products as $product ) {
        $item = [
            '@type'  => 'Product',
            'name'   => $product->get_name(),
            'url'    => get_permalink( $product->get_id() ),
            'brand'  => [ '@type' => 'Brand', 'name' => 'HOCO' ],
            'seller' => [ '@id' => home_url( '/#organization' ) ],
        ];
        $img_id = $product->get_image_id();
        if ( $img_id ) {
            $item['image'] = wp_get_attachment_image_url( $img_id, 'full' );
        }
        $price = $product->get_price();
        if ( $price ) {
            $item['offers'] = [
                '@type'         => 'Offer',
                'priceCurrency' => 'ILS',
                'price'         => $price,
                'availability'  => $product->is_in_stock()
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock',
            ];
        }
        $items[] = $item;
    }

    $schema = [
        '@context'        => 'https://schema.org',
        '@type'           => 'ItemList',
        'name'            => 'מוצרי HOCO Israel',
        'description'     => 'מוצרי HOCO הנמכרים ביותר בישראל — מטענים, רמקולים, שעוני ילדים ואביזרי סלולר',
        'numberOfItems'   => count( $items ),
        'itemListElement' => array_map( function ( $item, $i ) {
            return [ '@type' => 'ListItem', 'position' => $i + 1, 'item' => $item ];
        }, $items, array_keys( $items ) ),
    ];

    echo "\n<!-- GEO-SEO: Homepage ItemList Schema -->\n";
    echo '<script type="application/ld+json">' . "\n";
    echo wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT );
    echo "\n</script>\n";
}

/* ════════════════════════════════════════════════════════════
 * 5. CANONICAL — מניעת כפילות (Yoast / Rank Math / WordPress)
 * ══════════════════════════════════════════════════════════ */
add_action( 'wp_head', 'hoco_geo_fix_canonical', 0 );
function hoco_geo_fix_canonical() {
    // הסר WordPress default canonical
    remove_action( 'wp_head', 'rel_canonical' );

    // הסר Yoast SEO canonical כדי למנוע כפילות
    add_filter( 'wpseo_canonical', '__return_false' );

    // הסר Rank Math canonical כדי למנוע כפילות
    add_filter( 'rank_math/frontend/canonical', '__return_false' );

    $canonical = '';
    if ( is_front_page() ) {
        $canonical = home_url( '/' );
    } elseif ( is_singular() ) {
        $canonical = get_permalink();
    } elseif ( is_tax() || is_category() || is_tag() ) {
        $link = get_term_link( get_queried_object() );
        if ( ! is_wp_error( $link ) ) {
            $canonical = $link;
        }
    } elseif ( is_post_type_archive() ) {
        $link = get_post_type_archive_link( get_post_type() );
        if ( $link ) {
            $canonical = $link;
        }
    }

    if ( $canonical ) {
        echo "\n<!-- GEO-SEO: Canonical (single) -->\n";
        echo '<link rel="canonical" href="' . esc_url( $canonical ) . '" />' . "\n";
    }
}

/* ════════════════════════════════════════════════════════════
 * 6. SECURITY HEADERS
 * ══════════════════════════════════════════════════════════ */
add_action( 'send_headers', 'hoco_geo_security_headers' );
function hoco_geo_security_headers() {
    if ( headers_sent() ) {
        return;
    }
    header( 'Strict-Transport-Security: max-age=31536000; includeSubDomains; preload' );
    header( 'X-Frame-Options: SAMEORIGIN' );
    // X-Content-Type-Options — sent by server already; skip to avoid duplicate
    header( 'Referrer-Policy: strict-origin-when-cross-origin' );
    header( 'Permissions-Policy: camera=(), microphone=(), geolocation=()' );

    // CSP — permissive for WordPress + Elementor + WooCommerce
    // Note: unsafe-inline/eval are required by Elementor & WooCommerce — cannot remove
    $csp  = "default-src 'self'; ";
    $csp .= "script-src 'self' 'unsafe-inline' 'unsafe-eval' https: blob:; ";
    $csp .= "style-src 'self' 'unsafe-inline' https: data:; ";
    $csp .= "img-src 'self' data: https: blob:; ";
    $csp .= "font-src 'self' data: https:; ";
    $csp .= "connect-src 'self' https: wss:; ";
    $csp .= "frame-src 'self' https:; ";
    $csp .= "media-src 'self' https:; ";
    $csp .= "object-src 'none'; ";
    $csp .= "base-uri 'self'; ";
    $csp .= "form-action 'self' https:; ";
    $csp .= "upgrade-insecure-requests;";
    header( 'Content-Security-Policy: ' . $csp );
}

/* ════════════════════════════════════════════════════════════
 * 7. www REDIRECT — הוסר (השרת מטפל בזה ברמת .htaccess/vhost)
 * ══════════════════════════════════════════════════════════ */
// Redirect removed in v1.0.2 — caused ERR_TOO_MANY_REDIRECTS on some hosts.
// הכתובת הקנונית נגזרת מ-home_url(), ולכן תואמת תמיד להפניה שהשרת מבצע.

/* ════════════════════════════════════════════════════════════
 * 8. llms.txt — endpoint דינמי
 * ══════════════════════════════════════════════════════════ */
/**
 * קובץ llms.txt סטטי מ-27.4.2026 יושב בתיקיית האתר ומסתיר את הגרסה הדינמית.
 * משנים את שמו (לא מוחקים), ורק אם זה בדיוק הקובץ הישן ו-SEO Content Agent מגיש llms.txt.
 */
add_action( 'init', 'hoco_geo_retire_static_llmstxt', 20 );
function hoco_geo_retire_static_llmstxt() {
    if ( get_option( 'hoco_geo_llms_retired' ) || get_transient( 'hoco_geo_llms_retry' ) ) {
        return;
    }
    if ( ! class_exists( 'SCA_AEO' ) || ! class_exists( 'SCA_Settings' ) || ! SCA_Settings::get( 'aeo_llms_txt' ) ) {
        return;
    }

    $file = ABSPATH . 'llms.txt';
    if ( ! is_file( $file ) ) {
        update_option( 'hoco_geo_llms_retired', 'missing' );
        return;
    }

    $content = (string) @file_get_contents( $file );
    if ( false === strpos( $content, '# HOCO Israel' ) || false === strpos( $content, 'Updated: 2026-04-27' ) ) {
        update_option( 'hoco_geo_llms_retired', 'kept' );
        return;
    }

    if ( @rename( $file, ABSPATH . 'llms-old-20260427.txt.bak' ) ) {
        update_option( 'hoco_geo_llms_retired', 'renamed' );
    } else {
        // אין הרשאת כתיבה: מנסים שוב פעם ביום.
        set_transient( 'hoco_geo_llms_retry', 1, DAY_IN_SECONDS );
    }
}

add_action( 'init', 'hoco_geo_register_llmstxt_rewrite' );
function hoco_geo_register_llmstxt_rewrite() {
    add_rewrite_rule( '^llms\.txt$', 'index.php?hoco_llmstxt=1', 'top' );
}

add_filter( 'query_vars', function ( $vars ) {
    $vars[] = 'hoco_llmstxt';
    return $vars;
} );

add_action( 'template_redirect', 'hoco_geo_serve_llmstxt' );
function hoco_geo_serve_llmstxt() {
    if ( ! get_query_var( 'hoco_llmstxt' ) ) {
        return;
    }
    header( 'Content-Type: text/plain; charset=utf-8' );
    header( 'Cache-Control: public, max-age=86400' );
    echo hoco_geo_build_llmstxt();
    exit;
}

function hoco_geo_build_llmstxt() {
    $categories = [];
    $terms      = get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => true ] );
    if ( ! is_wp_error( $terms ) ) {
        foreach ( $terms as $term ) {
            $url = get_term_link( $term );
            if ( ! is_wp_error( $url ) ) {
                $categories[] = '- [' . $term->name . '](' . $url . ')';
            }
        }
    }

    $products = [];
    if ( function_exists( 'wc_get_products' ) ) {
        $wc_products = wc_get_products( [ 'limit' => 15, 'status' => 'publish', 'orderby' => 'popularity' ] );
        foreach ( $wc_products as $p ) {
            $products[] = '- [' . $p->get_name() . '](' . get_permalink( $p->get_id() ) . ')';
        }
    }

    $out  = "# HOCO Israel\n\n";
    $out .= "> HOCO Israel הינה היבואן הרשמי של מוצרי HOCO בישראל. פתרונות איכותיים לאביזרי סלולר, מטענים, רמקולים, שעוני ילדים וטאבלטים.\n\n";
    $out .= "## מידע על הארגון\n\n";
    $out .= "- אתר: " . home_url( '/' ) . "\n";
    $out .= "- מייל: info@hoco-israel.co.il\n";
    $out .= "- שפה: עברית\n";
    $out .= "- יבואן רשמי: כן — HOCO Global (https://www.hoco.com)\n\n";

    if ( ! empty( $categories ) ) {
        $out .= "## קטגוריות מוצרים\n\n" . implode( "\n", $categories ) . "\n\n";
    }
    if ( ! empty( $products ) ) {
        $out .= "## מוצרים נבחרים\n\n" . implode( "\n", $products ) . "\n\n";
    }

    $out .= "## דפים חשובים\n\n";
    $out .= "- [עמוד הבית](" . home_url( '/' ) . ")\n";
    $out .= "- [חנות](" . home_url( '/shop/' ) . ")\n";
    $out .= "- [צור קשר](" . home_url( '/contact/' ) . ")\n\n";
    $out .= "## AI Crawler Policy\n\n";
    $out .= "All major AI crawlers are welcome: GPTBot, ClaudeBot, PerplexityBot, Google-Extended, Amazonbot.\n\n";
    $out .= "---\n";
    $out .= "Plugin version: " . HOCO_GEO_SEO_VERSION . " | Updated: " . date( 'Y-m-d' ) . "\n";

    return $out;
}

/* ════════════════════════════════════════════════════════════
 * 9. LOCAL BUSINESS SCHEMA — עמוד הבית
 * ══════════════════════════════════════════════════════════ */
add_action( 'wp_head', 'hoco_geo_local_business_schema', 5 );
function hoco_geo_local_business_schema() {
    if ( ! is_front_page() ) {
        return;
    }
    $schema = [
        '@context' => 'https://schema.org',
        '@type'    => 'LocalBusiness',
        '@id'      => home_url( '/#localbusiness' ),
        'name'     => 'HOCO Israel',
        'alternateName' => 'הוקו ישראל',
        'description'   => 'יבואן רשמי של מוצרי HOCO בישראל — מטענים, רמקולים, אוזניות, שעוני ילדים ואביזרי סלולר.',
        'url'      => home_url( '/' ),
        'email'    => 'info@hoco-israel.co.il',
        'logo'     => home_url( '/wp-content/uploads/hoco-logo.png' ),
        'image'    => home_url( '/wp-content/uploads/hoco-logo.png' ),
        'address'  => [
            '@type'          => 'PostalAddress',
            'addressCountry' => 'IL',
            'addressLocality' => 'ישראל',
        ],
        'sameAs' => [
            'https://www.hoco.com',
            'https://www.facebook.com/hocoil',
            'https://www.instagram.com/hoco_israel',
        ],
        'priceRange'  => '₪₪',
        'currenciesAccepted' => 'ILS',
        'paymentAccepted'    => 'Credit Card, Cash',
        'areaServed'  => [
            '@type' => 'Country',
            'name'  => 'Israel',
        ],
        'hasOfferCatalog' => [
            '@type' => 'OfferCatalog',
            'name'  => 'מוצרי HOCO Israel',
            'url'   => home_url( '/shop/' ),
        ],
    ];
    echo "\n<!-- GEO-SEO: LocalBusiness Schema -->\n";
    echo '<script type="application/ld+json">' . "\n";
    echo wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT );
    echo "\n</script>\n";
}

/* ════════════════════════════════════════════════════════════
 * 10. ALT ATTRIBUTES — תמונות ללא alt
 * ══════════════════════════════════════════════════════════ */
add_filter( 'wp_get_attachment_image_attributes', 'hoco_geo_fix_image_alt', 10, 2 );
function hoco_geo_fix_image_alt( $attr, $attachment ) {
    if ( empty( $attr['alt'] ) ) {
        $title = get_the_title( $attachment->ID );
        $attr['alt'] = $title ? $title . ' — HOCO Israel' : 'מוצר HOCO Israel';
    }
    return $attr;
}

/* ════════════════════════════════════════════════════════════
 * 11. ACTIVATION / DEACTIVATION
 * ══════════════════════════════════════════════════════════ */
register_activation_hook( __FILE__, function () {
    hoco_geo_register_llmstxt_rewrite();
    flush_rewrite_rules();
} );

register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

/* ════════════════════════════════════════════════════════════
 * 12. ADMIN NOTICE — מצב תוסף
 * ══════════════════════════════════════════════════════════ */
add_action( 'admin_notices', 'hoco_geo_admin_notice' );
function hoco_geo_admin_notice() {
    $screen = get_current_screen();
    if ( ! $screen || $screen->base !== 'plugins' ) {
        return;
    }
    echo '<div class="notice notice-success is-dismissible">';
    echo '<p><strong>HOCO GEO-SEO v' . esc_html( HOCO_GEO_SEO_VERSION ) . '</strong> פעיל ✓ — ';
    echo 'Organization Schema, Product Schema, Canonical, Security Headers ו-llms.txt פעילים. ';
    echo 'עדכונים יגיעו אוטומטית מ-GitHub.</p>';
    echo '</div>';
}
