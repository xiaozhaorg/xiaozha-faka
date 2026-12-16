<?php
require __DIR__ . '/_init.php';
require_admin();
include __DIR__ . '/header.php';
$base = site_url();
?>
<style>
.help-layout{display:grid;grid-template-columns:220px minmax(0,1fr);gap:20px;align-items:start}
.help-toc{position:sticky;top:16px;background:var(--card);border:1px solid var(--line);border-radius:14px;padding:14px 12px;max-height:calc(100vh - 40px);overflow:auto}
.help-toc h3{font-size:13px;color:var(--mut);margin:0 0 10px 8px;letter-spacing:.5px}
.help-toc a{display:block;padding:8px 10px;border-radius:8px;color:var(--txt2);font-size:13px;text-decoration:none;line-height:1.4}
.help-toc a:hover{background:var(--soft);color:var(--p)}
.help-toc a.sub{padding-left:22px;font-size:12px;color:var(--mut)}
.help-main{min-width:0;display:flex;flex-direction:column;gap:16px}
.help-card{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:22px 24px;scroll-margin-top:16px}
.help-card>h2{font-size:18px;margin:0 0 14px;padding-bottom:12px;border-bottom:1px solid var(--line);display:flex;align-items:center;gap:10px}
.help-card>h2 .num{display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:8px;background:var(--soft);color:var(--p);font-size:13px;flex:none}
.help-card h3{font-size:15px;margin:20px 0 10px;color:var(--txt);padding-left:10px;border-left:3px solid var(--p)}
.help-card p{font-size:13.5px;line-height:1.9;color:var(--txt2);margin:0 0 10px}
.help-card ul,.help-card ol{font-size:13.5px;line-height:1.9;color:var(--txt2);padding-left:22px;margin:0 0 12px}
.help-card li{margin:3px 0}
.help-card strong{color:var(--txt)}
.help-card code{background:var(--soft);border:1px solid var(--pborder);border-radius:5px;padding:1px 6px;font-size:12.5px;color:var(--p);word-break:break-all}
.help-card pre{background:var(--soft);border:1px solid var(--line);border-radius:10px;padding:14px 16px;overflow:auto;font-size:12.5px;line-height:1.7;margin:10px 0}
.help-card pre code{background:none;border:0;padding:0;color:var(--txt2)}
.help-table{width:100%;border-collapse:collapse;font-size:13px;margin:10px 0 14px}
.help-table th,.help-table td{border:1px solid var(--line);padding:9px 11px;text-align:left;vertical-align:top;line-height:1.7}
.help-table th{background:var(--soft);color:var(--txt);font-weight:600;white-space:nowrap}
.help-table td{color:var(--txt2)}
.help-note{background:var(--soft);border:1px solid var(--pborder);border-left:3px solid var(--p);border-radius:8px;padding:12px 14px;font-size:13px;line-height:1.85;color:var(--txt2);margin:12px 0}
.help-note.warn{background:var(--warnbg);border-color:var(--warn);color:var(--txt)}
.help-note.ok{background:var(--okbg);border-color:var(--ok);color:var(--txt)}
.help-flow{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin:12px 0;font-size:12.5px}
.help-flow span{background:var(--soft);border:1px solid var(--line);border-radius:8px;padding:7px 11px;color:var(--txt2)}
.help-flow i{color:var(--p);font-style:normal;font-weight:700}
.help-tag{display:inline-block;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:600;margin-right:5px}
.help-tag.auto{background:var(--okbg);color:var(--ok)}
.help-tag.manual{background:var(--warnbg);color:var(--warn)}
@media(max-width:900px){.help-layout{grid-template-columns:1fr}.help-toc{position:static;max-height:none;display:flex;flex-wrap:wrap;gap:2px}.help-toc h3{width:100%}.help-toc a{padding:6px 9px}.help-toc a.sub{display:none}.help-card{padding:18px}}
</style>
<div class="page-title"><h1>帮助中心</h1><p>小吒发卡后台使用手册 · 从商品上架到支付通道配置</p></div>

