<?php

namespace lib\Applyments;

class CommUtil
{
    public static $status_list = [
        0 => '待提交',
        1 => '审核中',
        2 => '已通过',
        3 => '已驳回',
        4 => '已签约'
    ];

    public static $business_type_list = [
        0 => '个体工商户',
        1 => '企业'
    ];

    public static $type_list = [
        'alipay' => '支付宝',
        'wechat' => '微信支付',
        'other' => '其他'
    ];

    public static function getFormConfigs(){
        $file = ROOT.'config/applyments_form.json';
        if(file_exists($file)){
            $content = file_get_contents($file);
            return json_decode($content, true);
        }
        return [];
    }

    public static function getFormConfigByCode($code){
        $configs = self::getFormConfigs();
        foreach($configs as $config){
            if($config['code'] == $code){
                return $config;
            }
        }
        return null;
    }

    public static function getChannel($id){
        global $DB;
        $row = $DB->find('applyments_channel', '*', ['id'=>$id]);
        if($row){
            $row['config'] = !empty($row['config']) ? json_decode($row['config'], true) : [];
            $row['form_config'] = !empty($row['form_config']) ? json_decode($row['form_config'], true) : [];
            $row['fixed_config'] = !empty($row['fixed_config']) ? json_decode($row['fixed_config'], true) : [];
            $row['gid_limit'] = !empty($row['gid_limit']) ? explode(',', $row['gid_limit']) : [];
        }
        return $row;
    }

    public static function getChannelByCode($code){
        global $DB;
        $row = $DB->find('applyments_channel', '*', ['code'=>$code]);
        if($row){
            $row['config'] = !empty($row['config']) ? json_decode($row['config'], true) : [];
            $row['form_config'] = !empty($row['form_config']) ? json_decode($row['form_config'], true) : [];
            $row['fixed_config'] = !empty($row['fixed_config']) ? json_decode($row['fixed_config'], true) : [];
        }
        return $row;
    }

    public static function getMerchant($id){
        global $DB;
        $row = $DB->find('applyments_merchant', '*', ['id'=>$id]);
        if($row){
            $row['form_data'] = !empty($row['form_data']) ? json_decode($row['form_data'], true) : [];
            $row['draft_data'] = !empty($row['draft_data']) ? json_decode($row['draft_data'], true) : [];
            $row['apply_data'] = !empty($row['apply_data']) ? json_decode($row['apply_data'], true) : [];
            $row['apply_result'] = !empty($row['apply_result']) ? json_decode($row['apply_result'], true) : [];
        }
        return $row;
    }

    public static function getStatusText($status){
        return isset(self::$status_list[$status]) ? self::$status_list[$status] : '未知';
    }

    public static function getStatusClass($status){
        $classes = [
            0 => 'default',
            1 => 'info',
            2 => 'success',
            3 => 'danger',
            4 => 'primary'
        ];
        return isset($classes[$status]) ? $classes[$status] : 'default';
    }

    public static function addLog($merchant_id, $type, $content, $uid = null){
        global $DB;
        $DB->insert('applyments_log', [
            'merchant_id' => $merchant_id,
            'uid' => $uid,
            'type' => $type,
            'content' => $content,
            'addtime' => date('Y-m-d H:i:s')
        ]);
    }

    public static function getChannelList($status = null, $uid = null, $gid = null){
        global $DB;
        $sql = "SELECT * FROM pre_applyments_channel WHERE 1=1";
        $params = [];
        
        if($status !== null){
            $sql .= " AND status = :status";
            $params[':status'] = $status;
        }
        
        $list = $DB->getAll($sql . " ORDER BY sort ASC, id DESC", $params);
        
        if($uid !== null && $gid !== null){
            $newList = [];
            foreach($list as $item){
                if(!empty($item['gid_limit'])){
                    $gids = explode(',', $item['gid_limit']);
                    if(in_array($gid, $gids)){
                        $newList[] = $item;
                    }
                }else{
                    $newList[] = $item;
                }
            }
            $list = $newList;
        }
        
        foreach($list as &$item){
            $item['config'] = !empty($item['config']) ? json_decode($item['config'], true) : [];
            $item['form_config'] = !empty($item['form_config']) ? json_decode($item['form_config'], true) : [];
        }
        
        return $list;
    }

