<?php
/*
 *  Copyright (C) 2026 lightnet19
 *
 *  This program is free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 2 of the License, or
 *  (at your option) any later version.
 */
// PPP isolation (isolir) settings for this router, preview, manual run.
error_reporting(0);
if (!isset($_SESSION["mikhmon"])) {
    header("Location:./admin.php?id=login");
    exit;
}
require_once './lib/ppp.php';

$ses = rawurlencode($session);
$msg = '';
$okmsg = '';
$result = null;
$resultTitle = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if (isset($_POST['save_settings'])) {
        if (ppp_config_save_router($session, $_POST, (string)($_POST['timezone'] ?? ''))) {
            write_audit_log($_SESSION['mikhmon'], 'PPP_ISOLIR_SETTINGS', 'Updated PPP isolation settings for ' . preg_replace('/[^A-Za-z0-9._-]/', '?', $session));
            $okmsg = ppp_t('saved');
        } else {
            $msg = 'include/ppp_config.php: write failed';
        }
    }
}

$pppcfg = ppp_config_load();
$pppset = ppp_router_settings($pppcfg, $session);
$today = ppp_today($pppcfg);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_profile'])) {
        $err = ppp_create_isolir_profile($API, $pppset['isolir_profile']);
        if ($err === null) {
            write_audit_log($_SESSION['mikhmon'], 'PPP_ISOLIR_PROFILE', 'Created isolir profile on ' . preg_replace('/[^A-Za-z0-9._-]/', '?', $session));
            $okmsg = ppp_t('done');
        } else {
            $msg = 'MikroTik: ' . $err;
        }
    } elseif (isset($_POST['preview'])) {
        $result = ppp_isolir_check($API, $pppset, $today, true);
        $resultTitle = ppp_t('preview');
    } elseif (isset($_POST['run_now'])) {
        $result = ppp_isolir_check($API, $pppset, $today, false);
        $resultTitle = ppp_t('run_now');
        write_audit_log($_SESSION['mikhmon'], 'PPP_ISOLIR_RUN', 'Manual isolation run on ' . preg_replace('/[^A-Za-z0-9._-]/', '?', $session)
            . ': isolated ' . count($result['isolated']) . ', restored ' . count($result['restored']));
    }
}

$profileOk = false;
$chk = $API->comm('/ppp/profile/print', array('?name' => $pppset['isolir_profile']));
if (is_array($chk) && isset($chk[0]['.id'])) {
    $profileOk = true;
}
$cronCmd = '0 1 * * * php ' . realpath(__DIR__ . '/../tools/ppp-isolir.php') . ' >/dev/null 2>&1';
?>
<div class="row">
<div class="col-6 col-box-12">
<div class="card box-bordered">
<div class="card-header"><h3><i class="fa fa-ban"></i> <?= h(ppp_t('isolir')) ?> — <?= h(ppp_t('settings')) ?></h3></div>
<div class="card-body">
    <?php if ($msg !== '') { ?><div class="bg-danger pd-5 radius-3 mr-b-10"><i class="fa fa-warning"></i> <?= h($msg) ?></div><?php } ?>
    <?php if ($okmsg !== '') { ?><div class="bg-green pd-5 radius-3 mr-b-10"><i class="fa fa-check"></i> <?= h($okmsg) ?></div><?php } ?>
    <form method="post" autocomplete="off">
        <?= csrf_field() ?>
        <table class="table">
            <tr><td class="align-middle"><?= h(ppp_t('enabled')) ?></td>
                <td><select class="form-control" name="isolir_enabled">
                    <option value="1" <?= $pppset['isolir_enabled'] ? 'selected' : '' ?>>Enable</option>
                    <option value="" <?= $pppset['isolir_enabled'] ? '' : 'selected' ?>>Disable</option>
                </select></td></tr>
            <tr><td class="align-middle"><?= h(ppp_t('mode')) ?></td>
                <td><select class="form-control" name="isolir_mode">
                    <option value="profile" <?= $pppset['isolir_mode'] === 'profile' ? 'selected' : '' ?>><?= h(ppp_t('mode_profile')) ?></option>
                    <option value="disable" <?= $pppset['isolir_mode'] === 'disable' ? 'selected' : '' ?>><?= h(ppp_t('mode_disable')) ?></option>
                </select></td></tr>
            <tr><td class="align-middle"><?= h(ppp_t('isolir_profile')) ?></td>
                <td><input class="form-control" type="text" name="isolir_profile" maxlength="64" value="<?= h($pppset['isolir_profile']) ?>"></td></tr>
            <tr><td class="align-middle"><?= h(ppp_t('grace_days')) ?></td>
                <td><input class="form-control" type="number" min="0" max="60" name="grace_days" value="<?= (int)$pppset['grace_days'] ?>"></td></tr>
            <tr><td class="align-middle"><?= h(ppp_t('reminder_days')) ?></td>
                <td><input class="form-control" type="number" min="0" max="30" name="reminder_days" value="<?= (int)$pppset['reminder_days'] ?>"></td></tr>
            <tr><td class="align-middle"><?= h(ppp_t('default_months')) ?></td>
                <td><input class="form-control" type="number" min="1" max="24" name="default_months" value="<?= (int)$pppset['default_months'] ?>"></td></tr>
            <tr><td class="align-middle"><?= h(ppp_t('timezone')) ?></td>
                <td><select class="form-control" name="timezone">
                    <?php foreach (array('Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura', 'Asia/Kuala_Lumpur', 'Asia/Singapore', 'Asia/Manila', 'UTC') as $tz) { ?>
                        <option value="<?= $tz ?>" <?= ($pppcfg['timezone'] ?? '') === $tz ? 'selected' : '' ?>><?= $tz ?></option>
                    <?php } ?>
                </select></td></tr>
        </table>
        <button class="btn bg-primary" name="save_settings" value="1"><i class="fa fa-save"></i> <?= h(ppp_t('save')) ?></button>
    </form>