<div class="help-layout">
<nav class="help-toc">
  <h3>目录</h3>
  <a href="#start">快速开始</a>
  <a href="#goods">商品与分类</a>
  <a href="#goods-onoff" class="sub">上架 / 下架</a>
  <a href="#goods-mode" class="sub">卡密模式（一次性 / 固定）</a>
  <a href="#card">卡密库存</a>
  <a href="#order">订单管理</a>
  <a href="#order-clean" class="sub">清空无效订单</a>
  <a href="#settings">网站设置</a>
  <a href="#mail" class="sub">邮件通知配置</a>
  <a href="#pay-common">支付接口通用说明</a>
  <a href="#p-alipay" class="sub">支付宝当面付</a>
  <a href="#p-wxpay" class="sub">微信 Native</a>
  <a href="#p-epay" class="sub">易支付</a>
  <a href="#p-qrcode" class="sub">收款码</a>
  <a href="#p-usdt" class="sub">USDT 原生</a>
  <a href="#p-paypal" class="sub">PayPal REST</a>
  <a href="#p-classic" class="sub">PayPal 经典</a>
  <a href="#flow">发货机制与订单状态</a>
  <a href="#faq">常见问题排查</a>
  <a href="#security">安全建议</a>
</nav>

<div class="help-main">

<section class="help-card" id="start">
<h2><span class="num">0</span>快速开始：5 步开卖</h2>
<div class="help-flow"><span>1 网站设置</span><i>→</i><span>2 商品分类</span><i>→</i><span>3 新增商品</span><i>→</i><span>4 导入卡密</span><i>→</i><span>5 配支付渠道</span></div>
<ol>
<li>进入 <a href="settings.php">网站设置</a>，填好网站名称、简介、商品页公告与客服联系方式，保存。</li>
<li>进入 <a href="category.php">商品分类</a>，新增分类（如"软件授权""会员激活码"），排序数字越小越靠前。</li>
<li>进入 <a href="product.php">商品管理</a>，点右上角「+ 新增商品」，选择分类、填写名称与售价，<strong>状态选"上架"</strong>。</li>
<li>点该商品行的「卡密」，或用 <a href="card.php">卡密库存</a> 页的「+ 批量导入卡密」，一行一条贴入卡密。</li>
<li>进入 <a href="pay.php">支付接口</a>，按下方各通道说明新建一个渠道并启用；建议先开「收款码（人工核单）」零门槛跑通流程。</li>
</ol>
<div class="help-note ok">前台打开首页即可看到在售商品。买家下单 → 付款 → 系统自动或人工发货，买家可在查单页凭订单号查看卡密。左侧「查看前台 ↗」可直接跳转。</div>
</section>

<section class="help-card" id="goods">
<h2><span class="num">1</span>商品与分类</h2>
<h3 id="goods-onoff">商品上架 / 下架（核心操作）</h3>
<p>进入 <a href="product.php">商品管理</a>，找到目标商品，点行末「编辑」，在弹窗底部的 <strong>状态</strong> 下拉框中选择：</p>
<ul>
<li><strong>上架</strong>：商品在前台展示，买家可以下单。状态列显示绿色"上架"标签。</li>
<li><strong>下架</strong>：商品立即从前台隐藏，买家无法再下单；历史订单不受影响，已发出的卡密照常有效。</li>
</ul>
<p>改完点「保存」即刻生效，无需重启。缺货时建议先下架，避免超卖或买家付款后无卡可发。补货后记得再改回上架。</p>
<div class="help-note">列表中「库存」= 该商品<strong>未售卡密数量</strong>（实时统计），「销量」= 已发货订单累计数量。库存为 0 时发货会失败，所以上架前务必确认库存。</div>
<div class="help-note">商品较多时，可用列表上方的<strong>分类筛选</strong>下拉框按分类查看商品，选择某个分类即只显示该分类下的商品，旁边会显示当前数量；点「清除筛选」恢复全部。</div>

