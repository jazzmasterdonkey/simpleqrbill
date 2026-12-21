<?php
class Account { public $iban; public $label; public $owner_name; public $owner_address; public $owner_zip; public $owner_town; public $owner_country_id;
  public static $rows = array();
  function __construct($db) {}
  function fetch($id) { if (!isset(self::$rows[$id])) return 0; foreach (self::$rows[$id] as $k=>$v) $this->$k=$v; return 1; } }
