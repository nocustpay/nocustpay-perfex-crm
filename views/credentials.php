<?php

defined('BASEPATH') or exit('No direct script access allowed');

use NoCustPayPerfex\CredentialStore;

/** @var CredentialStore $credentials */
?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-8">
                <h4 class="tw-mt-0 tw-font-semibold tw-text-lg">Crypto payment credentials</h4>
                <div class="panel_s">
                    <div class="panel-body">
                        <?php echo form_open(admin_url('nocustpay/nocustpay_credentials'), ['autocomplete' => 'off']); ?>
                        <?php foreach (CredentialStore::FIELDS as $name => $label) { ?>
                            <div class="form-group">
                                <label for="nocustpay_<?php echo html_escape($name); ?>"><?php echo html_escape($label); ?></label>
                                <input type="password" class="form-control" id="nocustpay_<?php echo html_escape($name); ?>" name="<?php echo html_escape($name); ?>" value="" autocomplete="new-password" placeholder="<?php echo $credentials->isSaved($name) ? '********' : ''; ?>">
                                <p class="text-muted"><?php echo $credentials->isSaved($name) ? 'Saved. Leave blank to keep the saved value.' : 'Not set yet.'; ?></p>
                            </div>
                        <?php } ?>
                        <button type="submit" class="btn btn-primary">Save</button>
                        <?php echo form_close(); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
</body>
</html>
