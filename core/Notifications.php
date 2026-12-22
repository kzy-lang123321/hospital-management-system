<?php
require_once __DIR__ . '/WorkspaceAccess.php';
function staffNotifications(): array {
    if (!WorkspaceAccess::allows('desk') || Auth::isDeveloper() || Auth::isPlatformAdmin()) return [];
    $role=Auth::role();
    $args=[Tenant::id(),date('Y-m-d')];
    $filter='';
    if ($role==='doctor') {
        $filter=' AND a.doctor_id=?';
        $args[]=Auth::id();
    }
    $kinds=['pharmacist'=>'Prescription','lab_technician'=>'Lab order','radiologist'=>'Imaging order'];
    $kind=$kinds[$role] ?? null;
    if ($kind) {
        $module=['pharmacist'=>'pharmacy','lab_technician'=>'laboratory','radiologist'=>'radiology'][$role];
        if (!WorkspaceAccess::allows($module)) return [];
        $filter=' AND EXISTS (SELECT 1 FROM lan_entries e WHERE e.hospital_id=a.hospital_id AND e.appointment_id=a.id AND e.kind=?)';
        $args[]=$kind;
    } elseif (!in_array($role,['doctor','nurse','receptionist','super_admin','hospital_admin','hospital_owner','cashier'],true)) return [];
    $stmt=Database::getConnection()->prepare("SELECT a.id,a.slot_time,a.status FROM appointments a
        WHERE a.hospital_id=? AND a.appointment_date=? AND a.status NOT IN ('Cancelled','No-Show') $filter ORDER BY a.id DESC LIMIT 30");
    $stmt->execute($args);
    $items=[];
    foreach ($stmt as $row) {
        $items[]=['id'=>$row['id'].'-'.$row['status'],'token'=>(int)$row['id'],
            'label'=>($kind ?: $row['status']).' · '.substr($row['slot_time'],0,5)];
    }
    return $items;
}
