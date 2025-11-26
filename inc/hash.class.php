<?php
/*
 * @version $Id: HEADER 15930 2011-10-30 15:47:55Z tsmr $
 -------------------------------------------------------------------------
 accounts plugin for GLPI
 Copyright (C) 2009-2016 by the accounts Development Team.

 https://github.com/InfotelGLPI/accounts
 -------------------------------------------------------------------------

 LICENSE

 This file is part of accounts.

 accounts is free software; you can redistribute it and/or modify
 it under the terms of the GNU General Public License as published by
 the Free Software Foundation; either version 2 of the License, or
 (at your option) any later version.

 accounts is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 GNU General Public License for more details.

 You should have received a copy of the GNU General Public License
 along with accounts. If not, see <http://www.gnu.org/licenses/>.
 --------------------------------------------------------------------------
 */

if (!defined('GLPI_ROOT')) {
   die("Sorry. You can't access directly to this file");
}

/**
 * Class PluginAccountsHash
 */
class PluginAccountsHash extends CommonDBTM {

   static $rightname = "plugin_accounts_hash";

   public $dohistory = true;

   /**
    * @param int $nb
    *
    * @return translated
    */
   public static function getTypeName($nb = 0) {

      return _n('Encryption key', 'Encryption keys', $nb, 'accounts');
   }

   /**
    * @return bool
    */
   public static function canCreate() {
      return Session::haveRight(static::$rightname, UPDATE);
   }

   /**
    * @return bool
    */
   public static function canView() {
      return Session::haveRight(static::$rightname, READ);
   }

