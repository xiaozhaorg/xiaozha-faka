<?php
require __DIR__ . '/_init.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    if ($act === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $code = trim($_POST['code'] ?? '');
        $mode = trim($_POST['mode'] ?? 'epay');
        if (!in_array($mode, ['epay','usdt','paypal','paypal_classic','qrcode','alipay','wxpay'], true)) $mode = 'epay';
        $apiurl = trim($_POST['apiurl'] ?? '');
        $pid = trim($_POST['pid'] ?? '');
        $key = trim($_POST['key'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $network = strtoupper(trim($_POST['network'] ?? 'TRC20'));
        if (!in_array($network, ['TRC20','ERC20'], true)) $network = 'TRC20';
        $rate = (float)($_POST['rate'] ?? 0);
        $clientId = trim($_POST['client_id'] ?? '');
        $clientSecret = trim($_POST['client_secret'] ?? '');
        $sandbox = (int)($_POST['sandbox'] ?? 1);
        $sort = (int)($_POST['sort'] ?? 10);
        $status = (int)($_POST['status'] ?? 0);
        $typesArr = isset($_POST['types']) && is_array($_POST['types']) ? $_POST['types'] : [];
        $types = implode(',', array_values(array_filter(array_map('trim', $typesArr))));
        if ($types === '') $types = 'alipay';

        if ($name === '' || $code === '') fail('请填写渠道名称和代码');
        if ($mode === 'epay' && ($apiurl === '' || $pid === '' || $key === '')) fail('易支付需填写 API 地址/PID/KEY');
        if ($mode === 'usdt' && $address === '') fail('USDT 需填写收款地址');
        if ($mode === 'usdt' && $rate <= 0) fail('USDT 需填写汇率');
        if ($mode === 'usdt' && $network === 'ERC20' && !preg_match('/^0x[0-9a-fA-F]{40}$/', $address)) fail('ERC20 收款地址需为 0x 开头的 42 位以太坊地址');
        if ($mode === 'usdt' && $network === 'TRC20' && !preg_match('/^T[1-9A-HJ-NP-Za-km-z]{33}$/', $address)) fail('TRC20 收款地址需为 T 开头的 34 位波场地址');
        if ($mode === 'paypal' && ($clientId === '' || $clientSecret === '')) fail('PayPal 需填写 Client ID/Secret');
        if ($mode === 'paypal' && $rate <= 0) fail('PayPal 需填写汇率');
        if ($mode === 'paypal_classic' && $rate <= 0) fail('PayPal 经典接口需填写汇率');
        if ($mode === 'qrcode' && $apiurl === '') fail('收款码需上传或填写二维码图片地址');

        $extra = '';
        if ($mode === 'alipay') {
            $ec = [
                'app_id' => trim($_POST['e_app_id'] ?? ''),
                'private_key' => trim($_POST['e_private_key'] ?? ''),
                'public_key' => trim($_POST['e_public_key'] ?? ''),
                'sandbox' => (int)($_POST['e_sandbox'] ?? 0),
            ];
            if ($ec['app_id'] === '' || $ec['private_key'] === '' || $ec['public_key'] === '') fail('支付宝需填写 AppID/应用私钥/支付宝公钥');
            $extra = json_encode($ec, JSON_UNESCAPED_UNICODE);
        } elseif ($mode === 'wxpay') {
            $ec = [
                'mchid' => trim($_POST['e_mchid'] ?? ''),
                'appid' => trim($_POST['e_appid'] ?? ''),
                'serial_no' => trim($_POST['e_serial_no'] ?? ''),
                'private_key' => trim($_POST['e_wx_private_key'] ?? ''),
                'api_v3_key' => trim($_POST['e_api_v3_key'] ?? ''),
                'public_key' => trim($_POST['e_wx_public_key'] ?? ''),
            ];
            foreach ($ec as $v) if ($v === '') fail('微信 Native 需填写全部商户参数');
            if (strlen($ec['api_v3_key']) !== 32) fail('微信 APIv3 密钥必须为 32 位');
            $extra = json_encode($ec, JSON_UNESCAPED_UNICODE);
        } elseif ($mode === 'paypal_classic') {
            $ec = [
                'api_user' => trim($_POST['e_pp_user'] ?? ''),
                'api_pass' => trim($_POST['e_pp_pass'] ?? ''),
                'api_sig'  => trim($_POST['e_pp_sig'] ?? ''),
            ];
            if ($ec['api_user'] === '' || $ec['api_pass'] === '' || $ec['api_sig'] === '') fail('PayPal 经典接口需填写 API用户名/密码/签名');
            $extra = json_encode($ec, JSON_UNESCAPED_UNICODE);
        } elseif ($mode === 'usdt' && $network === 'ERC20') {
            $ec = ['eth_apikey' => trim($_POST['e_eth_apikey'] ?? '')];
            if ($ec['eth_apikey'] === '') fail('ERC20 需填写 Etherscan API Key');
            $extra = json_encode($ec, JSON_UNESCAPED_UNICODE);
        }

        $fields = 'name=?,code=?,mode=?,apiurl=?,pid=?,`key`=?,types=?,address=?,network=?,rate=?,client_id=?,client_secret=?,sandbox=?,extra=?,sort=?,status=?';
        $vals = [$name,$code,$mode,$apiurl,$pid,$key,$types,$address,$network,$rate,$clientId,$clientSecret,$sandbox,$extra,$sort,$status];
        if ($id) { $vals[] = $id; q('UPDATE ' . T('pay') . ' SET ' . $fields . ' WHERE id=?', $vals); }
        else { q('INSERT INTO ' . T('pay') . ' (name,code,mode,apiurl,pid,`key`,types,address,network,rate,client_id,client_secret,sandbox,extra,sort,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', $vals); }
        ok();
    }
    if ($act === 'delete') { q('DELETE FROM ' . T('pay') . ' WHERE id=?', [(int)($_POST['id'] ?? 0)]); ok(); }
}

