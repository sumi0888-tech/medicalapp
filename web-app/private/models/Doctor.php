<?php
function doctors(bool $activeOnly=true): array {
    return q('SELECT * FROM doctors'.($activeOnly?' WHERE active=1':'').' ORDER BY name')->fetchAll();
}

/** Prefer the clinic's saved specialty; use the known clinic roster for legacy empty details. */
function doctorSpeciality(array $doctor, array $info): string {
    foreach (['specialty','speciality'] as $key) {
        $value=$info[$key]??null;
        if (is_string($value) && trim($value)!=='') return trim($value);
    }
    $name=strtolower(trim(preg_replace('/\s+/', ' ', (string)($doctor['name']??''))));
    $name=preg_replace('/^dr\.?\s+/', '', $name);
    $known=['deepak gangwar'=>'Paediatrics','poonam gangwar'=>'Gynaecology'];
    return $known[$name]??'Not specified';
}
