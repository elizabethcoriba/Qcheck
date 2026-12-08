<?php
require __DIR__ . '/config.php';
$page = $_GET['page'] ?? 'home';
if ($_SERVER['REQUEST_METHOD']==='POST') check_csrf();

if ($page==='logout') { session_destroy(); redirect(''); }

if ($page==='register' && $_SERVER['REQUEST_METHOD']==='POST') {
    $name=trim($_POST['name']??''); $username=trim($_POST['username']??'');
    $password=$_POST['password']??''; $stall=trim($_POST['stall_name']??'');
    $vendor=trim($_POST['vendor_name']??''); $market=trim($_POST['market_location']??'');
    $slug=strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/','-',$_POST['slug']??''),'-'));
    if (!$name || strlen($username)<4 || strlen($password)<8 || !$stall || !$vendor || !$market || !$slug) {
        $error='Complete all required fields. Username must be at least 4 characters and password at least 8 characters.';
    } else {
        try {
            $pdo->beginTransaction();
            $hash=password_hash($password,PASSWORD_DEFAULT);
            $pdo->prepare("INSERT INTO users(name,username,password_hash,role) VALUES(?,?,?,'vendor')")->execute([$name,$username,$hash]);
            $uid=(int)$pdo->lastInsertId();
            $pdo->prepare("INSERT INTO vendors(user_id,slug,stall_name,vendor_name,market_location,status,subscription_tier) VALUES(?,?,?,?,?,'Unverified','Pilot Free')")
                ->execute([$uid,$slug,$stall,$vendor,$market]);
            $pdo->commit();
            $success='Account created. Your listing is Unverified until the submitted records are reviewed.';
            $page='login';
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error='Could not create account. The username or vendor URL may already be in use.';
        }
    }
}
if ($page==='login' && $_SERVER['REQUEST_METHOD']==='POST') {
    $stmt=$pdo->prepare("SELECT * FROM users WHERE username=? LIMIT 1"); $stmt->execute([trim($_POST['username']??'')]); $u=$stmt->fetch();
    if ($u && password_verify($_POST['password']??'', $u['password_hash'])) {
        session_regenerate_id(true); $_SESSION['user']=['id'=>$u['id'],'name'=>$u['name'],'role'=>$u['role']];
        redirect($u['role']==='admin'?'admin':'vendor');
    }
    $error='Incorrect username or password.';
}

if ($page==='vendor' && $_SERVER['REQUEST_METHOD']==='POST') {
    require_role('vendor');
    $uid=current_user()['id'];
    $name=trim($_POST['stall_name']??''); $vendor=trim($_POST['vendor_name']??'');
    $market=trim($_POST['market_location']??''); $ref=trim($_POST['record_reference']??'');
    $expiry=$_POST['expiry_date']??''; $notes=trim($_POST['hygiene_notes']??'');
    if ($name && $vendor && $market) {
        $stmt=$pdo->prepare("UPDATE vendors SET stall_name=?,vendor_name=?,market_location=?,record_reference=?,expiry_date=?,hygiene_notes=?,status='Unverified',updated_at=NOW() WHERE user_id=?");
        $stmt->execute([$name,$vendor,$market,$ref,$expiry?:null,$notes,$uid]);
        $success='Your update was submitted. It is marked Unverified until reviewed by an authorized verifier.';
    } else $error='Please complete the required stall, vendor, and location fields.';
}

if ($page==='admin' && $_SERVER['REQUEST_METHOD']==='POST') {
    require_role('admin');
    if (isset($_POST['update_vendor'])) {
        $id=(int)$_POST['vendor_id']; $status=$_POST['status'];
        if (!in_array($status,['Verified','Needs Renewal','Unverified'],true)) $status='Unverified';
        $expiry=$_POST['expiry_date']??'';
        $note=trim($_POST['verification_notes']??'');
        $source=trim($_POST['verification_source']??'');
        $pdo->prepare("UPDATE vendors SET status=?,expiry_date=?,verification_notes=?,verification_source=?,last_verified=IF(?='Verified',CURDATE(),last_verified),updated_at=NOW() WHERE id=?")
            ->execute([$status,$expiry?:null,$note,$source,$status,$id]);
        refresh_status($pdo,$id);
        $success='Vendor record updated.';
    }
    if (isset($_POST['close_report'])) {
        $pdo->prepare("UPDATE reports SET report_status='Closed' WHERE id=?")->execute([(int)$_POST['report_id']]);
        $success='Report marked closed.';
    }
}

