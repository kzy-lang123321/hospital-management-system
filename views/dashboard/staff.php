<div class="flex-1 overflow-y-auto p-4 sm:p-8 bg-slate-50">
<div class="max-w-5xl mx-auto">
<section class="rounded-2xl bg-teal-900 text-white px-6 py-7">
<p class="text-teal-200 text-sm"><?=htmlspecialchars(Auth::user()['role_name'])?> · <?=date('D, j M')?></p>
<h1 class="text-2xl font-semibold mt-2">Welcome, <?=htmlspecialchars(Auth::user()['full_name'])?></h1>
<?php if (WorkspaceAccess::allows('desk') && Auth::role() !== 'hospital_owner'): ?>
<form action="/hospital/" class="flex flex-wrap gap-2 mt-5">
<input type="number" min="1" required name="token" aria-label="Visit token" placeholder="Enter token number" class="rounded-lg p-3 text-slate-900 min-w-0">
<button class="bg-teal-600 rounded-lg font-semibold px-5 py-3">Find visit</button></form>
<?php endif ?>
</section>
<h2 class="font-bold text-lg my-5">Your workspaces</h2>
<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
<?php foreach (['desk'=>Auth::role()==='hospital_owner'?'Owner overview':'Visit desk & tokens','appointments'=>'Appointments','patients'=>'Patient directory','opd_consultation'=>'Consultations','laboratory'=>'Lab results','pharmacy'=>'Pharmacy','radiology'=>'Imaging','billing'=>'Billing','emergency'=>'Emergency','ipd_beds'=>'Wards','blood_bank'=>'Blood bank','inventory'=>'Inventory','ot'=>'Surgery','insurance'=>'Insurance','reports'=>'Reports','attendance'=>'Attendance'] as $key=>$label):
if (!WorkspaceAccess::allows($key) || ($key!=='desk' && !Auth::hasRole($routes[$key]['roles']))) continue; ?>
<a class="rounded-xl bg-white border border-slate-200 p-5 font-semibold text-slate-800 hover:border-teal-600 hover:text-teal-800" href="<?=$key==='desk'?'/hospital/':'index.php?page='.$key?>"><?=$label?> <span class="float-right text-teal-700">→</span></a>
<?php endforeach ?>
</div></div></div>