<h3>新增 / 编辑商品字段说明</h3>
<table class="help-table">
<tr><th>字段</th><th>说明</th></tr>
<tr><td>商品名称</td><td>前台展示的名称，必填。</td></tr>
<tr><td>所属分类</td><td>对应"商品分类"里的分类；选"未分类"会显示在前台未归类区域，建议都选上。</td></tr>
<tr><td>售价（元）</td><td>人民币价格，如 <code>9.90</code>。USDT / PayPal 会按汇率换算成外币。</td></tr>
<tr><td>下单输入项提示</td><td>如填"请输入QQ号"，买家下单时必须填写该项，订单列表中会显示；<strong>留空则不收集</strong>。适合需要买家提供账号的场景。</td></tr>
<tr><td>卡密模式</td><td><strong>一次性</strong>：每个买家领一张独立卡密，卖出一张少一张（默认）。<strong>固定卡密</strong>：所有买家收到同一张卡密，可无限重复售卖、不消耗库存。详见下方说明。</td></tr>
<tr><td>商品说明</td><td>商品详情页展示的介绍文字，可写使用说明、注意事项。</td></tr>
<tr><td>排序</td><td>数字越小越靠前，前台按此顺序展示。</td></tr>
<tr><td>状态</td><td>上架 / 下架，如上所述。</td></tr>
</table>
<div class="help-note warn"><strong>删除商品会同时删除该商品的全部卡密</strong>，且不可恢复。只是暂时停售请用"下架"，不要用"删除"。已售卡密请妥善处理售后。</div>

<h3 id="goods-mode">卡密模式：一次性 vs 固定卡密</h3>
<table class="help-table">
<tr><th>模式</th><th>发货行为</th><th>适用场景</th></tr>
<tr><td><strong>一次性卡密</strong>（默认）</td><td>每单从库存取一张<strong>独立</strong>卡密并标记已售，库存减 1。卖完需补卡。</td><td>兑换码、独享账号、激活码——每个买家拿到不同的卡。</td></tr>
<tr><td><strong>固定卡密·可复用</strong></td><td>所有买家收到<strong>同一张</strong>卡密，发货不消耗库存、可无限售卖，销量正常累加。</td><td>公共账号、共享教程链接、通用软件下载地址——所有买家内容相同。</td></tr>
</table>
<div class="help-note">固定模式只需在「卡密库存」导入<strong>一条</strong>卡密即可（导入时下拉框会提示当前商品模式）。商品列表"卡密模式"列会显示"固定·可复用"或"一次性"。已创建的商品可随时在编辑弹窗切换模式，切换后新订单按新模式发货，历史订单不受影响。</div>

<h3>分类管理</h3>
<p><a href="category.php">商品分类</a> 页可新增、编辑、停用分类，同样有排序字段。分类设为"停用"后前台不再展示该分类及其商品效果等同于批量下架。<strong>分类下有商品时无法删除</strong>，需先把商品转移到别的分类或删除商品。</p>
</section>

<section class="help-card" id="card">
<h2><span class="num">2</span>卡密库存</h2>
<h3>批量导入</h3>
<ol>
<li>打开 <a href="card.php">卡密库存</a>，点「+ 批量导入卡密」。</li>
<li>在"导入到商品"下拉框选中目标商品（<strong>务必选对</strong>，导入后不可跨商品转移）。</li>
<li>在文本框中一行一条粘贴卡密，空行自动忽略；单行最长 2000 字符。</li>
<li>点「导入」，页面提示"成功导入 N 条卡密"，商品库存自动增加 N。</li>
</ol>
<div class="help-note">卡密支持任意文本：兑换码、账号密码、链接均可。演示数据的卡密带 <code>DEMO-</code> 前缀，仅用于体验，无实际价值。</div>

<h3>筛选与删除</h3>
<p>顶部可按商品、状态（未售 / 已售）筛选，最多显示最近 200 条。<strong>已售卡密不可删除</strong>（防止售后纠纷）；未售卡密可以删除，删除后商品库存自动减 1。已售卡密会记录对应订单号与售出时间。</p>
<div class="help-note warn">系统发货采用数据库事务 + 行锁，按先进先出自动取未售卡密，可防止超卖和重复发货。不要手工改写数据库里的卡密状态，否则可能造成库存与订单不一致。</div>
<div class="help-note">固定卡密模式下的卡密会一直是"未售"状态（因为不消耗），这是正常的；删除固定卡密会让该商品无法发货，请谨慎。</div>
</section>