   /**
    * @param CommonGLPI $item
    * @param int        $withtemplate
    *
    * @return array|string
    */
   public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0) {

      if (!$withtemplate) {
         switch ($item->getType()) {
            case __CLASS__ :
               $ong    = [];
               $ong[2] = __('Linked accounts list', 'accounts');
               $ong[3] = __('Modification of the encryption key for all password', 'accounts');
               return $ong;
         }
      }
      return '';
   }

   /**
    * @param CommonGLPI $item
    * @param int        $tabnum
    * @param int        $withtemplate
    *
    * @return bool
    */
   public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0) {

      if ($item->getType() == __CLASS__) {

         $key = PluginAccountsAesKey::checkIfAesKeyExists($item->getID());
         switch ($tabnum) {
            case 2 :
               if (!$key) {
                  self::showSelectAccountsList($item->getID());
               } else {
                  $parm     = ["id" => $item->getID(), "aeskey" => $key];
                  $accounts = PluginAccountsReport::queryAccountsList($parm);
                  PluginAccountsReport::showAccountsList($parm, $accounts);
               }
               break;
            case 3 :
               self::showHashChangeForm($item->getID());
               break;
         }
      }
      return true;
   }

   /**
    * Provides search options configuration. Do not rely directly
    * on this, @see CommonDBTM::searchOptions instead.
    *
    * @since 9.3
    *
    * This should be overloaded in Class
    *
    * @return array a *not indexed* array of search options
    *
    * @see https://glpi-developer-documentation.rtfd.io/en/master/devapi/search.html
    **/
   public function rawSearchOptions() {
      $tab[] = [
         'id'                 => 'common',
         'name'               =>  self::getTypeName(2)
      ];

      $tab[] = [
         'id'                 => '1',
         'table'              => $this->getTable(),
         'field'              => 'name',
         'name'               => __('Name'),
         'datatype'           => 'itemlink',
         'itemlink_type'      => 'PluginAccountsHash',
         'massiveaction'      => false
      ];

      $tab[] = [
         'id'                 => '2',
         'table'              => $this->getTable(),
         'field'              => 'hash',
         'name'               => __('Hash'),
         'massiveaction'      => false
      ];

      $tab[] = [
         'id'                 => '7',
         'table'              => $this->getTable(),
         'field'              => 'comment',
         'name'               => __('Comments'),
         'datatype'           => 'text'
      ];

      $tab[] = [
         'id'                 => '11',
         'table'              => $this->getTable(),
         'field'              => 'is_recursive',
         'name'               => __('Child entities'),
         'datatype'           => 'bool'
      ];

      $tab[] = [
         'id'                 => '14',
         'table'              => $this->getTable(),
         'field'              => 'date_mod',
         'name'               => __('Last update'),
         'massiveaction'      => false,
         'datatype'           => 'datetime'
      ];

      $tab[] = [
         'id'                 => '80',
         'table'              => 'glpi_entities',
         'field'              => 'completename',
         'name'               => __('Entity'),
         'datatype'           => 'dropdown'
      ];

      $tab[] = [
         'id'                 => '86',
         'table'              => $this->getTable(),
         'field'              => 'is_recursive',
         'name'               => __('Child entities'),
         'datatype'           => 'bool'
      ];

      return $tab;
   }

   /**
    * @param array $options
    *
    * @return array
    */
   public function defineTabs($options = []) {

      $ong = [];
      $this->addDefaultFormTab($ong);
      $this->addStandardTab(__CLASS__, $ong, $options);
      $this->addStandardTab('PluginAccountsAesKey', $ong, $options);
      $this->addStandardTab('Log', $ong, $options);

      return $ong;
   }

   /**
    * @param       $ID
    * @param array $options
    *
    * @return bool
    */
   public function showForm($ID, $options = []) {

      if (!$this->canView()) {
         return false;
      }

      if ($ID > 0) {
         $this->getFromDB($ID);
      } else {
         $this->getEmpty();
      }

      $dbu = new DbUtils();
      $restrict = $dbu->getEntitiesRestrictCriteria(
         "glpi_plugin_accounts_hashes",
         '', 
         '', 
         $this->maybeRecursive()
      );

      $hash_exists = false;
      if ($ID < 1 && $dbu->countElementsInTable("glpi_plugin_accounts_hashes", $restrict) > 0) {
         $hash_exists = true;
      }

      $is_update = isset($options['update']) && $options['update'] == 1;

      if ($hash_exists) {
         echo "<div class='alert alert-danger text-center mb-3'>";
         echo __('WARNING : a encryption key already exist for this entity', 'accounts');
         echo "</div>";
      }

      if ($is_update) {
         echo "<div class='alert alert-warning text-center mb-3'>";
         echo __('Warning : if you change used hash, the old accounts will use the old encryption key', 'accounts');
         echo "</div>";
      }

      $form = [
         'action' => $this->getFormURL(),
         'itemtype' => self::class,
         'content' => [
            __('Encryption key', 'accounts') => [
               'visible' => true,
               'inputs' => [
                  __('Name') => [
                     'name' => 'name',
                     'type' => 'text',
                     'value' => $this->fields['name'] ?? '',
                     'placeholder' => ''
                  ],
               ],
            ]
         ]
      ];

      if ($ID < 1 || ($ID == 1 && $is_update)) {
         $form['content'][__('Encryption key', 'accounts')]['inputs'][__('Encryption key', 'accounts')] = [
            'name' => 'aeskey',
            'type' => 'text',
            'value' => '',
            'autocomplete' => 'off',
            'after' => '<button type="button" id="generate_hash" class="btn btn-primary mt-2">' . 
                       __('Generate hash with this encryption key', 'accounts') . '</button>',
         ];
      }

      $form['content'][__('Encryption key', 'accounts')]['inputs'][__('Hash', 'accounts')] = [
         'name' => 'hash',
         'type' => 'text',
         'value' => $this->fields['hash'] ?? '',
         'readonly' => true,
         'autocomplete' => 'off',
      ];

      $form['content'][__('Encryption key', 'accounts')]['inputs'][__('Comments')] = [
         'name' => 'comment',
         'type' => 'textarea',
         'value' => $this->fields['comment'] ?? '',
      ];

      if ($ID > 0) {
         $form['content'][__('Encryption key', 'accounts')]['inputs'][__('Last update')] = [
            'content' => sprintf(__('Last update on %s'), Html::convDateTime($this->fields["date_mod"])),
            'col_lg' => 12,
         ];
      }

      if ($ID < 1) {
         $form['content'][__('Encryption key', 'accounts')]['inputs'][__('Warning', 'accounts')] = [
            'content' => '<div class="alert alert-warning text-center">' . 
                         __('Please do not use special characters like / \\ \' " & in encryption keys, or you cannot change it after.', 'accounts') . 
                         '</div>',
            'col_lg' => 12,
         ];
      }

      ob_start();
      renderTwigForm($form, '', $this->fields);
   
      echo Html::scriptBlock("
         \$(document).ready(function() {
            // Fonction SHA256 native en JavaScript
            async function sha256(message) {
               const msgBuffer = new TextEncoder().encode(message);
               const hashBuffer = await crypto.subtle.digest('SHA-256', msgBuffer);
               const hashArray = Array.from(new Uint8Array(hashBuffer));
               const hashHex = hashArray.map(b => b.toString(16).padStart(2, '0')).join('');
               return hashHex;
            }

            \$(document).on('click', '#generate_hash', async function(event) {
               event.preventDefault();
               var aeskey = \$('input[name=\"aeskey\"]').val();
               
            if (aeskey === '') {
               alert('" . __('Please fill the encryption key', 'accounts') . "');
               \$('input[name=\"hash\"]').val('');
            } else {
               // Generate SHA256 hash twice
               var hash1 = await sha256(aeskey);
               var hash2 = await sha256(hash1);
               \$('input[name=\"hash\"]').val(hash2);
            }
         });
      });
   ");

   return true;
}
   /**
    * @param $ID
    */
   public static function showSelectAccountsList($ID) {
      global $CFG_GLPI;

      $rand = mt_rand();

      echo "<div align='center'>";
      echo "<table class='tab_cadre_fixe' cellpadding='5'>";
      echo "<tr><th colspan='2'>";
      echo __('Linked accounts list', 'accounts') . "</th></tr>";
      echo "<tr class='tab_bg_1'>";
      echo "<td>";
      echo __('Please fill the encryption key', 'accounts') . "</td>";
      echo "<td class='center'>";
      echo "<input type='password' autocomplete='off' name='key' id='key'>&nbsp;";
      echo "<input type='submit' name='select' value=\"" . __s('Display report') . "\"
               class='submit' id='showAccountsList$rand'>";
      echo "</td>";
      echo "</tr>";
      echo "</table></div>";

      $url = $CFG_GLPI["root_doc"] . "/plugins/accounts/ajax/viewaccountslist.php";
      echo "<div id='viewaccountslist$rand'></div>";
      echo Html::scriptBlock("$(document).on('click', '#showAccountsList$rand', function(){
         var key = $('#key').val();
         if (key == '') {
            alert('" . __('Please fill the encryption key', 'accounts') . "');
         } else {
            $('#viewaccountslist$rand').load('$url', {'id': $ID, 'key': key});
         }
      });");

   }

   /**
    * @param $hash_id
    */
   public static function showHashChangeForm($hash_id) {

      echo "<div class='center red'>";
      echo "<b>" . __('Warning : if you make a mistake in entering the old or the new key, you could no longer decrypt your passwords. It is STRONGLY recommended that you make a backup of the database before.', 'accounts') . "</b></div><br>";
      echo "<form method='post' action='./hash.form.php'>";
      echo "<table class='tab_cadre_fixe' cellpadding='5'><tr><th colspan='2'>";
      echo __('Old encryption key', 'accounts') . "</th></tr>";
      echo "<tr class='tab_bg_1 center'><td>";
      $aesKey = new PluginAccountsAesKey();
      $key    = "";
      if ($aesKey->getFromDBByHash($hash_id) && isset($aesKey->fields["name"])) {
         $key = "value='" . $aesKey->fields["name"] . "' ";
      }
      echo "<input type='password' autocomplete='off' name='aeskey' id= 'aeskey' $key >";
      echo "</td></tr>";
      echo "<tr><th>";
      echo __('New encryption key', 'accounts') . "</th></tr>";
      echo "<tr class='tab_bg_1 center'><td>";
      echo "<input type='password' autocomplete='off' name='aeskeynew' id= 'aeskeynew'>";
      echo "</td></tr>";
      echo "<tr class='tab_bg_1 center'><td>";
      $message  = __('You want to change the key : ', 'accounts');
      $message2 = __(' by the key : ', 'accounts');
      echo Html::hidden('ID', ['value' => $hash_id]);
      echo "<input type='submit' name='updatehash' value=\"" . _sx('button', 'Update') . "\" class='submit'
      onclick='return (confirm(\"$message\" +  document.getElementById(\"aeskey\").value + \"$message2\" + document.getElementById(\"aeskeynew\").value)) '>";
      echo "</td></tr>";
      echo "</table>";
      Html::closeForm();
      echo "</div>";
   }

   /**
    * @param $oldaeskey
    * @param $newaeskey
    * @param $hash_id
    */
   public static function updateHash($oldaeskey, $newaeskey, $hash_id) {
      global $DB;

      $PluginAccountsHash = new self();
      $PluginAccountsHash->getFromDB($hash_id);
      $dbu = new DbUtils();

      if ($PluginAccountsHash->isRecursive()) {
         $entities = $dbu->getSonsOf('glpi_entities', $PluginAccountsHash->getEntityID());
      } else {
         $entities = $PluginAccountsHash->getEntityID();
      }

      $account = new PluginAccountsAccount();
      $aeskey  = new PluginAccountsAesKey();

      $oldhash      = hash("sha256", $oldaeskey);
      $newhash      = hash("sha256", $newaeskey);
      $newhashstore = hash("sha256", $newhash);
      // uncrypt passwords for update
      $query_ = "SELECT *
                FROM `glpi_plugin_accounts_accounts`
                WHERE 1 ";
      $query_ .= $dbu->getEntitiesRestrictRequest("AND", "glpi_plugin_accounts_accounts", '',
                                            $entities, $PluginAccountsHash->maybeRecursive());

      $result_ = $DB->query($query_);
      if ($DB->numrows($result_) > 0) {

         while ($data = $DB->fetchArray($result_)) {

            $oldpassword = addslashes(plugin_accounts_AESDecryptCtr($data['encrypted_password'], $oldhash, 256));
            $newpassword = addslashes(plugin_accounts_AESEncryptCtr($oldpassword, $newhash, 256));

            $account->update([
                                'id'                 => $data["id"],
                                'encrypted_password' => $newpassword]);
         }
         $PluginAccountsHash->update(['id' => $hash_id, 'hash' => $newhashstore]);

         if ($aeskey->getFromDBByHash($hash_id) && isset($aeskey->fields["name"])) {
            $values["id"]   = $aeskey->fields["id"];
            $values["name"] = $newaeskey;
            $aeskey->update($values);
         }
      }
   }
}
