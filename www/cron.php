<?php
// 跳过授权验证（定时任务脚本不需要授权验证，已有独立的密钥验证机制）
define('SKIP_AUTH_CHECK', true);
$nosession = true;
require './includes/common.php';

// 引入支付宝免CK账单查询类
require_once(PLUGIN_ROOT . 'alipaynck/inc/AlipayBillQuery.php');
// 引入企业微信支付API类
require_once(PLUGIN_ROOT . 'workwxpay/inc/WorkWxPayApi.php');

if (function_exists("set_time_limit"))
{
	@set_time_limit(0);
}
if (function_exists("ignore_user_abort"))
{
	@ignore_user_abort(true);
}

@header('Content-Type: text/html; charset=UTF-8');

if(empty($conf['cronkey']))exit("请先设置好监控密钥");
if(!is_string($_GET['key'] ?? null) || !hash_equals((string)$conf['cronkey'], $_GET['key']))exit("监控密钥不正确");

// 防止并发执行 - 使用文件锁机制
$cronLockFile = SYSTEM_ROOT . 'cache/cron.lock';
$cronLockHandle = fopen($cronLockFile, 'c');
if (!$cronLockHandle) {
    exit("无法创建锁文件");
}

// 尝试获取非阻塞排他锁
if (!flock($cronLockHandle, LOCK_EX | LOCK_NB)) {
    fclose($cronLockHandle);
    exit("定时任务正在执行中，请稍后再试");
}

// 注册释放锁的函数
register_shutdown_function(function() use ($cronLockHandle) {
    flock($cronLockHandle, LOCK_UN);
    fclose($cronLockHandle);
});

// 写入当前执行信息
$lockInfo = [
    'pid' => getmypid(),
    'time' => date('Y-m-d H:i:s'),
    'do' => isset($_GET['do']) ? $_GET['do'] : 'all'
];
fwrite($cronLockHandle, json_encode($lockInfo));

function cron_log_start($DB, $type, $deferred = false) {
    $task = $DB->getRow("SELECT id FROM pre_cron_task WHERE type=:type LIMIT 1", [':type'=>$type]);
    $taskId = $task ? $task['id'] : 0;
    
    // 延迟模式：不立即写入数据库，等 cron_log_end 时根据实际情况决定是否写入
    // 用于高频监控任务（如 alipaynck、workwxpay），减少无效日志
    if ($deferred) {
        return ['log_id' => 0, 'task_id' => $taskId, 'start_time' => microtime(true), 'deferred' => true, 'type' => $type];
    }
    
    $DB->insert('cron_log', [
        'task_id' => $taskId,
        'task_type' => $type,
        'start_time' => 'NOW()',
        'status' => 0,
        'trigger_type' => isset($_GET['internal']) ? 0 : 1,
        'trigger_ip' => real_ip()
    ]);
    return ['log_id' => $DB->lastInsertId(), 'task_id' => $taskId, 'start_time' => microtime(true), 'deferred' => false];
}

function cron_log_end($DB, $logInfo, $status, $result, $errorMsg = null) {
    $duration = round((microtime(true) - $logInfo['start_time']) * 1000);
    
    // 延迟模式：只在有实际操作时才写入日志（用于高频监控任务 alipaynck、workwxpay）
    if (!empty($logInfo['deferred'])) {
        // 解析结果，判断是否有实际操作
        $hasAction = false;
        
        // 匹配格式：记录:X，匹配:X，错误:X
        // 使用更宽松的正则，支持中英文冒号
        if (preg_match('/记录[:：](\d+)/u', $result, $m) && intval($m[1]) > 0) $hasAction = true;
        if (preg_match('/匹配[:：](\d+)/u', $result, $m) && intval($m[1]) > 0) $hasAction = true;
        if (preg_match('/错误[:：](\d+)/u', $result, $m) && intval($m[1]) > 0) $hasAction = true;
        
        // 失败时也记录（status=2 表示失败）
        if ($status == 2) $hasAction = true;
        
        // 没有实际操作，不写入日志，直接返回
        if (!$hasAction) {
            // 只更新 task 表的最后执行时间，不写入日志
            if ($logInfo['task_id'] > 0) {
                $DB->update('cron_task', [
                    'last_time' => 'NOW()',
                    'last_status' => $status,
                    'last_result' => $result,
                    'updated_at' => 'NOW()'
                ], ['id' => $logInfo['task_id']]);
            }
            return;
        }
        
        // 有实际操作，插入日志
        $DB->insert('cron_log', [
            'task_id' => $logInfo['task_id'],
            'task_type' => $logInfo['type'],
            'start_time' => 'NOW()',
            'end_time' => 'NOW()',
            'status' => $status,
            'result' => $result,
            'error_msg' => $errorMsg,
            'duration' => $duration,
            'trigger_type' => isset($_GET['internal']) ? 0 : 1,
            'trigger_ip' => real_ip()
        ]);
    } else {
        $DB->update('cron_log', [
            'end_time' => 'NOW()',
            'status' => $status,
            'result' => $result,
            'error_msg' => $errorMsg,
            'duration' => $duration
        ], ['id' => $logInfo['log_id']]);
    }
    
    // 更新任务表（延迟模式已处理的情况除外）
    if (empty($logInfo['deferred']) && $logInfo['task_id'] > 0) {
        $DB->update('cron_task', [
            'last_time' => 'NOW()',
            'last_status' => $status,
            'last_result' => $result,
            'updated_at' => 'NOW()'
        ], ['id' => $logInfo['task_id']]);
        
        if ($status == 1) {
            $DB->exec("UPDATE pre_cron_task SET fail_count=0 WHERE id=:id", [':id'=>$logInfo['task_id']]);
        }
    }
}