<section class="help-card" id="order">
<h2><span class="num">3</span>订单管理</h2>
<p><a href="order.php">订单管理</a> 可按状态筛选，或按订单号 / 买家输入 / 联系方式搜索，最多显示最近 200 条。</p>
<table class="help-table">
<tr><th>状态</th><th>含义</th><th>卖家操作</th></tr>
<tr><td><span class="help-tag manual">待支付 0</span></td><td>买家已建单，尚未付款。</td><td>无需操作；超时可无视或删除订单。</td></tr>
<tr><td><span class="help-tag manual">确认中 1</span></td><td>买家已点"我已完成付款"，等待人工核单（收款码模式）。</td><td><strong>核对到账后点「确认发货」</strong>，系统自动发放卡密。</td></tr>
<tr><td><span class="help-tag auto">已发货 2</span></td><td>卡密已发出，买家可在查单页查看。</td><td>可点「详情」查看卡密；异常时点「补发」。</td></tr>
<tr><td>已退款 3</td><td>手动标记的退款订单。</td><td>按售后流程处理，不会自动发货。</td></tr>
</table>
<h3>确认发货 / 补发</h3>
<ul>
<li><strong>确认发货</strong>：只对待核单（状态 1）订单可用。点之前请先在收款账户里核实买家确已付款，避免"白嫖"。</li>
<li><strong>补发</strong>：适用于已付款但卡密丢失、或之前因故障未发出的订单。会从库存再取一份卡密<strong>追加</strong>到该订单，原卡密仍保留在详情里。库存不足时无法补发。</li>
<li><strong>详情</strong>：查看订单号、金额、支付方式、买家联系方式与发出的卡密。</li>
<li><strong>删除</strong>：仅移除订单记录，不会把已发卡密退回库存。谨慎使用。</li>
</ul>
<div class="help-note">官方支付通道（支付宝、微信、易支付、USDT、PayPal）到账后<strong>自动发货</strong>，订单会直接从待支付变成已发货，不需要人工确认。只有收款码模式需要人工核单。</div>

<h3 id="order-clean">一键清空无效订单</h3>
<p>订单页顶部有「一键清空未支付订单」工具条：填入小时数（默认 24，范围 1~8760），可先点<strong>「预览数量」</strong>查看符合条件的订单数，确认无误再点<strong>「一键清空」</strong>。</p>
<div class="help-note warn">仅删除<strong>待支付（状态 0）</strong>且下单时间超过该小时数的订单，已付款、确认中、已发货、已退款订单<strong>一律不动</strong>。待支付订单不占用卡密，删除后不影响库存。建议定期清理，避免订单表堆积过多无效记录。清空前请务必用「预览数量」核对。</div>

<h3>买家如何找回订单 / 卡密</h3>
<p>下单页只有一个「接收卡密的邮箱」输入框（选填），买家填了既能收卡密邮件，也能用来找回订单。若商品设置了「下单输入项提示」，还会多出一个买家信息框（如游戏账号）。前台「订单查询」页支持三种查法：</p>
<ul>
<li><strong>订单号</strong>：精确匹配，直接显示该订单。</li>
<li><strong>邮箱</strong>：按下单时填写的邮箱查询，列出相关订单（最多 20 笔）。</li>
<li><strong>买家输入项</strong>：商品要求填写的账号等信息，同样列出相关订单。</li>
</ul>
<p>已发货的订单会在查询结果里直接显示卡密，并带「复制卡密」按钮。若同时开启了邮件通知，发货时还会把卡密发到买家邮箱。</p>
</section>

<section class="help-card" id="settings">
<h2><span class="num">4</span>网站设置</h2>
<p><a href="settings.php">网站设置</a> 里的每一项都会实时反映到前台：</p>
<table class="help-table">
<tr><th>字段</th><th>说明</th></tr>
<tr><td>网站名称</td><td>浏览器标题、页头 Logo 旁文字、页脚默认文字。</td></tr>
<tr><td>网站简介</td><td>首页头部的副标题，简短介绍业务范围。</td></tr>
<tr><td>商品页公告 / 显示公告</td><td>公告文字显示在<strong>首页商品列表上方</strong>的公告卡片中，可写"新店开业""请勿相信私下交易"等。留空则不显示；取消勾选「显示公告卡片」可临时隐藏而保留内容。</td></tr>
<tr><td>客服QQ / 客服微信</td><td>前台展示的联系方式，买家付款遇到问题可联系你。</td></tr>
<tr><td>页脚文字</td><td>自定义页脚；留空则自动显示 <code>© 年份 网站名称</code>。</td></tr>
</table>
<p>点「保存设置」后刷新前台即可看到变化。若前台没变化，多为浏览器缓存，强刷（Ctrl+F5）即可。</p>

