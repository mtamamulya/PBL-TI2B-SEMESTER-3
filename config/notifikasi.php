<?php

return [
    'mode_dummy' => filter_var(env('NOTIF_DUMMY', true), FILTER_VALIDATE_BOOLEAN),
    'mode_dummy_in_tests' => true,
];
