<?php
namespace UIBMS\WPInternals\Inspector;

if (!defined('ABSPATH')) exit;
require_once __DIR__.'/InspectionScratch.php';

/**
 * The pinned upstream PHP standards bundle is data until its checksum matches.
 * Never loads an inspected plugin's PHP, config, autoloader or executable path.
 * PHPCS's library APIs operate on in-memory file content, not a CLI Runner.
 */
final class NativeStandards
{
    public const ARCHIVE_SHA256='01f957603bb212e329f11ecd8dbb06a94533bd5739fc5e56d5f74e4e76c165f5';
    // These official sniffs execute shell commands or evaluate source-derived expressions.
    // They must not be registered inside a WordPress request.
    public const EXCLUDED=array('Generic.PHP.Syntax','WordPress.WP.CronInterval',
        'Universal.Arrays.DuplicateArrayKey','Universal.Arrays.MixedArrayKeyTypes',
        'Universal.Arrays.MixedKeyedUnkeyedArray','WordPressVIPMinimum.Performance.LowExpiryCacheTime');
    // Cosmetic-only formatting sniffs, excluded from the administrator's quality assessment.
    public const COSMETIC=array(
        'NormalizedArrays.Arrays.ArrayBraceSpacing',
        'Universal.Attributes.BracketSpacing',
        'Universal.Operators.TypeSeparatorSpacing',
        'Universal.UseStatements.KeywordSpacing',
        'Universal.WhiteSpace.AnonClassKeywordSpacing',
        'Universal.WhiteSpace.CommaSpacing',
        'Universal.WhiteSpace.DisallowInlineTabs',
        'Universal.WhiteSpace.FirstClassCallableSpacing',
        'Universal.WhiteSpace.PrecisionAlignment',
        'Generic.Arrays.ArrayIndent',
        'Generic.Classes.OpeningBraceSameLine',
        'Generic.Files.LineEndings',
        'Generic.Formatting.MultipleStatementAlignment',
        'Generic.Functions.FunctionCallArgumentSpacing',
        'Generic.Functions.OpeningFunctionBraceBsdAllman',
        'Generic.Functions.OpeningFunctionBraceKernighanRitchie',
        'Generic.WhiteSpace.ArbitraryParenthesesSpacing',
        'Generic.WhiteSpace.DisallowSpaceIndent',
        'Generic.WhiteSpace.DisallowTabIndent',
        'Generic.WhiteSpace.IncrementDecrementSpacing',
        'Generic.WhiteSpace.LanguageConstructSpacing',
        'Generic.WhiteSpace.ScopeIndent',
        'Generic.WhiteSpace.SpreadOperatorSpacingAfter',
        'PEAR.WhiteSpace.ObjectOperatorIndent',
        'PEAR.WhiteSpace.ScopeClosingBrace',
        'PEAR.WhiteSpace.ScopeIndent',
        'PSR12.Classes.ClosingBrace',
        'PSR12.Classes.OpeningBraceSpace',
        'PSR12.ControlStructures.ControlStructureSpacing',
        'PSR12.Operators.OperatorSpacing',
        'PSR2.ControlStructures.ControlStructureSpacing',
        'PSR2.Methods.FunctionClosingBrace',
        'Squiz.Arrays.ArrayBracketSpacing',
        'Squiz.Functions.FunctionDeclarationArgumentSpacing',
        'Squiz.Strings.ConcatenationSpacing',
        'Squiz.WhiteSpace.CastSpacing',
        'Squiz.WhiteSpace.ControlStructureSpacing',
        'Squiz.WhiteSpace.FunctionClosingBraceSpace',
        'Squiz.WhiteSpace.FunctionOpeningBraceSpace',
        'Squiz.WhiteSpace.FunctionSpacing',
        'Squiz.WhiteSpace.LanguageConstructSpacing',
        'Squiz.WhiteSpace.LogicalOperatorSpacing',
        'Squiz.WhiteSpace.MemberVarSpacing',
        'Squiz.WhiteSpace.ObjectOperatorSpacing',
        'Squiz.WhiteSpace.OperatorSpacing',
        'Squiz.WhiteSpace.PropertyLabelSpacing',
        'Squiz.WhiteSpace.ScopeClosingBrace',
        'Squiz.WhiteSpace.ScopeKeywordSpacing',
        'Squiz.WhiteSpace.SemicolonSpacing',
        'Squiz.WhiteSpace.SuperfluousWhitespace',
        'WordPress.Arrays.ArrayDeclarationSpacing',
        'WordPress.Arrays.ArrayIndentation',
        'WordPress.Arrays.ArrayKeySpacingRestrictions',
        'WordPress.Arrays.MultipleStatementAlignment',
        'WordPress.WhiteSpace.CastStructureSpacing',
        'WordPress.WhiteSpace.ControlStructureSpacing',
        'WordPress.WhiteSpace.ObjectOperatorSpacing',
        'WordPress.WhiteSpace.OperatorSpacing'
    );
    private const TREE_SHA256='21f9c109686b52311bd240c31c18ef867741bdcefc41623e8070097f68028dfb';
    private static $cacheRoot;
    private static $root;
    private static $profiles;
    private static $failure=false;