$channels = all('SELECT * FROM ' . T('pay') . ' ORDER BY sort ASC,id ASC');
$allTypes = ['epay'=>'易支付','alipay'=>'支付宝','wxpay'=>'微信支付','qqpay'=>'QQ钱包','tenpay'=>'财付通','bank'=>'银行卡','usdt'=>'USDT','paypal'=>'PayPal'];
include __DIR__ . '/header.php';
?>
<div class="page-title"><h1>支付接口</h1><button class="primary-btn sm" id="addBtn">+ 新增渠道</button></div>
<div class="tip-box"><strong>接入说明</strong><p><b>支付宝官方当面付 / 微信官方 Native</b>：需企业或个体工商户资质签约后填入密钥，平台回调自动发货（推荐）。回调地址分别为 <code><?= h(site_url()) ?>/notify_alipay.php</code> 和 <code><?= h(site_url()) ?>/notify_wxpay.php</code>。其余模式：<b>易支付（聚合）</b>填 API/PID/KEY；<b>收款码（人工核单）</b>上传二维码，买家扫码后你手动确认发货；<b>USDT（原生 TRC20 / ERC20）</b>链上到账自动发货；<b>PayPal（原生）</b>官方 Checkout。未签官方接口前可用收款码过渡。</p></div>
<div class="panel"><div class="table-wrap"><table>
<thead><tr><th>ID</th><th>渠道名称</th><th>代码</th><th>模式</th><th>支持方式</th><th>状态</th><th>操作</th></tr></thead>
<tbody>
<?php if (!$channels): ?><tr><td colspan="7" class="empty-cell">暂无支付渠道</td></tr><?php endif; ?>
<?php foreach ($channels as $c): ?>
<?php
$mode = $c['mode'] ?: 'epay';
$modeName = ['epay'=>'易支付','qrcode'=>'收款码','usdt'=>'USDT','paypal'=>'PayPal REST','paypal_classic'=>'PayPal 经典','alipay'=>'支付宝官方','wxpay'=>'微信官方'][$mode] ?? $mode;
if ($mode === 'usdt') { $ne = json_decode($c['extra'] ?? '', true); $net = strtoupper($c['network'] ?: 'TRC20'); $detail = 'USDT(' . $net . ') 汇率1:' . $c['rate'] . ($net === 'ERC20' ? ' APIKey:' . ((is_array($ne) && !empty($ne['eth_apikey'])) ? '已配' : '未配') : ''); }
elseif ($mode === 'paypal') $detail = 'PayPal REST(' . ($c['sandbox'] ? '沙箱' : '生产') . ') 汇率1:' . $c['rate'];
elseif ($mode === 'paypal_classic') { $e = json_decode($c['extra'] ?? '', true); $detail = 'PayPal 经典(' . ($c['sandbox'] ? '沙箱' : '生产') . ') 用户:' . ($e['api_user'] ?? '-') . ' 汇率1:' . $c['rate']; }
elseif ($mode === 'alipay') { $e = json_decode($c['extra'] ?? '', true); $detail = '当面付 AppID:' . ($e['app_id'] ?? '-') . (!empty($e['sandbox']) ? '（沙箱）' : ''); }
elseif ($mode === 'wxpay') { $e = json_decode($c['extra'] ?? '', true); $detail = 'Native 商户号:' . ($e['mchid'] ?? '-'); }
elseif ($mode === 'qrcode') { $ct = array_filter(array_map('trim', explode(',', $c['types'] ?: 'alipay'))); $dn=[]; foreach ($ct as $t) $dn[] = isset($allTypes[$t]) ? $allTypes[$t] : $t; $detail = implode('/', $dn) . '收款码' . ($c['address'] ? '（'.$c['address'].'）' : ''); }
else { $ct = array_filter(array_map('trim', explode(',', $c['types'] ?: 'alipay'))); $dn=[]; foreach ($ct as $t) $dn[] = isset($allTypes[$t]) ? $allTypes[$t] : $t; $detail = implode('/', $dn); }
?>
<tr><td><?= $c['id'] ?></td><td><?= h($c['name']) ?></td><td><code><?= h($c['code']) ?></code></td>
<td><span class="tag <?= in_array($mode,['epay','qrcode'],true)?'off':'on' ?>"><?= h($modeName) ?></span></td>
<td><?= h($detail) ?></td>
<td><span class="tag <?= $c['status']?'on':'off' ?>"><?= $c['status']?'启用':'停用' ?></span></td>
<td><a href="javascript:;" class="op edit" data-o="<?= h(json_encode($c, JSON_UNESCAPED_UNICODE)) ?>">编辑</a>
<a href="javascript:;" class="op del" data-id="<?= $c['id'] ?>">删除</a></td></tr>
<?php endforeach; ?>
</tbody></table></div></div>

