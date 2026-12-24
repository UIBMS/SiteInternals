<?php
/**
 * Cache services definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

if (!defined( 'ABSPATH' )) {
exit; }

/** INF-002: independent read-only, bounded single-instance service adapters.
 * Credentials/endpoints come only from trusted PHP configuration, never request data.
 * No object-cache mutation, keys, raw responses, exception strings or addresses retained.
 */
final class CacheServices
{
    const OPTION='wpi_cache_monitoring';
    const CAP=65536;
    const SECONDS=0.65;
    const REDIS_SECONDS=1.2;
    const REDIS_TOTAL_CAP=131072;
    const REDIS_SECTIONS=array(
        'server'=>array('version','engine','uptime'),
        'memory'=>array('memory','limit','peak'),
        'stats'=>array('hits','misses','evictions','expired'),
        'clients'=>array('clients'),
        'keyspace'=>array('items','with_expiry'),
    );
    const REDIS_OPTIONAL=array('server'=>array(),'memory'=>array('fragmentation'),
        'stats'=>array('ops','input_kbps','output_kbps'),'clients'=>array('blocked'),'keyspace'=>array(),);
    const SERVICES=array('redis','memcached');

    /**
     * Defaults.
     *
     * @return array
     */
    public static function defaults(): array
    {
        return array('redis'=>array('mode'=>'auto','monitor'=>false),
            'memcached'=>array('mode'=>'auto','monitor'=>false),);
    }
    /**
     * Preferences.
     *
     * @return array
     */
    public static function preferences(): array
    {
        $out=self::defaults();
        if (!Infrastructure::permitted() || !function_exists( 'get_option' )) {
return $out;
        }
        $saved=get_option( self::OPTION,array() );
if (!is_array( $saved )) {
return $out;
        }
        foreach (self::SERVICES as $id) {
            $r=$saved[$id]??null;
            if (is_array( $r )&&in_array( $r['mode']??null,array('auto','manual','disabled'),true )&&is_bool( $r['monitor']??null )) {
                $out[$id]=array('mode'=>$r['mode'],'monitor'=>'disabled' !== $r['mode']&&$r['monitor']);
            }
        }
        return $out;
    }

    /**
     * Settings POST cannot supply any destination or secret. Only select a reviewed source.
     *
     * @param array $post Post.
     * @return array|null
     */
    public static function parse(array $post): ?array
    {
        $out=array();
        foreach (self::SERVICES as $id) {
            $mode=$post['wpi_cache_'.$id.'_mode']??null;
            $monitor=$post['wpi_cache_'.$id.'_monitor']??'0';
            if (!in_array( $mode,array('auto','manual','disabled'),true )||!in_array( $monitor,array('0','1'),true )) {
return null;
            }
            $out[$id]=array('mode'=>$mode,'monitor'=>'disabled' !== $mode&&'1' === $monitor);
        }
        return $out;
    }

    /**
     * Config.
     *
     * @param string $name Name.
     * @param mixed  $fallback Fallback.
     * @return mixed
     */
    private static function config(string $name,$fallback=null)
    {
 return defined( $name )?constant( $name ):$fallback; }