<h3 id="mail">邮件通知（发货时自动发送卡密）</h3>
<p>在「网站设置」页面下半部分可以配置 SMTP，开启后系统发货时会把卡密<strong>同时发送到买家下单时填写的邮箱</strong>。买家没填邮箱的订单不受影响，卡密仍在前台和查单页显示。</p>
<ol>
<li>勾选「启用邮件通知」，填写 SMTP 服务器、端口、加密方式。</li>
<li>填 SMTP 账号和密码 / 授权码。<strong>QQ 邮箱、163 邮箱必须用「授权码」，不是登录密码</strong>（在邮箱设置 → 账户 / POP3-SMTP 里开启 SMTP 服务后获取）。</li>
<li>常见配置：QQ 邮箱 <code>smtp.qq.com</code> / 465 / SSL；163 邮箱 <code>smtp.163.com</code> / 465 / SSL；企业邮箱按服务商提供的地址填写。587 端口选 STARTTLS。</li>
<li>「发件人邮箱」留空则使用 SMTP 账号；「发件人名称」留空则使用网站名称。</li>
<li>点「保存设置」，再在「发送测试邮件到」填自己的邮箱点「发送测试邮件」。收到即说明配置正确。</li>
</ol>
<div class="help-note">密码框留空保存表示<strong>保留原密码</strong>，方便只改其他项。发送记录（含失败原因）写在 <code>uploads/mail.log</code>，收不到邮件时先看这个文件。邮件发送失败不会影响发货，买家仍可在网站查单页看到卡密。</div>
</section>

<section class="help-card" id="pay-common">
<h2><span class="num">5</span>支付接口通用说明</h2>
<p>进入 <a href="pay.php">支付接口</a>，点「+ 新增渠道」。所有模式都要先填这两项：</p>
<ul>
<li><strong>渠道名称</strong>：给自己看的备注，如"主收款号""USDT 钱包"。</li>
<li><strong>渠道代码</strong>：系统内部标识，如 <code>alipay1</code>、<code>usdt1</code>。<strong>不能与已有渠道重复</strong>，创建后不建议修改（已下单订单会记录该代码）。</li>
</ul>
<p>底部还有 <strong>排序</strong>（数字越小前台越靠前）与 <strong>状态</strong>（启用 / 停用）。停用的渠道立即从前台消失，配置不会丢失，改回启用即可恢复。建议一次只启用一个同类型渠道，避免买家选错。</p>
<div class="help-note">切换"支付模式"下拉框时，表单会自动展开对应模式的配置项；隐藏模式的输入框不会提交，所以填了一半也不会污染其他配置。编辑已有渠道时，原配置会自动回填。</div>

<h3 id="p-alipay">① 支付宝官方（当面付）· 自动发货</h3>
<p><span class="help-tag auto">自动发货</span> 需企业或个体工商户签约当面付，个人主体一般签不了。</p>
<ol>
<li>在 <a href="https://open.alipay.com" target="_blank" rel="noopener">支付宝开放平台</a> 创建应用，开通「当面付」功能并完成签约。</li>
<li>生成应用 RSA2 密钥对，把<strong>应用私钥</strong>填进后台「应用私钥」框。</li>
<li>上传应用公钥后，平台会给出<strong>支付宝公钥</strong>（注意不是应用公钥），填进「支付宝公钥」框。</li>
<li>后台拿到 <strong>AppID</strong>，填入对应框；环境选「生产（真实收款）」，调试阶段可选沙箱。</li>
<li>在开放平台的应用设置里，把回调地址设为 <code><?= h($base) ?>/notify_alipay.php</code>。</li>
<li>保存后状态选「启用」，前台会展示支付宝付款二维码，买家扫码付款后自动发货。</li>
</ol>
<div class="help-note">私钥 / 公钥可直接粘贴带 <code>-----BEGIN-----</code> 的 PEM 全文，也可只贴中间的 base64 内容，系统都兼容。回调验签与金额校验已内置，请勿关闭。</div>
<div class="help-note">建单报错自助排查：<code>ACQ.ACCESS_FORBIDDEN</code> 表示 AppID 未签约「当面付」或未添加接口权限，需到开放平台开通；<code>isv.invalid-signature</code> 表示应用私钥与上传的应用公钥不是一对，请重新生成并上传。</div>