if($_GET['do']=='settle'){
	$logInfo = cron_log_start($DB, 'settle');
	$settle_time=getSetting('settle_time', true);
	if(strtotime($settle_time)>=strtotime(date("Y-m-d").' 00:00:00')){
		cron_log_end($DB, $logInfo, 1, '自动生成结算列表今日已完成');
		exit('自动生成结算列表今日已完成');
	}
	$rs=$DB->query("SELECT * from pre_user where money>={$conf['settle_money']} and settle=1 and status=1 and account is not null and username is not null");
	$i=0;
	$allmoney=0;
	while($row = $rs->fetch())
	{
		if($conf['cert_force']==1 && $row['cert']==0){
			continue;
		}
		$i++;
		$settle_rate = $conf['settle_rate'];
		$group = getGroupConfig($row['gid']);
		if(isset($group['settle_open']) && $group['settle_open'] > 0){
			if($group['settle_open'] == 2) continue;
		}elseif($conf['settle_open']!=1 && $conf['settle_open']!=3) continue;
		if(isset($group['settle_rate'])) $settle_rate = $group['settle_rate'];
		if($row['remain_money'] > 0){
			if(strpos($row['remain_money'], '%') !== false){
				$remain_rate = floatval(str_replace('%', '', $row['remain_money']));
				if($remain_rate > 0 && $remain_rate < 100){
					$row['money'] = round($row['money'] * (1 - $remain_rate / 100), 2);
				}else{
					$row['money'] = round($row['money'] - $row['remain_money'], 2);
				}
			}else{
				$row['money'] = round($row['money'] - $row['remain_money'], 2);
			}
		}
		if($row['money']<$conf['settle_money']) continue;
		if($settle_rate>0){
			$fee=round($row['money']*$settle_rate/100,2);
			if(!empty($conf['settle_fee_min']) && $fee<$conf['settle_fee_min'])$fee=$conf['settle_fee_min'];
			if(!empty($conf['settle_fee_max']) && $fee>$conf['settle_fee_max'])$fee=$conf['settle_fee_max'];
			$realmoney=$row['money']-$fee;
		}else{
			$realmoney=$row['money'];
		}
		$data = ['uid'=>$row['uid'], 'type'=>$row['settle_id'], 'account'=>$row['account'], 'username'=>$row['username'], 'money'=>$row['money'], 'realmoney'=>$realmoney, 'addtime'=>'NOW()', 'status'=>0];
		if($DB->insert('settle', $data)){
			changeUserMoney($row['uid'], $row['money'], false, '自动结算');
			$allmoney+=$realmoney;
		}
	}
	saveSetting('settle_time', $date);
	$result_msg = '自动生成结算列表成功 allmony='.$allmoney.' num='.$i;
	cron_log_end($DB, $logInfo, 1, $result_msg);
	exit($result_msg);
}
elseif($_GET['do']=='order'){
	$logInfo = cron_log_start($DB, 'order');
	$order_time=getSetting('order_time', true);
	if(strtotime($order_time)>=strtotime(date("Y-m-d").' 00:00:00')){
		echo '订单统计与清理任务今日已完成';
		cron_log_end($DB, $logInfo, 1, '订单统计与清理任务今日已完成');
		if($conf['wxnotice_tpl_balance'] || $conf['msgconfig_balance']){
			$rs=$DB->query("SELECT * from pre_user where status=1");
			$i=0;
			while($row = $rs->fetch())
			{
				$row['msgconfig'] = unserialize($row['msgconfig'], ['allowed_classes' => false]);
				if($row['msgconfig']['balance'] > 0 && $row['msgconfig']['balance_money'] > 0 && $row['money'] < $row['msgconfig']['balance_money']){
					$day = $CACHE->read('balance_notice_'.$row['uid']);
					if($day && $day == date('Ymd')) continue;
					\lib\MsgNotice::send('balance', $row['uid'], ['user'=>$row['uid'], 'time'=>date('Y-m-d H:i:s'), 'money'=>$row['money']]);
					$CACHE->save('balance_notice_'.$row['uid'], date('Ymd'), 86400);
					$i++;
				}
			}
			if($i > 0) echo '，余额不足提醒已发送给'.$i.'位商户';
		}
		exit;
	}

	$thtime=date("Y-m-d H:i:s",time()-3600*24);

	$CACHE->clean();
	$DB->exec("delete from pre_order where status=0 and addtime<'{$thtime}'");
	$DB->exec("delete from pre_regcode where `time`<'".(time()-3600*24)."'");
	$DB->exec("delete from pre_blacklist where endtime is not null and endtime<NOW()");
	$DB->exec("delete from pay_wxkflog where addtime<'".date("Y-m-d H:i:s", strtotime('-48 hours'))."'");

	$day = date("Ymd", strtotime("-1 day"));

	$paytype = [];
	$rs = $DB->getAll("SELECT id,name,showname FROM pre_type WHERE status=1");
	foreach($rs as $row){
		$paytype[$row['id']] = $row['showname'];
	}
	unset($rs);

	$channel = [];
	$rs = $DB->getAll("SELECT id,name FROM pre_channel WHERE status=1");
	foreach($rs as $row){
		$channel[$row['id']] = $row['name'];
	}
	unset($rs);

	$lastday=date("Y-m-d",strtotime("-1 day"));
	$today=date("Y-m-d");

	$rs=$DB->query("SELECT type,channel,realmoney,profitmoney from pre_order where status=1 and date>='$lastday' and date<'$today'");
	foreach($paytype as $id=>$type){
		$order_paytype[$id]=0;
		$profit_paytype[$id]=0;
	}
	foreach($channel as $id=>$type){
		$order_channel[$id]=0;
	}
	while($row = $rs->fetch())
	{
		$order_paytype[$row['type']]+=$row['realmoney'];
		$order_channel[$row['channel']]+=$row['realmoney'];
		if(!empty($row['profitmoney'])){
			$profit_paytype[$row['type']]+=$row['profitmoney'];
		}
	}
	foreach($order_paytype as $k=>$v){
		$order_paytype[$k] = round($v,2);
	}
	foreach($order_channel as $k=>$v){
		$order_channel[$k] = round($v,2);
	}
	foreach($profit_paytype as $k=>$v){
		$profit_paytype[$k] = round($v,2);
	}
	$allmoney=0;
	foreach($order_paytype as $money){
		$allmoney+=$money;
	}
	$allprofit=0;
	foreach($profit_paytype as $money){
		$allprofit+=$money;
	}

	$order_lastday['all']=round($allmoney,2);
	$order_lastday['profit_all']=round($allprofit,2);
	$order_lastday['paytype']=$order_paytype;
	$order_lastday['channel']=$order_channel;
	$order_lastday['profit_paytype']=$profit_paytype;

	$CACHE->save('order_'.$day, serialize($order_lastday), 604830);

	saveSetting('order_time', $date);

	$DB->exec("update pre_channel set daystatus=0");

	if($conf['invite_mode'] == 1){
		$moneylist = $DB->getAll("SELECT uid,SUM(realmoney) money FROM pre_order WHERE status=1 AND `date`='$lastday' GROUP BY uid");
		foreach($moneylist as $row){
			$upid = $DB->findColumn('user', 'upid', ['uid'=>$row['uid']]);
			if($upid > 0){
				$upgid = $DB->findColumn('user', 'gid', ['uid'=>$upid]);
				$groupconfig = getGroupConfig($upgid);
				$conf_n = array_merge($conf, $groupconfig);
				if($conf_n['invite_open'] == 1 && !empty($conf_n['invite_rate'])){
					$invite_money = round($row['money'] * $conf_n['invite_rate'] / 100, 2);
					if($invite_money > 0){
						changeUserMoney($upid, $invite_money, true, '邀请返现', $row['uid']);
					}
				}
			}
		}
	}

	$expire_users = $DB->getAll("SELECT uid,gid,status,endtime FROM pre_user WHERE gid>0 AND endtime>0 AND endtime<NOW()");
	foreach($expire_users as $row){
		$group = $DB->getRow("SELECT * FROM pre_group WHERE gid='{$row['gid']}'");
		$defaultGroup = $DB->getColumn("SELECT gid FROM pre_group ORDER BY gid ASC LIMIT 1");
		$gid = ($group && $group['orig'] > 0) ? $group['orig'] : ($defaultGroup ?: 0);
		$DB->exec("UPDATE pre_user SET gid={$gid},endtime=NULL WHERE uid='{$row['uid']}'");
		if($row['status'] == 1){
			\lib\MsgNotice::send('group', $row['uid'], ['uid'=>$row['uid'], 'group'=>$group['name'], 'endtime'=>$row['endtime']]);
		}
	}
	$result_msg = $day.'订单统计与清理任务执行成功';
	cron_log_end($DB, $logInfo, 1, $result_msg);
	exit($result_msg);
}
elseif($_GET['do']=='notify'){
	$logInfo = cron_log_start($DB, 'notify');
	$limit = 20; //每次重试的订单数量
	$successCount = 0;
	$failCount = 0;
	for($i=0;$i<$limit;$i++){
		// 性能优化：避免对 endtime 使用函数，改用范围查询并命中 idx_notify_notifytime / idx_status_addtime
		$srow=$DB->getRow("SELECT o.* FROM pre_order o WHERE o.status=1 AND o.endtime>=DATE_SUB(NOW(), INTERVAL 1 DAY) AND o.notify>0 AND o.notifytime<NOW() AND NOT EXISTS (SELECT 1 FROM pre_payment_outbox q WHERE q.trade_no=o.trade_no AND q.kind='merchant_notify') ORDER BY o.notifytime ASC LIMIT 1");
		if(!$srow)break;

		//通知时间：1分钟，3分钟，20分钟，1小时，2小时
		$notify = $srow['notify'] + 1;
		if($notify == 2){
			$interval = '2 minute';
		}elseif($notify == 3){
			$interval = '16 minute';
		}elseif($notify == 4){
			$interval = '36 minute';
		}elseif($notify == 5){
			$interval = '1 hour';
		}else{
			$DB->exec("UPDATE pre_order SET notify=-1,notifytime=NULL WHERE trade_no='{$srow['trade_no']}'");
			continue;
		}
		$DB->exec("UPDATE pre_order SET notify={$notify},notifytime=date_add(now(), interval {$interval}) WHERE trade_no='{$srow['trade_no']}'");

		$url=creat_callback($srow);
		if(do_notify($url['notify'])){
			$DB->exec("UPDATE pre_order SET notify=0,notifytime=NULL WHERE trade_no='{$srow['trade_no']}'");
			echo $srow['trade_no'].' 重新通知成功<br/>';
			$successCount++;
		}else{
			echo $srow['trade_no'].' 重新通知失败（第'.$notify.'次）<br/>';
			$failCount++;
			if($conf['auto_check_notify'] == 1){
				$count = intval($conf['check_notify_count']);
				if($count > 0){
					$userrow = $DB->find('user', 'uid,email,pay', ['uid'=>$srow['uid']]);
					if($userrow['pay'] == 1){
						$orders = $DB->getAll("SELECT trade_no FROM pre_order WHERE uid='{$srow['uid']}' and status>0 order by trade_no desc limit {$count}");
						$failcount = 0;
						foreach($orders as $order){
							if($order['notify'] > 0) $failcount++;
						}
						if($failcount >= $count){
							$DB->exec("UPDATE pre_user SET pay=0 WHERE uid='{$srow['uid']}'");
							echo 'UID:'.$srow['uid'].' 连续'.$failcount.'个订单通知失败，已关闭支付权限<br/>';
							$DB->exec("INSERT INTO `pre_risk` (`uid`, `type`, `content`, `date`) VALUES (:uid, 2, :content, NOW())", [':uid'=>$srow['uid'],':content'=>'连续'.$failcount.'个订单']);
							if($conf['check_notify_notice'] == 1){
								send_mail($userrow['email'],$conf['sitename'].' - 商户支付权限关闭提醒','尊敬的用户：你的商户ID '.$userrow['uid'].' 因连续'.$failcount.'个订单回调通知失败，已被系统自动关闭支付权限！请自行检查你的网站是否有防CC防火墙、WAF等，导致支付回调拦截。如有疑问请联系网站客服。<br/>----------<br/>'.$conf['sitename'].'<br/>'.date('Y-m-d H:i:s'));
							}
						}
					}
				}
			}
		}
	}
	$result_msg = 'ok! 成功:'.$successCount.' 失败:'.$failCount;
	cron_log_end($DB, $logInfo, 1, $result_msg);
	echo $result_msg;
}
elseif($_GET['do']=='notify2'){
	$limit = 20; //每次重试的订单数量
	for($i=0;$i<$limit;$i++){
		$srow=$DB->getRow("SELECT o.* FROM pre_order o WHERE (TO_DAYS(NOW()) - TO_DAYS(o.endtime) <= 1) AND o.notify=-1 AND NOT EXISTS (SELECT 1 FROM pre_payment_outbox q WHERE q.trade_no=o.trade_no AND q.kind='merchant_notify') LIMIT 1");
		if(!$srow)break;

		$url=creat_callback($srow);
		if(do_notify($url['notify'])){
			$DB->exec("UPDATE pre_order SET notify=0,notifytime=NULL WHERE trade_no='{$srow['trade_no']}'");
			echo $srow['trade_no'].' 重新通知成功<br/>';
		}else{
			echo $srow['trade_no'].' 重新通知失败<br/>';
		}
	}
	echo 'ok!';
}
elseif($_GET['do']=='profitsharing'){
	\lib\ProfitSharing\CommUtil::task();

	\lib\Payment::settle_task();
	echo 'ok!';
}
elseif($_GET['do']=='check'){
	\lib\RiskCheck::execute();
}
elseif($_GET['do']=='complain'){
	$channelid = intval($_GET['channel']);
	$source = isset($_GET['source'])?intval($_GET['source']):1;
	$num = 20;
	$channel=\lib\Channel::get($channelid);
	if(!$channel)exit('当前支付通道不存在');
	$channel['source'] = $source;
	if($channel['plugin'] == 'alipaysl' && substr($channel['appmchid'],0,1)=='['){
		$uid = [];
		$subchannels = [];
		$orders = $DB->getAll("SELECT DISTINCT uid,subchannel FROM pre_order WHERE channel='$channelid' AND date>='".date("Y-m-d",strtotime("-7 day"))."'");
		foreach($orders as $row){
			if(!in_array($row['uid'], $uid) && $row['subchannel'] == 0)$uid[] = $row['uid'];
			if($row['subchannel'] > 0)$subchannels[] = $row['subchannel'];
		}
		$exist = false;
		if(count($uid)>0){
			$users = $DB->getAll("SELECT uid,channelinfo FROM pre_user WHERE uid IN (".implode(',',$uid).")");
			foreach($users as $user){
				if(empty($user['channelinfo'])) continue;
				$channel=\lib\Channel::get($channelid, $user['channelinfo']);
				$channel['source'] = $source;
				$model = \lib\Complain\CommUtil::getModel($channel);
				$result = $model->refreshNewList($num);
				echo $user['uid'].':'.$result['msg'].'<br/>';
			}
			$exist = true;
		}
		if(count($subchannels)>0){
			foreach($subchannels as $subchannel){
				$channel=\lib\Channel::getSub($subchannel);
				$channel['source'] = $source;
				$model = \lib\Complain\CommUtil::getModel($channel);
				$result = $model->refreshNewList($num);
				echo $user['uid'].':'.$result['msg'].'<br/>';
			}
			$exist = true;
		}
		if(!$exist)exit('当前支付通道暂无订单');
		exit;
	}
	$model = \lib\Complain\CommUtil::getModel($channel);
	if(!$model)exit('不支持该支付插件');
	$result = $model->refreshNewList($num);
	echo $result['msg'];
}
elseif($_GET['do']=='complain_complete'){
	$interval = 5 * 60; //延迟处理时间（秒）
	$limit = 10; //每次处理的投诉数量
	$complain = $DB->getAll("SELECT * FROM pre_complain WHERE status=1 AND paytype=2 AND edittime<DATE_SUB(NOW(), INTERVAL {$interval} SECOND) AND addtime>DATE_SUB(NOW(), INTERVAL 3 DAY) ORDER BY id ASC LIMIT {$limit}");
	foreach($complain as $row){
		$channel = \lib\Channel::get($row['channel']);
		if(!$channel)continue;
		$channel['thirdmchid'] = $row['thirdmchid'];
		$model = \lib\Complain\CommUtil::getModel($channel);
		if(!$model)continue;
		$result = $model->complete($row['thirdid']);
		if($result['code'] == 0){
			$DB->exec("UPDATE pre_complain SET status=1 WHERE id='{$row['id']}'");
			echo '投诉单号：'.$row['thirdid'].' 处理成功<br/>';
		}else{
			echo '投诉单号：'.$row['thirdid'].' 处理失败，原因：'.$result['msg'].'<br/>';
		}
	}
	echo '投诉自动处理('.count($complain).')';
}
elseif($_GET['do']=='plugin'){
	$channelid = isset($_GET['channel'])?intval($_GET['channel']):0;
	$channel = \lib\Channel::get($channelid);
	if(!$channel) exit('当前支付通道不存在');
	try{
		\lib\Plugin::loadForAdmin('_cron');
	}catch(Exception $e){
		echo $e->getMessage();
	}
}
elseif($_GET['do']=='transfer'){
	if(!$conf['auto_settle_money']) exit('未开启自动结算转账功能');
	if(!$conf['transfer_alipay']) exit('未设置支付宝转账接口通道');
	$payee_err_code = [ //收款方原因导致的失败编码
		'PAYEE_NOT_EXIST','PAYEE_ACCOUNT_STATUS_ERROR','CARD_BIN_ERROR','PAYEE_CARD_INFO_ERROR','PERM_AML_NOT_REALNAME_REV','PAYEE_USER_INFO_ERROR','PAYEE_ACC_OCUPIED','PERMIT_NON_BANK_LIMIT_PAYEE','PAYEE_TRUSTEESHIP_ACC_OVER_LIMIT','PAYEE_ACCOUNT_NOT_EXSIT','PAYEE_USERINFO_STATUS_ERROR','TRUSTEESHIP_RECIEVE_QUOTA_LIMIT','EXCEED_LIMIT_UNRN_DM_AMOUNT','INVALID_CARDNO','RELEASE_USER_FORBBIDEN_RECIEVE','PAYEE_USER_TYPE_ERROR','PAYEE_NOT_RELNAME_CERTIFY','PERMIT_LIMIT_PAYEE',

		'OPENID_ERROR','NAME_MISMATCH','V2_ACCOUNT_SIMPLE_BAN','MONEY_LIMIT','EXCEED_PAYEE_ACCOUNT_LIMIT','PAYEE_ACCOUNT_ABNORMAL','APPID_OR_OPENID_ERR',

		'REALNAME_CHECK_ERROR','RE_USER_NAME_CHECK_ERROR','ERR_TJ_BLACK','USER_FROZEN','TRANSFER_FAIL','TRANSFER_FEE_LIMIT_ERROR',

		'ACCOUNT_FROZEN','REAL_NAME_CHECK_FAIL','NAME_NOT_CORRECT','OPENID_INVALID','TRANSFER_QUOTA_EXCEED','DAY_RECEIVED_QUOTA_EXCEED','MONTH_RECEIVED_QUOTA_EXCEED','DAY_RECEIVED_COUNT_EXCEED','ID_CARD_NOT_CORRECT','ACCOUNT_NOT_EXIST','TRANSFER_RISK','REALNAME_ACCOUNT_RECEIVED_QUOTA_EXCEED','RECEIVE_ACCOUNT_NOT_PERMMIT','PAYEE_ACCOUNT_ABNORMAL','BLOCK_B2C_USERLIMITAMOUNT_BSRULE_MONTH','BLOCK_B2C_USERLIMITAMOUNT_MONTH',
	];

	$money = $conf['auto_settle_money']; //商户超过此金额自动结算
	$success=0;
	$list = $DB->getAll("SELECT * FROM pre_user WHERE status=1 AND settle=1 AND settle_id=1 AND money>'$money' order by uid desc limit 5");
	foreach($list as $row){
		$settle_rate = $conf['settle_rate'];
		$group = getGroupConfig($row['gid']);
		if(isset($group['settle_open']) && $group['settle_open'] == 2) continue;
		if(isset($group['settle_rate']) && $group['settle_rate']!=='' && $group['settle_rate']!==null) $settle_rate = $group['settle_rate'];
		if($settle_rate>0){
			$fee=round($row['money']*$settle_rate/100,2);
			if(!empty($conf['settle_fee_max']) && $fee>$conf['settle_fee_max'])$fee=$conf['settle_fee_max'];
			$realmoney=$row['money']-$fee;
		}else{
			$realmoney=$row['money'];
		}
		$out_biz_no = date("YmdHis").rand(11111,99999);
		$channel = \lib\Channel::get($conf['transfer_alipay']);
		$result = transfer_do('alipay', $channel, $out_biz_no, $row['account'], $row['username'], $realmoney);
		if($result['code']==0){
			$data = ['uid'=>$row['uid'], 'type'=>$row['settle_id'], 'account'=>$row['account'], 'username'=>$row['username'], 'money'=>$row['money'], 'realmoney'=>$realmoney, 'addtime'=>'NOW()', 'endtime'=>'NOW()', 'status'=>1, 'transfer_no'=>$out_biz_no, 'transfer_channel'=>$conf['transfer_alipay'], 'transfer_status'=>1, 'transfer_result'=>$result["orderid"], 'transfer_date'=>$result["paydate"]];
			if($DB->insert('settle', $data)){
				$success++;
				changeUserMoney($row['uid'], $row['money'], false, '自动结算');
				echo '商户'.$row['uid'].'成功结算'.$realmoney.'元，交易号：'.$result["orderid"].'<br/>';
			}else{
				echo '商户'.$row['uid'].'成功结算'.$realmoney.'元，但记录插入失败<br/>';
			}
		}else{
			echo '商户'.$row['uid'].'结算'.$realmoney.'元失败：'.$result['msg'].'<br/>';
			if(!in_array($result['errcode'], $payee_err_code)){
				$DB->exec("UPDATE pre_channel SET status=0 WHERE id='{$channel['id']}'");
				echo '已关闭通道:'.$channel['name'].'<br/>';
				$mail_name = $conf['mail_recv']?$conf['mail_recv']:$conf['mail_name'];
				send_mail($mail_name,$conf['sitename'].' - 支付通道自动关闭提醒','尊敬的管理员：支付通道“'.$channel['name'].'”因自动结算转账失败，已被系统自动关闭！<br/>----------<br/>'.$conf['sitename'].'<br/>'.date('Y-m-d H:i:s'));
			}
		}
	}
	echo '成功结算'.$success.'个商户<br/>';
}
elseif($_GET['do']=='monitor'){
	$table_check = $DB->query("SHOW TABLES LIKE '".DBQZ."_cron_task'");
	if(!$table_check || $table_check->rowCount() == 0) {
		exit('计划任务监控功能未安装，请先访问 /install/install_cron.php 进行安装');
	}

	$auto_monitor = isset($conf['cron_auto_monitor']) ? intval($conf['cron_auto_monitor']) : 1;
	if (!$auto_monitor) {
		exit('自动监控已关闭，请在后台开启');
	}

	$tasks = $DB->getAll("SELECT * FROM pre_cron_task WHERE status=1");
	if(!$tasks) {
		exit('没有启用的任务');
	}

	$now = date('Y-m-d H:i:s');
	$today = date('Y-m-d');
	$executed = 0;

	foreach ($tasks as $task) {
		$shouldExecute = false;

		if ($task['schedule_type'] == 0) {
			$scheduleTime = $task['schedule_time'] ?: '00:00:00';
			$expectedTime = $today . ' ' . $scheduleTime;
			if ($task['last_time']) {
				$lastDate = substr($task['last_time'], 0, 10);
				if ($lastDate < $today && $now >= $expectedTime) {
					$shouldExecute = true;
				}
			} else {
				if ($now >= $expectedTime) {
					$shouldExecute = true;
				}
			}
		} else if ($task['schedule_type'] == 1) {
			$interval = intval($task['schedule_interval']);
			if ($interval <= 0) $interval = 60;
			if ($task['last_time']) {
				$lastTimestamp = strtotime($task['last_time']);
				$nextTimestamp = $lastTimestamp + $interval;
				if (time() >= $nextTimestamp) {
					$shouldExecute = true;
				}
			} else {
				$shouldExecute = true;
			}
		}

		if ($shouldExecute) {
			$executed++;
			$startTime = microtime(true);

			$DB->insert('cron_log', [
				'task_id' => $task['id'],
				'task_type' => $task['type'],
				'start_time' => 'NOW()',
				'status' => 0,
				'trigger_type' => 0,
				'trigger_ip' => real_ip()
			]);
			$logId = $DB->lastInsertId();

			$cronkey = isset($conf['cronkey']) ? $conf['cronkey'] : '';
			$taskUrl = isset($task['url']) ? $task['url'] : 'cron.php?do=' . $task['type'];
			$url = $siteurl . $taskUrl . '&key=' . $cronkey . '&internal=1';

			$ch = curl_init($url);
			curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
			curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_TIMEOUT, 300);
			curl_setopt($ch, CURLOPT_USERAGENT, 'CronMonitor/1.0');
			$response = curl_exec($ch);
			$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
			$error = curl_error($ch);
			curl_close($ch);

			$endTime = microtime(true);
			$duration = round(($endTime - $startTime) * 1000);

			$status = 1;
			$errorMsg = null;
			if ($error) {
				$status = 2;
				$errorMsg = $error;
			} elseif ($httpCode != 200) {
				$status = 2;
				$errorMsg = 'HTTP错误: ' . $httpCode;
			}

			$DB->update('cron_log', [
				'end_time' => 'NOW()',
				'status' => $status,
				'result' => $response,
				'error_msg' => $errorMsg,
				'duration' => $duration
			], ['id' => $logId]);

			$DB->update('cron_task', [
				'last_time' => 'NOW()',
				'last_status' => $status,
				'last_result' => $response,
				'updated_at' => 'NOW()'
			], ['id' => $task['id']]);

			if ($status == 1) {
				$DB->exec("UPDATE pre_cron_task SET fail_count=0 WHERE id=:id", [':id'=>$task['id']]);
			} else {
				$failCount = intval($task['fail_count']) + 1;
				$DB->exec("UPDATE pre_cron_task SET fail_count=:count WHERE id=:id", [':count'=>$failCount, ':id'=>$task['id']]);
			}

			echo '[' . $task['name'] . '] ' . ($status==1?'执行成功':'执行失败: '.$errorMsg) . '<br/>';
		}
	}

	if ($executed == 0) {
		echo '监控检查完成，当前没有需要执行的任务（任务已执行或未到执行时间）';
	} else {
		echo '监控执行完成，共执行 ' . $executed . ' 个任务';
	}
}
elseif($_GET['do']=='alipaynck'){
	// 支付宝免CK定时任务 v3
	// 修复：大额度回调小额度不回调的问题
	$logInfo = cron_log_start($DB, 'alipaynck', true);

	$isDebug = isset($_GET['debug']);
	if (!$isDebug) {
		ob_start();
	}

	$channelRows = $DB->getAll("SELECT * FROM pre_channel WHERE plugin='alipaynck' AND status=1");

	if (!$channelRows) {
		cron_log_end($DB, $logInfo, 1, '没有启用的支付宝免CK通道');
		if (!$isDebug) ob_end_clean();
		exit('没有启用的支付宝免CK通道');
	}

	$channels = [];
	foreach ($channelRows as $row) {
		$channel = [
			'id' => $row['id'],
			'name' => $row['name'],
			'plugin' => $row['plugin'],
		];
		$config = json_decode($row['config'], true);
		if (!empty($config)) {
			$channel = array_merge($channel, $config);
		}
		$channels[] = $channel;
	}

	$totalMatched = 0;
	$totalError = 0;
	$totalRecords = 0;
	$debugInfo = [];

	foreach ($channels as $channel) {
		$config = [
			'app_id' => $channel['appid'],
			'app_private_key' => $channel['appsecret'],
			'alipay_public_key' => $channel['appkey'],
			'pid' => $channel['appmchid'],
		];

		if (empty($config['app_id']) || empty($config['app_private_key']) || empty($config['alipay_public_key'])) {
			$totalError++;
			continue;
		}

		try {
			$query = new \AlipayNck\AlipayBillQuery($config);
			$queryResult = $query->queryReceiveRecords(360);

			$records = $queryResult['records'];
			$totalRecords += count($records);

			$pendingRow = $DB->getRow("SELECT COUNT(*) as cnt FROM pre_order WHERE status=0 AND channel=?", [$channel['id']]);
			$pendingCount = $pendingRow ? intval($pendingRow['cnt']) : 0;

			$processedTradeNos = [];
			$processedRows = $DB->getAll(
				"SELECT api_trade_no FROM pre_order WHERE channel=? AND status=1 AND api_trade_no IS NOT NULL AND api_trade_no!=''",
				[$channel['id']]
			);
			foreach ($processedRows as $row) {
				$processedTradeNos[$row['api_trade_no']] = true;
			}

			foreach ($records as $record) {
				$amount = $record['amount'];
				$tradeNo = $record['trade_no'];
				$recordTime = $record['time'];

				if ($tradeNo && isset($processedTradeNos[$tradeNo])) {
					$debugInfo[] = "跳过已处理:{$tradeNo} ¥{$amount}";
					continue;
				}

				try {
					// 修复：按金额精确匹配，使用 ROUND 避免浮点精度问题，并按创建时间降序（后创建的先匹配，避免旧订单抢占新订单）
					$order = $DB->getRow(
						"SELECT A.*,B.name typename FROM pre_order A
						LEFT JOIN pre_type B ON A.type=B.id
						WHERE A.status=0
						AND A.channel=?
						AND ABS(ROUND(A.realmoney,2)-ROUND(?,2))<0.001
						ORDER BY A.addtime DESC
						LIMIT 1",
						[$channel['id'], $amount]
					);

					if (!$order) {
						$debugInfo[] = "无匹配订单:{$tradeNo} ¥{$amount} (待处理:{$pendingCount})";
						continue;
					}

					$trade_no = $order['trade_no'];
					$api_trade_no = $tradeNo ?: ('NCK' . date('YmdHis') . mt_rand(1000, 9999));

					if ($tradeNo) {
						$processedTradeNos[$tradeNo] = true;
					}

					$channelInfo = \lib\Channel::get($order['channel']);
					$GLOBALS['channel'] = $channelInfo;

					processNotify($order, $api_trade_no);

					$totalMatched++;
					$debugInfo[] = "匹配成功:{$trade_no} ¥{$amount}";

				} catch (Exception $e) {
					$totalError++;
					$debugInfo[] = "处理异常:{$tradeNo} " . $e->getMessage();
				}
			}

		} catch (Exception $e) {
			$totalError++;
			$debugInfo[] = "通道{$channel['id']}查询异常: " . $e->getMessage();
		}
	}

	// 补发回调：处理 status=1 但 notify>0 的订单
	foreach ($channels as $channel) {
		$retryOrders = $DB->getAll(
			"SELECT A.*,B.name typename FROM pre_order A
			LEFT JOIN pre_type B ON A.type=B.id
			WHERE A.status=1 AND A.notify>0 AND A.channel=?
			AND A.addtime > DATE_SUB(NOW(), INTERVAL 2 HOUR)
			ORDER BY A.addtime ASC LIMIT 20",
			[$channel['id']]
		);
		foreach ($retryOrders as $rorder) {
			$channelInfo = \lib\Channel::get($rorder['channel']);
			$GLOBALS['channel'] = $channelInfo;
			$url = creat_callback($rorder);
			$notifyResult = do_notify($url['notify']);
			if ($notifyResult) {
				$DB->exec("UPDATE pre_order SET notify=0 WHERE trade_no=?", [$rorder['trade_no']]);
				$debugInfo[] = "补发回调成功:{$rorder['trade_no']}";
				$totalMatched++;
			} else {
				$debugInfo[] = "补发回调失败:{$rorder['trade_no']}";
			}
		}
	}

	$result_msg = "支付宝免CK任务完成，记录:{$totalRecords}，匹配:{$totalMatched}，错误:{$totalError}";
	if ($debugInfo && count($debugInfo) <= 10) {
		$result_msg .= ' | ' . implode('; ', $debugInfo);
	}
	cron_log_end($DB, $logInfo, $totalError > 0 ? 2 : 1, $result_msg);

	if (!$isDebug) {
		ob_end_clean();
	}

	exit($result_msg);
}
elseif($_GET['do']=='workwxpay'){
	// 企业微信支付定时任务（付费插件，未安装时自动跳过）
	// 使用延迟模式，只在有实际操作时才写入日志，减少数据库压力
	$logInfo = cron_log_start($DB, 'workwxpay', true);

	// 调试模式：传 ?debug=1 才显示详细HTML日志，默认静默运行节省资源
	$isDebug = isset($_GET['debug']);
	if (!$isDebug) {
		ob_start();
	}

	echo '<style>body{font-family:monospace;background:#1a1a2e;color:#eee;padding:20px;}.section{background:#16213e;border-radius:8px;padding:15px;margin:10px 0;}.success{color:#4ecca3;}.error{color:#ff6b6b;}.warning{color:#ffd93d;}.info{color:#6bcb77;}</style>';
	echo '<div class="section">';
	echo '<h2 style="color:#07c160;margin:0 0 15px 0;">企业微信支付监控 - ' . date('Y-m-d H:i:s') . '</h2>';

	// 获取所有启用的企业微信支付通道
	$channelRows = $DB->getAll("SELECT * FROM pre_channel WHERE plugin='workwxpay' AND status=1");

	if (!$channelRows) {
		echo '<p class="error">没有启用的企业微信支付通道</p>';
		echo '</div>';
		cron_log_end($DB, $logInfo, 1, '没有启用的企业微信支付通道');
		exit;
	}

	// 解析通道配置
	$channels = [];
	foreach ($channelRows as $row) {
		$channel = [
			'id' => $row['id'],
			'name' => $row['name'],
			'plugin' => $row['plugin'],
		];
		$config = json_decode($row['config'], true);
		if (!empty($config)) {
			$channel = array_merge($channel, $config);
		}
		$channels[] = $channel;
	}

	echo '<p class="info">找到 <b>' . count($channels) . '</b> 个启用的通道</p>';
	echo '</div>';

	$totalMatched = 0;
	$totalError = 0;
	$totalRecords = 0;

	foreach ($channels as $channel) {
		echo '<div class="section">';
		echo '<h3 style="color:#07c160;margin:0 0 10px 0;">通道 #' . $channel['id'] . ' - ' . htmlspecialchars($channel['name']) . '</h3>';

		// 配置
		$config = [
			'corp_id' => $channel['appid'],
			'agent_id' => $channel['appmchid'],
			'secret' => $channel['appkey'],
		];

		// 显示配置状态
		echo '<p>配置状态:</p>';
		echo '<ul style="margin:5px 0 15px 20px;font-size:13px;">';
		echo '<li>企业ID: ' . ($config['corp_id'] ? '<span class="success">已配置</span>' : '<span class="error">未配置</span>') . '</li>';
		echo '<li>AgentId: ' . ($config['agent_id'] ? '<span class="success">已配置</span>' : '<span class="error">未配置</span>') . '</li>';
		echo '<li>Secret: ' . ($config['secret'] ? '<span class="success">已配置</span>' : '<span class="error">未配置</span>') . '</li>';
		echo '<li>收款码链接: ' . ($channel['appurl'] ? '<span class="success">已配置</span>' : '<span class="warning">未配置</span>') . '</li>';
		echo '</ul>';

		// 验证配置
		if (empty($config['corp_id']) || empty($config['secret'])) {
			echo '<p class="error">配置不完整，跳过此通道</p>';
			echo '</div>';
			$totalError++;
			continue;
		}

		// 查询待处理订单
		$pendingOrders = $DB->getAll(
			"SELECT trade_no, realmoney, addtime FROM pre_order WHERE status=0 AND channel=? ORDER BY addtime DESC LIMIT 10",
			[$channel['id']]
		);
		echo '<p>待处理订单: <b>' . count($pendingOrders) . '</b> 个</p>';
		if ($pendingOrders) {
			echo '<table style="width:100%;font-size:12px;border-collapse:collapse;margin:10px 0;">';
			echo '<tr style="background:#0f3460;"><th style="padding:5px;text-align:left;">订单号</th><th style="padding:5px;text-align:right;">金额</th><th style="padding:5px;text-align:left;">创建时间</th></tr>';
			foreach ($pendingOrders as $po) {
				echo '<tr><td style="padding:5px;">' . $po['trade_no'] . '</td><td style="padding:5px;text-align:right;color:#ffd93d;">¥' . number_format($po['realmoney'], 2) . '</td><td style="padding:5px;">' . $po['addtime'] . '</td></tr>';
			}
			echo '</table>';
		}

		try {
			// 创建API实例
			$api = new \WorkWxPay\WorkWxPayApi($config);

			// 获取Access Token
			echo '<p>正在获取Access Token...</p>';
			$token = $api->getAccessToken();
			echo '<p class="success">Access Token获取成功</p>';

			// 查询最近10分钟的收款记录
			echo '<p>正在查询企业微信收款记录...</p>';
			$bills = $api->getRecentBills(10);
			$records = $api->parseBills($bills);

			echo '<p>查询到 <b>' . count($records) . '</b> 条收款记录</p>';
			$totalRecords += count($records);

			if ($records) {
				echo '<table style="width:100%;font-size:12px;border-collapse:collapse;margin:10px 0;">';
				echo '<tr style="background:#0f3460;"><th style="padding:5px;text-align:left;">交易单号</th><th style="padding:5px;text-align:right;">金额</th><th style="padding:5px;text-align:left;">时间</th><th style="padding:5px;text-align:left;">备注</th></tr>';
				foreach ($records as $record) {
					$matched = '';
					// 检查是否有匹配的订单
					foreach ($pendingOrders as $po) {
						if (abs($po['realmoney'] - $record['amount']) < 0.01) {
							$matched = ' <span class="success">✓匹配</span>';
							break;
						}
					}
					echo '<tr><td style="padding:5px;">' . htmlspecialchars($record['transaction_id']) . '</td><td style="padding:5px;text-align:right;color:#4ecca3;">¥' . number_format($record['amount'], 2) . $matched . '</td><td style="padding:5px;">' . $record['pay_time_str'] . '</td><td style="padding:5px;">' . htmlspecialchars($record['remark']) . '</td></tr>';
				}
				echo '</table>';
			}

			// 获取本轮之前已处理过的交易单号，防止重复匹配
		$processedTransactionIds = [];
		if ($records) {
			$processedRows = $DB->getAll(
				"SELECT api_trade_no FROM pre_order WHERE channel=? AND status=1 AND api_trade_no IS NOT NULL AND api_trade_no!=''",
				[$channel['id']]
			);
			foreach ($processedRows as $row) {
				$processedTransactionIds[$row['api_trade_no']] = true;
			}
		}

		// 处理每条记录
		foreach ($records as $record) {
			$amount = $record['amount'];
			$transactionId = $record['transaction_id'];

			// 跳过金额为0的记录
			if ($amount <= 0) continue;

			// 跳过已处理过的交易单号（防止同一笔收款被重复匹配不同订单）
			if ($transactionId && isset($processedTransactionIds[$transactionId])) {
				echo '<p class="warning">交易单号 ' . htmlspecialchars($transactionId) . ' 已被处理过，跳过</p>';
				continue;
			}

			try {
				// 查找未支付的订单，金额匹配
				$order = $DB->getRow(
					"SELECT A.*,B.name typename FROM pre_order A
					LEFT JOIN pre_type B ON A.type=B.id
					WHERE A.status=0
					AND A.channel=?
					AND ABS(ROUND(A.realmoney,2)-ROUND(?,2))<0.01
					ORDER BY A.addtime ASC
					LIMIT 1",
					[$channel['id'], $amount]
				);

				if (!$order) {
					echo '<p class="warning">金额 ¥' . number_format($amount, 2) . ' 无匹配订单</p>';
					continue;
				}

				$trade_no = $order['trade_no'];
				$api_trade_no = $transactionId ?: ('WORKWX' . date('YmdHis') . mt_rand(1000, 9999));

				// 标记该交易单号已处理
				if ($transactionId) {
					$processedTransactionIds[$transactionId] = true;
				}

				// 获取通道信息
				$channelInfo = \lib\Channel::get($order['channel']);
				$GLOBALS['channel'] = $channelInfo;

				// 处理订单回调（processOrder内部会更新status=1并触发回调通知）
				processNotify($order, $api_trade_no);

				$totalMatched++;

				echo '<p class="success">✓ 订单 ' . $trade_no . ' 匹配成功，金额 ¥' . number_format($amount, 2) . '</p>';

			} catch (Exception $e) {
				$totalError++;
				echo '<p class="error">处理异常: ' . htmlspecialchars($e->getMessage()) . '</p>';
			}
		}

		} catch (Exception $e) {
			$totalError++;
			echo '<p class="error">查询异常: ' . htmlspecialchars($e->getMessage()) . '</p>';
		}

		echo '</div>';
	}

	echo '<div class="section">';
	echo '<h3 style="color:#07c160;">执行统计</h3>';
	echo '<p>收款记录总数: <b>' . $totalRecords . '</b></p>';
	echo '<p>匹配成功: <b class="success">' . $totalMatched . '</b></p>';
	echo '<p>错误数: <b class="error">' . $totalError . '</b></p>';
	echo '</div>';

	$result_msg = "企业微信支付任务完成，记录:{$totalRecords}，匹配:{$totalMatched}，错误:{$totalError}";

	// 非调试模式丢弃HTML输出
	if (!$isDebug) {
		ob_end_clean();
	}

	cron_log_end($DB, $logInfo, $totalError > 0 ? 2 : 1, $result_msg);
}
elseif($_GET['do']=='clean_log'){
	// 清理计划任务日志（保留最近7天）
	$logInfo = cron_log_start($DB, 'clean_log');
	
	$days = isset($_GET['days']) ? intval($_GET['days']) : 7;
	if ($days < 1) $days = 7;
	
	// 清理 cron_log 表
	$deleted1 = $DB->exec("DELETE FROM pre_cron_log WHERE start_time < DATE_SUB(NOW(), INTERVAL {$days} DAY)");
	
	// 清理 payapi_log 表（自有接口日志）
	$deleted2 = $DB->exec("DELETE FROM pre_payapi_log WHERE addtime < DATE_SUB(NOW(), INTERVAL {$days} DAY)");
	
	// 清理 admin_login_log 表（管理员登录日志）
	$deleted3 = $DB->exec("DELETE FROM pre_admin_login_log WHERE login_time < DATE_SUB(NOW(), INTERVAL {$days} DAY)");
	
	$result_msg = "日志清理完成，cron_log:{$deleted1}条，payapi_log:{$deleted2}条，admin_login_log:{$deleted3}条";
	cron_log_end($DB, $logInfo, 1, $result_msg);
	
	exit($result_msg);
}
else{
	exit('未知的任务类型');
}