    /**
     * A single endpoint only. No URLs, query strings, userinfo, lists or redirections.
     *
     * @param string $id Id.
     * @param array  $raw Raw.
     * @return array|null
     */
    public static function endpoint(string $id,array $raw): ?array
    {
        if (!in_array( $id,self::SERVICES,true )) {
return null;
        }
        $scheme=$raw['scheme']??'tcp';
        if (!in_array( $scheme,array('tcp','tls','unix'),true )) {
return null;
        }
        $host=$raw['host']??null;
        $port=$raw['port']??('redis' === $id?6379:11211);
        $username=$raw['username']??null;
$password=$raw['password']??null;
        if (!is_string( $host )||strlen( $host )>253||'' === $host) {
return null;
        }
        if (is_array( $password )&&array_keys( $password )===array(0,1)&&null === $username) {
            $username=$password[0];
$password=$password[1];
        }
        if (null !== $username&&(!is_string( $username )||'' === $username||strlen( $username )>256)) {
return null;
        }
        if (null !== $password&&(!is_string( $password )||strlen( $password )>4096)) {
return null;
        }
        if ('' === $password) {
$password=null;
        }
        if (null !== $username&&null === $password) {
return null;
        }
        // SASL/binary protocol is not implemented; never try unauthenticated fallback.
        if ('memcached' === $id&&(null !== $username||null !== $password)) {
return null;
        }
        $peer=null;
$ca=null;
        if ('unix' === $scheme) {
            if (!preg_match( '~\A/[A-Za-z0-9._/-]+\z~D',$host )||strlen( $host )>103||strpos( $host,'//' )!==false||preg_match( '~(?:^|/)\.\.?(?:/|$)~',$host )) {
return null;
            }
            $address='unix://'.$host;
        } else {
            if ('localhost' === $host) {
$host='127.0.0.1';
            }
            $ip=filter_var( $host,FILTER_VALIDATE_IP );
            if (!$ip && !preg_match( '/\A(?=.{1,253}\z)(?:[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?\.)*[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?\z/D',$host )) {
return null;
            }
            // Do not accept ambiguous numeric forms (octal/hex/short IP).
            if (!$ip&&preg_match( '/\A[0-9.]+\z/D',$host )) {
return null;
            }
            if (!is_int( $port )&&(!is_string( $port )||!preg_match( '/\A[0-9]{1,5}\z/D',$port ))) {
return null;
            }
            $port=(int) $port;
if ($port<1||$port>65535) {
return null;
            }
            $loopback='127.0.0.1' === $host||'::1' === $host;
            // Secrets must not travel over plaintext remote connections.
            if ('tcp' === $scheme&&null !== $password&&!$loopback) {
return null;
            }
            $address=$scheme.'://'.(strpos( $host,':' )!==false?'['.$host.']':$host).':'.$port;
            if ('tls' === $scheme) {
                $peer=$raw['peer_name']??$host;
                if (!is_string( $peer )||strlen( $peer )>253||(!filter_var( $peer,FILTER_VALIDATE_IP )&&!preg_match( '/\A[A-Za-z0-9][A-Za-z0-9.-]*\z/D',$peer ))) {
return null;
                }
                $ca=$raw['cafile']??null;
                if (null !== $ca&&(!is_string( $ca )||strlen( $ca )>4096||!preg_match( '~\A/[A-Za-z0-9._/-]+\z~D',$ca ))) {
return null;
                }
            }
        }
        return array('address'=>$address,'scheme'=>$scheme,'peer'=>$peer,'cafile'=>$ca,'username'=>$username,'password'=>$password);
    }

