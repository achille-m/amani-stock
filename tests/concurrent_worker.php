<?php
require __DIR__.'/bootstrap.php';
try {
    service(new Database(),$argv[1])->post((int)$argv[2]);
    echo 'posted';
} catch (DomainException $e) { echo $e->getMessage(); }
