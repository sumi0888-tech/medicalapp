<?php
function doctors(bool $activeOnly=true): array {
    return q('SELECT * FROM doctors'.($activeOnly?' WHERE active=1':'').' ORDER BY name')->fetchAll();
}