    public static function getMerchantList($where = [], $orderby = 'id DESC', $limit = null){
        global $DB;
        $sql = "SELECT A.*,B.name as channel_name,C.username as merchant_username FROM pre_applyments_merchant A LEFT JOIN pre_applyments_channel B ON A.channel_id=B.id LEFT JOIN pre_user C ON A.uid=C.uid";
        $conditions = [];
        $params = [];
        
        if(!empty($where)){
            foreach($where as $k => $v){
                $conditions[] = "A.{$k}=:{$k}";
                $params[":{$k}"] = $v;
            }
        }
        
        if($conditions){
            $sql .= " WHERE ".implode(' AND ', $conditions);
        }
        
        $sql .= " ORDER BY A.{$orderby}";
        
        if($limit){
            $sql .= " LIMIT {$limit}";
        }
        
        return $DB->getAll($sql, $params);
    }

    public static function getMerchantCount($where = []){
        global $DB;
        $conditions = [];
        $params = [];
        
        foreach($where as $k => $v){
            $conditions[] = "{$k}=:{$k}";
            $params[":{$k}"] = $v;
        }
        
        $sql = "SELECT count(*) FROM pre_applyments_merchant";
        if($conditions){
            $sql .= " WHERE ".implode(' AND ', $conditions);
        }
        
        return $DB->getColumn($sql, $params);
    }

    public static function createChannel($data){
        global $DB;
        
        if(empty($data['name']) || empty($data['code']) || empty($data['type'])){
            return ['code'=>-1, 'msg'=>'参数不完整'];
        }
        
        $exists = $DB->find('applyments_channel', 'id', ['code'=>$data['code']]);
        if($exists){
            return ['code'=>-1, 'msg'=>'渠道编码已存在'];
        }
        
        $formConfig = null;
        if(!empty($data['form_config'])){
            $formConfig = is_array($data['form_config']) ? json_encode($data['form_config']) : $data['form_config'];
        }elseif(!empty($data['form_template'])){
            $template = self::getFormConfigByCode($data['form_template']);
            if($template){
                $formConfig = json_encode($template['form_config']);
            }
        }
        
        $insertData = [
            'name' => $data['name'],
            'code' => $data['code'],
            'type' => $data['type'],
            'plugin' => isset($data['plugin']) ? $data['plugin'] : '',
            'config' => isset($data['config']) ? (is_array($data['config']) ? json_encode($data['config']) : $data['config']) : '',
            'form_config' => $formConfig,
            'fixed_config' => isset($data['fixed_config']) ? (is_array($data['fixed_config']) ? json_encode($data['fixed_config']) : $data['fixed_config']) : '',
            'rate' => isset($data['rate']) ? $data['rate'] : 100,
            'fee' => isset($data['fee']) ? $data['fee'] : 0,
            'gid_limit' => isset($data['gid_limit']) ? (is_array($data['gid_limit']) ? implode(',', $data['gid_limit']) : $data['gid_limit']) : '',
            'status' => isset($data['status']) ? $data['status'] : 0,
            'sort' => isset($data['sort']) ? $data['sort'] : 0,
            'remark' => isset($data['remark']) ? $data['remark'] : '',
            'addtime' => date('Y-m-d H:i:s'),
            'updatetime' => date('Y-m-d H:i:s')
        ];
        
        $id = $DB->insert('applyments_channel', $insertData);
        if($id){
            return ['code'=>0, 'msg'=>'创建成功', 'id'=>$id];
        }
        return ['code'=>-1, 'msg'=>'创建失败'];
    }

    public static function updateChannel($id, $data){
        global $DB;
        
        $channel = $DB->find('applyments_channel', '*', ['id'=>$id]);
        if(!$channel){
            return ['code'=>-1, 'msg'=>'渠道不存在'];
        }
        
        $updateData = ['updatetime' => date('Y-m-d H:i:s')];
        
        if(isset($data['name'])) $updateData['name'] = $data['name'];
        if(isset($data['type'])) $updateData['type'] = $data['type'];
        if(isset($data['plugin'])) $updateData['plugin'] = $data['plugin'];
        if(isset($data['config'])) $updateData['config'] = is_array($data['config']) ? json_encode($data['config']) : $data['config'];
        if(isset($data['form_config'])) $updateData['form_config'] = is_array($data['form_config']) ? json_encode($data['form_config']) : $data['form_config'];
        if(isset($data['fixed_config'])) $updateData['fixed_config'] = is_array($data['fixed_config']) ? json_encode($data['fixed_config']) : $data['fixed_config'];
        if(isset($data['rate'])) $updateData['rate'] = $data['rate'];
        if(isset($data['fee'])) $updateData['fee'] = $data['fee'];
        if(isset($data['gid_limit'])) $updateData['gid_limit'] = is_array($data['gid_limit']) ? implode(',', $data['gid_limit']) : $data['gid_limit'];
        if(isset($data['status'])) $updateData['status'] = $data['status'];
        if(isset($data['sort'])) $updateData['sort'] = $data['sort'];
        if(isset($data['remark'])) $updateData['remark'] = $data['remark'];
        
        if(!empty($data['form_template'])){
            $template = self::getFormConfigByCode($data['form_template']);
            if($template && isset($template['form_config'])){
                $updateData['form_config'] = json_encode($template['form_config']);
            }
        }
        
        $result = $DB->update('applyments_channel', $updateData, ['id'=>$id]);
        if($result !== false){
            return ['code'=>0, 'msg'=>'更新成功'];
        }
        return ['code'=>-1, 'msg'=>'更新失败'];
    }

