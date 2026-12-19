<?php
namespace UIBMS\WPInternals\Admin;
if(!defined('ABSPATH'))exit;
require_once __DIR__.'/DateDisplay.php';
require_once dirname(__DIR__).'/Support/RequestInput.php';
use UIBMS\WPInternals\Support\RequestInput;

require_once __DIR__.'/ComponentText.php';
require_once __DIR__.'/EvidenceText.php';
require_once dirname(__DIR__).'/Diagnostics/ComponentReport.php';

use UIBMS\WPInternals\Diagnostics\ComponentAccess;
use UIBMS\WPInternals\Diagnostics\ComponentInventory;
use UIBMS\WPInternals\Diagnostics\ComponentReport;
use UIBMS\WPInternals\Diagnostics\Storage;

/** Native GET navigation and separately authorized POST collection. */
final class Components
{
    private static function t(string $s): string{return TextCatalog::get($s);}
    private static function e($s): void{echo esc_html((string)$s);}
    public static function url(string $id,array $extra=array()): string
    {
        if(!isset(ComponentText::TITLES[$id]))$id='components.plugins';
        return admin_url('admin.php?'.http_build_query(array('page'=>'wp-internals','wpi_view'=>'components','wpi_category'=>$id)+$extra,'','&',PHP_QUERY_RFC3986));
    }
    private static function value(string $v): string{return $v===''?__('Not verified', 'site-internals'):$v;}
    public static function render(): void
    {
        if (!current_user_can('manage_options')) return;
        $id=RequestInput::get('wpi_category','components.plugins');
        if(!is_string($id)||!isset(ComponentText::TITLES[$id]))$id='components.plugins';
        require_once __DIR__.'/ComponentActions.php';
        if($id==='components.vulnerabilities'){
            self::workspace($id,ComponentActions::advisoryAllowed(),null,null,null,array(),'all','',1,array());return;
        }
        $allowed=ComponentAccess::allowed($id);$latest=null;$usable=null;$summary=null;$choices=array();
        if($allowed){
            try{
                global $wpdb;
                $summary=(new Storage($wpdb))->componentLatest($id);
                $latest=ComponentReport::read($id);$usable=ComponentReport::read($id,true);
                if(in_array($id,array('components.files','components.ownership'),true))$choices=ComponentReport::selections();
            }catch(\Throwable $error){}
        }
        $filter=RequestInput::get('wpi_filter','all');$search=RequestInput::search('wpi_search');$page=RequestInput::get('wpi_page','1');
        if(!is_string($filter)||!in_array($filter,array('all','active','network','inactive','parent','mu','dropin','missing_reference','unknown'),true))$filter='all';
        if(!is_string($search)||strlen($search)>96||!preg_match('/\A[\p{L}\p{N} .,_()+&!:/-]*\z/uD',$search))$search='';
        if(!is_string($page)||!preg_match('/\A[1-9][0-9]?\z/D',$page))$page='1';
        if(!ComponentAccess::allowed($id)){$allowed=false;$summary=$latest=$usable=null;$choices=array();}
        $work=$allowed?ComponentActions::context($id,$summary&&$latest&&$summary['run']===$latest['run']?$latest:null):null;
        self::workspace($id,$allowed,$summary,$latest,$usable,$choices,$filter,$search,(int)$page,$work);
    }
    /** Visible narrow-layout labels; native table headers remain the accessible labels. */
    public static function cellLabel(string $label): void
    {echo '<span class="wpi-component-cell-label" aria-hidden="true">'.esc_html(TextCatalog::get($label)).'</span>';}
    public static function displayName(array $row): string
    {
        if($row['name']!==substr($row['id'],0,96))return $row['name'];
        $id=$row['id'];$parts=explode('/',$id);
        $label=count($parts)>1?$parts[0]:preg_replace('/\.php$/D','',$id);
        return $label!==''?$label:$row['name'];
    }
    public static function componentName(array $row): void
    {
        ?><span class="wpi-component-name"><?php self::e(self::displayName($row)); ?></span><?php
        if(self::displayName($row)!==$row['name']): ?><small class="wpi-component-id"><?php self::e(__('Recorded identifier; name unavailable', 'site-internals')); ?></small><?php endif;
    }
    public static function identityDetails(array $row,bool $metadataOnly=false): void
    {
        ?><details class="wpi-component-identity"><summary aria-label="<?php echo esc_attr(__('Technical details', 'site-internals').' — '.$row['name']); ?>"><?php self::e(__('Technical details', 'site-internals')); ?></summary><small class="wpi-component-id"><?php self::e($row['id']); ?></small><?php if($metadataOnly): ?><small><?php self::e(__('Recorded metadata only', 'site-internals')); ?></small><?php endif; ?></details><?php
    }
    /** UI-025 native inventory disclosure; title and technical identity from the same retained row. */
    private static function inventoryIdentity(array $row): void
    {
        ?><details class="wpi-component-record-identity">
            <summary aria-label="<?php echo esc_attr(__('Technical details', 'site-internals').' — '.$row['name']); ?>"><span class="wpi-component-record-title"><?php self::componentName($row); ?><small class="wpi-component-id"><?php self::e($row['kind']); ?></small></span></summary>
            <div class="wpi-component-record-technical"><span class="wpi-component-cell-label"><?php self::e(__('Recorded identifier', 'site-internals')); ?></span><small class="wpi-component-id"><?php self::e($row['id']); ?></small>
                <small class="wpi-muted"><?php self::e(__('Recorded declarations, not a compatibility assessment.', 'site-internals')); ?></small>
                <dl class="wpi-component-record-declarations">
                    <?php foreach(array('wp_min'=>'Declared WordPress minimum','php_min'=>'Declared PHP minimum','tested'=>'Declared tested up to') as $field=>$label): ?>
                    <div><dt><?php self::e(TextCatalog::get($label)); ?></dt><dd><?php self::e(self::value($row[$field])); ?></dd></div>
                    <?php endforeach; ?>
                </dl>
            </div>
        </details><?php
    }
    /** Project recorded evidence only; no new observation or synthetic counts. */
    private static function summaryFacts(array $finding,string $id): void
    {
        $primary=array(
            'components.plugins'=>array('observed_components'=>'Observed installed','active_components'=>'Active on this site','inactive_components'=>'Inactive','network_active_components'=>'Network-active'),
            'components.themes'=>array('observed_components'=>'Observed installed','active_components'=>'Active on this site','inactive_components'=>'Inactive','parent_themes'=>'Active parent'),
            'components.special'=>array('mu_files'=>'Must-use loaders','dropin_files'=>'Drop-ins','external_object_cache_active'=>'External cache flag'),
            'components.requirements'=>array('requirements_verified'=>'Minimums verified','requirements_unknown'=>'Unverified minimums','wp_below_minimum'=>'Below WP minimum','php_below_minimum'=>'Below PHP minimum'),
            'components.dependencies'=>array('dependency_edges'=>'Declared references','missing_dependencies'=>'Missing','inactive_dependencies'=>'Inactive','unknown_dependencies'=>'Unverified'),
            'components.updates'=>array('updates_reported'=>'Updates reported','no_update_reported'=>'None reported','updates_unknown'=>'Unverified','auto_update_selected'=>'Auto-update selected'),
            'components.files'=>array('regular_files'=>'Observed files','directories'=>'Directories','logical_bytes'=>'Logical size','symbolic_links'=>'Symbolic links not followed'),
            'components.ownership'=>array('ownership_verified'=>'Unique root verified','directory_scope'=>'Directory scope')
        )[$id]??array();
        $facts=EvidenceText::rows($finding,true);$visible=array();$technical=array();
        foreach($facts as $fact){
            if(isset($primary[$fact[4]]))$visible[]=array(TextCatalog::get($primary[$fact[4]]),$fact[1]);
            else $technical[]=$fact;
        }
        if($visible): ?><dl class="wpi-component-metrics"><?php foreach($visible as $fact): ?><div><dt><?php self::e($fact[0]); ?></dt><dd><?php self::e($fact[1]); ?></dd></div><?php endforeach; ?></dl><?php endif;
        if($technical): ?><details class="wpi-component-disclosure"><summary><?php self::e(__('Technical summary', 'site-internals')); ?></summary><dl class="wpi-component-facts"><?php foreach($technical as $fact): ?><dt><?php self::e($fact[0]); ?></dt><dd><?php self::e($fact[1]); ?></dd><?php endforeach; ?></dl></details><?php endif;
    }
    private static function record(array $r,string $id,string $filter,string $search,int $page,bool $older=false,?array $work=null): void
    {
        $rows=array_values(array_filter($r['rows'],static function($row)use($filter,$search){
            return ($filter==='all'||$row['state']===$filter)&&($search===''||stripos($row['name'],$search)!==false||stripos($row['id'],$search)!==false);
        }));
        // Available/attention rows first, then incomplete data, with stable native identity.
        usort($rows,static function($a,$b){
            $rank=static function($r){return $r['issue']!=='none'?0:($r['state']==='missing_reference'||$r['state']==='unknown'?2:1);};
            return ($rank($a)<=>$rank($b))?:strcmp($a['id'],$b['id']);
        });
        $pages=max(1,(int)ceil(count($rows)/20));$page=min(max(1,$page),$pages);
        $inventory=in_array($id,array('components.plugins','components.themes'),true);
        ?><section class="panel stack wpi-component-report" aria-label="<?php self::e(TextCatalog::get($older?'Last retained usable detail':'Recorded component detail')); ?>">
            <h4><?php self::e(TextCatalog::get($older?'Last retained usable detail (not a new result)':'Recorded component detail')); ?></h4>
            <p class="wpi-muted"><?php self::e(DateDisplay::format($r['at']).' · '.($r['context']==='manual_cli'?__('Manual WP-CLI', 'site-internals'):__('Manual web', 'site-internals'))); ?></p>
            <?php if(!$r['complete']||!$r['detail_complete']): ?><p><?php self::e(__('Incomplete or limited detail. The recorded rows are not a complete installation inventory.', 'site-internals')); ?></p><?php endif; ?>
            <?php if(!$older&&!in_array($id,array('components.files','components.ownership'),true)): ?>
            <details class="wpi-component-disclosure"<?php if($filter!=='all'||$search!=='')echo ' open'; ?>><summary><?php self::e(__('Search and filter', 'site-internals')); ?> · <?php self::e(count($rows)); ?></summary><form method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>" class="wpi-component-filter">
                <input type="hidden" name="page" value="wp-internals"><input type="hidden" name="wpi_view" value="components">
                <input type="hidden" name="wpi_category" value="<?php echo esc_attr($id); ?>">
                <label><?php self::e(__('Search retained names', 'site-internals')); ?><input name="wpi_search" type="search" maxlength="96" value="<?php echo esc_attr($search); ?>"></label>
                <label><?php self::e(__('Activation state', 'site-internals')); ?><select name="wpi_filter">
                    <?php foreach(array('all','active','network','inactive','parent','mu','dropin','missing_reference','unknown') as $v): ?>
                        <option value="<?php echo esc_attr($v); ?>"<?php if($v===$filter)echo ' selected'; ?>><?php self::e($v==='all'?__('All states', 'site-internals'):ComponentText::state($v)); ?></option>
                    <?php endforeach; ?>
                </select></label><button type="submit"><?php self::e(__('Filter recorded detail', 'site-internals')); ?></button>
            </form></details><?php endif; ?>
            <p class="wpi-muted"><?php self::e(sprintf(
                /* translators: %d: number of matching retained component rows. */
                __('%d retained rows match this selection.', 'site-internals'),count($rows))); ?></p>
            <?php if(!$rows): ?><p><?php self::e(__('No matching retained component detail. This is not proof that no issue exists.', 'site-internals')); ?></p><?php else: ?>
            <?php if($work!==null&&!$older)ComponentActions::bulkForm($id); ?>
            <div class="wpi-component-table<?php if($inventory)echo ' wpi-component-inventory'; ?>"><table role="table"><thead role="rowgroup"><tr role="row"><th role="columnheader" scope="col"><?php self::e(__('Component', 'site-internals')); ?></th><th role="columnheader" scope="col"><?php self::e(__('Recorded state', 'site-internals')); ?></th><th role="columnheader" scope="col"><?php self::e(__('Observed detail', 'site-internals')); ?></th><?php if($work!==null&&!$older): ?><th role="columnheader" scope="col"><?php self::e(__('Auto-update', 'site-internals')); ?></th><th role="columnheader" scope="col"><?php self::e(__('Update', 'site-internals')); ?></th><?php endif; ?></tr></thead><tbody role="rowgroup">
            <?php foreach(array_slice($rows,($page-1)*20,20) as $row): ?>
                <tr role="row"><th role="rowheader" scope="row"><?php if($inventory): self::inventoryIdentity($row); else: self::componentName($row); ?><small class="wpi-component-id"><?php self::e($row['kind']); ?></small><?php endif; ?></th>
                    <td role="cell" class="wpi-component-state"><?php self::cellLabel('Recorded state'); ?><span><?php self::e(ComponentText::state($row['state'])); ?></span><span class="wpi-component-version"><?php self::e(__('Version', 'site-internals').': '.self::value($row['version'])); ?></span></td>
                    <td role="cell" class="wpi-component-observed"><?php self::cellLabel('Observed detail'); ?><?php if($row['issue']!=='none'): ?><p><?php self::e(ComponentText::issue($row['issue'])); ?></p><?php endif; ?>
                        <?php if($id==='components.updates'): ?><p><?php self::e(ComponentText::update($row['update'])); ?><?php if($row['new_version']!==''): ?> · <span class="wpi-component-version"><?php self::e($row['new_version']); ?></span><?php endif; ?></p><small><?php self::e(__('Stored auto-update selection', 'site-internals').': '.TextCatalog::get(array('enabled'=>'Enabled','disabled'=>'Disabled','unknown'=>'Not verified')[$row['preference']])); ?></small>
                        <?php elseif($id==='components.requirements'): ?><small><?php self::e(__('Requires WordPress', 'site-internals').': '.self::value($row['wp_min'])); ?><br><?php self::e(__('Requires PHP', 'site-internals').': '.self::value($row['php_min'])); ?><br><?php self::e(__('Tested up to', 'site-internals').': '.self::value($row['tested'])); ?></small>
                        <?php elseif($id==='components.dependencies'): ?><small><?php self::e(__('Declared slugs', 'site-internals').': '.($row['deps']?implode(', ',$row['deps']):__('None recorded', 'site-internals'))); ?></small>
                        <?php elseif($row['kind']==='theme'): ?><small><?php self::e(TextCatalog::get(array('block'=>'Block template observed','classic'=>'Classic metadata','unknown'=>'Theme type unverified')[$row['format']])); ?><?php if($row['parent']!==''){self::e(' · '.__('Declared parent', 'site-internals').': '.$row['parent']);} ?></small>
                        <?php endif; ?>
                        <?php if(!$inventory): self::identityDetails($row,$row['issue']==='none'&&$row['kind']!=='theme'&&!in_array($id,array('components.updates','components.requirements','components.dependencies'),true));
                        elseif($row['issue']==='none'&&$row['kind']!=='theme'): ?><small><?php self::e(__('Recorded metadata only', 'site-internals')); ?></small><?php endif; ?>
                    </td><?php if($work!==null&&!$older)ComponentActions::rowControls($id,$row,$work); ?></tr>
            <?php endforeach; ?></tbody></table></div><?php endif; ?>
            <?php if(!$older&&$pages>1): ?><div class="cluster">
                <?php if($page>1): ?><a href="<?php echo esc_url(self::url($id,array('wpi_filter'=>$filter,'wpi_search'=>$search,'wpi_page'=>$page-1))); ?>"><?php self::e(__('Previous page', 'site-internals')); ?></a><?php endif; ?>
                <span><?php self::e(sprintf(
                    /* translators: %1$d: current page; %2$d: total pages. */
                    __('Page %1$d of %2$d', 'site-internals'),$page,$pages)); ?></span>
                <?php if($page<$pages): ?><a href="<?php echo esc_url(self::url($id,array('wpi_filter'=>$filter,'wpi_search'=>$search,'wpi_page'=>$page+1))); ?>"><?php self::e(__('Next page', 'site-internals')); ?></a><?php endif; ?>
            </div><?php endif; ?>
        </section><?php
    }
    private static function navIcon(string $id): void
    {
        $paths=array(
            'components.plugins'=>'M8 3v5m8-5v5M6 8h12v3a6 6 0 0 1-12 0V8Zm6 9v4',
            'components.themes'=>'M3 4h18v16H3zM3 9h18M9 9v11',
            'components.special'=>'M12 3 3 8l9 5 9-5-9-5ZM3 12l9 5 9-5M3 16l9 5 9-5',
            'components.requirements'=>'M12 3 3 7v5c0 5 5 8 9 10 4-2 9-5 9-10V7l-9-4Zm-4 9 3 3 5-6',
            'components.dependencies'=>'M9 7H4v5h5m6-5h5v5h-5m-6 0v5h6v-5M9 9h6',
            'components.vulnerabilities'=>'M12 3 3 7v5c0 5 5 8 9 10 4-2 9-5 9-10V7l-9-4Zm0 5v5m0 3v1',
            'components.updates'=>'M20 10a8 8 0 0 0-14-5L3 8m0-5v5h5m-4 6a8 8 0 0 0 14 5l3-3m0 5v-5h-5',
            'components.files'=>'M3 6h7l2 2h9v12H3zM3 8V6',
            'components.ownership'=>'M12 3a5 5 0 1 1 0 10 5 5 0 0 1 0-10ZM4 21v-2a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v2'
        );
        ?><svg class="wpi-component-nav-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="<?php echo esc_attr($paths[$id]??$paths['components.plugins']); ?>"></path></svg><?php
    }
    public static function workspace(string $id,bool $allowed,?array $summary,?array $latest,?array $usable,array $choices=array(),string $filter='all',string $search='',int $page=1,?array $work=null): void
    {
        ?><section id="wpi-components" class="stack<?php if(in_array($id,array('components.plugins','components.themes'),true))echo ' wpi-component-inventory-view'; ?>" aria-labelledby="wpi-components-heading">
            <header class="panel wpi-section-head"><div><h2 id="wpi-components-heading"><?php self::e(__('Themes & Plugins', 'site-internals')); ?></h2>
                <p class="wpi-muted"><?php self::e(__('On-demand native component diagnostics. Opening this page never scans files, refreshes updates or changes components.', 'site-internals')); ?></p></div></header>
            <div class="wpi-component-layout">
                <nav class="wpi-component-navigation" aria-label="<?php self::e(__('Component diagnostic categories', 'site-internals')); ?>">
                    <?php foreach(array(
                        'Inventory'=>array('components.plugins','components.themes','components.special'),
                        'Assessment'=>array('components.requirements','components.dependencies','components.vulnerabilities'),
                        'Maintenance'=>array('components.updates'),
                        'Inspection'=>array('components.files','components.ownership')
                    ) as $label=>$categories): ?>
                    <div class="wpi-component-nav-group">
                        <p class="wpi-component-nav-label"><?php self::e(TextCatalog::get($label)); ?></p>
                        <?php foreach($categories as $category): ?>
                        <a class="wpi-component-nav-link" href="<?php echo esc_url(self::url($category)); ?>"<?php if($category===$id)echo ' aria-current="page"'; ?>>
                            <?php self::navIcon($category); ?><span class="wpi-component-nav-title"><?php self::e(ComponentText::title($category)); ?></span>
                            <span class="wpi-infra-chevron" aria-hidden="true"></span>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endforeach; ?>
                </nav>
                <div class="wpi-infra-panes stack wpi-component-pane">
                    <?php if($id==='components.vulnerabilities'):
                        require_once __DIR__.'/ComponentActions.php';
                        ComponentActions::advisoryWorkspace($allowed,$work['items']??null,$work['reports']??null);
                    else: ?>
                    <section class="panel stack wpi-component-toolbar"><h3><?php if(in_array($id,array('components.plugins','components.themes'),true))self::navIcon($id); self::e(ComponentText::title($id)); ?></h3>
                    <?php if(!$allowed): ?><p role="status"><?php self::e(__('Component diagnostics restricted. Installation-wide inventory requires native component capabilities and network authority on multisite.', 'site-internals')); ?></p>
                        <a href="<?php echo esc_url(admin_url('admin.php?page=wp-internals&wpi_view=site_info')); ?>"><?php self::e(__('Open Site information', 'site-internals')); ?></a>
                    <?php else:
                        $selected=in_array($id,array('components.files','components.ownership'),true); ?>
                        <div class="wpi-component-work-controls">
                        <?php if(!$selected||$choices): ?>
                        <form class="wpi-action wpi-component-run" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                            <input type="hidden" name="action" value="wpi_run_diagnostics">
                            <?php wp_nonce_field('wpi_run_components_'.$id,'wpi_nonce',false); ?>
                            <?php if($selected): ?><label><?php self::e(__('Component from retained inventory', 'site-internals')); ?><select name="wpi_choice" required>
                                <option value=""><?php self::e(__('Select component', 'site-internals')); ?></option>
                                <?php foreach($choices as $token=>$row): ?><option value="<?php echo esc_attr($token); ?>"><?php self::e($row['name'].' · '.$row['kind'].' · '.$row['id']); ?></option><?php endforeach; ?>
                            </select></label><?php endif; ?>
                            <button type="submit" class="primary" name="wpi_group" value="<?php echo esc_attr($id); ?>"><?php self::e(__('Run selected check', 'site-internals')); ?></button>
                        </form>
                        <?php else: ?><p><?php self::e(__('Run an authorized inventory check first. Only complete retained component identities can be selected.', 'site-internals')); ?></p><?php endif; ?>
                        <?php if($work!==null)ComponentActions::maintenanceControls($id); ?>
                        <a href="<?php echo esc_url(admin_url('admin.php?page=wp-internals&wpi_view=findings&wpi_tab=history&wpi_area=components&wpi_check='.$id.'&wpi_lane=manual_web')); ?>"><?php self::e(__('Review recorded history', 'site-internals')); ?></a>
                        </div>
                        <?php if($work!==null): ?><small class="wpi-muted"><?php self::e(__('Native update checks may send component metadata and site context to configured providers.', 'site-internals')); ?></small><?php endif; ?>
                    <?php endif; ?>
                    <details class="wpi-component-disclosure"><summary><?php self::e(TextCatalog::get('About diagnostics'.($work!==null?' and native maintenance':''))); ?></summary>
                        <p><?php self::e(ComponentText::explanation($id)); ?></p>
                        <?php if($work!==null&&$allowed)ComponentActions::maintenanceExplanation(); ?>
                    </details>
                    </section>
                    <?php if($work!==null&&$allowed)ComponentActions::maintenance($id,$work,null,true); ?>
                    <?php if($allowed): ?>
                        <?php if($summary!==null): $f=$summary['finding']; ?>
                        <section class="panel stack"><h4><?php self::e(__('Latest recorded summary', 'site-internals')); ?></h4>
                            <p class="wpi-muted"><?php self::e(DateDisplay::format($f['measured_at']).' · '.TextCatalog::get($f['status']==='warning'?'Needs attention':($f['status']==='information'?'Information':($f['status']==='restricted'?'Restricted':'Not verified')))); ?></p>
                            <p><?php self::e(ComponentText::description($f)); ?></p>
                            <?php self::summaryFacts($f,$id); ?>
                        </section>
                        <?php else: ?><section class="panel"><h4><?php self::e(__('No recorded component observation', 'site-internals')); ?></h4><p><?php self::e(__('Run the selected check to collect local evidence. No discovery occurs on this page.', 'site-internals')); ?></p></section><?php endif; ?>
                        <?php if($latest!==null&&$summary!==null&&$latest['run']===$summary['run']): self::record($latest,$id,$filter,$search,$page,false,$work);
                        elseif($summary!==null): ?><p class="panel" role="status"><?php self::e(__('Matching detailed report is unavailable for the latest summary. Earlier detail must not be interpreted as the latest result.', 'site-internals')); ?></p><?php endif; ?>
                        <?php if($usable!==null&&($latest===null||$summary===null||$latest['run']!==$summary['run']||$latest['run']!==$usable['run'])):
                            self::record($usable,$id,'all','',1,true);
                        endif; ?>
                    <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section><?php
    }
}
