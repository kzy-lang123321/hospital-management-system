<?php
declare(strict_types=1);
ini_set('display_errors','0');
date_default_timezone_set('Asia/Karachi');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
if (!defined('HOSTED_DESK')) {
    session_name('HMSLAN');
    session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Strict','use_strict_mode'=>true,
    'cookie_secure'=>isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
}
require dirname(__DIR__) . '/visits.php';

function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function go(string $path = './'): void {
    header('Location: ' . $path, true, 303);
    exit;
}

function formKey(): string {
    return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">
        <input type="hidden" name="request" value="' . bin2hex(random_bytes(16)) . '">';
}

if (defined('HOSTED_DESK')) {
    require_once dirname(__DIR__) . '/operations.php';
    if (!Auth::check() && !isset($_GET['book'])) {
        $_SESSION['visit_return'] = max(0,(int)($_GET['token'] ?? 0));
        go('/index.php?page=login');
    }
}
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($post && !hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
    http_response_code(403);
    exit('Refresh and try again.');
}
if (defined('HOSTED_DESK') && isset($_GET['book'])) publicBooking((string)$_GET['book']);
$action = $post ? ($_POST['action'] ?? '') : '';
if ($action === 'logout') {
    Auth::logout();
    go();
}
$error = '';
if ($action === 'login') {
    if (Auth::attempt(trim($_POST['username'] ?? ''), $_POST['password'] ?? '')) {
        session_regenerate_id(true);
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        go();
    }
    $error = 'Sign-in failed.';
}
$actor = Auth::id();
if ($actor) {
    $staff = query("SELECT u.hospital_id,r.slug,u.full_name,h.hospital_name,h.address,h.phone
        FROM users u JOIN roles r ON r.id=u.role_id JOIN hospital_profiles h ON h.id=u.hospital_id
        WHERE u.id=? AND u.status='Active' AND h.status='Active'", [$actor])->fetch();
    if (!$staff || !visibleTypes($staff['slug']) || (int)$staff['hospital_id'] !== Tenant::id() || $staff['slug'] !== Auth::role()) {
        session_destroy();
        http_response_code(403);
        exit('An active hospital staff account is required.');
    }
    $hospital = (int)$staff['hospital_id'];
    $role = $staff['slug'];
    $admin = in_array($role,['hospital_admin','super_admin'],true);
    if (defined('HOSTED_DESK')) {
        $exists = query("SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='lan_entries'")->fetchColumn();
        if (!$exists && $role==='super_admin') {
            Database::getConnection()->exec(file_get_contents(dirname(__DIR__,2) . '/database/lan.sql'));
        } elseif (!$exists) {
            http_response_code(503);
            exit('Ask a hospital administrator to open the visit desk once to finish setup.');
        }
    }
    $manage = defined('HOSTED_DESK') && $role==='super_admin';
    $allowedEntries = ENTRY_TYPES[$role] ?? [];
    $booking = $admin || $role === 'receptionist';
    $canComplete = $role === 'doctor';
    if (defined('HOSTED_DESK')) {
        require_once dirname(__DIR__,2) . '/core/WorkspaceAccess.php';
        WorkspaceAccess::enforce('desk');
        $booking = $booking && WorkspaceAccess::allows('appointments');
        $canComplete = $canComplete && WorkspaceAccess::allows('opd');
        $entryModules = [
            'Diagnosis'=>'opd','Prescription'=>'opd','Follow-up'=>'opd','Lab order'=>'laboratory',
            'Imaging order'=>'radiology','Vitals'=>'opd','Nursing note'=>'ipd','Dispensing'=>'pharmacy',
            'Lab result'=>'laboratory','Imaging result'=>'radiology','Payment'=>'billing','Registration note'=>'patients'
        ];
        $mayRead = static function($kind) use ($entryModules) {
            return isset($entryModules[$kind]) && WorkspaceAccess::allows($entryModules[$kind]);
        };
        $allowedEntries = array_filter($allowedEntries,$mayRead);
    }
    if ($manage && !query("SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='desk_requests'")->fetchColumn()) {
        prepareOperations();
    }
    if (isset($_GET['display'])) {
        $displayRows = query("SELECT id,status FROM appointments WHERE hospital_id=? AND appointment_date=?
            AND status IN ('Scheduled','Confirmed','Checked-In','In-Consultation') ORDER BY slot_time,id",[$hospital,date('Y-m-d')])->fetchAll();
        require dirname(__DIR__) . '/display.php';
        exit;
    }
    $clinical = $admin || in_array($role,['doctor','nurse'],true);
    $date = $_GET['date'] ?? date('Y-m-d');
    if (!validDay($date)) $date = date('Y-m-d');
    $token = max(0, (int)($_GET['token'] ?? 0));
    $rows = $role === 'hospital_owner' ? [] : visits($hospital,$role,$actor,$token,$date);
    $visit = $token ? ($rows[0] ?? null) : null;
    if ($token && !$visit) {
        http_response_code(404);
        exit('Token unavailable for this account. <a href="./">Return to queue</a>');
    }
    if ($post) {
        $db = Database::getConnection();
        try {
            $request = textField('request', 32);
            checkInput((bool)preg_match('/^[a-f0-9]{32}$/D',$request), 'Invalid submission.');
            $db->beginTransaction();
            if ($manage && in_array($action,['branch','expense'],true)) {
                operationsAction($action,$hospital,$actor,$request);
            } elseif ($action === 'book' && $booking) {
                $source = defined('HOSTED_DESK') ? ($_POST['source'] ?? '') : '';
                if ($source) {
                    $pending = query("SELECT status FROM desk_requests WHERE hospital_id=? AND request_id=? FOR UPDATE",[$hospital,$source])->fetchColumn();
                    checkInput($pending==='Requested','Booking request already processed.');
                }
                $token = bookVisit($hospital,$actor,$request);
                if ($source) query("UPDATE desk_requests SET status='Booked',appointment_id=? WHERE hospital_id=? AND request_id=?",[$token,$hospital,$source]);
            } elseif (defined('HOSTED_DESK') && $visit && in_array($action,['settle','dispense'],true)) {
                require_once dirname(__DIR__) . '/transactions.php';
                $kind = $action === 'settle' ? 'Payment' : 'Dispensing';
                checkInput(in_array($kind,$allowedEntries,true),'Permission denied.');
                $status = query('SELECT status FROM appointments WHERE hospital_id=? AND id=? AND patient_id=? FOR UPDATE',
                    [$hospital,$token,$visit['patient_id']])->fetchColumn();
                checkInput($status && !in_array($status,['Cancelled','No-Show'],true),'Visit unavailable.');
                if (!query('SELECT id FROM lan_entries WHERE request_id=?',[$request])->fetchColumn()) {
                    $details = $action === 'settle' ? settleVisitBill($visit,$hospital,$actor,$request) : dispenseVisitMedicine($visit,$hospital,$actor);
                    query('INSERT INTO lan_entries (hospital_id,appointment_id,author_id,kind,details,request_id) VALUES (?,?,?,?,?,?)',
                        [$hospital,$token,$actor,$kind,$details,$request]);
                    AuditLogger::log('CREATE','lan_entries',$db->lastInsertId());
                }
            } elseif ($action === 'entry' && $visit) {
                $kind = textField('kind',32);
                checkInput(!defined('HOSTED_DESK') || !in_array($kind,['Payment','Dispensing'],true),'Use the transaction form.');
                checkInput(in_array($kind, $allowedEntries,true), 'Entry type unavailable.');
                $locked = query('SELECT doctor_id,status FROM appointments WHERE hospital_id=? AND id=? FOR UPDATE',
                    [$hospital,$token])->fetch();
                checkInput($locked && ($role !== 'doctor' || (int)$locked['doctor_id'] === $actor)
                    && !in_array($locked['status'],['Cancelled','No-Show'],true), 'Visit unavailable.');
                if (!query('SELECT id FROM lan_entries WHERE request_id=?',[$request])->fetchColumn()) {
                    query('INSERT INTO lan_entries (hospital_id,appointment_id,author_id,kind,details,request_id) VALUES (?,?,?,?,?,?)',
                        [$hospital,$token,$actor,$kind,textField('details'),$request]);
                    AuditLogger::log('CREATE','lan_entries',$db->lastInsertId());
                    if ($role === 'doctor') query("UPDATE appointments SET status='In-Consultation'
                        WHERE hospital_id=? AND id=? AND status IN ('Scheduled','Confirmed','Checked-In')",[$hospital,$token]);
                }
            } elseif ($action === 'complete' && $visit && $canComplete) {
                query("UPDATE appointments SET status='Completed' WHERE id=? AND hospital_id=? AND doctor_id=?
                    AND status='In-Consultation'",[$token,$hospital,$actor]);
                AuditLogger::log('UPDATE','appointments',$token);
            } else {
                throw new DomainException('Action unavailable.');
            }
            $db->commit();
            go($token ? '?token=' . $token : './');
        } catch (Throwable $ex) {
            if ($db->inTransaction()) $db->rollBack();
            $error = $ex instanceof DomainException ? $ex->getMessage() : 'Unable to save. Check the visit and retry.';
            http_response_code(422);
        }
    }
    if ($visit) {
        $history = historyFor($visit,$hospital,$role);
        if (isset($mayRead)) $history=array_filter($history,static fn($entry)=>$mayRead($entry['kind']));
        if (empty($_SERVER['HTTP_X_DESK_REFRESH'])) AuditLogger::log('VIEW','appointments',$token);
    }
    if ($booking && !$visit) {
        $doctors = query("SELECT u.id,u.full_name,d.department_name FROM users u JOIN roles r ON r.id=u.role_id
            JOIN departments d ON d.id=u.department_id AND d.hospital_id=u.hospital_id
            WHERE u.hospital_id=? AND u.status='Active' AND r.slug='doctor' ORDER BY u.full_name",[$hospital]);
    }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Hospital mode • Visit desk</title>
<link rel="stylesheet" href="desk.css"><script src="qrcode.min.js" defer></script><script src="desk.js" defer></script></head>
<body><header><strong><?=h($staff['hospital_name'] ?? 'Hospital mode')?></strong>
<?php if ($actor): ?>
<span><?=h($staff['full_name'])?> · <?=h(str_replace('_',' ',$role))?></span>
<form method="post"><?=formKey()?><button name="action" value="logout">Sign out</button></form>
<?php endif ?></header>
<main>
<?php if ($error): ?><p role="alert"><?=h($error)?></p><?php endif ?>
<?php if (!$actor): ?>
<form method="post" class="login"><?=formKey()?><h1>Staff sign in</h1>
<label>Username<input name="username" required autocomplete="username"></label>
<label>Password<input type="password" name="password" required autocomplete="current-password"></label>
<button name="action" value="login">Open hospital desk</button></form>
<?php else: ?>
<nav><button id="language" type="button">اردو</button>
<a href="?display=1" target="_blank" rel="noopener">Waiting room</a>
<?php if (defined('HOSTED_DESK')): ?><a href="/index.php?page=dashboard">Dashboard</a><?php endif ?><a href="./">Visit queue</a>
<?php if ($manage): ?><a href="/index.php?page=users">Manage staff &amp; roles</a><?php endif ?>
<?php if ($role !== 'hospital_owner'): ?><form><input name="token" type="number" min="1" placeholder="Token number" aria-label="Token number" required>
<button>Find token</button></form><?php endif ?>
<?php if ($visit): ?><button id="print">Print token slip</button><?php endif ?></nav>
<?php if (!$visit): ?>
<?php if (defined('HOSTED_DESK')) operationsPanel($hospital,$manage,$booking,$role); ?>
<?php if ($booking):
$source = null;
if (defined('HOSTED_DESK') && isset($_GET['request'])) {
    $source=query("SELECT * FROM desk_requests WHERE request_id=? AND hospital_id=? AND status='Requested'",[$_GET['request'],$hospital])->fetch();
}
$names=explode(' ',$source['patient_name'] ?? '',2);
?>
<details <?=$source?'open':''?>><summary>+ Book appointment</summary>
<form method="post" class="grid"><?=formKey()?>
<input type="hidden" name="source" value="<?=h($source['request_id'] ?? '')?>">
<label>Existing patient MRN<input name="mrn" placeholder="Leave blank for new patient"></label>
<fieldset><legend>New patient only</legend>
<input name="first" value="<?=h($names[0])?>" placeholder="First name" maxlength="60"><input name="last" value="<?=h($names[1] ?? '')?>" placeholder="Last name" maxlength="60">
<input name="age" type="number" min="0" max="130" placeholder="Age">
<select name="gender"><option value="">Gender</option><option>Male</option><option>Female</option><option>Other</option></select>
<input name="phone" value="<?=h($source['phone'] ?? '')?>" placeholder="Phone" maxlength="30"></fieldset>
<label>Doctor<select required name="doctor"><option value="">Choose doctor</option>
<?php foreach ($doctors as $doctor): ?><option value="<?=h($doctor['id'])?>"><?=h($doctor['full_name'].' · '.$doctor['department_name'])?></option><?php endforeach ?>
</select></label>
<label>Date<input type="date" name="date" min="<?=date('Y-m-d')?>" value="<?=h($source['preferred_date'] ?? date('Y-m-d'))?>" required></label>
<label>Time<input type="time" name="time" required></label>
<label>Reason for visit<input name="reason" maxlength="500"></label>
<button name="action" value="book">Book & generate token</button>
</form></details>
<?php endif ?>
<?php if ($role !== 'hospital_owner'): ?><section><form><label>Queue date<input type="date" name="date" value="<?=h($date)?>"></label><button>Show queue</button></form>
<span id="network" role="status">Queue · refreshes every 5 seconds</span>
<div id="queue">
<?php if (!$rows): ?><p>No visits on this date.</p><?php endif ?>
<?php foreach ($rows as $row): ?>
<a class="row" href="?token=<?=(int)$row['id']?>"><b>#<?=(int)$row['id']?></b>
<span><?=h(substr($row['slot_time'],0,5))?></span><strong><?=h($row['first_name'].' '.$row['last_name'])?></strong>
<span><?=h($row['doctor'])?></span><span><?=h($row['status'])?></span></a>
<?php endforeach ?></div></section><?php endif ?>
<?php else: ?>
<section class="identity"><div id="visitQR" aria-label="Scan visit token"></div><h1>Token #<?=$token?></h1>
<h2><?=h($visit['first_name'].' '.$visit['last_name'])?></h2>
<p><?=h($visit['mrn'].' · '.$visit['age'].' years · '.$visit['gender'])?></p>
<p><?=h($visit['doctor'].' · '.$visit['department_name'].' · '.$visit['appointment_date'].' '.$visit['slot_time'])?></p>
<?php if ($booking || $clinical): ?><p class="private"><?=h($visit['phone_primary'].' · '.$visit['reason_for_visit'])?></p><?php endif ?>
<strong><?=h($visit['status'])?></strong>
<?php if ($booking):
$phone=preg_replace('/[^0-9]/','',$visit['phone_primary']);
if (preg_match('/^03[0-9]{9}$/',$phone)) $phone='92'.substr($phone,1);
if (preg_match('/^[1-9][0-9]{9,14}$/',$phone)):
$message='Appointment reminder: '.$visit['appointment_date'].' at '.substr($visit['slot_time'],0,5).'. Token #'.$token; ?>
<a class="private" href="https://wa.me/<?=$phone?>?text=<?=rawurlencode($message)?>" target="_blank" rel="noopener noreferrer">Review WhatsApp reminder</a>
<?php endif; endif ?></section>
<?php if (defined('HOSTED_DESK')) {
    require dirname(__DIR__) . '/charges.php';
    $allowedEntries=array_diff($allowedEntries,['Payment','Dispensing']);
} ?>
<?php if ($allowedEntries): ?>
<form method="post" class="grid"><?=formKey()?>
<label>Add to visit<select name="kind"><?php foreach($allowedEntries as $kind): ?><option><?=h($kind)?></option><?php endforeach ?></select></label>
<label>Details<textarea name="details" maxlength="2000" required rows="4"></textarea></label>
<button name="action" value="entry">Save to profile</button></form>
<?php endif ?>
<?php if ($canComplete && $visit['status']==='In-Consultation'): ?>
<form method="post"><?=formKey()?><button name="action" value="complete">Complete visit</button></form>
<?php endif ?>
<h2 class="private">Patient history</h2>
<span class="private" id="network" role="status">Queue · refreshes every 5 seconds</span>
<div id="history">
<?php foreach ($history as $entry): ?>
<article><small><?=h($entry['created_at'].' · Token #'.$entry['appointment_id'])?></small>
<h2><?=h($entry['kind'])?></h2>
<strong><?=h($entry['full_name'].' '.$entry['qualification'])?></strong>
<p><?=h($entry['details'])?></p>
<?php if ($entry['kind']==='Prescription' && (int)$entry['appointment_id']===$token): ?>
<button class="rx">Print prescription</button><footer>Doctor’s signature ___________________</footer>
<?php endif ?></article>
<?php endforeach ?>
</div>
<?php endif ?>
<?php endif ?>
</main></body></html>