    /**
     * Only explicit single-instance WordPress config or server-authorized profile.
     * Complex topologies/URLs/SASL deliberately do not guess a destination.
     *
     * @param string $id Id.
     * @param string $mode Mode.
     * @return array|null
     */
    public static function resolve(string $id,string $mode): ?array
    {
        if (!Infrastructure::permitted()||!in_array( $id,self::SERVICES,true )) {
return null;
        }
        if ('manual' === $mode) {
            $profiles=self::config( 'WPI_CACHE_ENDPOINTS',array() );
            return is_array( $profiles )&&isset( $profiles[$id] )&&is_array( $profiles[$id] )?self::endpoint( $id,$profiles[$id] ):null;
        }
        if ('auto' !== $mode) {
return null;
        }
        if ('redis' === $id) {
            foreach (array('WP_REDIS_SERVERS','WP_REDIS_SHARDS','WP_REDIS_CLUSTER','WP_REDIS_SENTINEL') as $flag) {
if (self::config( $flag )) {
return null;
            }
            }
            $raw=self::config( 'WP_REDIS_CONFIG' );
            if (null !== $raw) {
                if (!is_array( $raw )) {
return null;
                }
                foreach (array('url','servers','cluster','sentinels','service','replication_strategy') as $flag) {
if (!empty( $raw[$flag] )) {
return null;
                }
                }
                $host=$raw['path']??$raw['socket']??$raw['host']??null;
                if (!is_string( $host )) {
return null;
                }
                $scheme=$raw['scheme']??'tcp';
                if (strpos( $host,'/' )===0) {
$scheme='unix';
                } elseif (preg_match( '~\A(tcp|tls|redis|rediss)://([^/]+)\z~D',$host,$m )) {
$scheme=$m[1];
$host=$m[2];}
                if ('redis' === $scheme) {
$scheme='tcp';
                }if ('rediss' === $scheme) {
$scheme='tls';
                }
                if ('unix' !== $scheme&&!isset( $raw['port'] )) {
return null;
                }
                $tls=$raw['tls_options']??array();
                if (!is_array( $tls )||isset( $tls['local_cert'] )||isset( $tls['local_pk'] )) {
return null;
                }
                return self::endpoint(
                    $id,
                    array('host'=>$host,'scheme'=>$scheme,'port'=>$raw['port']??6379,
                    'username'=>$raw['username']??null,'password'=>$raw['password']??null,
                    'peer_name'=>$tls['peer_name']??null,
                    'cafile'=>$tls['cafile']??null,)
                );
            }
            if (!defined( 'WP_REDIS_HOST' )&&!defined( 'WP_REDIS_PATH' )) {
return null;
            }
            $scheme=self::config( 'WP_REDIS_SCHEME','tcp' );
            if ('redis' === $scheme) {
$scheme='tcp';
            }if ('rediss' === $scheme) {
$scheme='tls';
            }
            $ssl=self::config( 'WP_REDIS_SSL_CONTEXT',array() );
            if (!is_array( $ssl )||isset( $ssl['local_cert'] )||isset( $ssl['local_pk'] )) {
return null;
            }
            return self::endpoint(
                $id,
                array('host'=>'unix' === $scheme?self::config( 'WP_REDIS_PATH' ):self::config( 'WP_REDIS_HOST','127.0.0.1' ),
                'scheme'=>$scheme,'port'=>self::config( 'WP_REDIS_PORT',6379 ),'password'=>self::config( 'WP_REDIS_PASSWORD' ),
                'peer_name'=>$ssl['peer_name']??null,
                'cafile'=>$ssl['cafile']??null,)
            );
        }
        // Common memcached drop-in server list: accept precisely one plain host:port.
        if (defined( 'WP_MEMCACHED_USERNAME' )||defined( 'WP_MEMCACHED_PASSWORD' )||isset( $GLOBALS['memcached_sasl'] )) {
return null;
        }
        $servers=self::config( 'WP_MEMCACHED_SERVERS',$GLOBALS['memcached_servers']??null );
        if (!is_array( $servers )||count( $servers )!==1) {
return null;
        }
        $entry=reset( $servers );
        if (is_array( $entry )&&count( $entry )===1) {
$entry=reset( $entry );
        }
        if (!is_string( $entry )||!preg_match( '/\A([A-Za-z0-9.-]+):([0-9]{1,5})\z/D',$entry,$m )) {
return null;
        }
        return self::endpoint( $id,array('host'=>$m[1],'port'=>$m[2]) );
    }

    /**
     * Availability.
     *
     * @param string $id Id.
     * @return array
     */
    public static function availability(string $id): array
    {
        return array('auto'=>self::resolve( $id,'auto' )!==null,'manual'=>self::resolve( $id,'manual' )!==null);
    }

    /**
     * Value.
     *
     * @param string $v V.
     * @return float|null
     */
    private static function value(string $v): ?float
    {
        if (!preg_match( '/\A[0-9]{1,20}\z/D',$v )) {
return null;
        }
        $n=(float) $v;
return is_finite( $n )?$n:null;
    }

