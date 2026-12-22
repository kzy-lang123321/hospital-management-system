<!doctype html><html lang="en"><head><meta charset="utf-8">
<meta http-equiv="refresh" content="10"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Waiting room</title><link rel="stylesheet" href="desk.css"></head>
<body class="board"><header><?=h($staff['hospital_name'])?></header><main>
<?php foreach (['Now serving · موجودہ ٹوکن'=>true,'Waiting · انتظار'=>false] as $title=>$active): ?>
<section><h1><?=h($title)?></h1>
<?php foreach ($displayRows as $row):
if (($row['status']==='In-Consultation')!==$active) continue; ?>
<b>#<?=(int)$row['id']?></b>
<?php endforeach ?></section>
<?php endforeach ?>
</main></body></html>
