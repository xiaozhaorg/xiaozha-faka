CREATE TABLE IF NOT EXISTS fk_config (
  k varchar(64) NOT NULL PRIMARY KEY,
  v text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS fk_admin (
  id int unsigned NOT NULL AUTO_INCREMENT,
  username varchar(64) NOT NULL,
  password varchar(255) NOT NULL,
  addtime datetime NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_user (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS fk_pay (
  id int unsigned NOT NULL AUTO_INCREMENT,
  name varchar(64) NOT NULL COMMENT '渠道名称',
  code varchar(32) NOT NULL COMMENT '渠道代码，如epay/usdt/paypal',
  mode varchar(16) NOT NULL DEFAULT 'epay' COMMENT 'epay聚合/usdt原生/paypal原生',
  apiurl varchar(255) NOT NULL DEFAULT '',
  pid varchar(64) NOT NULL DEFAULT '',
  `key` varchar(128) NOT NULL DEFAULT '',
  types varchar(255) NOT NULL DEFAULT 'alipay' COMMENT 'epay模式下支持的支付方式',
  address varchar(128) NOT NULL DEFAULT '' COMMENT 'USDT收款地址(TRC20)',
  network varchar(16) NOT NULL DEFAULT 'TRC20' COMMENT 'USDT网络',
  rate decimal(12,4) NOT NULL DEFAULT 0 COMMENT '原生支付兑人民币汇率(1USDT/1USD=?元)',
  client_id varchar(128) NOT NULL DEFAULT '' COMMENT 'PayPal Client ID',
  client_secret varchar(128) NOT NULL DEFAULT '' COMMENT 'PayPal Secret',
  sandbox tinyint NOT NULL DEFAULT 1 COMMENT 'PayPal 沙箱模式',
  extra text NOT NULL COMMENT '官方支付接口密钥配置JSON',
  sort int NOT NULL DEFAULT 10,
  status tinyint NOT NULL DEFAULT 0,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS fk_category (
  id int unsigned NOT NULL AUTO_INCREMENT,
  name varchar(128) NOT NULL,
  sort int NOT NULL DEFAULT 10,
  status tinyint NOT NULL DEFAULT 1,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS fk_product (
  id int unsigned NOT NULL AUTO_INCREMENT,
  cid int unsigned NOT NULL DEFAULT 0,
  name varchar(255) NOT NULL,
  description text,
  price decimal(10,2) NOT NULL DEFAULT 0.00,
  input_placeholder varchar(255) NOT NULL DEFAULT '' COMMENT '下单输入项提示，空=不收集',
  reusable tinyint NOT NULL DEFAULT 0 COMMENT '卡密模式：0一次性(每单取新卡) 1固定卡密(可重复售卖)',
  sort int NOT NULL DEFAULT 10,
  status tinyint NOT NULL DEFAULT 1,
  stock int NOT NULL DEFAULT 0 COMMENT '可售卡密数，冗余便于展示',
  sales int NOT NULL DEFAULT 0,
  addtime datetime NOT NULL,
  PRIMARY KEY (id),
  KEY idx_cid (cid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS fk_card (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  pid int unsigned NOT NULL,
  km text NOT NULL COMMENT '卡密内容',
  status tinyint NOT NULL DEFAULT 0 COMMENT '0未售 1已售',
  orderno varchar(64) NOT NULL DEFAULT '',
  addtime datetime NOT NULL,
  usetime datetime DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_pid_status (pid,status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS fk_order (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  orderno varchar(64) NOT NULL,
  pid int unsigned NOT NULL,
  pname varchar(255) NOT NULL,
  num int NOT NULL DEFAULT 1,
  money decimal(10,2) NOT NULL DEFAULT 0.00,
  input varchar(500) NOT NULL DEFAULT '' COMMENT '买家提交的输入',
  contact varchar(255) NOT NULL DEFAULT '',
  email varchar(128) NOT NULL DEFAULT '' COMMENT '买家邮箱，用于接收卡密与查单',
  paycode varchar(32) NOT NULL DEFAULT '',
  status tinyint NOT NULL DEFAULT 0 COMMENT '0待支付 1已支付待发货 2已发货 3已退款',
  pay_amount decimal(16,6) NOT NULL DEFAULT 0 COMMENT 'USDT/PayPal应付数量',
  pay_addr varchar(128) NOT NULL DEFAULT '' COMMENT '下单时锁定的USDT收款地址',
  tradeno varchar(64) NOT NULL DEFAULT '' COMMENT '支付平台交易号',
  cards text,
  addtime datetime NOT NULL,
  paytime datetime DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_orderno (orderno),
  KEY idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO fk_config (k,v) VALUES
 ('site_name','小吒发卡'),
 ('site_desc','安全稳定的自助发卡平台'),
 ('notice','欢迎光临，下单后请耐心等待支付回调，卡密将自动展示。'),
 ('notice_on','1'),
 ('kfqq',''),
 ('kfwx',''),
 ('footer',''),
 ('template','default'),
 ('mail_enabled','0'),
 ('mail_host',''),
 ('mail_port','465'),
 ('mail_secure','ssl'),
 ('mail_user',''),
 ('mail_pass',''),
 ('mail_from',''),
 ('mail_from_name','');