    /**
     * Retain only approved aggregate fields, never server identifiers or key names.
     *
     * @param string $text Text.
     * @return array
     */
    public static function parse_redis(string $text): array
    {
        if (strlen( $text )>self::CAP) {
return array();
        }
        $map=array('used_memory'=>'memory','maxmemory'=>'limit','used_memory_peak'=>'peak','keyspace_hits'=>'hits','keyspace_misses'=>'misses',
            'evicted_keys'=>'evictions','expired_keys'=>'expired','connected_clients'=>'clients','uptime_in_seconds'=>'uptime',
            'instantaneous_ops_per_sec'=>'ops','blocked_clients'=>'blocked',);
        $decimal=array('mem_fragmentation_ratio'=>'fragmentation','instantaneous_input_kbps'=>'input_kbps','instantaneous_output_kbps'=>'output_kbps');
        $out=array();
$keys=0.0;
$ttl=0.0;
$seen=array();
$keyspace=false;
$valid_keyspace=true;
        foreach (explode( "\n",$text ) as $line) {
            $line=rtrim( $line,"\r" );
            if ('# Keyspace' === $line) {
$keyspace=true;
continue;}
            if (strpos( $line,'# ' )===0) {
$keyspace=false;
continue;}
            if (!preg_match( '/\A([A-Za-z0-9_]+):([^\r\n]*)\z/D',$line,$m )) {
continue;
            }
            if (isset( $seen[$m[1]] )) {
continue;
            }$seen[$m[1]]=true;
            if (isset( $map[$m[1]] )) {
$n=self::value( $m[2] );
if (null !== $n) {
$out[$map[$m[1]]]=$n;
            }} elseif (isset( $decimal[$m[1]] )&&preg_match( '/\A[0-9]{1,16}(?:\.[0-9]{1,9})?\z/D',$m[2] )) {
                $n=(float) $m[2];
if (is_finite( $n )) {
$out[$decimal[$m[1]]]=$n;
                }
            } elseif (in_array( $m[1],array('redis_version','valkey_version'),true )&&preg_match( '/\A[0-9][A-Za-z0-9.+-]{0,39}\z/D',$m[2] )) {
                if ('valkey_version' === $m[1]||!isset( $out['version'] )) {
$out['version']=$m[2];
$out['engine']='valkey_version' === $m[1]?'Valkey':'Redis-compatible';}
            } elseif ($keyspace&&preg_match( '/\Adb[0-9]+\z/D',$m[1] )&&preg_match( '/\Akeys=([0-9]{1,20}),expires=([0-9]{1,20})(?:,|$)/D',$m[2],$p )) {
                $keys+=(float) $p[1];
$ttl+=(float) $p[2];
            } elseif ($keyspace&&preg_match( '/\Adb[0-9]+\z/D',$m[1] )) {
$valid_keyspace=false;}
        }
        // A missing section must not be interpreted as zero keys.
        if ($valid_keyspace&&(strpos( $text,"# Keyspace\r\n" )!==false||strpos( $text,"# Keyspace\n" )!==false)) {
$out['items']=$keys;
$out['with_expiry']=$ttl;}
        return $out;
    }

    /**
     * Parse memcached.
     *
     * @param string $text Text.
     * @return array
     */
    public static function parse_memcached(string $text): array
    {
        if (strlen( $text )>self::CAP||substr( $text,-5 )!=="END\r\n") {
return array();
        }
        $map=array('bytes'=>'memory','limit_maxbytes'=>'limit','get_hits'=>'hits','get_misses'=>'misses','curr_items'=>'items',
            'evictions'=>'evictions','reclaimed'=>'reclaimed','curr_connections'=>'clients','uptime'=>'uptime',
            'total_items'=>'total_items','cmd_get'=>'get_commands','cmd_set'=>'set_commands','bytes_read'=>'bytes_read','bytes_written'=>'bytes_written',);
        $out=array();
        foreach (explode( "\r\n",$text ) as $line) {
if (preg_match( '/\ASTAT ([a-z_]+) ([^\r\n]+)\z/D',$line,$m )) {
            if (isset( $map[$m[1]] )&&!isset( $out[$map[$m[1]]] )) {
$n=self::value( $m[2] );
if (null !== $n) {
$out[$map[$m[1]]]=$n;
            }} elseif ('version' === $m[1]&&preg_match( '/\A[0-9][A-Za-z0-9.+-]{0,39}\z/D',$m[2] )) {
$out['version']=$m[2];
$out['engine']='Memcached';}
        }
        }
        return $out;
    }

