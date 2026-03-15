<?php

/**
 * LMSMbankImportPlugin
 *
 * Plugin do importu operacji kasowych z pliku CSV mBank
 */
class LMSMbankImportPlugin extends LMSPlugin
{
    const PLUGIN_DIRECTORY_NAME = 'LMSMbankImportPlugin';
    const PLUGIN_NAME = 'mBank CSV Import';
    const PLUGIN_DESCRIPTION = 'Import cash operations from mBank CSV exports';

    public function registerHandlers()
    {
        $this->handlers = array(
            'modules_dir_initialized' => array(
                'class' => 'MbankImportInitHandler',
                'method' => 'modulesDirInit',
            ),
            'smarty_initialized' => array(
                'class' => 'MbankImportInitHandler',
                'method' => 'smartyInit',
            ),
            'menu_initialized' => array(
                'class' => 'MbankImportInitHandler',
                'method' => 'menuInit',
            ),
            'access_table_initialized' => array(
                'class' => 'MbankImportInitHandler',
                'method' => 'accessTableInit',
            ),
        );
    }
}