<h3 id="p-wxpay">② 微信官方（Native）· 自动发货</h3>
<p><span class="help-tag auto">自动发货</span> 使用微信支付 V3 版 Native 支付，需要商户号。</p>
<ol>
<li>在 <a href="https://pay.weixin.qq.com" target="_blank" rel="noopener">微信商户平台</a> 开通「Native 支付」产品。</li>
<li>在「账户中心 → API安全」申请<strong>商户 API 证书</strong>，下载的 <code>apiclient_key.pem</code> 就是「商户私钥」，同时记下<strong>证书序列号</strong>。</li>
<li>在同一页面设置 <strong>APIv3 密钥</strong>（必须 32 位字母数字，只显示一次，务必保存）。</li>
<li>下载「微信支付公钥」<code>pubkey.pem</code>，用于回调验签。</li>
<li>把 <strong>商户号 mchid</strong>、<strong>AppID</strong>（与商户号绑定的公众号 / 小程序 AppID）、证书序列号、APIv3 密钥、商户私钥、微信支付公钥共 6 项填入后台对应框。</li>
<li>回调地址设为 <code><?= h($base) ?>/notify_wxpay.php</code>，保存并启用。</li>
</ol>
<div class="help-note warn">常见的"付款成功但一直转圈"多因回调地址填错、或 APIv3 密钥 / 公钥填错导致验签失败。可在订单管理核对：若微信侧已扣款而本地仍是"待支付"，先检查回调配置，再联系人工补发。</div>

<h3 id="p-epay">③ 易支付（聚合平台）· 自动发货</h3>
<p><span class="help-tag auto">自动发货</span> 如果你已有易支付类聚合支付商户，用这个最省事。</p>
<ol>
<li>从易支付平台拿到 <strong>API 地址</strong>（通常是 <code>https://支付域名/</code>）、<strong>商户号 PID</strong>、<strong>商户密钥 KEY</strong>。</li>
<li>后台填入这三项，并在「支持的支付方式」里勾选要展示的通道（支付宝、微信、QQ钱包等，可多选）。</li>
<li>在易支付平台的商户后台，把回调地址设为 <code><?= h($base) ?>/notify.php</code>。</li>
<li>保存并启用。系统用 MD5 签名，回调会自动验签、校验金额并发货。</li>
</ol>

<h3 id="p-qrcode">④ 收款码（人工核单）· 无门槛</h3>
<p><span class="help-tag manual">人工发货</span> 不需要任何资质，适合刚起步或官方接口未签约时过渡使用。</p>
<ol>
<li>勾选「支持的收款方式」（支付宝 / 微信，可多选）——这决定前台显示哪些付款按钮。</li>
<li>上传收款码图片：点「上传二维码图片」选择本地图片，或直接在图片地址框填一个完整图片 URL。</li>
<li>「收款账号」选填，会展示给买家便于核对（如支付宝账号、微信昵称）。</li>
<li>保存并启用。买家扫码付款后点「我已完成付款」，订单进入<strong>确认中</strong>。</li>
<li>你到收款账户核实到账后，去订单管理点<strong>确认发货</strong>。</li>
</ol>
<div class="help-note warn">务必确认到账后再发货！此模式系统无法自动识别付款，全靠人工核对。<code>uploads/</code> 目录需可写才能上传图片。</div>

<h3 id="p-usdt">⑤ USDT（原生 TRC20 / ERC20）· 自动发货</h3>
<p><span class="help-tag auto">自动发货</span> 不依赖支付平台，直接检测链上到账，个人可用。支持 <strong>TRC20（波场）</strong>与 <strong>ERC20（以太坊）</strong>两条网络，可按需要各建一个渠道。</p>
<ol>
<li><strong>选择网络</strong>：<code>TRC20</code> 手续费低、到账快（推荐）；<code>ERC20</code>  gas 费较高但以太坊生态通用。</li>
<li>填入对应网络的<strong>收款地址</strong>：TRC20 为 <code>T</code> 开头；ERC20 为 <code>0x</code> 开头的 42 位地址。<strong>两条网络地址不通用</strong></li>
<li>若选 ERC20，需额外填 <strong>Etherscan API Key</strong>：到 <a href="https://etherscan.io" target="_blank" rel="noopener">etherscan.io</a> 注册账号 → 个人中心「My API Keys」创建并复制，免费额度足够发卡使用。TRC20 走 TronGrid 公开接口，无需 Key。</li>
<li>填<strong>汇率</strong>：1 USDT 等于多少人民币，如 <code>7.2000</code>。汇率建议每日更新，避免偏差。</li>
<li>保存并启用。前台会显示应付 USDT 数量、收款地址与网络名称。</li>
<li>配置服务器定时任务（宝塔面板 → 计划任务 → 添加 Shell 脚本），每分钟检测一次到账：</li>
</ol>
<pre><code>* * * * * /usr/bin/php /www/wwwroot/faka/cron_usdt.php >> /www/wwwroot/faka/usdt_cron.log 2>&1</code></pre>
<p>买家需按页面显示的<strong>精确金额</strong>转账：应付 USDT = 订单金额 ÷ 汇率 + 订单唯一尾数（0.000100～0.000899）。尾数用来区分同一时间的不同订单，<strong>少转一分钱都匹配不上</strong>。TRC20 通过 TronGrid、ERC20 通过 Etherscan V2 查询该地址入账，金额完全一致才自动发货；前台「查单」页也有手动检测入口。</p>
<div class="help-note">没配 cron 的话，买家付款后可在查单页点检测按钮触发；但建议务必配置定时任务，否则体验很差。务必让买家<strong>按页面显示的网络转账</strong>：TRC20 地址只收波场 USDT，ERC20 地址只收以太坊 USDT，转错链无法到账且不可找回。ERC20 若检测不到，先确认 API Key 有效、账户有免费额度。</div>