    public static function deleteChannel($id){
        global $DB;
        
        $count = $DB->getColumn("SELECT count(*) FROM pre_applyments_merchant WHERE channel_id=:id", [':id'=>$id]);
        if($count > 0){
            return ['code'=>-1, 'msg'=>'该渠道下存在商户，无法删除'];
        }
        
        $result = $DB->delete('applyments_channel', ['id'=>$id]);
        if($result !== false){
            return ['code'=>0, 'msg'=>'删除成功'];
        }
        return ['code'=>-1, 'msg'=>'删除失败'];
    }

    public static function createMerchant($data){
        global $DB;
        
        if(empty($data['channel_id']) || empty($data['mch_name'])){
            return ['code'=>-1, 'msg'=>'参数不完整'];
        }
        
        $channel = self::getChannel($data['channel_id']);
        if(!$channel){
            return ['code'=>-1, 'msg'=>'进件渠道不存在'];
        }
        
        if($channel['status'] != 1){
            return ['code'=>-1, 'msg'=>'进件渠道未启用'];
        }
        
        $insertData = [
            'channel_id' => $data['channel_id'],
            'uid' => isset($data['uid']) ? $data['uid'] : null,
            'mch_name' => $data['mch_name'],
            'mch_shortname' => isset($data['mch_shortname']) ? $data['mch_shortname'] : '',
            'contact_name' => isset($data['contact_name']) ? $data['contact_name'] : '',
            'contact_phone' => isset($data['contact_phone']) ? $data['contact_phone'] : '',
            'contact_email' => isset($data['contact_email']) ? $data['contact_email'] : '',
            'business_type' => isset($data['business_type']) ? $data['business_type'] : 0,
            'business_license' => isset($data['business_license']) ? $data['business_license'] : '',
            'legal_name' => isset($data['legal_name']) ? $data['legal_name'] : '',
            'legal_idcard' => isset($data['legal_idcard']) ? $data['legal_idcard'] : '',
            'bank_name' => isset($data['bank_name']) ? $data['bank_name'] : '',
            'bank_account' => isset($data['bank_account']) ? $data['bank_account'] : '',
            'bank_holder' => isset($data['bank_holder']) ? $data['bank_holder'] : '',
            'province' => isset($data['province']) ? $data['province'] : '',
            'city' => isset($data['city']) ? $data['city'] : '',
            'district' => isset($data['district']) ? $data['district'] : '',
            'address' => isset($data['address']) ? $data['address'] : '',
            'category' => isset($data['category']) ? $data['category'] : '',
            'rate' => isset($data['rate']) ? $data['rate'] : $channel['rate'],
            'fee' => isset($data['fee']) ? $data['fee'] : ($channel['fee'] ?? 0),
            'form_data' => isset($data['form_data']) ? json_encode($data['form_data']) : '',
            'draft_data' => isset($data['draft_data']) ? json_encode($data['draft_data']) : '',
            'status' => 0,
            'sub_status' => 1,
            'addtime' => date('Y-m-d H:i:s'),
            'updatetime' => date('Y-m-d H:i:s')
        ];
        
        $id = $DB->insert('applyments_merchant', $insertData);
        if($id){
            self::addLog($id, 'create', '创建进件申请', $data['uid'] ?? null);
            return ['code'=>0, 'msg'=>'创建成功', 'id'=>$id];
        }
        return ['code'=>-1, 'msg'=>'创建失败'];
    }

    public static function updateMerchant($id, $data){
        global $DB;
        
        $merchant = $DB->find('applyments_merchant', '*', ['id'=>$id]);
        if(!$merchant){
            return ['code'=>-1, 'msg'=>'商户不存在'];
        }
        
        $updateData = ['updatetime' => date('Y-m-d H:i:s')];
        
        $fields = ['mch_name', 'mch_shortname', 'contact_name', 'contact_phone', 'contact_email', 
                   'business_type', 'business_license', 'legal_name', 'legal_idcard', 
                   'bank_name', 'bank_account', 'bank_holder', 'province', 'city', 'district', 
                   'address', 'category', 'rate', 'uid', 'out_mchid'];
        
        foreach($fields as $field){
            if(isset($data[$field])){
                $updateData[$field] = $data[$field];
            }
        }
        
        if(isset($data['form_data'])){
            $updateData['form_data'] = json_encode($data['form_data']);
        }
        if(isset($data['draft_data'])){
            $updateData['draft_data'] = json_encode($data['draft_data']);
        }
        
        $result = $DB->update('applyments_merchant', $updateData, ['id'=>$id]);
        if($result !== false){
            self::addLog($id, 'update', '更新商户信息', $merchant['uid']);
            return ['code'=>0, 'msg'=>'更新成功'];
        }
        return ['code'=>-1, 'msg'=>'更新失败'];
    }