<div class="modal" id="modal" hidden><div class="modal-box wide"><h3 id="modalTitle">新增支付渠道</h3>
<form id="form" class="form">
<input type="hidden" name="act" value="save"><input type="hidden" name="id" id="f_id">
<div class="form-row"><div class="field"><label>渠道名称</label><input type="text" name="name" id="f_name" placeholder="主支付账号" required></div>
<div class="field"><label>渠道代码（标识）</label><input type="text" name="code" id="f_code" placeholder="epay1" required></div></div>
<div class="field"><label>支付模式</label><select name="mode" id="f_mode"><option value="alipay">支付宝官方（当面付·自动发货）</option><option value="wxpay">微信官方（Native·自动发货）</option><option value="epay">易支付（聚合平台）</option><option value="qrcode">收款码（人工核单）</option><option value="usdt">USDT（原生 TRC20 / ERC20）</option><option value="paypal">PayPal REST（Client ID/Secret）</option><option value="paypal_classic">PayPal 经典（API用户名/密码/签名）</option></select></div>

<div class="mode-box" data-mode="alipay" hidden>
<div class="form-row"><div class="field"><label>AppID</label><input type="text" name="e_app_id" id="e_app_id" placeholder="支付宝应用 AppID"></div>
<div class="field"><label>环境</label><select name="e_sandbox" id="e_sandbox"><option value="0">生产（真实收款）</option><option value="1">沙箱（测试）</option></select></div></div>
<div class="field"><label>应用私钥（RSA2，可含或不含 PEM 头）</label><textarea name="e_private_key" id="e_private_key" rows="4" placeholder="MIIEvQIBADANBg..."></textarea></div>
<div class="field"><label>支付宝公钥（用于验签回调）</label><textarea name="e_public_key" id="e_public_key" rows="4" placeholder="MIIBIjANBgkqhkiG..."></textarea></div>
<p class="tip-box">签约「当面付」后在开放平台获取应用私钥与支付宝公钥。回调地址填 <code><?= h(site_url()) ?>/notify_alipay.php</code>。到账后自动发货。若建单报 <code>ACQ.ACCESS_FORBIDDEN</code>，说明该 AppID 尚未签约「当面付」产品或未添加该接口权限，需到<a href="https://open.alipay.com/" target="_blank" rel="noopener">支付宝开放平台</a>开通；报 <code>isv.invalid-signature</code> 则检查应用私钥是否与上传的应用公钥配对。</p>
</div>