<h3 id="p-paypal">⑥ PayPal REST（Client ID / Secret）· 自动发货</h3>
<p><span class="help-tag auto">自动发货</span> 使用 Orders v2，需要 <strong>Business（商家）类型</strong>账户；个人账户通常无权限创建可用的 REST 应用。</p>
<ol>
<li>登录 <a href="https://developer.paypal.com" target="_blank" rel="noopener">PayPal Developer Dashboard</a> → <strong>My Apps &amp; Credentials</strong>，切到 <strong>Live</strong> 标签点 <strong>Create App</strong>，勾选 Checkout 相关产品。</li>
<li>创建后页面显示 <strong>Client ID</strong>，点 Show 展开 <strong>Secret</strong>，填入后台对应框。</li>
<li>填<strong>汇率</strong>（1 USD = ? 元），环境选「生产（真实收款）」；调试可选沙箱。</li>
<li>保存并启用。买家跳转到 PayPal 授权付款，返回 <code><?= h($base) ?>/paypal_capture.php</code> 后自动扣款发货。</li>
</ol>

<h3 id="p-classic">⑦ PayPal 经典（API用户名 / 密码 / 签名）· 自动发货</h3>
<p><span class="help-tag auto">自动发货</span> 即 NVP/SOAP Classic Express Checkout，<strong>个人账户可用</strong>，适合没有商家 REST 权限的场景。官方已停止功能更新，仅兼容维护。</p>
<ol>
<li>在 PayPal 账户里进入<strong>「付款 API 凭据 → NVP/SOAP API 集成（传统版）」</strong>（或「Profile → API Access」），选择<strong>请求 API 签名</strong>。</li>
<li>拿到 <strong>API 用户名</strong>、<strong>API 密码</strong>、<strong>API 签名（Signature）</strong>三项，填入后台对应框。</li>
<li>填<strong>汇率</strong>（1 USD = ? 元），环境选「生产（真实收款）」。</li>
<li>保存并启用。买家跳到 PayPal 授权 → 返回本站 → 系统取 PayerID 完成扣款 → 自动发货。返回地址同样是 <code><?= h($base) ?>/paypal_capture.php</code>，与 REST 模式共用，无需重复配置。</li>
</ol>
<div class="help-note">REST 的 Client ID/Secret 与经典的用户名/密码/签名<strong>两套凭据互不通用</strong>。个人账户用经典模式即可；换成商家账户后想用新版，再另建一个 REST 渠道。</div>
</section>

