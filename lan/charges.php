<?php if (in_array('Dispensing',$allowedEntries,true)):
$batches=query("SELECT b.id,d.brand_name,b.batch_number,b.current_quantity,b.unit_sale_price FROM drug_batches b
    JOIN drug_items d ON d.id=b.drug_item_id AND d.hospital_id=b.hospital_id
    WHERE b.hospital_id=? AND b.current_quantity>0 AND b.status='Active' AND b.expiry_date>=CURDATE() ORDER BY b.expiry_date",[$hospital])->fetchAll(); ?>
<form method="post" class="grid"><?=formKey()?>
<label>Medicine &amp; batch<select required name="batch"><option value="">Select available stock</option>
<?php foreach ($batches as $b): ?><option value="<?=(int)$b['id']?>"><?=h($b['brand_name'].' · '.$b['batch_number'].' · '.$b['current_quantity'].' available · '.$b['unit_sale_price'])?></option><?php endforeach ?>
</select></label>
<label>Quantity<input name="quantity" type="number" min="1" max="10000" required></label>
<button name="action" value="dispense">Dispense and add to invoice</button></form>
<?php endif ?>
<?php if (in_array('Payment',$allowedEntries,true)):
$bills=query("SELECT id,bill_number,balance_amount FROM bills WHERE hospital_id=? AND patient_id=? AND payment_status IN ('Unpaid','Partially-Paid') AND balance_amount>0",[$hospital,$visit['patient_id']])->fetchAll(); ?>
<section><h2>Outstanding invoices</h2>
<?php if (!$bills): ?>No balance due.<?php endif ?>
<?php foreach ($bills as $b): ?>
<form method="post"><?=formKey()?><input type="hidden" name="bill" value="<?=(int)$b['id']?>">
<?=h($b['bill_number'].' · '.$b['balance_amount'])?>
<button name="action" value="settle">Confirm full cash payment</button></form>
<?php endforeach ?></section>
<?php endif ?>
