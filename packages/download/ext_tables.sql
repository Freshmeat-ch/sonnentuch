CREATE TABLE tx_download_log (
	uid int(11) unsigned NOT NULL auto_increment,
	crdate int(11) unsigned DEFAULT '0' NOT NULL,
	file int(11) unsigned DEFAULT '0' NOT NULL,
	identifier varchar(1024) DEFAULT '' NOT NULL,
	fe_user int(11) unsigned DEFAULT '0' NOT NULL,
	page varchar(2048) DEFAULT '' NOT NULL,

	PRIMARY KEY (uid),
	KEY crdate (crdate)
);