if ($page==='public' && $_SERVER['REQUEST_METHOD']==='POST') {
    $slug=$_GET['slug']??''; $v=get_vendor($pdo,$slug);
    if ($v) {
        $type=trim($_POST['issue_type']??''); $desc=trim($_POST['description']??''); $contact=trim($_POST['contact']??'');
        if ($type && $desc) {
            $pdo->prepare("INSERT INTO reports(vendor_id,issue_type,description,contact,created_at) VALUES(?,?,?,?,NOW())")->execute([$v['id'],$type,$desc,$contact?:null]);
            $success='Thank you. Your report has been submitted.';
        } else $error='Please select an issue type and enter a description.';
    }
}

if ($page==='home') {
    page_header('Qcheck · Food vendor record check');
    $count=(int)$pdo->query("SELECT COUNT(*) FROM vendors")->fetchColumn();
    ?>
    <section class="hero"><div class="eyebrow">BUTUAN PUBLIC MARKET · PILOT CONCEPT</div><h1>Food vendor information,<br><em>one scan away.</em></h1><p>Scan a vendor's QR code to view the latest displayed permit and sanitation record information. No app download required.</p><div class="actions"><a class="btn primary" href="<?=APP_URL?>/qr">Explore sample QR codes</a><a class="btn secondary" href="<?=APP_URL?>/login">Vendor / Admin sign in</a></div><div class="hero-note">Informational record display · Not a food-safety guarantee</div></section>
    <section class="stats"><div><strong><?=$count?></strong><span>Sample vendors</span></div><div><strong>3</strong><span>Status categories</span></div><div><strong>QR</strong><span>Browser-based access</span></div></section>
    <section class="section"><div class="section-head"><div><div class="eyebrow">HOW IT WORKS</div><h2>Simple for everyone</h2></div></div><div class="grid three"><article class="feature"><b>01 / Customers</b><h3>Scan and check</h3><p>Open the vendor's public page and review its displayed status, source, and dates.</p></article><article class="feature"><b>02 / Vendors</b><h3>Submit updates</h3><p>Maintain stall details and submit updated record references for review.</p></article><article class="feature"><b>03 / Reviewers</b><h3>Review records</h3><p>Inspect submissions, update statuses, and monitor customer reports.</p></article></div></section>
    <?php page_footer(); exit;
}
if ($page==='public') {
    $slug=$_GET['slug']??''; $v=get_vendor($pdo,$slug);
    if (!$v) { http_response_code(404); page_header('Vendor not found'); echo '<div class="panel"><h1>Vendor not found</h1><p>This QR link may be incorrect or the vendor record is unavailable.</p></div>'; page_footer(); exit; }
    $pdo->prepare("UPDATE vendors SET scan_count=scan_count+1 WHERE id=?")->execute([$v['id']]);
    $pdo->prepare("INSERT INTO scans(vendor_id,scanned_at) VALUES(?,NOW())")->execute([$v['id']]);
    $v=get_vendor($pdo,$slug); $status=computed_status($v);
    page_header($v['stall_name'].' · Vendor status');
    ?>
    <div class="public-wrap"><div class="public-top"><span class="eyebrow">QCHECK VENDOR RECORD</span><span class="small-muted">Public status page</span></div><div class="panel public-card"><div class="status-line"><span class="status <?=strtolower(str_replace(' ','-',$status))?>"><?=e($status)?></span><span class="small-muted">Record summary</span></div><h1><?=e($v['stall_name'])?></h1><p class="lead"><?=e($v['market_location'])?></p><div class="vendor-owner">Vendor: <strong><?=e($v['vendor_name'])?></strong></div><p class="status-explain"><?=e(status_description($status))?></p><div class="record-grid"><div><span>Record reference</span><strong><?=e($v['record_reference']?:'Not provided')?></strong></div><div><span>Expiry date</span><strong><?=e($v['expiry_date']?:'Not available')?></strong></div><div><span>Last verified</span><strong><?=e($v['last_verified']?:'Not yet verified')?></strong></div><div><span>Verification source</span><strong><?=e($v['verification_source']?:'Pending / not specified')?></strong></div></div><div class="verification-note"><b>Verification notes</b><p><?=e($v['verification_notes']?:'No reviewer notes have been published.')?></p></div><div class="scan-count">Page views recorded: <strong><?=number_format((int)$v['scan_count'])?></strong></div></div>
    <div class="panel report-panel"><h2>Report an issue</h2><p class="muted">Share a concern about this listing or its displayed information. Do not include sensitive personal information.</p><?php if(!empty($success)): ?><div class="alert success"><?=e($success)?></div><?php endif; ?><?php if(!empty($error)): ?><div class="alert error"><?=e($error)?></div><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><label>Issue type<select name="issue_type" required><option value="">Select an issue</option><option>Incorrect vendor information</option><option>Expired / missing document</option><option>Hygiene concern</option><option>Other feedback</option></select></label><label>Description<textarea name="description" rows="4" required maxlength="1500" placeholder="Describe what you noticed..."></textarea></label><label>Contact (optional)<input name="contact" maxlength="120" placeholder="Email or phone"></label><button class="btn primary" type="submit">Submit report</button></form></div></div>
    <?php page_footer(); exit;
}
if ($page==='register') {
    page_header('Vendor registration');
    ?><div class="auth panel"><div class="eyebrow">VENDOR ONBOARDING</div><h1>Create vendor account</h1><p class="muted">New listings start as Unverified until reviewed.</p><?php if(!empty($error)): ?><div class="alert error"><?=e($error)?></div><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><label>Account name<input name="name" required maxlength="120"></label><label>Username<input name="username" required minlength="4" maxlength="50"></label><label>Password<input type="password" name="password" required minlength="8"></label><label>Stall / cart name<input name="stall_name" required></label><label>Vendor name<input name="vendor_name" required></label><label>Market / location<input name="market_location" required></label><label>Preferred public URL slug<input name="slug" required placeholder="e.g. cart-015"></label><button class="btn primary full">Create account</button></form><p class="hint"><a href="<?=APP_URL?>/login">Already registered? Sign in</a></p></div><?php page_footer(); exit;
}
if ($page==='login') {
    page_header('Sign in');
    ?><div class="auth panel"><div class="eyebrow">QCHECK ACCESS</div><h1>Welcome back</h1><p class="muted">Sign in to manage vendor records or review submissions.</p><?php if(!empty($error)): ?><div class="alert error"><?=e($error)?></div><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><label>Username<input name="username" required autocomplete="username"></label><label>Password<input type="password" name="password" required autocomplete="current-password"></label><button class="btn primary full" type="submit">Sign in</button></form><p class="hint">Demo admin: admin / Admin123!<br>Demo vendor: vendor / Vendor123!<br><a href="<?=APP_URL?>/register">Register a new vendor account</a></p></div><?php page_footer(); exit;
}
if ($page==='vendor') {
    require_role('vendor'); $stmt=$pdo->prepare("SELECT * FROM vendors WHERE user_id=?"); $stmt->execute([current_user()['id']]); $v=$stmt->fetch();
    page_header('Vendor portal');
    ?><div class="page-heading"><div><div class="eyebrow">VENDOR WORKSPACE</div><h1>Your vendor profile</h1><p>Update your stall information and submit records for review.</p></div><span class="tier">PILOT FREE</span></div><?php if(!empty($success)): ?><div class="alert success"><?=e($success)?></div><?php endif; ?><?php if(!empty($error)): ?><div class="alert error"><?=e($error)?></div><?php endif; ?>
    <?php if($v): ?><div class="grid two"><section class="panel"><h2>Stall details and records</h2><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><label>Stall / cart name<input name="stall_name" required value="<?=e($v['stall_name'])?>"></label><label>Vendor name<input name="vendor_name" required value="<?=e($v['vendor_name'])?>"></label><label>Market / location<input name="market_location" required value="<?=e($v['market_location'])?>"></label><label>Permit / health record reference<input name="record_reference" value="<?=e($v['record_reference'])?>"></label><label>Record expiry date<input type="date" name="expiry_date" value="<?=e($v['expiry_date'])?>"></label><label>Hygiene checklist / notes<textarea name="hygiene_notes" rows="4"><?=e($v['hygiene_notes'])?></textarea></label><button class="btn primary">Submit update for review</button></form></section><section class="panel"><h2>Current listing</h2><span class="status <?=strtolower(str_replace(' ','-',computed_status($v)))?>"><?=e(computed_status($v))?></span><p class="muted"><?=e(status_description(computed_status($v)))?></p><div class="record-grid single"><div><span>Public URL</span><strong><a href="<?=APP_URL?>/v/<?=e($v['slug'])?>" target="_blank"><?=APP_URL?>/v/<?=e($v['slug'])?></a></strong></div><div><span>Subscription</span><strong><?=e($v['subscription_tier'])?></strong></div><div><span>Expiry</span><strong><?=e($v['expiry_date']?:'Not set')?></strong></div></div><div class="notice">Renewal reminder: records expiring within 30 days are shown as Needs Renewal. Updates are marked Unverified until reviewed.</div></section></div><?php else: ?><div class="panel"><p>No vendor profile is linked to this account. Ask an administrator to create one for this demo.</p></div><?php endif; ?>
    <?php page_footer(); exit;
}
if ($page==='admin') {
    require_role('admin');
    $vendors=$pdo->query("SELECT * FROM vendors ORDER BY updated_at DESC")->fetchAll();
    $total=count($vendors); $verified=0; $soon=0; $scans=0;
    foreach($vendors as $vv){$ss=computed_status($vv);if($ss==='Verified')$verified++;if($ss==='Needs Renewal')$soon++;$scans+=(int)$vv['scan_count'];}
    $open=(int)$pdo->query("SELECT COUNT(*) FROM reports WHERE report_status='Open'")->fetchColumn();
    $reports=$pdo->query("SELECT r.*,v.stall_name FROM reports r JOIN vendors v ON v.id=r.vendor_id ORDER BY r.created_at DESC")->fetchAll();
    page_header('Admin dashboard');
    ?><div class="page-heading"><div><div class="eyebrow">REVIEWER WORKSPACE</div><h1>Admin dashboard</h1><p>Review vendor records and customer-submitted reports.</p></div><span class="tier">ADMIN</span></div><?php if(!empty($success)): ?><div class="alert success"><?=e($success)?></div><?php endif; ?>
    <div class="metric-grid"><div class="metric"><strong><?=$total?></strong><span>Total vendors</span></div><div class="metric"><strong><?=$verified?></strong><span>Verified</span></div><div class="metric"><strong><?=$soon?></strong><span>Needs renewal</span></div><div class="metric"><strong><?=$scans?></strong><span>Total scans</span></div><div class="metric"><strong><?=$open?></strong><span>Open reports</span></div></div>
    <section class="panel"><div class="section-head"><h2>Vendor submissions</h2><span class="small-muted"><?=$total?> records</span></div><div class="table-wrap"><table><thead><tr><th>Vendor</th><th>Location</th><th>Status</th><th>Expiry</th><th>Update review</th></tr></thead><tbody><?php foreach($vendors as $vv): $st=computed_status($vv); ?><tr><td><b><?=e($vv['stall_name'])?></b><small><?=e($vv['vendor_name'])?> · <?=e($vv['slug'])?></small><small><a href="<?=APP_URL?>/v/<?=e($vv['slug'])?>" target="_blank">Open public page ↗</a></small></td><td><?=e($vv['market_location'])?></td><td><span class="status <?=strtolower(str_replace(' ','-',$st))?>"><?=e($st)?></span></td><td><?=e($vv['expiry_date']?:'—')?></td><td><form class="inline-form" method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="vendor_id" value="<?=$vv['id']?>"><select name="status"><option <?=($vv['status']==='Verified'?'selected':'')?>>Verified</option><option <?=($vv['status']==='Needs Renewal'?'selected':'')?>>Needs Renewal</option><option <?=($vv['status']==='Unverified'?'selected':'')?>>Unverified</option></select><input type="date" name="expiry_date" value="<?=e($vv['expiry_date'])?>"><input name="verification_source" placeholder="Source" value="<?=e($vv['verification_source'])?>"><input name="verification_notes" placeholder="Reviewer note" value="<?=e($vv['verification_notes'])?>"><button class="btn small primary" name="update_vendor" value="1">Save</button></form></td></tr><?php endforeach; ?></tbody></table></div></section>
    <section class="panel"><div class="section-head"><h2>Customer reports</h2><span class="small-muted"><?=$open?> open</span></div><?php if(!$reports): ?><p class="muted">No customer reports yet.</p><?php else: ?><div class="table-wrap"><table><thead><tr><th>Vendor</th><th>Issue</th><th>Description</th><th>Contact / time</th><th>Status</th></tr></thead><tbody><?php foreach($reports as $r): ?><tr><td><?=e($r['stall_name'])?></td><td><?=e($r['issue_type'])?></td><td><?=e($r['description'])?></td><td><?=e($r['contact']?:'Not supplied')?><small><?=e($r['created_at'])?></small></td><td><?php if($r['report_status']==='Open'): ?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="report_id" value="<?=$r['id']?>"><button class="btn small secondary" name="close_report" value="1">Close report</button></form><?php else: ?><span class="status verified">Closed</span><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
    <?php page_footer(); exit;
}
if ($page==='qr') {
    $vendors=$pdo->query("SELECT * FROM vendors ORDER BY id")->fetchAll();
    page_header('QR code utility');
    ?><div class="page-heading"><div><div class="eyebrow">PRINT & DEMO UTILITY</div><h1>Vendor QR codes</h1><p>Each QR code opens the public status page for that vendor.</p></div></div><div class="grid three"><?php foreach($vendors as $vv): $st=computed_status($vv); $url=APP_URL.'/v/'.$vv['slug']; ?><article class="panel qr-card"><div class="eyebrow"><?=e($vv['slug'])?></div><h3><?=e($vv['stall_name'])?></h3><span class="status <?=strtolower(str_replace(' ','-',$st))?>"><?=e($st)?></span><div class="qr" data-url="<?=e($url)?>"></div><a class="link" href="<?=APP_URL?>/v/<?=e($vv['slug'])?>" target="_blank">Test public page ↗</a><button class="btn secondary small download-qr">Download QR PNG</button><small class="muted"><?=e($url)?></small></article><?php endforeach; ?></div><script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script><script>
document.querySelectorAll('.qr').forEach(el=>{new QRCode(el,{text:el.dataset.url,width:160,height:160,colorDark:'#122b3b',colorLight:'#ffffff',correctLevel:QRCode.CorrectLevel.H});});
document.querySelectorAll('.download-qr').forEach(btn=>btn.addEventListener('click',()=>{const canvas=btn.parentElement.querySelector('canvas');const img=btn.parentElement.querySelector('img');const src=canvas?canvas.toDataURL('image/png'):img?.src;if(!src){alert('QR library is still loading. Please try again.');return;}const a=document.createElement('a');a.href=src;a.download='qcheck-vendor-qr.png';a.click();}));
</script><?php page_footer(); exit;
}
http_response_code(404); page_header('Not found'); echo '<div class="panel"><h1>Page not found</h1></div>'; page_footer();