    private static function archive(): string
    {return dirname(__DIR__,2).'/inspector-engine/official-sources.tar.gz';}

    public static function available(): bool
    {
        foreach(array('tokenizer','SimpleXML','xmlwriter','zlib') as $extension)
            if(!extension_loaded($extension))return false;
        return is_file(self::archive())&&is_callable('hash_file')&&is_callable('random_bytes');
    }

    private static function remove(string $dir): void
    {
        if(!is_dir($dir)||is_link($dir))return;
        try{
            $files=new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir,\FilesystemIterator::SKIP_DOTS),\RecursiveIteratorIterator::CHILD_FIRST);
            foreach($files as $file){
                $path=$file->getPathname();
                if($file->isDir()&&!$file->isLink())@rmdir($path);else @unlink($path);
            }
            @rmdir($dir);
        }catch(\Throwable $e){}
    }

    /** Every cached runtime file is verified against the pinned archive-derived tree digest. */
    private static function verifyTree(string $dir): void
    {
        $dir=InspectionScratch::directory($dir,false);
        $files=[];
        $iter=new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir,\FilesystemIterator::SKIP_DOTS),\RecursiveIteratorIterator::SELF_FIRST);
        foreach($iter as $entry){
            if($entry->isLink())throw new \RuntimeException('Unsafe cached library');
            if($entry->isDir())continue;
            $path=InspectionScratch::canonical($entry->getPathname());
            $st=lstat($path);
            if(!$entry->isFile()||!$st||$st['nlink']!==1||count($files)>=606)throw new \RuntimeException('Unexpected library entry');
            $rel=substr($path,strlen($dir)+1);
            $hash=hash_file('sha256',$path);
            if(!is_string($hash))throw new \RuntimeException('Library digest unavailable');
            $files[$rel]=$hash;
        }
        ksort($files,SORT_STRING);
        $ctx=hash_init('sha256');foreach($files as $rel=>$digest)hash_update($ctx,$rel."\0".$digest."\n");
        if(count($files)!==606||!hash_equals(self::TREE_SHA256,hash_final($ctx)))throw new \RuntimeException('Cached library digest mismatch');
    }

    private static function cached(): string
    {
        $root=InspectionScratch::directory(self::$cacheRoot,false);
        $path=$root.'/library-'.self::ARCHIVE_SHA256;
        if(!is_dir($path)){
            if(is_link($path)||file_exists($path))throw new \RuntimeException('Unsafe cached library path');
            $stage=$root.'/library-build-'.bin2hex(random_bytes(12));
            InspectionScratch::directory($stage);
            try{
                $archive=self::archive();
                if(!self::available()||!hash_equals(self::ARCHIVE_SHA256,(string)hash_file('sha256',$archive)))throw new \RuntimeException('Standards bundle unavailable');
                self::unpack($archive,$stage);
                self::verifyTree($stage);
                if(!rename($stage,$path))throw new \RuntimeException('Library publication failed');
            }catch(\Throwable $e){self::remove($stage);throw $e;}
        }
        self::verifyTree($path);
        return $path;
    }

    private static function extract(): string
    {
        if(self::$cacheRoot!==null)return self::cached();
        $archive=self::archive();
        if(!self::available()||!hash_equals(self::ARCHIVE_SHA256,(string)hash_file('sha256',$archive)))throw new \RuntimeException('Standards bundle unavailable');
        $temp=realpath(sys_get_temp_dir());
        if(!is_string($temp)||!is_dir($temp)||!is_writable($temp))throw new \RuntimeException('Private temporary storage unavailable');
        // No extracted PHP in the public document tree, or within the WordPress installation.
        $roots=array(ABSPATH,$_SERVER['DOCUMENT_ROOT']??'');
        foreach($roots as $web){
            $web=is_string($web)&&$web!==''?realpath($web):false;
            if(is_string($web)&&($temp===$web||strpos($temp,rtrim($web,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)===0))throw new \RuntimeException('Private temporary storage unavailable');
        }
        $dir=$temp.DIRECTORY_SEPARATOR.'uibms-wpi-'.bin2hex(random_bytes(24));
        if(!mkdir($dir,0700))throw new \RuntimeException('Private temporary storage unavailable');
        register_shutdown_function(static function()use($dir){self::remove($dir);});
        try{
            self::unpack($archive,$dir);
        }catch(\Throwable $e){self::remove($dir);throw $e;}
        return $dir;
    }

    /** Read the pinned regular-file USTAR archive without Phar or external executables. */
    private static function unpack(string $archive,string $dir): void
    {
        $stream=gzopen($archive,'rb');
        if(!is_resource($stream))throw new \RuntimeException('Standards archive unavailable');
        $read=static function(int $length)use($stream): string{
            $bytes='';
            while(strlen($bytes)<$length){
                $part=gzread($stream,min(65536,$length-strlen($bytes)));
                if(!is_string($part)||$part==='')throw new \RuntimeException('Incomplete standards archive');
                $bytes.=$part;
            }
            return $bytes;
        };
        try{
            for(;;){
                $header=$read(512);
                if($header===str_repeat("\0",512))break;
                $name=rtrim(substr($header,0,100),"\0");
                $prefix=rtrim(substr($header,345,155),"\0");
                if($prefix!=='')$name=$prefix.'/'.$name;
                if(substr($name,0,2)==='./')$name=substr($name,2);
                $name=rtrim($name,'/');
                $type=$header[156];$size=rtrim(substr($header,124,12)," \0");
                if(!preg_match('/\A[0-7]+\z/D',$size)||!in_array($type,array('0',"\0",'5'),true))throw new \RuntimeException('Unsupported archive entry');
                $length=(int)octdec($size);
                if($length<0||$length>filesize($archive)*8)throw new \RuntimeException('Unsupported archive entry size');
                if($name===''||$name==='.'){
                    if($type!=='5'||$length!==0)throw new \RuntimeException('Unexpected archive root');
                    continue;
                }
                if(!preg_match('/\A[A-Za-z0-9_.\/+ -]+\z/D',$name)||array_intersect(explode('/',$name),array('','.','..')))throw new \RuntimeException('Unsafe archive entry');
                if($type==='5'){if($length!==0)throw new \RuntimeException('Unexpected directory content');continue;}
                $data=$read($length);
                $padding=(512-($length%512))%512;if($padding)$read($padding);
                // Only trusted runtime source is needed; no upstream test/fixture PHP is written.
                if(preg_match('~/(?:Tests|tests|Docs|docs|TestUtils)/~',$name))continue;
                if(!preg_match('~\A(?:vendor/|phpcs-rulesets/)~',$name))continue;
                if(!preg_match('/\.(?:php|xml|json)\z/i',$name))continue;
                $path=$dir.'/'.$name;$parent=dirname($path);
                if(!is_dir($parent)&&!mkdir($parent,0700,true))throw new \RuntimeException('Standards directory unavailable');
                if(file_exists($path)||file_put_contents($path,$data,LOCK_EX)!==$length)throw new \RuntimeException('Standards file write failed');
            }
        }finally{gzclose($stream);}
    }

    private static function boot(): void
    {
        if(self::$profiles!==null)return;
        if(self::$failure)throw new \RuntimeException('Standards unavailable');
        self::$failure=true;
        // Never mix PHP_CodeSniffer or standards libraries from another installed plugin.
        foreach(array_merge(get_declared_classes(),get_declared_interfaces(),get_declared_traits()) as $class){
            if(preg_match('/\A(?:PHP_CodeSniffer|WordPressCS|PHPCSUtils|PHPCSExtra|PluginCheckCS|VariableAnalysis|WordPressVIPMinimum)\\\\/i',$class))
                throw new \RuntimeException('Another standards library is already loaded');
        }
        if(defined('PHP_CODESNIFFER_IN_TESTS')||defined('PHP_CODESNIFFER_CBF')||defined('PHP_CODESNIFFER_VERBOSITY')||defined('T_OPEN_SHORT_ARRAY'))
            throw new \RuntimeException('Another standards library is already loaded');
        self::$root=self::extract();
        $vendor=self::$root.'/vendor/';
        define('PHP_CODESNIFFER_VERBOSITY',0);
        define('PHP_CODESNIFFER_CBF',false);
        require_once $vendor.'squizlabs/php_codesniffer/autoload.php';
        // Initialize PHPCS custom token constants before constructing any ruleset.
        new \PHP_CodeSniffer\Util\Tokens();
        // All autoload paths below refer exclusively to the pinned package.
        $paths=array('wp-coding-standards/wpcs','phpcsstandards/phpcsutils','phpcsstandards/phpcsextra',
            'automattic/vipwpcs','sirbrillig/phpcs-variable-analysis','plugin-check/phpcs-sniffs');
        $installed=array();foreach($paths as $path)$installed[]=$vendor.$path;
        \PHP_CodeSniffer\Config::setConfigData('installed_paths',implode(',',$installed),true);
        // PHPCSUtils has utilities, not a ruleset. Register the trusted path explicitly.
        \PHP_CodeSniffer\Autoload::addSearchPath($vendor.'phpcsstandards/phpcsutils/PHPCSUtils','PHPCSUtils');
        \PHP_CodeSniffer\Autoload::addSearchPath($vendor.'sirbrillig/phpcs-variable-analysis/VariableAnalysis','VariableAnalysis');
        $standards=array('wpcs'=>$vendor.'wp-coding-standards/wpcs/WordPress/ruleset.xml',
            'plugin_check'=>self::$root.'/phpcs-rulesets/plugin-review.xml');
        $profiles=array();
        foreach($standards as $name=>$standard){
            // Config's CLI constructor reads argv/stdin and searches the working directory.
            // Initialize the official Config object with its public defaults instead.
            $reflection=new \ReflectionClass(\PHP_CodeSniffer\Config::class);
            $config=$reflection->newInstanceWithoutConstructor();
            $config->dieOnUnknownArg=false;
            $config->restoreDefaults();
            $config->standards=array($standard);
            $config->exclude=array_merge(self::EXCLUDED,self::COSMETIC);
            $config->annotations=false;
            $config->cache=false;
            $config->parallel=1;
            $config->quiet=true;
            $config->reportWidth=80;
            $config->errorSeverity=1;
            $config->warningSeverity=1;
            $rules=new \PHP_CodeSniffer\Ruleset($config);
            if(!$rules->sniffCodes||array_intersect($config->exclude,array_keys($rules->sniffCodes)))throw new \RuntimeException('Ruleset safety policy not applied');
            $profiles[$name]=array($config,$rules);
        }
        self::$profiles=$profiles;self::$failure=false;
    }

    /** Load rules before reading an inspected file; no target data participates in setup. */
    public static function prepare(?string $cacheRoot=null): void
    {
        if(self::$profiles===null)self::$cacheRoot=$cacheRoot;
        $level=ob_get_level();ob_start();
        $errors=error_reporting();$libxml=libxml_use_internal_errors(true);
        try{self::boot();}
        finally{
            error_reporting($errors);libxml_clear_errors();libxml_use_internal_errors($libxml);
            while(ob_get_level()>$level)ob_end_clean();
        }
    }

    /** Inspect a PHP string with genuine upstream rule IDs and messages. */
    public static function inspect(string $code,string $relative): array
    {
        if($relative===''||strpos($relative,'\\')!==false||preg_match('/[\x00-\x1f\x7f]/',$relative)||array_intersect(explode('/',$relative),array('','.','..')))
            throw new \RuntimeException('Invalid relative path');
        $level=ob_get_level();ob_start();
        $errors=error_reporting();$libxml=libxml_use_internal_errors(true);
        try{
            self::boot();
            $results=array();
            foreach(self::$profiles as $name=>$profile){
                list($config,$rules)=$profile;
                $file=new \PHP_CodeSniffer\Files\File(self::$root.'/source/'.$relative,$rules,$config);
                $file->setContent($code);
                $file->process();
                if($file->ignored)throw new \RuntimeException('Source tokenizer did not finish');
                foreach(array('error'=>$file->getErrors(),'warning'=>$file->getWarnings()) as $type=>$lines){
                    foreach($lines as $line=>$columns)foreach($columns as $column=>$findings)foreach($findings as $finding){
                        $id=$finding['source']??'';
                        $message=$finding['message']??'';
                        if(!is_string($id)||!preg_match('/\A[A-Za-z0-9_.-]{1,160}\z/D',$id)||!is_string($message))throw new \RuntimeException('Invalid upstream finding');
                        // Match the existing storage and export contract. Never include a path from PHPCS.
                        $message=preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/',' ',$message);
                        if(!is_string($message)||$message===''||strlen($message)>4096||preg_match('//u',$message)!==1)throw new \RuntimeException('Invalid upstream finding');
                        $key=hash('sha256',implode("\0",array($line,$column,$id,$message,$type,(int)$finding['severity'])));
                        if(isset($results[$key])){$results[$key]['profiles'][]=$name;continue;}
                        $results[$key]=array('file'=>$relative,'line'=>(int)$line,'column'=>(int)$column,'code'=>$id,
                            'type'=>$type,'severity'=>(int)$finding['severity'],'message'=>$message,'profiles'=>array($name));
                    }
                }
                $file->cleanUp();
            }
            return array_values($results);
        }finally{
            error_reporting($errors);libxml_clear_errors();libxml_use_internal_errors($libxml);
            while(ob_get_level()>$level)ob_end_clean();
        }
    }
}