<section class="help-card" id="flow">
<h2><span class="num">6</span>发货机制与订单状态</h2>
<p>无论哪种支付模式，发货都走同一套逻辑：数据库事务 + 行锁取卡 → 写入卡密到订单 → 更新库存/销量 → 标记订单已发货。<strong>重复回调、重复点确认都会被拦截</strong>，不会发出两份卡密。一次性商品取未售卡并扣减库存；固定卡密商品取同一张卡、不扣库存。<strong>补发</strong>会按商品当前模式追加对应卡密。</p>
<div class="help-flow"><span>买家建单</span><i>→</i><span>选择支付渠道</span><i>→</i><span>付款成功</span><i>→</i><span>回调 / cron / 人工确认</span><i>→</i><span>自动取卡发货</span><i>→</i><span>买家查单</span></div>
<table class="help-table">
<tr><th>渠道</th><th>发货方式</th><th>关键条件</th></tr>
<tr><td>支付宝当面付 / 微信 Native / 易支付</td><td>平台回调自动发货</td><td>回调地址正确、密钥正确、金额一致</td></tr>
<tr><td>PayPal REST / 经典</td><td>返回本站后自动扣款发货</td><td>凭据正确、汇率已填、买家完成授权</td></tr>
<tr><td>USDT TRC20</td><td>链上到账自动发货</td><td>cron 已配置、转账金额完全匹配（含尾数）</td></tr>
<tr><td>收款码</td><td>人工核单发货</td><td>卖家在订单管理点「确认发货」</td></tr>
</table>
</section>

<section class="help-card" id="faq">
<h2><span class="num">7</span>常见问题排查</h2>
<h3>付款成功但订单一直"待支付"、页面转圈</h3>
<ol>
<li>去订单管理看状态：仍是待支付说明回调没成功；已在确认中说明是收款码模式等你核单。</li>
<li>支付宝 / 微信：核对回调地址、密钥（尤其微信 APIv3 密钥必须 32 位、公钥是"微信支付公钥"而非商户公钥）。</li>
<li>易支付：核对 PID / KEY 与平台回调地址。</li>
<li>确认确实已扣款但系统没发货的，人工点「补发」先解决客户问题，再排查回调。</li>
</ol>
<h3>发货提示"卡密库存不足"</h3>
<p>该商品的未售卡密数量不足。去卡密库存导入新卡密即可；临时缺货建议先把商品下架。</p>
<h3>商品显示"未分类"</h3>
<p>商品的分类 ID 没对上实际分类（多见于直接改数据库或导入数据后）。去商品管理点「编辑」重新选择一次分类并保存即可。</p>
<h3>前台改了设置没生效</h3>
<p>浏览器缓存导致，按 Ctrl+F5 强制刷新。若改了 PHP 代码未生效，可能是 OPcache 缓存，重启 PHP-FPM 或等待缓存过期。</p>
<h3>二维码上传失败 / 前台不显示图片</h3>
<p>确认 <code>uploads/</code> 目录存在且 Web 用户（<code>www</code>）可写；图片地址可用完整 URL 绕过上传。</p>
<h3>主题按钮不见了</h3>
<p>静态资源有缓存版本，强制刷新即可；明暗主题偏好保存在浏览器 localStorage，换浏览器需重新切换。</p>
<h3>买家没收到卡密邮件</h3>
<ol>
<li>确认「网站设置」里邮件通知已启用、SMTP 信息已保存，并用「发送测试邮件」验证过。</li>
<li>查看 <code>uploads/mail.log</code>：里面会记录每封邮件的发送结果和错误原因（认证失败、连接超时、收件地址被拒等）。</li>
<li>确认买家下单时确实填了邮箱；没填的订单不会发邮件，但前台查单页仍能看到卡密。</li>
<li>QQ / 163 邮箱请检查是否用的是授权码而非登录密码，垃圾邮件箱也看一下。</li>
</ol>
</section>

<section class="help-card" id="security">
<h2><span class="num">8</span>安全建议</h2>
<ul>
<li>安装完成后<strong>立即删除 <code>install.php</code></strong>，否则任何人都能重装站点、改管理员密码。</li>
<li><code>config.php</code> 含数据库账号密码，不要泄露或提交到公开仓库。</li>
<li>后台支付密钥（RSA 私钥、APIv3 密钥、PayPal 签名）保存在数据库中，请保护数据库访问权限，定期备份。</li>
<li>管理员密码建议定期更换；不要把后台地址和密码发到公开场合。</li>
<li>收到付款后再发货：收款码模式务必人工核对到账；自动模式请勿关闭回调验签与金额校验。</li>
<li>演示站的卡密均为 <code>DEMO-</code> 测试内容，无实际价值，请勿误当成真实商品。</li>
</ul>
<div class="help-note ok">以上配置全部完成后，建议自己下一笔最小金额测试单（如 ¥0.01），走通下单 → 付款 → 发货 → 查单全流程，再正式上架商品。</div>
</section>

</div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
