<?php
function prepareOperations(): void {
    query("CREATE TABLE IF NOT EXISTS desk_branches (
        id INT AUTO_INCREMENT PRIMARY KEY, hospital_id INT NOT NULL, name VARCHAR(90) NOT NULL,
        booking_key CHAR(32) UNIQUE NOT NULL, UNIQUE(hospital_id,name)) ENGINE=InnoDB");
    query("CREATE TABLE IF NOT EXISTS desk_expenses (
        request_id CHAR(32) PRIMARY KEY,hospital_id INT NOT NULL,branch_id INT NOT NULL,
        expense_date DATE NOT NULL,amount DECIMAL(12,2) NOT NULL,description VARCHAR(150) NOT NULL,
        author_id INT NOT NULL,INDEX(hospital_id,expense_date)) ENGINE=InnoDB");
    query("CREATE TABLE IF NOT EXISTS desk_requests (
        request_id CHAR(32) PRIMARY KEY,hospital_id INT NOT NULL,branch_id INT NOT NULL,
        patient_name VARCHAR(120) NOT NULL,phone VARCHAR(30) NOT NULL,preferred_date DATE NOT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'Requested',appointment_id INT UNIQUE,
        INDEX(hospital_id,status)) ENGINE=InnoDB");
}

function publicBooking(string $key): void {
    $branch=query("SELECT b.id,b.hospital_id,b.name,h.hospital_name,h.modules_enabled FROM desk_branches b
        JOIN hospital_profiles h ON h.id=b.hospital_id WHERE b.booking_key=? AND h.status='Active'",[$key])->fetch();
    $config=json_decode($branch['modules_enabled'] ?? '{}',true);
    if (!$branch || empty($config['appointments'] ?? true) || empty($config['desk'] ?? true)) {
        http_response_code(404);
        exit('Booking unavailable.');
    }
    $message='';
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        try {
            $day=textField('date',10);
            $phone=textField('phone',30);
            $request=textField('request',32);
            checkInput(preg_match('/^[a-f0-9]{32}$/D',$request) && preg_match('/^[+0-9 -]{7,30}$/D',$phone),'Check the phone number.');
            checkInput(validDay($day) && $day>=date('Y-m-d'),'Choose today or later.');
            query("INSERT INTO desk_requests (request_id,hospital_id,branch_id,patient_name,phone,preferred_date)
                VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE request_id=request_id",
                [$request,$branch['hospital_id'],$branch['id'],textField('name',120),$phone,$day]);
            $message='Request received. Reception will confirm your appointment.';
        } catch (DomainException $e) {
            $message=$e->getMessage();
        }
    }
    ?>
    <!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Request appointment</title><link rel="stylesheet" href="desk.css"></head>
    <body><header><?=h($branch['hospital_name'].' · '.$branch['name'])?></header><main>
    <form class="login" method="post"><?=formKey()?><h1>Request appointment</h1>
    <p role="status"><?=h($message)?></p>
    <label>Full name<input required name="name" maxlength="120"></label>
    <label>Phone<input required name="phone" type="tel" maxlength="30"></label>
    <label>Preferred date<input required name="date" type="date" min="<?=date('Y-m-d')?>"></label>
    <button>Request appointment</button></form></main></body></html>
    <?php
    exit;
}

function operationsAction(string $action,int $hospital,int $actor,string $request): void {
    if ($action==='branch') {
        query('INSERT INTO desk_branches(hospital_id,name,booking_key) VALUES (?,?,?)',
            [$hospital,textField('branch_name',90),bin2hex(random_bytes(16))]);
    } else {
        $amount=textField('amount',13);
        $day=textField('date',10);
        $branch=(int)($_POST['branch'] ?? 0);
        checkInput(validDay($day) && preg_match('/^[0-9]{1,10}(\.[0-9]{1,2})?$/D',$amount) && (float)$amount>0,'Check expense date and amount.');
        checkInput((bool)query('SELECT id FROM desk_branches WHERE hospital_id=? AND id=?',[$hospital,$branch])->fetchColumn(),'Select a branch.');
        query('INSERT INTO desk_expenses(request_id,hospital_id,branch_id,expense_date,amount,description,author_id)
            VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE request_id=request_id',
            [$request,$hospital,$branch,$day,$amount,textField('description',150),$actor]);
    }
    AuditLogger::log('CREATE','desk_'.$action,$hospital);
}

function operationsPanel(int $hospital,bool $manage,bool $booking,string $role): void {
    if (!query("SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='desk_requests'")->fetchColumn()) return;
    $branches=query('SELECT id,name,booking_key FROM desk_branches WHERE hospital_id=? ORDER BY name',[$hospital])->fetchAll();
    if ($manage || ($role==='hospital_owner' && WorkspaceAccess::allows('reports'))) {
        $start=date('Y-m-01');
        $end=date('Y-m-01',strtotime('first day of next month'));
        $income=query('SELECT COALESCE(SUM(amount_paid),0) FROM payments WHERE hospital_id=? AND payment_datetime>=? AND payment_datetime<?',[$hospital,$start,$end])->fetchColumn();
        $cost=query('SELECT COALESCE(SUM(amount),0) FROM desk_expenses WHERE hospital_id=? AND expense_date>=? AND expense_date<?',[$hospital,$start,$end])->fetchColumn();
        ?>
        <section><h2>Owner overview · <?=date('M Y')?></h2>
        <div class="totals"><?php foreach (['Collections'=>$income,'Recorded expenses'=>$cost,'Cash surplus'=>$income-$cost] as $label=>$value): ?>
        <div><?=h($label)?><strong><?=h(Tenant::profile()['currency_symbol'] ?? 'PKR ')?> <?=number_format((float)$value,2)?></strong></div>
        <?php endforeach ?></div></section>
        <?php
    }
    if ($manage): ?>
    <details><summary>Branches, booking links and expenses</summary>
    <form method="post" class="grid"><?=formKey()?><label>Branch name<input name="branch_name" required maxlength="90"></label>
    <button name="action" value="branch">Add branch</button></form>
    <?php foreach ($branches as $branch): ?>
    <p><a target="_blank" rel="noopener" href="?book=<?=h($branch['booking_key'])?>"><?=h($branch['name'])?> · Patient booking link</a></p>
    <?php endforeach ?>
    <?php if ($branches): ?>
    <form method="post" class="grid"><?=formKey()?>
    <label>Branch<select name="branch"><?php foreach ($branches as $branch): ?><option value="<?=$branch['id']?>"><?=h($branch['name'])?></option><?php endforeach ?></select></label>
    <label>Expense date<input type="date" name="date" value="<?=date('Y-m-d')?>" required></label>
    <label>Description<input name="description" required maxlength="150"></label>
    <label>Amount<input type="number" name="amount" min="0.01" step="0.01" required></label>
    <button name="action" value="expense">Record expense</button></form>
    <?php endif ?></details>
    <?php endif;
    if (!$booking) return;
    $pending=query("SELECT r.*,b.name FROM desk_requests r JOIN desk_branches b ON b.id=r.branch_id AND b.hospital_id=r.hospital_id
        WHERE r.hospital_id=? AND r.status='Requested' ORDER BY r.preferred_date LIMIT 100",[$hospital])->fetchAll();
    if ($pending): ?>
    <section><h2>Appointment requests</h2>
    <?php foreach ($pending as $row): ?>
    <a class="row" href="?request=<?=h($row['request_id'])?>"><?=h($row['name'].' · '.$row['preferred_date'].' · '.$row['patient_name'].' · '.$row['phone'])?></a>
    <?php endforeach ?></section>
    <?php endif;
}