    /**
     * Remaining.
     *
     * @param mixed $stream Stream.
     * @param float $deadline Deadline.
     * @throws \RuntimeException On failure.
     */
    private static function remaining($stream,float $deadline): void
    {
        $left=$deadline-microtime( true );
        if ($left<=0) {
throw new \RuntimeException( 'timeout' );
        }
        if (!@stream_set_timeout( $stream,(int) $left,(int) (($left-floor( $left ))*1000000) )) {
throw new \RuntimeException( 'timeout' );
        }
    }
    /**
     * Write.
     *
     * @param mixed  $stream Stream.
     * @param string $wire Wire.
     * @param float  $deadline Deadline.
     * @throws \RuntimeException On failure.
     */
    private static function write($stream,string $wire,float $deadline): void
    {
        for ($offset=0,$size=strlen( $wire );$offset<$size;) {
            self::remaining( $stream,$deadline );
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Writes a bounded protocol frame to a network socket; WP_Filesystem is not a socket API.
            $n=@fwrite( $stream,substr( $wire,$offset ) );
            if (!is_int( $n )||$n<=0) {
throw new \RuntimeException( 'write' );
            }
            $offset+=$n;
        }
    }
    /**
     * Line.
     *
     * @param mixed $stream Stream.
     * @param float $deadline Deadline.
     * @param int   $max Max.
     * @throws \RuntimeException On failure.
     * @return string
     */
    private static function line($stream,float $deadline,int $max=1024): string
    {
        self::remaining( $stream,$deadline );
        $line=@fgets( $stream,$max+1 );
        if (!is_string( $line )||substr( $line,-2 )!=="\r\n"||strlen( $line )>$max) {
            $meta=stream_get_meta_data( $stream );
            throw new \RuntimeException( !empty( $meta['timed_out'] )?'timeout':'reply' );
        }
        return $line;
    }
    /**
     * Bytes.
     *
     * @param mixed $stream Stream.
     * @param int   $size Size.
     * @param float $deadline Deadline.
     * @throws \RuntimeException On failure.
     * @return string
     */
    private static function bytes($stream,int $size,float $deadline): string
    {
        $buf='';
$buf_len=0;
        while ($buf_len<$size) {
            self::remaining( $stream,$deadline );
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread -- Reads at most 4 KiB from a network socket; WP_Filesystem is not a socket API.
            $part=@fread( $stream,min( 4096,$size-$buf_len ) );
            if (!is_string( $part )||'' === $part) {
                $meta=stream_get_meta_data( $stream );
                throw new \RuntimeException( !empty( $meta['timed_out'] )?'timeout':'reply' );
            }
            $buf.=$part;
$buf_len=strlen( $buf );
        }
        return $buf;
    }
    /**
     * Redis.
     *
     * @param mixed $stream Stream.
     * @param array $parts Parts.
     * @param float $deadline Deadline.
     * @param int   $cap Cap.
     * @throws \RuntimeException On failure.
     * @return string
     */
    private static function redis($stream,array $parts,float $deadline,int $cap=self::CAP): string
    {
        // Only fixed internal callers can reach this private encoder.
        $wire='*'.count( $parts )."\r\n";
        foreach ($parts as $part) {
$wire.='$'.strlen( $part )."\r\n".$part."\r\n";
        }
        self::write( $stream,$wire,$deadline );
        $line=self::line( $stream,$deadline,128 );
        if ('+' === $line[0]) {
return substr( $line,1,-2 );
        }
        if ('-' === $line[0]) {
            // Classify only fixed protocol error categories. Never retain the server's message.
            if (preg_match( '/\A-(?:NOPERM|NOAUTH|WRONGPASS)(?: |\\r)/D',$line )) {
throw new \RuntimeException( 'denied' );
            }
            if (preg_match( '/\A-ERR (?:wrong number of arguments|unknown command|unknown subcommand|syntax error)/i',$line )) {
throw new \RuntimeException( 'unsupported' );
            }
            throw new \RuntimeException( 'rejected' );
        }
        if (!preg_match( '/\A\$([0-9]{1,20})\r\n\z/D',$line,$m )) {
throw new \RuntimeException( 'reply' );
        }
        if ((float) $m[1]>$cap) {
throw new \RuntimeException( 'oversized' );
        }
        $buf=self::bytes( $stream,(int) $m[1]+2,$deadline );
        if (substr( $buf,-2 )!=="\r\n") {
throw new \RuntimeException( 'reply' );
        }
        return substr( $buf,0,-2 );
    }

