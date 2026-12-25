<?php
/**
 * Contagem de visualizações e cliques, pelo método do ML Statistic:
 * sem código que vence (funciona em página com cache), robô não conta, visitante é um hash diário
 * não reversível (IP + navegador + sal do dia), repetição em 2 segundos é ignorada e o limite por IP
 * só pesa em quem é novo ou já passou de 30 eventos no dia.
 *
 * @package ML_Carousel_Pro
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'MLCP_Counter', false ) ) :

class MLCP_Counter {
    const SALT_OPTION = 'mlcp_salt';
    const FLOOD_SECS  = 2;
    const HEAVY_HITS  = 30;
    const PER_MIN     = 60;
    const PER_HOUR    = 600;

    const BOTS = array(
        'bot', 'crawl', 'spider', 'slurp', 'facebookexternalhit', 'preview', 'headless', 'lighthouse',
        'pingdom', 'uptime', 'monitor', 'curl', 'wget', 'python-', 'httpclient', 'okhttp', 'censys', 'shodan',
    );

    const CF_RANGES = array(
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18', '108.162.192.0/18',
        '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13',
        '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32',
    );

    /** O evento deste visitante deve ser somado? */
    public static function accept( $item_id, $event ) {
        $ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) : '';
        if ( self::is_bot( $ua ) ) {
            return false;
        }

        $ip   = self::client_ip();
        $day  = wp_date( 'Y-m-d' );
        $hash = sha1( $ip . '|' . $ua . '|' . self::salt( $day ) );

        $flood = 'mlcp_f_' . md5( $hash . '|' . (int) $item_id . '|' . $event );
        if ( get_transient( $flood ) ) {
            return false;
        }

        $seen = 'mlcp_v_' . $hash;
        $hits = (int) get_transient( $seen );
        if ( ( 0 === $hits || $hits >= self::HEAVY_HITS ) && self::rate_limited( $ip, $day ) ) {
            return false;
        }

        set_transient( $flood, 1, self::FLOOD_SECS );
        set_transient( $seen, $hits + 1, DAY_IN_SECONDS );

        return true;
    }

    public static function is_bot( $ua ) {
        $ua = strtolower( trim( $ua ) );
        if ( strlen( $ua ) < 10 ) {
            return true;
        }
        $ua = str_replace( 'cubot', '', $ua ); // marca de celular, não robô
        foreach ( self::BOTS as $needle ) {
            if ( false !== strpos( $ua, $needle ) ) {
                return true;
            }
        }
        $purpose = isset( $_SERVER['HTTP_SEC_PURPOSE'] ) ? (string) $_SERVER['HTTP_SEC_PURPOSE'] : '';
        return false !== stripos( $purpose, 'prefetch' );
    }

    /** IP do visitante; atrás do Cloudflare usa o cabeçalho dele. */
    public static function client_ip() {
        $remote = isset( $_SERVER['REMOTE_ADDR'] ) ? trim( (string) wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
        $remote = filter_var( $remote, FILTER_VALIDATE_IP ) ? $remote : '';
        $cf     = isset( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ? trim( (string) wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) : '';

        if ( '' !== $remote && filter_var( $cf, FILTER_VALIDATE_IP ) && self::is_cloudflare( $remote ) ) {
            return $cf;
        }
        return $remote;
    }

    private static function is_cloudflare( $ip ) {
        $bin = inet_pton( $ip );
        foreach ( self::CF_RANGES as $range ) {
            list( $net, $bits ) = explode( '/', $range );
            $net = inet_pton( $net );
            if ( strlen( $net ) !== strlen( $bin ) ) {
                continue;
            }
            $bytes = intdiv( (int) $bits, 8 );
            if ( substr( $bin, 0, $bytes ) !== substr( $net, 0, $bytes ) ) {
                continue;
            }
            $rest = (int) $bits % 8;
            if ( 0 === $rest ) {
                return true;
            }
            $mask = 0xff << ( 8 - $rest ) & 0xff;
            if ( ( ord( $bin[ $bytes ] ) & $mask ) === ( ord( $net[ $bytes ] ) & $mask ) ) {
                return true;
            }
        }
        return false;
    }

    private static function rate_limited( $ip, $day ) {
        // IP privado = site atrás de proxy sem cabeçalho confiável: limitar descartaria visitas reais.
        if ( '' === $ip || ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
            return false;
        }
        $key  = 'mlcp_rl_' . substr( sha1( $ip . '|' . self::salt( $day ) ), 0, 24 );
        $min  = intdiv( time(), 60 );
        $hour = intdiv( time(), 3600 );
        $c    = get_transient( $key );
        $c    = is_array( $c ) ? $c : array();
        if ( (int) ( $c['m'] ?? 0 ) !== $min ) {
            $c['m']  = $min;
            $c['mc'] = 0;
        }
        if ( (int) ( $c['h'] ?? 0 ) !== $hour ) {
            $c['h']  = $hour;
            $c['hc'] = 0;
        }
        ++$c['mc'];
        ++$c['hc'];
        set_transient( $key, $c, HOUR_IN_SECONDS );

        return $c['mc'] > self::PER_MIN || $c['hc'] > self::PER_HOUR;
    }

    /** Sal aleatório do dia (só hoje fica guardado). */
    private static function salt( $day ) {
        $saved = get_option( self::SALT_OPTION );
        if ( is_array( $saved ) && ( $saved['day'] ?? '' ) === $day && ! empty( $saved['salt'] ) ) {
            return (string) $saved['salt'];
        }
        $salt = wp_generate_password( 32, true, true );
        update_option( self::SALT_OPTION, array( 'day' => $day, 'salt' => $salt ), false );
        return $salt;
    }
}

endif;