<div class="mode-box" data-mode="wxpay" hidden>
<div class="form-row"><div class="field"><label>商户号 mchid</label><input type="text" name="e_mchid" id="e_mchid"></div>
<div class="field"><label>AppID（公众号/小程序）</label><input type="text" name="e_appid" id="e_appid"></div></div>
<div class="form-row"><div class="field"><label>商户证书序列号</label><input type="text" name="e_serial_no" id="e_serial_no"></div>
<div class="field"><label>APIv3 密钥（32位）</label><input type="text" name="e_api_v3_key" id="e_api_v3_key"></div></div>
<div class="field"><label>商户私钥（RSA，apiclient_key.pem 内容）</label><textarea name="e_wx_private_key" id="e_wx_private_key" rows="4" placeholder="MIIEvQIBADANBg..."></textarea></div>
<div class="field"><label>微信支付公钥（用于验签回调）</label><textarea name="e_wx_public_key" id="e_wx_public_key" rows="4" placeholder="MIIBIjANBgkqhkiG..."></textarea></div>
<p class="tip-box">签约「Native 支付」后在商户平台获取以上参数，回调地址填 <code><?= h(site_url()) ?>/notify_wxpay.php</code>。到账后自动发货。</p>
</div>

<div class="mode-box" data-mode="epay">
<div class="field"><label>API 地址</label><input type="text" name="apiurl" id="f_apiurl" placeholder="https://pay.example.com"></div>
<div class="form-row"><div class="field"><label>商户号 PID</label><input type="text" name="pid" id="f_pid"></div>
<div class="field"><label>商户密钥 KEY</label><input type="text" name="key" id="f_key"></div></div>
<div class="field"><label>支持的支付方式（可多选）</label><div class="check-row">
<?php foreach ($allTypes as $tk=>$tv): ?><label class="chk"><input type="checkbox" name="types[]" value="<?= $tk ?>"> <?= $tv ?></label><?php endforeach; ?>
</div></div>
</div>

<div class="mode-box" data-mode="qrcode" hidden>
<div class="field"><label>支持的收款方式（可多选）</label><div class="check-row">
<label class="chk"><input type="checkbox" name="types[]" value="alipay" checked> 支付宝</label>
<label class="chk"><input type="checkbox" name="types[]" value="wxpay"> 微信支付</label>
</div></div>
<div class="field"><label>收款二维码图片</label><input type="text" name="apiurl" id="f_qr_apiurl" placeholder="/uploads/qr_xxx.png 或完整图片URL">
<div style="display:flex;gap:8px;align-items:center;margin-top:8px">
<input type="file" id="f_qr_file" accept="image/*" style="display:none">
<button type="button" class="ghost-btn sm" id="qrUploadBtn">上传二维码图片</button><span id="qrUploadTip" class="muted"></span>
</div>
<div id="qrPreview" style="margin-top:8px"></div>
</div>
<div class="field"><label>收款账号（选填，展示给买家核对）</label><input type="text" name="address" id="f_qr_address" placeholder="如：支付宝账号 / 微信昵称"></div>
<p class="tip-box">买家扫码付款后点"我已完成付款"，订单进入待核单；你在订单管理里核对到账后点"确认发货"即可发放卡密。</p>
</div>

<div class="mode-box" data-mode="usdt" hidden>
<div class="form-row"><div class="field"><label>网络</label><select name="network" id="f_network"><option value="TRC20">TRC20（波场 · 手续费低，推荐）</option><option value="ERC20">ERC20（以太坊 · 需 Etherscan API Key）</option></select></div>
<div class="field"><label>汇率（1 USDT = ? 元）</label><input type="number" step="0.0001" name="rate" id="f_rate_usdt" placeholder="7.2000"></div></div>
<div class="field"><label>USDT 收款地址 <span id="addrNetTip">(TRC20)</span></label><input type="text" name="address" id="f_address" placeholder="T开头的TRC20地址"></div>
<div class="field" id="ethKeyField" hidden><label>Etherscan API Key <a href="https://etherscan.io/myapikey" target="_blank" rel="noopener" style="font-size:12px;font-weight:400;color:var(--primary,#4f8cff);margin-left:6px">前往申请 ↗</a></label><input type="text" name="e_eth_apikey" id="e_eth_apikey" placeholder="在 etherscan.io 注册后于 My API Keys 获取">
<small>ERC20 到账检测走 Etherscan V2 接口，必须填写有效 API Key。免费账号即可。<a href="https://etherscan.io/myapikey" target="_blank" rel="noopener">点此打开 Etherscan 申请页（注册后 → My API Keys → 复制 Key）</a></small></div>
<p class="tip-box">买家按「订单金额÷汇率 + 唯一尾数」精确转账。TRC20 用 TronGrid、ERC20 用 Etherscan 检测入账，金额完全一致才自动发货。两条网络的地址不通用，转错链无法到账。</p>
</div>