    public static function updateMerchantStatus($id, $status, $extra = []){
        global $DB;
        
        $merchant = $DB->find('applyments_merchant', '*', ['id'=>$id]);
        if(!$merchant){
            return ['code'=>-1, 'msg'=>'商户不存在'];
        }
        
        $updateData = [
            'status' => $status,
            'updatetime' => date('Y-m-d H:i:s')
        ];
        
        if(isset($extra['applyment_id'])) $updateData['applyment_id'] = $extra['applyment_id'];
        if(isset($extra['out_mchid'])) $updateData['out_mchid'] = $extra['out_mchid'];
        if(isset($extra['sign_url'])) $updateData['sign_url'] = $extra['sign_url'];
        if(isset($extra['reject_reason'])) $updateData['reject_reason'] = $extra['reject_reason'];
        if(isset($extra['apply_result'])) $updateData['apply_result'] = json_encode($extra['apply_result']);
        if(isset($extra['apply_data'])) $updateData['apply_data'] = json_encode($extra['apply_data']);
        
        $result = $DB->update('applyments_merchant', $updateData, ['id'=>$id]);
        if($result !== false){
            self::addLog($id, 'status', '状态变更为: '.self::getStatusText($status), $merchant['uid']);
            return ['code'=>0, 'msg'=>'状态更新成功'];
        }
        return ['code'=>-1, 'msg'=>'状态更新失败'];
    }

    public static function updateMerchantSubStatus($id, $sub_status){
        global $DB;
        
        $merchant = $DB->find('applyments_merchant', '*', ['id'=>$id]);
        if(!$merchant){
            return ['code'=>-1, 'msg'=>'商户不存在'];
        }
        
        $result = $DB->update('applyments_merchant', ['sub_status'=>$sub_status, 'updatetime'=>date('Y-m-d H:i:s')], ['id'=>$id]);
        if($result !== false){
            self::addLog($id, 'sub_status', $sub_status == 1 ? '开启子商户支付' : '关闭子商户支付', $merchant['uid']);
            return ['code'=>0, 'msg'=>'更新成功'];
        }
        return ['code'=>-1, 'msg'=>'更新失败'];
    }

    public static function updateMerchantPayStatus($id, $pay_status){
        global $DB;
        
        $updateData = [
            'pay_status' => $pay_status,
            'pay_time' => $pay_status == 1 ? date('Y-m-d H:i:s') : null,
            'updatetime' => date('Y-m-d H:i:s')
        ];
        
        $result = $DB->update('applyments_merchant', $updateData, ['id'=>$id]);
        if($result !== false){
            return ['code'=>0, 'msg'=>'支付状态更新成功'];
        }
        return ['code'=>-1, 'msg'=>'支付状态更新失败'];
    }

    public static function deleteMerchant($id){
        global $DB;
        
        $result = $DB->delete('applyments_merchant', ['id'=>$id]);
        if($result !== false){
            $DB->delete('applyments_log', ['merchant_id'=>$id]);
            return ['code'=>0, 'msg'=>'删除成功'];
        }
        return ['code'=>-1, 'msg'=>'删除失败'];
    }

    public static function saveDraft($id, $draft_data){
        global $DB;
        
        $result = $DB->update('applyments_merchant', [
            'draft_data' => json_encode($draft_data),
            'updatetime' => date('Y-m-d H:i:s')
        ], ['id'=>$id]);
        
        if($result !== false){
            return ['code'=>0, 'msg'=>'草稿保存成功'];
        }
        return ['code'=>-1, 'msg'=>'草稿保存失败'];
    }

    public static function getMerchantByUid($uid, $channel_id = null){
        global $DB;
        
        $where = ['uid'=>$uid];
        if($channel_id){
            $where['channel_id'] = $channel_id;
        }
        
        return $DB->find('applyments_merchant', '*', $where, 'id DESC');
    }

    public static function getMerchantByOutMchid($out_mchid){
        global $DB;
        return $DB->find('applyments_merchant', '*', ['out_mchid'=>$out_mchid]);
    }
}