    /**
     * INFO is read-only. Separate bounded sections prevent one denied/large response
     * from erasing earlier measurements. Abort on framing/transport failures.
     * A legacy bare-INFO fallback is only for explicit unsupported section syntax.
     *
     * @param mixed $stream Stream.
     * @param float $deadline Deadline.
     * @throws \RuntimeException On failure.
     * @return array
     */
    private static function redis_stats($stream,float $deadline): array
    {
        $stats=array();
$sections=array_fill_keys( array_keys( self::REDIS_SECTIONS ),'not_attempted' );
        $remaining=self::REDIS_TOTAL_CAP;
$unsupported=0;
$aligned=true;
$fallback=false;
        foreach (self::REDIS_SECTIONS as $section=>$fields) {
            try {
                if ($remaining<=0) {
throw new \RuntimeException( 'oversized' );
                }
                $body=self::redis( $stream,array('INFO',$section),$deadline,min( self::CAP,$remaining ) );
                $remaining-=strlen( $body );
                $part=array_intersect_key( self::parse_redis( $body ),array_flip( array_merge( $fields,self::REDIS_OPTIONAL[$section] ) ) );
                $stats=array_merge( $stats,$part );
                $sections[$section]=!$part?'not_reported':(count( array_intersect_key( $part,array_flip( $fields ) ) )===count( $fields )?'reported':'partial');
            } catch (\RuntimeException $e) {
                $reason=$e->getMessage();
                $sections[$section]=in_array( $reason,array('denied','unsupported','rejected','timeout','oversized'),true )?$reason:'reply';
                if ('unsupported' === $reason) {
++$unsupported;
                }
                if (!in_array( $reason,array('denied','unsupported','rejected'),true )) {
$aligned=false;
break;}
            }
        }
        if (!$stats&&$aligned&&count( self::REDIS_SECTIONS ) === $unsupported&&$remaining>0) {
            $fallback=true;
            try {
                $body=self::redis( $stream,array('INFO'),$deadline,min( self::CAP,$remaining ) );
                $stats=self::parse_redis( $body );
                foreach (self::REDIS_SECTIONS as $section=>$fields) {
                    $part=array_intersect_key( $stats,array_flip( $fields ) );
                    $sections[$section]=!$part?'not_reported':(count( $part )===count( $fields )?'reported':'partial');
                }
            } catch (\RuntimeException $e) {
                $reason=$e->getMessage();
                $sections=array_fill_keys( array_keys( self::REDIS_SECTIONS ),in_array( $reason,array('denied','unsupported','rejected','timeout','oversized'),true )?$reason:'reply' );
            }
        }
        return array('stats'=>$stats,'sections'=>$sections,'fallback'=>$fallback);
    }

    /**
     * Fixed safe explanations, not raw server errors.
     *
     * @param string $code Code.
     * @return string
     */
    public static function reason(string $code): string
    {
        $labels=array('reported'=>'Reported','partial'=>'Some expected fields were not reported',
            'not_reported'=>'No recognized fields returned','not_attempted'=>'Not attempted after a transport or budget failure',
            'denied'=>'Command not authorized by the service','unsupported'=>'Command or section not supported',
            'rejected'=>'Command rejected by the service','timeout'=>'Collection deadline or read timeout reached',
            'oversized'=>'Response exceeded the permitted size','reply'=>'Incomplete or invalid response',
            'connect_failed'=>'Transport connection failed','unavailable'=>'Required PHP transport unavailable',
            'verified'=>'Verified','not_requested'=>'No credentials supplied; authentication requirement not inferred',
            'failed'=>'Authentication or authorization not verified','not_verified'=>'Not verified',);
        return $labels[$code]??'Not verified';
    }

