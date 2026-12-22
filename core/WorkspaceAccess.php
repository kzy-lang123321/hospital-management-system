<?php
final class WorkspaceAccess {
    const MODULES = [
        'patients'=>'Patients', 'appointments'=>'Appointments', 'desk'=>'Visit desk',
        'opd'=>'Consultations', 'ipd'=>'Wards', 'emergency'=>'Emergency', 'ot'=>'Surgery',
        'pharmacy'=>'Pharmacy', 'laboratory'=>'Laboratory', 'radiology'=>'Radiology',
        'blood_bank'=>'Blood bank', 'billing'=>'Billing', 'insurance'=>'Insurance',
        'inventory'=>'Inventory', 'reports'=>'Reports', 'attendance'=>'Attendance'
    ];
    const GROUPS = [
        'patients'=>'patient_create patient_profile patient_store check_patient_duplicate',
        'appointments'=>'appointment_store appointment_checkin print_token',
        'opd'=>'opd_consultation opd_consultation_save',
        'ipd'=>'ipd_beds ipd_admit ipd_discharge bed_mark_available bed_store ward_store',
        'ot'=>'ot_booking_store ot_record_store ot_room_status ot_start_surgery',
        'emergency'=>'emergency_intake emergency_disposition',
        'pharmacy'=>'print_pos_receipt pos_sale_checkout drug_store drug_batch_store pharmacy_bulk_stock_store pharmacy_dispense pharmacy_stock_store',
        'laboratory'=>'lab_collect_sample lab_save_result lab_test_store print_lab_receipt',
        'radiology'=>'radiology_order_store radiology_report_save',
        'blood_bank'=>'blood_donor_store blood_issue_unit blood_request_store blood_unit_store',
        'billing'=>'billing_pay tariff_store',
        'inventory'=>'po_receive po_store supplier_store inventory_item_store',
        'insurance'=>'insurance_claim_store insurance_claim_update insurance_company_store',
        'attendance'=>'attendance_checkin attendance_checkout attendance_exception_review attendance_exception_submit attendance_settings_save'
    ];
    static function config(): array {
        return json_decode(Tenant::profile()['modules_enabled'] ?? '{}',true) ?: [];
    }
    static function allows(string $page): bool {
        foreach (self::GROUPS as $key=>$names) {
            if (in_array($page,explode(' ',$names),true)) {
                $page=$key;
                break;
            }
        }
        if (!isset(self::MODULES[$page])) return true;
        $config=self::config();
        $defaults=['patients','appointments','desk','attendance'];
        $enabled=$config[$page] ?? (!$config || in_array($page,$defaults,true));
        return $enabled && !in_array($page,$config['_staff'][Auth::id()] ?? [],true);
    }
    static function enforce(string $page): void {
        if (!self::allows($page)) {
            http_response_code(403);
            exit('This workspace is disabled. <a href="/index.php?page=dashboard">Dashboard</a>');
        }
    }
    static function save(): void {
        verify_csrf();
        Auth::requireRole(['super_admin','hospital_owner']);
        $id=(int)($_POST['staff'] ?? 0);
        $db=Database::getConnection();
        $stmt=$db->prepare("SELECT u.id FROM users u JOIN roles r ON r.id=u.role_id
            WHERE u.id=? AND u.hospital_id=? AND r.slug NOT IN ('super_admin','hospital_owner','hospital_admin','platform_admin','developer')");
        $stmt->execute([$id,Tenant::id()]);
        if (!$stmt->fetchColumn()) {
            http_response_code(403);
            exit('Staff member unavailable.');
        }
        $denied=array_values(array_intersect(array_keys(self::MODULES),$_POST['blocked'] ?? []));
        $db->beginTransaction();
        $stmt=$db->prepare('SELECT modules_enabled FROM hospital_profiles WHERE id=? FOR UPDATE');
        $stmt->execute([Tenant::id()]);
        $config=json_decode($stmt->fetchColumn() ?: '{}',true) ?: array_fill_keys(array_keys(self::MODULES),true);
        $config['_staff'][$id]=$denied;
        $db->prepare('UPDATE hospital_profiles SET modules_enabled=? WHERE id=?')->execute([json_encode($config),Tenant::id()]);
        AuditLogger::log('UPDATE','users',$id,null,['blocked'=>$denied]);
        $db->commit();
        set_flash('success','Workspace access updated.');
        header('Location: index.php?page=users');
        exit;
    }
}