<div class="mode-box" data-mode="paypal" hidden>
<div class="form-row"><div class="field"><label>Client ID</label><input type="text" name="client_id" id="f_client_id"></div>
<div class="field"><label>Client Secret</label><input type="text" name="client_secret" id="f_client_secret"></div></div>
<div class="form-row"><div class="field"><label>汇率（1 USD = ? 元）</label><input type="number" step="0.0001" name="rate" id="f_rate_paypal" placeholder="7.2000"></div>
<div class="field"><label>环境</label><select name="sandbox" id="f_sandbox"><option value="1">沙箱（测试）</option><option value="0">生产（真实收款）</option></select></div></div>
</div>

<div class="mode-box" data-mode="paypal_classic" hidden>
<div class="form-row"><div class="field"><label>API 用户名</label><input type="text" name="e_pp_user" id="e_pp_user" placeholder="api_username"></div>
<div class="field"><label>API 密码</label><input type="text" name="e_pp_pass" id="e_pp_pass" placeholder="API Password"></div></div>
<div class="field"><label>API 签名（Signature）</label><input type="text" name="e_pp_sig" id="e_pp_sig" placeholder="长串字母数字签名"></div>
<div class="form-row"><div class="field"><label>汇率（1 USD = ? 元）</label><input type="number" step="0.0001" name="rate" id="f_rate_ppc" placeholder="7.2000"></div>
<div class="field"><label>环境</label><select name="sandbox" id="f_sandbox_ppc"><option value="1">沙箱（测试）</option><option value="0">生产（真实收款）</option></select></div></div>
<p class="tip-box">个人账户用这套：在 PayPal 账户「付款 API 凭据 → NVP/SOAP API 集成（传统版）」申请 API 签名。买家跳 PayPal 授权后自动扣款发货。注意 Classic 接口官方已停止功能更新，仅兼容维护。</p>
</div>

<div class="form-row"><div class="field"><label>排序</label><input type="number" name="sort" id="f_sort" value="10"></div>
<div class="field"><label>状态</label><select name="status" id="f_status"><option value="1">启用</option><option value="0">停用</option></select></div></div>
<div class="modal-actions"><button type="button" class="ghost-btn" id="cancelBtn">取消</button><button type="submit" class="primary-btn">保存</button></div>
</form></div></div>
<script>
var modal=document.getElementById('modal'),form=document.getElementById('form');
var modeSel=document.getElementById('f_mode');
var boxes=form.querySelectorAll('.mode-box');
function switchMode(){var m=modeSel.value;boxes.forEach(function(b){var on=b.dataset.mode===m;b.hidden=!on;b.querySelectorAll('input,select,textarea').forEach(function(el){el.disabled=!on;});});}
modeSel.addEventListener('change',switchMode);
var typeBoxes=function(){return form.querySelectorAll('input[name="types[]"]');};
var setTypes=function(str){var arr=(str||'alipay').split(',').map(function(s){return s.trim();});typeBoxes().forEach(function(b){b.checked=arr.indexOf(b.value)>=0;});};
var setVal=function(id,v){var el=document.getElementById(id);if(el)el.value=(v==null?'':v);};
var syncNet=function(){var net=document.getElementById('f_network').value;document.getElementById('addrNetTip').textContent='('+net+')';
  document.getElementById('f_address').placeholder=net==='ERC20'?'0x 开头的以太坊地址':'T开头的TRC20地址';
  var kf=document.getElementById('ethKeyField');kf.hidden=net!=='ERC20';document.getElementById('e_eth_apikey').disabled=net!=='ERC20';};
