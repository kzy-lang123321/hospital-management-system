<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/Auth.php';

function query(string $sql, array $args = []): PDOStatement {
    $stmt = Database::getConnection()->prepare($sql);
    $stmt->execute($args);
    return $stmt;
}

function checkInput(bool $condition, string $message): void {
    if (!$condition) throw new DomainException($message);
}

function textField(string $name, int $limit = 2000): string {
    $value = trim($_POST[$name] ?? '');
    checkInput($value !== '' && mb_strlen($value) <= $limit, 'Missing or invalid ' . $name);
    return $value;
}

function validDay(string $value): bool {
    $day = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $day && $day->format('Y-m-d') === $value;
}

function bookVisit(int $hospital, int $actor, string $request): int {
    $db = Database::getConnection();
    $day = textField('date', 10);
    $time = textField('time', 5);
    checkInput(validDay($day) && $day >= date('Y-m-d') && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D', $time), 'Choose a valid appointment date and time.');
    $doctor = (int)($_POST['doctor'] ?? 0);
    // Serialize bookings on this doctor, including concurrent retries.
    $department = query("SELECT u.department_id FROM users u JOIN roles r ON r.id=u.role_id
        JOIN departments d ON d.id=u.department_id AND d.hospital_id=u.hospital_id
        WHERE u.id=? AND u.hospital_id=? AND u.status='Active' AND r.slug='doctor' FOR UPDATE",
        [$doctor, $hospital])->fetchColumn();
    checkInput((bool)$department, 'Select an active doctor.');
    $reference = 'LAN-' . substr($request, 0, 24);
    $previous = query('SELECT id FROM appointments WHERE hospital_id=? AND created_by=? AND appointment_number=?',
        [$hospital, $actor, $reference])->fetchColumn();
    if ($previous) return (int)$previous;
    $busy = query("SELECT id FROM appointments WHERE hospital_id=? AND doctor_id=? AND appointment_date=?
        AND slot_time=? AND status NOT IN ('Cancelled','No-Show')", [$hospital, $doctor, $day, $time])->fetchColumn();
    checkInput(!$busy, 'That doctor already has a booking at this time.');
    $mrn = trim($_POST['mrn'] ?? '');
    if ($mrn !== '') {
        $patient = query("SELECT id FROM patients WHERE hospital_id=? AND mrn=? AND status='Active' FOR UPDATE",
            [$hospital, $mrn])->fetchColumn();
        checkInput((bool)$patient, 'No active patient with this MRN.');
    } else {
        $age = filter_var($_POST['age'] ?? '', FILTER_VALIDATE_INT);
        $gender = textField('gender');
        checkInput($age !== false && $age >= 0 && $age <= 130 && in_array($gender, ['Male','Female','Other'], true), 'Check age and gender.');
        $mrn = 'MRN-' . strtoupper(bin2hex(random_bytes(6)));
        query('INSERT INTO patients (hospital_id,mrn,first_name,last_name,gender,age,phone_primary,registered_by)
            VALUES (?,?,?,?,?,?,?,?)', [$hospital,$mrn,textField('first',60),textField('last',60),$gender,$age,textField('phone',30),$actor]);
        $patient = $db->lastInsertId();
        AuditLogger::log('CREATE', 'patients', $patient);
    }
    query("INSERT INTO appointments (hospital_id,appointment_number,patient_id,doctor_id,department_id,
        appointment_date,slot_time,status,reason_for_visit,created_by) VALUES (?,?,?,?,?,?,?,'Scheduled',?,?)",
        [$hospital,$reference,$patient,$doctor,$department,$day,$time,trim($_POST['reason'] ?? ''),$actor]);
    $token = (int)$db->lastInsertId();
    query('UPDATE appointments SET token_number=? WHERE id=? AND hospital_id=?', [$token,$token,$hospital]);
    AuditLogger::log('CREATE', 'appointments', $token);
    return $token;
}

function visits(int $hospital, string $role, int $actor, int $token, string $date): array {
    $sql = "SELECT a.id,a.patient_id,a.appointment_date,a.slot_time,a.status,a.reason_for_visit,
        p.mrn,p.first_name,p.last_name,p.age,p.gender,p.phone_primary,u.full_name AS doctor,u.qualification,d.department_name
        FROM appointments a JOIN patients p ON p.id=a.patient_id AND p.hospital_id=a.hospital_id
        JOIN users u ON u.id=a.doctor_id AND u.hospital_id=a.hospital_id
        JOIN departments d ON d.id=a.department_id AND d.hospital_id=a.hospital_id
        WHERE a.hospital_id=?";
    $args = [$hospital];
    if ($role === 'doctor') {
        $sql .= ' AND a.doctor_id=?';
        $args[] = $actor;
    }
    if ($token) {
        $sql .= ' AND a.id=?';
        $args[] = $token;
    } else {
        $sql .= ' AND a.appointment_date=? ORDER BY a.slot_time,a.id';
        $args[] = $date;
    }
    return query($sql, $args)->fetchAll();
}

const ENTRY_TYPES = [
    'doctor' => ['Diagnosis','Prescription','Lab order','Imaging order','Follow-up'],
    'nurse' => ['Vitals','Nursing note'],
    'pharmacist' => ['Dispensing'],
    'lab_technician' => ['Lab result'],
    'radiologist' => ['Imaging result'],
    'cashier' => ['Payment'],
    'receptionist' => ['Registration note']
];

function visibleTypes(string $role): array {
    switch ($role) {
        case 'doctor':
        case 'nurse':
            return array_diff(array_merge(...array_values(ENTRY_TYPES)), ['Payment']);
        case 'pharmacist': return ['Prescription','Dispensing'];
        case 'lab_technician': return ['Lab order','Lab result'];
        case 'radiologist': return ['Imaging order','Imaging result'];
        case 'receptionist': return ['Registration note','Follow-up'];
        case 'cashier': return ['Payment'];
        case 'hospital_admin':
        case 'super_admin':
        case 'hospital_owner': return array_merge(...array_values(ENTRY_TYPES));
        default: return [];
    }
}

function historyFor(array $visit, int $hospital, string $role): array {
    $types = visibleTypes($role);
    $slots = implode(',', array_fill(0, count($types), '?'));
    $sql = "SELECT e.appointment_id,e.kind,e.details,e.created_at,u.full_name,u.qualification
        FROM lan_entries e JOIN appointments a ON a.id=e.appointment_id AND a.hospital_id=e.hospital_id
        JOIN users u ON u.id=e.author_id AND u.hospital_id=e.hospital_id
        WHERE e.hospital_id=? AND a.patient_id=? AND e.kind IN ($slots)";
    $args = [$hospital,$visit['patient_id'],...$types];
    if (!in_array($role, ['doctor','nurse','super_admin','hospital_admin','hospital_owner'], true)) {
        $sql .= ' AND e.appointment_id=?';
        $args[] = $visit['id'];
    }
    return query($sql . ' ORDER BY e.id DESC', $args)->fetchAll();
}
