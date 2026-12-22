<?php if (Auth::isHospitalOwner()): ?>
<details class="bg-white rounded-xl border p-4">
<summary class="font-semibold cursor-pointer text-teal-800">Staff workspace access</summary>
<p class="my-3 text-sm">Select a staff member and check modules to block. Role and hospital limits always apply.</p>
<form method="post" action="index.php?action=staff_access">
<?= csrf_field() ?>
<select name="staff" required class="border rounded-lg p-2 max-w-full" id="accessStaff">
<option value="">Choose staff member</option>
<?php foreach ($users as $member):
if (in_array($member['slug'],['super_admin','hospital_owner','hospital_admin','developer','platform_admin'])) continue; ?>
<option value="<?=(int)$member['id']?>" data-disabled="<?=htmlspecialchars(json_encode(WorkspaceAccess::config()['_staff'][$member['id']] ?? []), ENT_QUOTES)?>"><?=htmlspecialchars($member['full_name'].' · '.$member['role_name'])?></option>
<?php endforeach ?>
</select>
<div class="grid grid-cols-2 md:grid-cols-4 gap-3 my-4">
<?php foreach (WorkspaceAccess::MODULES as $key=>$label): ?>
<label><input type="checkbox" name="blocked[]" value="<?=$key?>"> <?=$label?></label>
<?php endforeach ?>
</div>
<button class="bg-teal-700 text-white rounded-lg px-4 py-2">Save restrictions</button>
</form>
<script>
document.getElementById('accessStaff').addEventListener('change', function () {
  const blocked = JSON.parse(this.selectedOptions[0].dataset.disabled || '[]');
  this.form.querySelectorAll('input[type=checkbox]').forEach(box => box.checked = blocked.includes(box.value));
});
</script></details>
<?php endif ?>