</div>
</div>
</div>

<div class="col-6 col-box-12">
<div class="card box-bordered">
<div class="card-header"><h3><i class="fa fa-cogs"></i> <?= h(ppp_t('isolir_profile')) ?>: <?= h($pppset['isolir_profile']) ?></h3></div>
<div class="card-body">
    <?php if ($pppset['isolir_mode'] === 'profile') { ?>
        <?php if ($profileOk) { ?>
            <p class="text-green"><i class="fa fa-check"></i> <?= h(ppp_t('profile_exists')) ?></p>
        <?php } else { ?>
            <p class="text-warning"><i class="fa fa-warning"></i> <?= h(ppp_t('profile_missing')) ?></p>
            <form method="post"><?= csrf_field() ?>
                <button class="btn bg-primary" name="create_profile" value="1"><i class="fa fa-plus"></i> <?= h(ppp_t('create_profile')) ?></button>
            </form>
            <small class="text-muted">rate-limit 128k/128k, address-list "isolir"</small>
        <?php } ?>
    <?php } ?>
    <hr>
    <p><?= h(ppp_t('cron_hint')) ?></p>
    <pre style="white-space:pre-wrap; word-break:break-all;"><?= h($cronCmd) ?></pre>
    <form method="post" onsubmit="loader()">
        <?= csrf_field() ?>
        <button class="btn bg-grey" name="preview" value="1"><i class="fa fa-eye"></i> <?= h(ppp_t('preview')) ?></button>
        <button class="btn bg-red" name="run_now" value="1" onclick="return confirm('<?= js_str(ppp_t('run_now')) ?>?')"><i class="fa fa-play"></i> <?= h(ppp_t('run_now')) ?></button>
        <small id="loader" style="display: none;"><i><i class='fa fa-circle-o-notch fa-spin'></i> <?= $_processing ?></i></small>
    </form>
    <?php if ($result !== null) { ?>
        <h4 class="mr-t-10"><?= h($resultTitle) ?> (<?= h($today) ?>)</h4>
        <?php $empty = true;
        foreach (array('isolated' => 'will_isolate', 'restored' => 'will_restore', 'due_soon' => 'due_soon_list', 'errors' => 'status') as $k => $label) {
            if (!empty($result[$k])) { $empty = false; ?>
                <p><b><?= h(ppp_t($label)) ?> (<?= count($result[$k]) ?>):</b><br><?= implode('<br>', array_map('h', $result[$k])) ?></p>
        <?php } }
        if ($empty) { ?><p class="text-muted"><?= h(ppp_t('nothing')) ?></p><?php } ?>
    <?php } ?>
</div>
</div>
</div>
</div>
