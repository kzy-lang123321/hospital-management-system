<?php
// Each operation runs in the enclosing visit transaction and uses the visit's patient.
function settleVisitBill(array $visit, int $hospital, int $actor, string $request): string {
    $bill = query("SELECT id,bill_number,balance_amount FROM bills
        WHERE hospital_id=? AND patient_id=? AND id=? AND payment_status IN ('Unpaid','Partially-Paid')
        AND balance_amount>0 FOR UPDATE",[$hospital,$visit['patient_id'],(int)($_POST['bill'] ?? 0)])->fetch();
    checkInput((bool)$bill,'Select an outstanding invoice.');
    $receipt = 'PAY-' . substr($request,0,20);
    query("INSERT INTO payments (hospital_id,receipt_number,bill_id,patient_id,amount_paid,payment_method,transaction_reference,payment_datetime,received_by)
        VALUES (?,?,?,?,?,'Cash',?,NOW(),?)",[$hospital,$receipt,$bill['id'],$visit['patient_id'],$bill['balance_amount'],$request,$actor]);
    query("UPDATE bills SET paid_amount=net_amount,balance_amount=0,payment_status='Fully-Paid' WHERE id=? AND hospital_id=?",[$bill['id'],$hospital]);
    return 'Paid ' . $bill['balance_amount'] . ' · ' . $bill['bill_number'] . ' · ' . $receipt;
}

function dispenseVisitMedicine(array $visit, int $hospital, int $actor): string {
    $qty = filter_var($_POST['quantity'] ?? '',FILTER_VALIDATE_INT);
    checkInput($qty !== false && $qty>0 && $qty<=10000,'Check quantity.');
    $batch = query("SELECT b.*,d.brand_name FROM drug_batches b JOIN drug_items d ON d.id=b.drug_item_id AND d.hospital_id=b.hospital_id
        WHERE b.hospital_id=? AND b.id=? AND b.status='Active' AND b.expiry_date>=CURDATE() FOR UPDATE",
        [$hospital,(int)($_POST['batch'] ?? 0)])->fetch();
    checkInput($batch && $batch['current_quantity'] >= $qty,'Insufficient available stock.');
    $cost = (int)round((float)$batch['unit_sale_price']*100) * $qty;
    checkInput($cost>0,'Set a valid price for this batch.');
    $amount = number_format($cost/100,2,'.','');
    $remaining = $batch['current_quantity']-$qty;
    query("UPDATE drug_batches SET current_quantity=?,status=? WHERE hospital_id=? AND id=?",
        [$remaining,$remaining?'Active':'Depleted',$hospital,$batch['id']]);
    $number = 'VIS-' . $visit['id'];
    $enc = query('SELECT id FROM encounters WHERE hospital_id=? AND patient_id=? AND encounter_number=? FOR UPDATE',
        [$hospital,$visit['patient_id'],$number])->fetchColumn();
    if (!$enc) {
        query("INSERT INTO encounters (hospital_id,encounter_number,patient_id,encounter_type,department_id,attending_doctor_id,admission_datetime,encounter_status,created_by)
            SELECT hospital_id,?,patient_id,'OPD',department_id,doctor_id,NOW(),'In-Progress',? FROM appointments WHERE hospital_id=? AND id=?",
            [$number,$actor,$hospital,$visit['id']]);
        $enc=Database::getConnection()->lastInsertId();
    }
    $bill=query("SELECT id FROM bills WHERE hospital_id=? AND patient_id=? AND encounter_id=? AND payment_status IN ('Unpaid','Partially-Paid') ORDER BY id DESC LIMIT 1 FOR UPDATE",
        [$hospital,$visit['patient_id'],$enc])->fetchColumn();
    if ($bill) {
        query('UPDATE bills SET gross_amount=gross_amount+?,net_amount=net_amount+?,balance_amount=balance_amount+? WHERE hospital_id=? AND id=?',
            [$amount,$amount,$amount,$hospital,$bill]);
    } else {
        query("INSERT INTO bills (hospital_id,bill_number,encounter_id,patient_id,bill_type,bill_date,gross_amount,net_amount,balance_amount,created_by)
            VALUES (?,?,?,?,'OPD',NOW(),?,?,?,?)",[$hospital,'VIS-'.bin2hex(random_bytes(9)),$enc,$visit['patient_id'],$amount,$amount,$amount,$actor]);
        $bill=Database::getConnection()->lastInsertId();
    }
    $label=$batch['brand_name'].' · '.$batch['batch_number'];
    query("INSERT INTO bill_items (hospital_id,bill_id,item_type,reference_id,description,quantity,unit_price,subtotal,net_price)
        VALUES (?,?,'Medication',?,?,?,?,?,?)",[$hospital,$bill,$batch['id'],$label,$qty,$batch['unit_sale_price'],$amount,$amount]);
    return $label.' × '.$qty.' · '.$amount;
}