    /**
     * Explicitly authorized test/full snapshot only. No retries or persistent socket.
     * Timeout is cooperative: OS DNS resolution and third-party PHP wrappers may not be hard interruptible.
     *
     * @param string $id Id.
     * @param string $mode Mode.
     * @throws \RuntimeException On failure.
     * @return array
     */
    public static function probe(string $id,string $mode): array
    {
        if (!Infrastructure::permitted()) {
return array('status'=>'restricted');
        }
        if ('disabled' === $mode) {
return array('status'=>'disabled');
        }
        $ep=self::resolve( $id,$mode );
        if (!$ep) {
return array('status'=>'not_configured');
        }
        $result=array('status'=>'unreachable','connection'=>'not_verified','authentication'=>null === $ep['password']?'not_requested':'not_verified','time'=>gmdate( 'Y-m-d H:i:s' ).' UTC');
        $stream=null;
$deadline=microtime( true )+('redis' === $id?self::REDIS_SECONDS:self::SECONDS);
        // Suppress transport warnings containing addresses/credentials; never emit error strings.
        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- Suppress transport warnings that can expose configured endpoint details; the handler is always restored in finally.
        set_error_handler(
            static function () {
            return true;
            } 
        );
        try {
            $opts=array();
            if ('tls' === $ep['scheme']) {
                $opts['ssl']=array('verify_peer'=>true,'verify_peer_name'=>true,'allow_self_signed'=>false,'peer_name'=>$ep['peer'],'SNI_enabled'=>true);
                if (null !== $ep['cafile']) {
$opts['ssl']['cafile']=$ep['cafile'];
                }
            }
            if (!function_exists( 'stream_socket_client' )) {
return array('status'=>'restricted','reason'=>'unavailable');
            }
            $context=stream_context_create( $opts );
            $stream=@stream_socket_client( $ep['address'],$errno,$error,max( .001,$deadline-microtime( true ) ),STREAM_CLIENT_CONNECT,$context );
            if (!is_resource( $stream )) {
$result['reason']='connect_failed';
return $result;}
            $result['connection']='verified';
            if ('redis' === $id) {
                if (null !== $ep['password']) {
                    $parts=null === $ep['username']?array('AUTH',$ep['password']):array('AUTH',$ep['username'],$ep['password']);
                    $result['authentication']='failed';
                    if (self::redis( $stream,$parts,$deadline )!=='OK') {
throw new \RuntimeException( 'denied' );
                    }
                    $result['authentication']='verified';
                }
                $start=microtime( true );
                if (self::redis( $stream,array('PING'),$deadline )!=='PONG') {
throw new \RuntimeException( 'reply' );
                }
                $result['latency']=(microtime( true )-$start)*1000;
                $result['status']='connected';
                $read=self::redis_stats( $stream,$deadline );
                $stats=$read['stats'];
$result['sections']=$read['sections'];
$result['fallback']=$read['fallback'];
            } else {
                $start=microtime( true );
self::write( $stream,"stats\r\n",$deadline );
$buf='';
                while (true) {
                    $line=self::line( $stream,$deadline );
                    if (strlen( $buf )+strlen( $line )>self::CAP) {
throw new \RuntimeException( 'reply' );
                    }
                    $buf.=$line;
if ("END\r\n" === $line) {
break;
                    }
                    if (strpos( $line,'STAT ' )!==0) {
throw new \RuntimeException( 'denied' );
                    }
                }
                $result['latency']=(microtime( true )-$start)*1000; // Stats round trip, not pure network RTT.
                $result['status']='connected';
                $stats=self::parse_memcached( $buf );
            }
            if (!$stats) {
$result['status']='stats_unavailable';
return $result;}
            $result['status']='redis' === $id&&in_array(
                false,
                array_map(
                    static function ($state) {
                    return 'reported' === $state;
                    },
                    $result['sections'] 
                ),
                true 
            )?'stats_partial':'connected';
            $result['stats']=$stats;
        } catch (\Throwable $e) {
            // A successful PING followed by denied INFO is a verified connection, not verified metrics.
            $result['status']='connected' === $result['status']?'stats_unavailable':'not_verified';
            $code=$e instanceof \RuntimeException?$e->getMessage():'reply';
            $result['reason']=in_array( $code,array('denied','unsupported','rejected','timeout','oversized'),true )?$code:'reply';
        } finally {
            if (is_resource( $stream )) {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closes a network socket; WP_Filesystem is not a socket API.
                @fclose( $stream );
            }
            restore_error_handler();
        }
        return $result;
    }

    /**
     * Fixed status labels; transport exceptions and secrets never leave the adapter.
     *
     * @param array $r R.
     * @return string
     */
    public static function label(array $r): string
    {
        $labels=array('connected'=>'Connected','stats_partial'=>'Connected; partial statistics','stats_unavailable'=>'Connected; statistics unavailable',
            'unreachable'=>'Connection failed','not_verified'=>'Connection unverified',
            'not_configured'=>'No supported endpoint','not_tested'=>'Not tested','disabled'=>'Monitoring disabled','restricted'=>'Restricted',);
        return $labels[$r['status']??'']??'Not measured';
    }

    /**
     * Full Infrastructure snapshots only. No network activity by default until monitoring is saved.
     *
     * @return array
     */
    public static function collect(): array
    {
        $prefs=self::preferences();
$out=array();
        foreach (self::SERVICES as $id) {
            $p=$prefs[$id];
$available=self::availability( $id );
            if ('disabled' === $p['mode']) {
$r=array('status'=>'disabled');
            } elseif (!$available[$p['mode']]) {
$r=array('status'=>'not_configured');
            } elseif (!$p['monitor']) {
$r=array('status'=>'not_tested');
            } else {
$r=self::probe( $id,$p['mode'] );
            }
            $out[$id]=$r;
        }
        return $out;
    }
}