document.getElementById('f_network').addEventListener('change',syncNet);
var clearOfficial=function(){['e_app_id','e_sandbox','e_private_key','e_public_key','e_mchid','e_appid','e_serial_no','e_api_v3_key','e_wx_private_key','e_wx_public_key','e_pp_user','e_pp_pass','e_pp_sig','f_client_id','f_client_secret','e_eth_apikey'].forEach(function(id){setVal(id,'');});setVal('e_sandbox','0');setVal('f_sandbox_ppc','1');};
document.getElementById('addBtn').onclick=function(){form.reset();setVal('f_id','');setVal('f_mode','alipay');setVal('f_network','TRC20');syncNet();setTypes('epay,alipay,wxpay');setVal('f_qr_apiurl','');setVal('f_qr_address','');document.getElementById('qrPreview').innerHTML='';clearOfficial();switchMode();document.getElementById('modalTitle').textContent='新增支付渠道';modal.hidden=false;};
document.getElementById('cancelBtn').onclick=function(){modal.hidden=true;};
document.querySelectorAll('.edit').forEach(function(b){b.onclick=function(){var o=JSON.parse(b.dataset.o);
  ['id','name','code','mode','apiurl','pid','key','address','network','sandbox','sort','status'].forEach(function(k){setVal('f_'+k,o[k]);});
  var mode=o.mode||'epay';setVal('f_apiurl',mode==='qrcode'?'':o.apiurl);
  setVal('f_qr_apiurl',mode==='qrcode'?o.apiurl:'');setVal('f_qr_address',mode==='qrcode'?o.address:'');
  document.getElementById('qrPreview').innerHTML=(mode==='qrcode'&&o.apiurl)?'<img src="'+o.apiurl+'" style="max-width:160px;max-height:160px;border:1px solid var(--line);border-radius:8px">':'';
  var rate=parseFloat(o.rate||0);setVal('f_rate_usdt',rate||'');setVal('f_rate_paypal',rate||'');setVal('f_rate_ppc',rate||'');
  var sb=String(o.sandbox||'0');setVal('f_sandbox_ppc',sb);
  clearOfficial();
  if(mode==='paypal'){setVal('f_client_id',o.client_id||'');setVal('f_client_secret',o.client_secret||'');}
  if(mode==='usdt'){setVal('f_network',o.network||'TRC20');syncNet();}
  if((mode==='alipay'||mode==='wxpay'||mode==='paypal_classic'||mode==='usdt')&&o.extra){var e=JSON.parse(o.extra);
    if(mode==='alipay'){setVal('e_app_id',e.app_id||'');setVal('e_private_key',e.private_key||'');setVal('e_public_key',e.public_key||'');setVal('e_sandbox',e.sandbox||'0');}
    else if(mode==='paypal_classic'){setVal('e_pp_user',e.api_user||'');setVal('e_pp_pass',e.api_pass||'');setVal('e_pp_sig',e.api_sig||'');}
    else if(mode==='usdt'){setVal('e_eth_apikey',e.eth_apikey||'');}
    else{setVal('e_mchid',e.mchid||'');setVal('e_appid',e.appid||'');setVal('e_serial_no',e.serial_no||'');setVal('e_api_v3_key',e.api_v3_key||'');setVal('e_wx_private_key',e.private_key||'');setVal('e_wx_public_key',e.public_key||'');}
  }
  setTypes(o.types);switchMode();document.getElementById('modalTitle').textContent='编辑支付渠道';modal.hidden=false;};});
document.querySelectorAll('.del').forEach(function(b){b.onclick=function(){if(!confirm('确认删除？'))return;post({act:'delete',id:b.dataset.id});};});
form.addEventListener('submit',function(e){e.preventDefault();post(new FormData(form));});
function post(data){if(!(data instanceof FormData)&&!(data instanceof URLSearchParams))data=new URLSearchParams(data);fetch(location.href,{method:'POST',body:data}).then(r=>r.json()).then(function(d){if(d.ok)location.reload();else alert(d.msg);}).catch(function(){alert('操作失败，请检查网络或登录状态');});}
var qrFile=document.getElementById('f_qr_file'),qrTip=document.getElementById('qrUploadTip');
document.getElementById('qrUploadBtn').onclick=function(){qrFile.click();};
qrFile.addEventListener('change',function(){if(!qrFile.files.length)return;qrTip.textContent='上传中...';
  var fd=new FormData();fd.append('file',qrFile.files[0]);
  fetch('/admin/upload.php',{method:'POST',body:fd}).then(r=>r.json()).then(function(d){
    if(!d.ok){qrTip.textContent=d.msg||'上传失败';return;}
    setVal('f_qr_apiurl',d.url);qrTip.textContent='已上传';
    document.getElementById('qrPreview').innerHTML='<img src="'+d.url+'" style="max-width:160px;max-height:160px;border:1px solid var(--line);border-radius:8px">';
  }).catch(function(){qrTip.textContent='网络错误';});});
switchMode();
</script>
<?php include __DIR__ . '/footer.php'; ?>
